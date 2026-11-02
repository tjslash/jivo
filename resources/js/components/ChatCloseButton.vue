<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    status: string;
    can_use_chat_actions: boolean;
    rating_pending?: boolean;
}

const props = defineProps<{
    closeUrlTemplate: string;
}>();

const selectedChatId = ref<number | null>(null);
const canUseChatActions = ref(false);
const chatClosed = ref(false);
const ratingPending = ref(false);
const closing = ref(false);
const error = ref('');

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    selectedChatId.value = chat.id;
    canUseChatActions.value = chat.can_use_chat_actions;
    chatClosed.value = chat.status === 'closed';
    ratingPending.value = chat.rating_pending ?? false;
    closing.value = false;
    error.value = '';
}

function handleChatStateUpdated(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    if (selectedChatId.value === chat.id) {
        canUseChatActions.value = chat.can_use_chat_actions;
    }
}

function handleChatAccepted(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    if (selectedChatId.value === chatId) {
        canUseChatActions.value = true;
    }
}

function handleChatDeselected(): void {
    selectedChatId.value = null;
    canUseChatActions.value = false;
    chatClosed.value = false;
    ratingPending.value = false;
    closing.value = false;
    error.value = '';
}

async function closeChat(): Promise<void> {
    if (
        !selectedChatId.value ||
        !canUseChatActions.value ||
        (chatClosed.value && !ratingPending.value) ||
        closing.value
    ) {
        return;
    }

    const chatId = selectedChatId.value;
    closing.value = true;
    error.value = '';

    try {
        const response = await fetch(
            props.closeUrlTemplate.replace('__CHAT_ID__', String(chatId)),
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
                    'Не удалось закрыть чат. Повторите попытку.',
            );
        }

        chatClosed.value = true;
        ratingPending.value = false;
        window.dispatchEvent(
            new CustomEvent('chat-closed', {
                detail: { chatId },
            }),
        );
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось закрыть чат. Повторите попытку.';
    } finally {
        closing.value = false;
    }
}

onMounted(() => {
    window.addEventListener('chat-selected', handleChatSelected);
    window.addEventListener('chat-deselected', handleChatDeselected);
    window.addEventListener('chat-state-updated', handleChatStateUpdated);
    window.addEventListener('chat-accepted', handleChatAccepted);
});
onUnmounted(() => {
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-deselected', handleChatDeselected);
    window.removeEventListener('chat-state-updated', handleChatStateUpdated);
    window.removeEventListener('chat-accepted', handleChatAccepted);
});
</script>

<template>
    <div class="chat-close-control">
        <button
            class="btn small danger"
            type="button"
            :disabled="
                !selectedChatId ||
                !canUseChatActions ||
                (chatClosed && !ratingPending) ||
                closing
            "
            @click="closeChat"
        >
            {{
                closing
                    ? 'Обработка...'
                    : ratingPending
                      ? 'Повторить запрос оценки'
                      : chatClosed
                        ? 'Закрыт'
                        : 'Закрыть'
            }}
        </button>
        <div v-if="error" class="chat-close-error" role="alert">
            {{ error }}
        </div>
    </div>
</template>
