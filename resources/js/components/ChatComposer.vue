<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    jivo_chat_id: number;
    status: string;
    url: string | null;
    channel_type: string | null;
    accepted_at: string;
    client: {
        name: string | null;
        description: string | null;
        has_contacts: boolean;
    } | null;
}

const props = defineProps<{
    sendUrlTemplate: string;
}>();

const chatId = ref<number | null>(null);
const text = ref('');
const sending = ref(false);
const error = ref('');

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    chatId.value = chat.id;
    error.value = '';

    const title = document.querySelector<HTMLElement>('#chatTitle');
    if (title) {
        title.textContent = chat.client?.name || `Чат #${chat.jivo_chat_id}`;
    }

    const subtitle = document.querySelector<HTMLElement>('#chatSub');
    if (subtitle) {
        let textContent = chatChannelType(chat) || 'Переписка с клиентом';
        textContent += ' • ' + chat.client?.description;
        textContent += ' • ' + chatAcceptedAt(chat);
        subtitle.textContent = textContent;
    }
}

function chatChannelType(chat: Chat): string {
    switch (chat.channel_type) {
        case 'avito':
            return 'Авито';
        case 'drom':
            return 'Дром.ру';
        case 'widget':
            return 'Сайт';
        default:
            return chat.channel_type || 'Чат Jivo';
    }
}

function chatAcceptedAt(chat: Chat): string {
    const date = new Date(chat.accepted_at);
    return date.toLocaleString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

async function sendMessage(): Promise<void> {
    if (!chatId.value || !text.value.trim() || sending.value) {
        return;
    }

    sending.value = true;
    error.value = '';
    const messageText = text.value.trim();
    const selectedChatId = chatId.value;

    window.dispatchEvent(
        new CustomEvent('chat-message-sending', {
            detail: {
                chatId: selectedChatId,
                text: messageText,
            },
        }),
    );

    try {
        const response = await fetch(
            props.sendUrlTemplate.replace(
                '__CHAT_ID__',
                String(selectedChatId),
            ),
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ text: messageText }),
            },
        );

        if (!response.ok) {
            const payload = (await response.json().catch(() => null)) as {
                message?: string;
            } | null;
            throw new Error(
                payload?.message || 'Не удалось отправить сообщение.',
            );
        }

        text.value = '';
        const payload = (await response.json().catch(() => null)) as {
            message_id?: number;
        } | null;

        window.dispatchEvent(
            new CustomEvent('chat-message-sent', {
                detail: {
                    chatId: selectedChatId,
                    messageId: payload?.message_id,
                },
            }),
        );
    } catch (exception) {
        window.dispatchEvent(
            new CustomEvent('chat-message-send-failed', {
                detail: { chatId: selectedChatId },
            }),
        );
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось отправить сообщение.';
    } finally {
        sending.value = false;
    }
}

onMounted(() => window.addEventListener('chat-selected', handleChatSelected));
onUnmounted(() =>
    window.removeEventListener('chat-selected', handleChatSelected),
);
</script>

<template>
    <form class="composer-form" @submit.prevent="sendMessage">
        <div class="composer-tools">
            <button
                class="tool"
                type="button"
                title="Прикрепить файл"
                aria-label="Прикрепить файл"
            >
                📎
            </button>
            <button class="tool" type="button" title="Фото" aria-label="Фото">
                🖼
            </button>
            <button
                class="tool"
                type="button"
                title="Голосовое"
                aria-label="Голосовое"
            >
                🎤
            </button>
            <button
                class="tool"
                type="button"
                title="Геопозиция"
                aria-label="Геопозиция"
            >
                📍
            </button>
            <button
                class="tool"
                type="button"
                title="Стикер"
                aria-label="Стикер"
            >
                😊
            </button>
        </div>
        <div class="composer-send">
            <input
                v-model="text"
                type="text"
                class="message-input"
                :disabled="!chatId || sending"
                placeholder="Напишите сообщение..."
            />
            <button
                type="submit"
                class="btn primary"
                :disabled="!chatId || !text.trim() || sending"
            >
                {{ sending ? 'Отправка...' : 'Отправить' }}
            </button>
        </div>
        <div v-if="error" class="composer-error" role="alert">{{ error }}</div>
    </form>
</template>
