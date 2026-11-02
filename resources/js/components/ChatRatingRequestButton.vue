<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    can_use_chat_actions: boolean;
}

const props = defineProps<{
    requestUrlTemplate: string;
}>();

const selectedChatId = ref<number | null>(null);
const canUseChatActions = ref(false);
const requesting = ref(false);
const sent = ref(false);
const error = ref('');

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    selectedChatId.value = chat.id;
    canUseChatActions.value = chat.can_use_chat_actions;
    requesting.value = false;
    sent.value = false;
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
    requesting.value = false;
    sent.value = false;
    error.value = '';
}

async function requestRating(): Promise<void> {
    if (!selectedChatId.value || !canUseChatActions.value || requesting.value) {
        return;
    }

    const chatId = selectedChatId.value;
    requesting.value = true;
    sent.value = false;
    error.value = '';

    try {
        const response = await fetch(
            props.requestUrlTemplate.replace('__CHAT_ID__', String(chatId)),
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
                    'Не удалось запросить оценку. Повторите попытку.',
            );
        }

        if (selectedChatId.value === chatId) {
            sent.value = true;
        }
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось запросить оценку. Повторите попытку.';
    } finally {
        requesting.value = false;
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
            class="btn small"
            type="button"
            :disabled="!selectedChatId || !canUseChatActions || requesting"
            @click="requestRating"
        >
            {{
                requesting
                    ? 'Отправка...'
                    : sent
                      ? 'Оценка запрошена'
                      : 'Запросить оценку'
            }}
        </button>
        <div v-if="error" class="chat-close-error" role="alert">
            {{ error }}
        </div>
    </div>
</template>
