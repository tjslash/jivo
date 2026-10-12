<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    jivo_chat_id: number;
    client: {
        name: string | null;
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

    const header = document.querySelector<HTMLAnchorElement>('#chat-header a');
    if (header) {
        header.textContent = chat.client?.name || `Чат #${chat.jivo_chat_id}`;
    }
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
    <form class="w-100" @submit.prevent="sendMessage">
        <div class="input-group dropup">
            <!-- <button type="button" class="btn btn-link d-sm-none" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fa fa-plus"></i>
            </button>
            <div class="dropdown-menu">
                <a class="dropdown-item" href="javascript:void(0)">
                    <i class="fa fa-file-alt fa-fw me-1"></i> Upload File
                </a>
                <a class="dropdown-item" href="javascript:void(0)">
                    <i class="fa fa-image fa-fw me-1"></i> Upload Image
                </a>
                <a class="dropdown-item" href="javascript:void(0)">
                    <i class="fa fa-microphone-alt fa-fw me-1"></i> Record Audio
                </a>
                <a class="dropdown-item" href="javascript:void(0)">
                    <i class="fa fa-smile fa-fw me-1"></i> Add Stickers
                </a>
            </div>
            <button type="button" class="btn btn-link d-none d-sm-inline-block">
                <i class="fa fa-file-alt"></i>
            </button>
            <button type="button" class="btn btn-link d-none d-sm-inline-block">
                <i class="fa fa-image"></i>
            </button>
            <button type="button" class="btn btn-link d-none d-sm-inline-block">
                <i class="fa fa-microphone-alt"></i>
            </button>
            <button type="button" class="btn btn-link d-none d-sm-inline-block">
                <i class="fa fa-smile"></i>
            </button> -->
            <input
                v-model="text"
                type="text"
                class="js-chat-input form-control form-control-alt border-0 bg-transparent"
                :disabled="!chatId || sending"
                placeholder="Напишите сообщение..."
            />
            <button
                type="submit"
                class="btn btn-link"
                :disabled="!chatId || !text.trim() || sending"
            >
                <i class="fab fa-telegram-plane opacity-50"></i>
                <span class="d-none d-sm-inline fw-semibold ms-1">
                    {{ sending ? 'Отправка...' : 'Отправить' }}
                </span>
            </button>
        </div>
        <div v-if="error" class="text-danger fs-sm mt-1">{{ error }}</div>
    </form>
</template>
