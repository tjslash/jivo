<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { accept as acceptChatRoute } from '@/routes/api/v1/chats';

interface Chat {
    id: number;
    status: string;
    can_accept: boolean;
}

const chatId = ref<number | null>(null);
const canAccept = ref(false);
const accepted = ref(false);
const accepting = ref(false);
const error = ref('');

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    chatId.value = chat.id;
    canAccept.value =
        chat.can_accept &&
        (chat.status === 'active' || chat.status === 'offline');
    accepted.value = chat.status === 'accepted';
    accepting.value = false;
    error.value = '';
}

function handleChatDeselected(): void {
    chatId.value = null;
    canAccept.value = false;
    accepted.value = false;
    accepting.value = false;
    error.value = '';
}

async function acceptChat(): Promise<void> {
    if (!chatId.value || !canAccept.value || accepting.value) {
        return;
    }

    const selectedChatId = chatId.value;
    accepting.value = true;
    error.value = '';

    try {
        const response = await fetch(
            acceptChatRoute.url({ chat: selectedChatId }),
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
                payload?.message ||
                    'Не удалось принять чат. Повторите попытку.',
            );
        }

        canAccept.value = false;
        accepted.value = true;
        window.dispatchEvent(
            new CustomEvent('chat-accepted', {
                detail: { chatId: selectedChatId },
            }),
        );
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось принять чат. Повторите попытку.';
    } finally {
        accepting.value = false;
    }
}

onMounted(() => {
    window.addEventListener('chat-selected', handleChatSelected);
    window.addEventListener('chat-deselected', handleChatDeselected);
});
onUnmounted(() => {
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-deselected', handleChatDeselected);
});
</script>

<template>
    <div class="chat-accept-control">
        <button
            class="btn small primary"
            type="button"
            :disabled="!canAccept || accepting"
            @click="acceptChat"
        >
            {{ accepting ? 'Принятие…' : accepted ? 'Принят' : 'Принять чат' }}
        </button>
        <div v-if="error" class="chat-close-error" role="alert">
            {{ error }}
        </div>
    </div>
</template>
