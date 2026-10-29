<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
}

const props = defineProps<{
    requestUrlTemplate: string;
}>();

const selectedChatId = ref<number | null>(null);
const requesting = ref(false);
const sent = ref(false);
const error = ref('');

function handleChatSelected(event: Event): void {
    selectedChatId.value = (event as CustomEvent<Chat>).detail.id;
    requesting.value = false;
    sent.value = false;
    error.value = '';
}

function handleChatDeselected(): void {
    selectedChatId.value = null;
    requesting.value = false;
    sent.value = false;
    error.value = '';
}

async function requestRating(): Promise<void> {
    if (!selectedChatId.value || requesting.value) {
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
});
onUnmounted(() => {
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-deselected', handleChatDeselected);
});
</script>

<template>
    <div class="chat-close-control">
        <button
            class="btn small"
            type="button"
            :disabled="!selectedChatId || requesting"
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
