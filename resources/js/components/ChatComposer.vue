<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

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
const chatStatus = ref<Chat['status'] | null>(null);
const text = ref('');
const sendingChatIds = ref(new Set<number>());
const isSending = computed(
    () => chatId.value !== null && sendingChatIds.value.has(chatId.value),
);
const isChatClosed = computed(() => chatStatus.value === 'closed');
const error = ref('');
const fileInput = ref<HTMLInputElement | null>(null);
const fileAccept = ref('');
const selectedType = ref<'PHOTO' | 'VIDEO' | 'DOCUMENT'>('DOCUMENT');
const recording = ref(false);
let mediaRecorder: MediaRecorder | null = null;
let recordedChunks: Blob[] = [];

function handleChatSelected(event: Event): void {
    const chat = (event as CustomEvent<Chat>).detail;

    chatId.value = chat.id;
    chatStatus.value = chat.status;
    error.value = '';

    const title = document.querySelector<HTMLElement>('#chatTitle');
    if (title) {
        title.textContent = chat.client?.name || `Чат #${chat.jivo_chat_id}`;
    }

    const subtitle = document.querySelector<HTMLElement>('#chatSub');
    if (subtitle) {
        let textContent = chatChannelType(chat) || 'Переписка с клиентом';
        // textContent += ' • ' + chat.client?.description;
        textContent += ' • ' + chatAcceptedAt(chat);
        subtitle.textContent = textContent;
    }
}

function handleChatDeselected(): void {
    chatId.value = null;
    chatStatus.value = null;
    text.value = '';
    error.value = '';

    const title = document.querySelector<HTMLElement>('#chatTitle');
    if (title) {
        title.textContent = 'Выберите чат';
    }

    const subtitle = document.querySelector<HTMLElement>('#chatSub');
    if (subtitle) {
        subtitle.textContent = 'Переписка с клиентом появится здесь';
    }
}

function handleChatClosed(event: Event): void {
    const { chatId: closedChatId } = (event as CustomEvent<{ chatId: number }>)
        .detail;

    if (chatId.value === closedChatId) {
        chatStatus.value = 'closed';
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

async function sendMessage(
    type = 'TEXT',
    file: File | null = null,
    coordinates: { latitude: number; longitude: number } | null = null,
): Promise<void> {
    if (
        !chatId.value ||
        isChatClosed.value ||
        sendingChatIds.value.has(chatId.value) ||
        (type === 'TEXT' && !text.value.trim()) ||
        (type !== 'TEXT' && type !== 'LOCATION' && !file)
    ) {
        return;
    }

    const selectedChatId = chatId.value;
    sendingChatIds.value.add(selectedChatId);
    error.value = '';
    const messageText = text.value.trim();
    const formData = new FormData();
    formData.append('type', type);
    if (messageText) {
        formData.append('text', messageText);
    }
    if (file) {
        formData.append('file', file);
    }
    if (coordinates) {
        formData.append('latitude', String(coordinates.latitude));
        formData.append('longitude', String(coordinates.longitude));
    }

    window.dispatchEvent(
        new CustomEvent('chat-message-sending', {
            detail: {
                chatId: selectedChatId,
                text: messageText,
                type,
                fileName: file?.name ?? null,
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
                },
                body: formData,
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

        if (chatId.value === selectedChatId) {
            text.value = '';
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        }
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
        if (chatId.value === selectedChatId) {
            error.value =
                exception instanceof Error
                    ? exception.message
                    : 'Не удалось отправить сообщение.';
        }
    } finally {
        sendingChatIds.value.delete(selectedChatId);
    }
}

function openFilePicker(type: 'PHOTO' | 'VIDEO' | 'DOCUMENT'): void {
    if (!chatId.value || isChatClosed.value) {
        return;
    }

    selectedType.value = type;
    fileAccept.value =
        type === 'PHOTO' ? 'image/*' : type === 'VIDEO' ? 'video/*' : '*/*';
    fileInput.value?.click();
}

async function handleFileSelected(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (file) {
        await sendMessage(selectedType.value, file);
    }
}

async function sendLocation(): Promise<void> {
    if (!navigator.geolocation) {
        error.value = 'Геолокация не поддерживается этим браузером.';
        return;
    }

    navigator.geolocation.getCurrentPosition(
        async (position) => {
            await sendMessage('LOCATION', null, {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
            });
        },
        () => {
            error.value = 'Не удалось получить геолокацию.';
        },
    );
}

async function toggleVoiceRecording(): Promise<void> {
    if (recording.value && mediaRecorder) {
        mediaRecorder.stop();
        return;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            audio: true,
        });
        recordedChunks = [];
        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = (event: BlobEvent) => {
            if (event.data.size > 0) {
                recordedChunks.push(event.data);
            }
        };
        mediaRecorder.onstop = async () => {
            stream.getTracks().forEach((track) => track.stop());
            recording.value = false;
            const blob = new Blob(recordedChunks, {
                type: mediaRecorder?.mimeType || 'audio/webm',
            });
            await sendMessage(
                'VOICE',
                new File([blob], `voice-${Date.now()}.webm`, {
                    type: blob.type,
                }),
            );
            mediaRecorder = null;
        };
        mediaRecorder.start();
        recording.value = true;
        error.value = '';
    } catch {
        error.value = 'Не удалось получить доступ к микрофону.';
    }
}

onMounted(() => {
    window.addEventListener('chat-selected', handleChatSelected);
    window.addEventListener('chat-deselected', handleChatDeselected);
    window.addEventListener('chat-closed', handleChatClosed);
});
onUnmounted(() => {
    window.removeEventListener('chat-selected', handleChatSelected);
    window.removeEventListener('chat-deselected', handleChatDeselected);
    window.removeEventListener('chat-closed', handleChatClosed);
});
</script>

<template>
    <form class="composer-form" @submit.prevent="sendMessage()">
        <input
            ref="fileInput"
            class="visually-hidden"
            type="file"
            :accept="fileAccept"
            :disabled="!chatId || isChatClosed"
            @change="handleFileSelected"
        />
        <div class="composer-tools">
            <button
                class="tool"
                type="button"
                :disabled="!chatId || isChatClosed"
                title="Прикрепить файл"
                aria-label="Прикрепить файл"
                @click="openFilePicker('DOCUMENT')"
            >
                📎
            </button>
            <button
                class="tool"
                type="button"
                :disabled="!chatId || isChatClosed"
                title="Фото"
                aria-label="Фото"
                @click="openFilePicker('PHOTO')"
            >
                🖼
            </button>
            <button
                class="tool"
                type="button"
                :disabled="!chatId || isChatClosed"
                :title="recording ? 'Остановить запись' : 'Голосовое'"
                aria-label="Голосовое"
                :class="{ recording }"
                @click="toggleVoiceRecording"
            >
                {{ recording ? '⏹' : '🎤' }}
            </button>
            <button
                class="tool"
                type="button"
                :disabled="!chatId || isChatClosed"
                title="Видео"
                aria-label="Видео"
                @click="openFilePicker('VIDEO')"
            >
                🎥
            </button>
            <button
                class="tool"
                type="button"
                title="Геопозиция"
                aria-label="Геопозиция"
                v-if="false"
                @click="sendLocation"
            >
                📍
            </button>
            <button
                class="tool"
                type="button"
                title="Стикер"
                v-if="false"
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
                :disabled="!chatId || isChatClosed || isSending"
                placeholder="Напишите сообщение..."
            />
            <button
                type="submit"
                class="btn primary"
                :disabled="!chatId || isChatClosed || !text.trim() || isSending"
            >
                {{ isSending ? 'Отправка...' : 'Отправить' }}
            </button>
        </div>
        <div v-if="error" class="composer-error" role="alert">{{ error }}</div>
    </form>
</template>
