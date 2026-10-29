<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import {
    transfer as transferChatRoute,
    transferOptions as transferOptionsRoute,
} from '@/routes/api/v1/chats';

interface Chat {
    id: number;
    jivo_chat_id: number;
    can_transfer: boolean;
    channel_type: string | null;
    client: {
        name: string | null;
    } | null;
}

interface TransferOption {
    value: string;
    label: string;
}

interface Manager {
    id: number;
    name: string;
    active_chats_count: number;
}

interface TransferOptionsResponse {
    reasons: TransferOption[];
    managers: Manager[];
}

interface ApiError {
    message?: string;
    errors?: Record<string, string[]>;
}

const selectedChat = ref<Chat | null>(null);
const dialogOpen = ref(false);
const loadingOptions = ref(false);
const transferring = ref(false);
const error = ref('');
const reasons = ref<TransferOption[]>([]);
const managers = ref<Manager[]>([]);
const managerId = ref<number | null>(null);
const reason = ref('');
const comment = ref('');

function handleChatSelected(event: Event): void {
    selectedChat.value = (event as CustomEvent<Chat>).detail;
    dialogOpen.value = false;
    error.value = '';
}

function handleChatDeselected(): void {
    selectedChat.value = null;
    dialogOpen.value = false;
    error.value = '';
}

async function openDialog(): Promise<void> {
    if (!selectedChat.value?.can_transfer || loadingOptions.value) {
        return;
    }

    dialogOpen.value = true;
    loadingOptions.value = true;
    error.value = '';
    reasons.value = [];
    managers.value = [];
    managerId.value = null;
    reason.value = '';
    comment.value = '';
    const chatId = selectedChat.value.id;

    try {
        const response = await fetch(
            transferOptionsRoute.url({ chat: chatId }),
            {
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        if (!response.ok) {
            const payload = (await response
                .json()
                .catch(() => null)) as ApiError | null;

            throw new Error(
                payload?.message ||
                    'Не удалось загрузить список менеджеров. Повторите попытку.',
            );
        }

        const payload = (await response.json()) as TransferOptionsResponse;
        if (selectedChat.value?.id !== chatId) {
            dialogOpen.value = false;
            return;
        }

        reasons.value = payload.reasons;
        managers.value = payload.managers;
        reason.value = reasons.value[0]?.value ?? '';
        managerId.value = managers.value[0]?.id ?? null;
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось загрузить список менеджеров. Повторите попытку.';
    } finally {
        loadingOptions.value = false;
    }
}

function closeDialog(): void {
    if (!transferring.value) {
        dialogOpen.value = false;
    }
}

async function transferChat(): Promise<void> {
    if (
        !selectedChat.value ||
        !selectedChat.value.can_transfer ||
        !managerId.value ||
        !reason.value ||
        transferring.value
    ) {
        return;
    }

    const chatId = selectedChat.value.id;
    transferring.value = true;
    error.value = '';

    try {
        const response = await fetch(transferChatRoute.url({ chat: chatId }), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                manager_id: managerId.value,
                reason: reason.value,
                comment: comment.value.trim() || null,
            }),
        });

        if (!response.ok) {
            const payload = (await response
                .json()
                .catch(() => null)) as ApiError | null;

            throw new Error(
                payload?.errors
                    ? Object.values(payload.errors).flat()[0]
                    : payload?.message ||
                          'Не удалось передать чат. Повторите попытку.',
            );
        }

        dialogOpen.value = false;
        window.dispatchEvent(
            new CustomEvent('chat-transferred', {
                detail: { chatId },
            }),
        );
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось передать чат. Повторите попытку.';
    } finally {
        transferring.value = false;
    }
}

function formatChatChannel(channelType: string | null): string {
    switch (channelType) {
        case 'avito':
            return 'Авито';
        case 'drom':
            return 'Дром.ру';
        case 'widget':
            return 'Сайт';
        default:
            return channelType || 'Jivo';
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
    <div class="chat-transfer-control">
        <button
            class="btn small"
            type="button"
            :disabled="!selectedChat?.can_transfer"
            @click="openDialog"
        >
            Передать
        </button>

        <Teleport to="body">
            <div
                v-if="dialogOpen"
                class="modal-bg active"
                @click.self="closeDialog"
            >
                <section
                    class="modal"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="chat-transfer-title"
                >
                    <header id="chat-transfer-title" class="head">
                        Передать диалог
                    </header>

                    <div class="body">
                        <p class="muted chat-transfer-client">
                            Клиент:
                            <strong>
                                {{
                                    selectedChat?.client?.name ||
                                    `Чат #${selectedChat?.jivo_chat_id ?? ''}`
                                }}
                            </strong>
                            ({{
                                formatChatChannel(
                                    selectedChat?.channel_type ?? null,
                                )
                            }})
                        </p>

                        <p v-if="loadingOptions" class="muted">
                            Загрузка списка менеджеров…
                        </p>

                        <template v-else>
                            <div class="form-row">
                                <label for="chat-transfer-reason">
                                    Причина передачи
                                </label>
                                <select
                                    id="chat-transfer-reason"
                                    v-model="reason"
                                    :disabled="
                                        transferring || reasons.length === 0
                                    "
                                >
                                    <option
                                        v-for="option in reasons"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="form-row">
                                <span class="chat-transfer-label">
                                    Рекомендованный системой менеджер
                                </span>
                                <div
                                    v-if="managers.length > 0"
                                    class="status-toggle"
                                    role="group"
                                    aria-label="Менеджеры отдела"
                                >
                                    <button
                                        v-for="manager in managers"
                                        :key="manager.id"
                                        class="opt"
                                        :class="{
                                            active: managerId === manager.id,
                                        }"
                                        type="button"
                                        :aria-pressed="managerId === manager.id"
                                        :disabled="transferring"
                                        @click="managerId = manager.id"
                                    >
                                        {{ manager.name }}
                                        (загрузка
                                        {{ manager.active_chats_count }})
                                    </button>
                                </div>
                                <p v-else class="muted">
                                    В отделе нет доступных менеджеров.
                                </p>
                            </div>

                            <div class="form-row">
                                <label for="chat-transfer-comment">
                                    Комментарий
                                </label>
                                <textarea
                                    id="chat-transfer-comment"
                                    v-model="comment"
                                    maxlength="1000"
                                    placeholder="Кратко опишите причину передачи"
                                    :disabled="transferring"
                                ></textarea>
                            </div>
                        </template>

                        <p
                            v-if="error"
                            class="chat-transfer-error"
                            role="alert"
                        >
                            {{ error }}
                        </p>
                    </div>

                    <footer class="foot">
                        <button
                            class="btn"
                            type="button"
                            :disabled="transferring"
                            @click="closeDialog"
                        >
                            Отмена
                        </button>
                        <button
                            class="btn primary"
                            type="button"
                            :disabled="
                                loadingOptions ||
                                transferring ||
                                managers.length === 0 ||
                                !managerId ||
                                !reason
                            "
                            @click="transferChat"
                        >
                            {{ transferring ? 'Передача…' : 'Передать' }}
                        </button>
                    </footer>
                </section>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.chat-transfer-client {
    margin-top: 0;
}

.chat-transfer-label {
    color: #64748b;
    font-size: 12.5px;
}

.chat-transfer-error {
    margin: 0;
    color: #dc2626;
    font-size: 12px;
}
</style>
