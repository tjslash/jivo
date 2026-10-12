<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref } from 'vue';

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
    direction: 'incoming' | 'outgoing';
    delivered?: boolean | null;
    sender_name: string | null;
    timestamp: number;
    pending?: boolean;
}

interface Chat {
    id: number;
}

const props = defineProps<{
    apiUrlTemplate: string;
    retryUrlTemplate: string;
}>();

const messages = ref<ChatMessage[]>([]);
const selectedChatId = ref<number | null>(null);
const loading = ref(false);
const error = ref('');
const retryingMessageId = ref<number | null>(null);
const messagesRoot = ref<HTMLElement | null>(null);
const messagesContainer = ref<HTMLElement | null>(null);
let subscribedChannel: string | null = null;
let echoClient: typeof import('../echo').default | null = null;
let componentIsMounted = false;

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
    subscribeToChat(chat.id);
    void loadMessages(chat.id, true);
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
        });
}

function handleMessageSending(event: Event): void {
    const detail = (event as CustomEvent<{ chatId: number; text: string }>)
        .detail;

    if (detail.chatId !== selectedChatId.value) {
        return;
    }

    messages.value.push({
        id: -Date.now(),
        type: 'TEXT',
        text: detail.text,
        button_id: null,
        file: null,
        fileName: null,
        file_size: null,
        mime_type: null,
        thumb: null,
        latitude: null,
        longitude: null,
        direction: 'outgoing',
        delivered: false,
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

        return;
    }

    messages.value = messages.value.map((item) =>
        item.id === message.id ? message : item,
    );
    void scrollToLatestMessage();
}

async function loadMessages(
    chatId: number,
    showLoading = false,
): Promise<void> {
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
        if (showLoading) {
            error.value =
                exception instanceof Error
                    ? exception.message
                    : 'Не удалось загрузить сообщения.';
        }
    } finally {
        if (showLoading) {
            loading.value = false;
        }

        if (showLoading) {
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
        message.type.toLowerCase() === 'image' ||
        message.mime_type?.startsWith('image/') === true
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
    window.addEventListener('chat-message-sending', handleMessageSending);
    window.addEventListener('chat-message-sent', handleMessageSent);
    window.addEventListener(
        'chat-message-send-failed',
        handleMessageSendFailed,
    );
    window.addEventListener('chat-message-received', handleMessageReceived);
});
onUnmounted(() => {
    componentIsMounted = false;
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-message-sending', handleMessageSending);
    window.removeEventListener('chat-message-sent', handleMessageSent);
    window.removeEventListener(
        'chat-message-send-failed',
        handleMessageSendFailed,
    );
    window.removeEventListener('chat-message-received', handleMessageReceived);
    if (subscribedChannel !== null && echoClient) {
        echoClient.leave(subscribedChannel);
    }
});
</script>

<template>
    <div ref="messagesRoot" class="w-100">
        <div v-if="!selectedChatId" class="text-muted py-5 text-center">
            Выберите чат, чтобы посмотреть сообщения.
        </div>
        <div v-else-if="loading" class="text-muted py-5 text-center">
            Загрузка сообщений...
        </div>
        <div v-else-if="error" class="text-danger py-5 text-center">
            {{ error }}
            <button
                class="btn btn-link p-0"
                type="button"
                @click="loadMessages(selectedChatId)"
            >
                Повторить
            </button>
        </div>
        <div
            v-else-if="messages.length === 0"
            class="text-muted py-5 text-center"
        >
            В этом чате пока нет сообщений.
        </div>
        <div v-else class="d-flex flex-column gap-2">
            <div
                v-for="message in messages"
                :key="message.id"
                class="d-flex"
                :class="
                    message.direction === 'outgoing'
                        ? 'justify-content-end'
                        : 'justify-content-start'
                "
            >
                <div
                    class="rounded px-3 py-2"
                    :class="
                        message.direction === 'outgoing'
                            ? 'bg-primary text-white'
                            : 'bg-body-light'
                    "
                    style="max-width: 75%"
                >
                    <div v-if="message.sender_name" class="fs-sm fw-semibold">
                        {{ message.sender_name }}
                    </div>
                    <div v-if="message.text">{{ message.text }}</div>
                    <div v-else-if="message.button_id" class="fs-sm">
                        Кнопка: {{ message.button_id }}
                    </div>
                    <a
                        v-if="
                            isImage(message) && (message.thumb || message.file)
                        "
                        class="d-block"
                        :href="message.file || message.thumb || undefined"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <img
                            class="img-fluid rounded"
                            :src="message.thumb || message.file || undefined"
                            :alt="message.fileName || 'Изображение'"
                            style="max-height: 240px"
                        />
                    </a>
                    <a
                        v-else-if="message.file"
                        class="d-block"
                        :class="
                            message.direction === 'outgoing' ? 'text-white' : ''
                        "
                        :href="message.file"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        {{ message.fileName || 'Открыть вложение' }}
                    </a>
                    <a
                        v-if="locationUrl(message)"
                        class="d-block"
                        :class="
                            message.direction === 'outgoing' ? 'text-white' : ''
                        "
                        :href="locationUrl(message) || undefined"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Местоположение: {{ message.latitude }},
                        {{ message.longitude }}
                    </a>
                    <div
                        class="fs-xs d-flex align-items-center justify-content-end gap-1 text-end opacity-75"
                    >
                        <button
                            v-if="
                                message.direction === 'outgoing' &&
                                message.delivered !== true
                            "
                            class="btn btn-link text-danger p-0"
                            type="button"
                            title="Повторить отправку"
                            :disabled="retryingMessageId === message.id"
                            @click="retryMessage(message)"
                        >
                            <i class="fa fa-exclamation-circle"></i>
                        </button>
                        <span>{{ messageTime(message.timestamp) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
