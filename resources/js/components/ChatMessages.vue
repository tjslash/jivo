<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref } from 'vue';

type MessageStatus = 'sended' | 'delivered' | 'seen' | 'failed';

const statusTitles: Record<MessageStatus, string> = {
    sended: 'Отправлено',
    delivered: 'Доставлено',
    seen: 'Прочитано',
    failed: 'Не отправлено',
};

interface ChatMessage {
    id: number;
    type: string;
    text: string | null;
    button_id: string | null;
    file: string | null;
    fileName: string | null;
    file_size: number | null;
    mime_type: string | null;
    thumb: string | null;
    latitude: string | null;
    longitude: string | null;
    direction: 'incoming' | 'outgoing' | 'system';
    status?: MessageStatus | null;
    sender_name: string | null;
    timestamp: number;
    pending?: boolean;
}

interface ChatMessageUnfinished {
    sender_name: string | null;
    text: string | null;
    timestamp: number;
}

interface Chat {
    id: number;
    rating: {
        value: 'bad' | 'badnormal' | 'normal' | 'goodnormal' | 'good';
        comment: string | null;
    } | null;
}

interface ChatRating {
    value: 'bad' | 'badnormal' | 'normal' | 'goodnormal' | 'good';
    comment: string | null;
}

const ratingTitles: Record<ChatRating['value'], string> = {
    bad: 'Плохо',
    badnormal: 'Скорее плохо',
    normal: 'Нормально',
    goodnormal: 'Скорее хорошо',
    good: 'Хорошо',
};

const props = defineProps<{
    apiUrlTemplate: string;
    retryUrlTemplate: string;
}>();

const messages = ref<ChatMessage[]>([]);
const selectedChatId = ref<number | null>(null);
const selectedChatRating = ref<ChatRating | null>(null);
const loading = ref(false);
const error = ref('');
const retryingMessageId = ref<number | null>(null);
const messagesRoot = ref<HTMLElement | null>(null);
const messagesContainer = ref<HTMLElement | null>(null);
const typing = ref(true);
const messageUnfinished = ref<ChatMessageUnfinished | null>();
let subscribedChannel: string | null = null;
let echoClient: typeof import('../echo').default | null = null;
let componentIsMounted = false;
let messagesRequest = 0;
let typingTimeout: number | null = null;

async function scrollToLatestMessage(): Promise<void> {
    await nextTick();

    if (messagesContainer.value) {
        messagesContainer.value.scrollTop =
            messagesContainer.value.scrollHeight;
    }
}

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    selectedChatId.value = chat.id;
    selectedChatRating.value = chat.rating ?? null;
    messages.value = [];
    typing.value = false;
    messageUnfinished.value = null;
    subscribeToChat(chat.id);
    void loadMessages(chat.id, true);
}

function handleChatDeselected(): void {
    messagesRequest++;
    selectedChatId.value = null;
    selectedChatRating.value = null;
    messages.value = [];
    loading.value = false;
    error.value = '';
    typing.value = false;
    messageUnfinished.value = null;

    if (echoClient && subscribedChannel !== null) {
        echoClient.leave(subscribedChannel);
    }

    subscribedChannel = null;
}

function handleChatRatingUpdated(event: Event): void {
    const detail = (
        event as CustomEvent<{ chatId: number; rating: ChatRating | null }>
    ).detail;

    if (detail.chatId === selectedChatId.value) {
        selectedChatRating.value = detail.rating;
        void scrollToLatestMessage();
    }
}

function subscribeToChat(chatId: number): void {
    if (!echoClient) {
        return;
    }

    if (subscribedChannel !== null) {
        echoClient.leave(subscribedChannel);
    }

    subscribedChannel = `jivo-chat.${chatId}`;
    echoClient
        .channel(subscribedChannel)
        .listen('.message.created', (message: ChatMessage) => {
            handleMessageReceived(
                new CustomEvent('chat-message-received', {
                    detail: message,
                }),
            );
        })
        .listen('.message.typing', () => {
            handleMessageTyping(new CustomEvent('chat-message-typing'));
        })
        .listen('.message.unfinished', (message: ChatMessageUnfinished) => {
            handleMessageunfinished(
                new CustomEvent('chat-message-unfinished', {
                    detail: message,
                }),
            );
        });
}

function handleMessageSending(event: Event): void {
    const detail = (
        event as CustomEvent<{
            chatId: number;
            text: string;
            type: string;
            fileName: string | null;
        }>
    ).detail;

    if (detail.chatId !== selectedChatId.value) {
        return;
    }

    messages.value.push({
        id: -Date.now(),
        type: detail.type,
        text: detail.text,
        button_id: null,
        file: null,
        fileName: detail.fileName,
        file_size: null,
        mime_type: null,
        thumb: null,
        latitude: null,
        longitude: null,
        direction: 'outgoing',
        status: 'sended',
        sender_name: null,
        timestamp: Math.floor(Date.now() / 1000),
        pending: true,
    });
    void scrollToLatestMessage();
}

function handleMessageSent(event: Event): void {
    const detail = (
        event as CustomEvent<{
            chatId: number;
            messageId?: number;
        }>
    ).detail;

    if (detail.chatId === selectedChatId.value) {
        if (detail.messageId) {
            messages.value = messages.value.filter(
                (message) => !message.pending,
            );
            void scrollToLatestMessage();
        }

        window.setTimeout(() => void loadMessages(detail.chatId, false), 1000);
    }
}

function handleMessageSendFailed(event: Event): void {
    const failedChatId = (event as CustomEvent<{ chatId: number }>).detail
        .chatId;

    if (failedChatId === selectedChatId.value) {
        messages.value = messages.value.filter((message) => !message.pending);
    }
}

function handleMessageReceived(event: Event): void {
    const message = (event as CustomEvent<ChatMessage>).detail;

    if (
        !selectedChatId.value ||
        !messages.value.some((item) => item.id === message.id)
    ) {
        if (selectedChatId.value) {
            messages.value = messages.value.filter(
                (item) =>
                    !item.pending ||
                    item.text !== message.text ||
                    item.direction !== message.direction,
            );
            messages.value.push(message);
            void scrollToLatestMessage();
        }
        typing.value = false;
        messageUnfinished.value = null;
        return;
    }

    messages.value = messages.value.map((item) =>
        item.id === message.id ? message : item,
    );
    void scrollToLatestMessage();
}

function handleMessageunfinished(event: Event): void {
    const message = (event as CustomEvent<ChatMessageUnfinished>).detail;

    if (selectedChatId.value) {
        messageUnfinished.value = message;
    }
    typing.value = false;
    void scrollToLatestMessage();
}

function handleMessageTyping(event: Event): void {
    typing.value = true;
    messageUnfinished.value = null;
    void scrollToLatestMessage();
    if (typingTimeout !== null) {
        window.clearTimeout(typingTimeout);
    }
    typingTimeout = window.setTimeout(() => {
        typing.value = false;
        typingTimeout = null;
    }, 3000);
}

async function loadMessages(
    chatId: number,
    showLoading = false,
): Promise<void> {
    if (selectedChatId.value !== chatId) {
        return;
    }

    const requestId = ++messagesRequest;

    if (showLoading) {
        loading.value = true;
    }
    error.value = '';

    try {
        const response = await fetch(
            props.apiUrlTemplate.replace('__CHAT_ID__', String(chatId)),
            {
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        if (!response.ok) {
            throw new Error(
                `Не удалось загрузить сообщения: ${response.status}`,
            );
        }

        const payload = (await response.json()) as { data?: ChatMessage[] };
        if (requestId !== messagesRequest || selectedChatId.value !== chatId) {
            return;
        }

        const serverMessages = payload.data ?? [];
        const pendingMessages = showLoading
            ? []
            : messages.value.filter(
                  (message) =>
                      message.pending &&
                      !serverMessages.some(
                          (serverMessage) =>
                              serverMessage.text === message.text &&
                              serverMessage.direction === message.direction,
                      ),
              );

        messages.value = [...serverMessages, ...pendingMessages];
    } catch (exception) {
        if (
            showLoading &&
            requestId === messagesRequest &&
            selectedChatId.value === chatId
        ) {
            error.value =
                exception instanceof Error
                    ? exception.message
                    : 'Не удалось загрузить сообщения.';
        }
    } finally {
        if (
            showLoading &&
            requestId === messagesRequest &&
            selectedChatId.value === chatId
        ) {
            loading.value = false;
            await scrollToLatestMessage();
        }
    }
}

async function retryMessage(message: ChatMessage): Promise<void> {
    retryingMessageId.value = message.id;
    error.value = '';

    try {
        const response = await fetch(
            props.retryUrlTemplate.replace(
                '__MESSAGE_ID__',
                String(message.id),
            ),
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        if (!response.ok) {
            const payload = (await response.json().catch(() => null)) as {
                message?: string;
            } | null;
            throw new Error(
                payload?.message || 'Не удалось повторить отправку.',
            );
        }

        if (selectedChatId.value) {
            await loadMessages(selectedChatId.value, true);
            void scrollToLatestMessage();
        }
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось повторить отправку.';
    } finally {
        retryingMessageId.value = null;
    }
}

function messageTime(timestamp: number): string {
    return new Date(timestamp * 1000).toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit',
    });
}

function isImage(message: ChatMessage): boolean {
    return (
        ['image', 'photo', 'sticker'].includes(message.type.toLowerCase()) ||
        message.mime_type?.startsWith('image/') === true
    );
}

function isVideo(message: ChatMessage): boolean {
    return (
        message.type.toUpperCase() === 'VIDEO' ||
        message.mime_type?.startsWith('video/') === true
    );
}

function isAudio(message: ChatMessage): boolean {
    return (
        ['AUDIO', 'VOICE'].includes(message.type.toUpperCase()) ||
        message.mime_type?.startsWith('audio/') === true
    );
}

function locationUrl(message: ChatMessage): string | null {
    if (message.latitude === null || message.longitude === null) {
        return null;
    }

    return `https://www.google.com/maps?q=${encodeURIComponent(`${message.latitude},${message.longitude}`)}`;
}

onMounted(() => {
    componentIsMounted = true;
    messagesContainer.value =
        messagesRoot.value?.parentElement ?? messagesRoot.value;

    void import('../echo').then(({ default: echo }) => {
        if (!componentIsMounted) {
            return;
        }

        echoClient = echo;
        if (selectedChatId.value) {
            subscribeToChat(selectedChatId.value);
        }
    });

    window.addEventListener('chat-selected', handleChatSelected);
    window.addEventListener('chat-deselected', handleChatDeselected);
    window.addEventListener('chat-rating-updated', handleChatRatingUpdated);
    window.addEventListener('chat-message-sending', handleMessageSending);
    window.addEventListener('chat-message-sent', handleMessageSent);
    window.addEventListener(
        'chat-message-send-failed',
        handleMessageSendFailed,
    );
    window.addEventListener('chat-message-received', handleMessageReceived);
    window.addEventListener('chat-message-typing', handleMessageTyping);
    window.addEventListener('chat-message-unfinished', handleMessageunfinished);
});
onUnmounted(() => {
    componentIsMounted = false;
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-deselected', handleChatDeselected);
    window.removeEventListener('chat-rating-updated', handleChatRatingUpdated);
    window.removeEventListener('chat-message-sending', handleMessageSending);
    window.removeEventListener('chat-message-sent', handleMessageSent);
    window.removeEventListener(
        'chat-message-send-failed',
        handleMessageSendFailed,
    );
    window.removeEventListener('chat-message-received', handleMessageReceived);
    window.removeEventListener('chat-message-typing', handleMessageTyping);
    window.removeEventListener(
        'chat-message-unfinished',
        handleMessageunfinished,
    );
    if (subscribedChannel !== null && echoClient) {
        echoClient.leave(subscribedChannel);
    }
});
</script>

<template>
    <div ref="messagesRoot" class="messages-content">
        <div v-if="!selectedChatId" class="chat-message-state">
            Выберите чат, чтобы посмотреть сообщения.
        </div>
        <div v-else-if="loading" class="chat-message-state">
            Загрузка сообщений...
        </div>
        <div v-else-if="error" class="chat-message-state chat-message-error">
            {{ error }}
            <button
                class="btn"
                type="button"
                @click="loadMessages(selectedChatId)"
            >
                Повторить
            </button>
        </div>
        <div
            v-else-if="messages.length === 0 && !selectedChatRating"
            class="chat-message-state"
        >
            В этом чате пока нет сообщений.
        </div>
        <template v-else>
            <div
                v-for="message in messages"
                :key="message.id"
                class="msg"
                :class="
                    message.direction === 'system'
                        ? 'system'
                        : message.direction === 'outgoing'
                          ? 'out'
                          : 'in'
                "
            >
                <div v-if="message.sender_name" class="message-sender">
                    {{ message.sender_name }}
                </div>
                <div v-if="message.text" class="message-text">
                    {{ message.text }}
                </div>
                <div v-else-if="message.button_id" class="message-text">
                    <span> Кнопка: {{ message.button_id }} </span>
                </div>
                <div v-if="isImage(message) && (message.thumb || message.file)">
                    <a
                        class="message-attachment"
                        :href="message.file || message.thumb || undefined"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <img
                            :src="message.thumb || message.file || undefined"
                            :alt="message.fileName || 'Изображение'"
                        />
                    </a>
                </div>
                <video
                    v-else-if="isVideo(message) && message.file"
                    class="message-video"
                    controls
                    :src="message.file"
                ></video>
                <audio
                    v-else-if="isAudio(message) && message.file"
                    class="message-audio"
                    controls
                    :src="message.file"
                ></audio>
                <a
                    v-else-if="message.file"
                    class="message-attachment"
                    :href="message.file"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    📄 <span>{{ message.fileName || 'Открыть вложение' }}</span>
                </a>
                <a
                    v-if="locationUrl(message)"
                    class="message-attachment"
                    :href="locationUrl(message) || undefined"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    📍
                    <span
                        >Местоположение: {{ message.latitude }},
                        {{ message.longitude }}</span
                    >
                </a>
                <div v-if="message.direction !== 'system'" class="message-time">
                    <button
                        v-if="
                            message.direction === 'outgoing' &&
                            (message.status === 'sended' ||
                                message.status === 'failed') &&
                            !message.pending
                        "
                        class="message-retry"
                        type="button"
                        title="Повторить отправку"
                        :disabled="retryingMessageId === message.id"
                        @click="retryMessage(message)"
                    >
                        <i class="fa fa-exclamation-circle"></i>
                    </button>
                    <span>{{ messageTime(message.timestamp) }}</span>
                    <span
                        class="message-status"
                        :class="`message-status--${message.status ?? 'sended'}`"
                        :title="statusTitles[message.status ?? 'sended']"
                    >
                        <i>✓</i>
                        <i
                            v-if="
                                message.status !== 'sended' &&
                                message.status !== 'failed'
                            "
                            class="message-status__second"
                            >✓</i
                        >
                    </span>
                </div>
            </div>
            <div class="msg in" v-if="typing">
                <div class="message-text message-typing">
                    ✏️ Клиент печатает...
                </div>
            </div>
            <div class="msg in" v-if="messageUnfinished">
                <div
                    v-if="messageUnfinished.sender_name"
                    class="message-sender"
                >
                    {{ messageUnfinished.sender_name }}
                </div>
                <div
                    v-if="messageUnfinished.text"
                    class="message-text message-typing"
                >
                    ✏️ {{ messageUnfinished.text }}
                </div>
                <div class="message-time">
                    <span>{{ messageTime(messageUnfinished.timestamp) }}</span>
                </div>
            </div>
            <section
                v-if="selectedChatRating"
                class="chat-rating"
                aria-label="Оценка чата"
            >
                <div class="chat-rating__title">
                    Оценка клиента:
                    {{ ratingTitles[selectedChatRating.value] }}
                </div>
                <p
                    v-if="selectedChatRating.comment"
                    class="chat-rating__comment"
                >
                    {{ selectedChatRating.comment }}
                </p>
            </section>
        </template>
    </div>
</template>
