<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    status: string;
    rating_pending?: boolean;
}

const props = defineProps<{
    closeUrlTemplate: string;
}>();

const selectedChatId = ref<number | null>(null);
const chatClosed = ref(false);
const ratingPending = ref(false);
const closing = ref(false);
const error = ref('');

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    selectedChatId.value = chat.id;
    chatClosed.value = chat.status === 'closed';
    ratingPending.value = chat.rating_pending ?? false;
    closing.value = false;
    error.value = '';
}

function handleChatDeselected(): void {
    selectedChatId.value = null;
    chatClosed.value = false;
    ratingPending.value = false;
    closing.value = false;
    error.value = '';
}

async function closeChat(): Promise<void> {
    if (
        !selectedChatId.value ||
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
});
onUnmounted(() => {
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-deselected', handleChatDeselected);
});
</script>

<template>
    <div class="chat-close-control">
        <button
            class="btn small danger"
            type="button"
            :disabled="
                !selectedChatId || (chatClosed && !ratingPending) || closing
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
