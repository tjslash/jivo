<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    jivo_chat_id: number;
    can_use_chat_actions: boolean;
    client: {
        name: string | null;
        phone?: string | null;
        email?: string | null;
        city?: string | null;
    } | null;
}

const props = defineProps<{
    storeUrlTemplate: string;
    statusUrlTemplate: string;
    crmUrl: string;
}>();

const selectedChat = ref<Chat | null>(null);
const open = ref(false);
const submitting = ref(false);
const statusLoading = ref(false);
const error = ref('');
const success = ref('');
const fieldErrors = ref<Record<string, string[]>>({});
const crmStatus = ref<'none' | 'pending' | 'sent' | 'failed'>('none');
const crmRequestId = ref<number | string | null>(null);

const form = ref({
    phone: '',
    name: '',
    city: '',
    email: '',
    comment: '',
});

const buttonLabel = computed(() => {
    if (statusLoading.value) {
        return 'Проверка...';
    }

    if (crmStatus.value === 'pending') {
        return 'Отправка...';
    }

    if (crmStatus.value === 'sent') {
        return 'Отправлено в CRM';
    }

    if (crmStatus.value === 'failed') {
        return 'Ошибка отправки';
    }

    return 'Создать в CRM';
});

const openAppealUrl = computed(() => {
    if (
        crmStatus.value !== 'sent' ||
        crmRequestId.value === null ||
        !props.crmUrl
    ) {
        return '';
    }

    return `${props.crmUrl.replace(/\/$/, '')}/edm/appeals-item/${crmRequestId.value}`;
});

function title(): string {
    return selectedChat.value
        ? `Обращение в Jivo №${selectedChat.value.jivo_chat_id}`
        : '';
}

function resetForm(): void {
    const client = selectedChat.value?.client;

    form.value = {
        phone: client?.phone ?? '',
        name: client?.name ?? '',
        city: client?.city ?? '',
        email: client?.email ?? '',
        comment: '',
    };
    error.value = '';
    fieldErrors.value = {};
}

async function loadCrmStatus(): Promise<void> {
    if (!selectedChat.value) {
        crmStatus.value = 'none';
        crmRequestId.value = null;
        return;
    }

    statusLoading.value = true;

    try {
        const response = await fetch(
            props.statusUrlTemplate.replace(
                '__CHAT_ID__',
                String(selectedChat.value.id),
            ),
            { headers: { Accept: 'application/json' } },
        );

        if (!response.ok) {
            crmStatus.value = 'none';
            crmRequestId.value = null;
            return;
        }

        const payload = (await response.json()) as {
            status?: 'none' | 'pending' | 'sent' | 'failed';
            request_id?: number | string | null;
        };

        crmStatus.value = payload.status ?? 'none';
        crmRequestId.value = payload.request_id ?? null;
    } catch {
        crmStatus.value = 'none';
        crmRequestId.value = null;
    } finally {
        statusLoading.value = false;
    }
}

function handleChatSelected(event: Event): void {
    selectedChat.value = (event as CustomEvent<Chat>).detail;
    open.value = false;
    success.value = '';
    void loadCrmStatus();
}

function handleChatStateUpdated(event: Event): void {
    const updatedChat = (event as CustomEvent<Chat>).detail;

    if (selectedChat.value?.id === updatedChat.id) {
        selectedChat.value = {
            ...selectedChat.value,
            can_use_chat_actions: updatedChat.can_use_chat_actions,
        };
    }
}

function handleChatAccepted(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    if (selectedChat.value?.id === chatId) {
        selectedChat.value = {
            ...selectedChat.value,
            can_use_chat_actions: true,
        };
    }
}

function handleChatDeselected(): void {
    selectedChat.value = null;
    open.value = false;
    submitting.value = false;
    statusLoading.value = false;
    success.value = '';
    error.value = '';
    crmStatus.value = 'none';
    crmRequestId.value = null;
}

function openModal(): void {
    if (
        !selectedChat.value?.can_use_chat_actions ||
        crmStatus.value === 'sent'
    ) {
        return;
    }

    resetForm();
    open.value = true;
}

function closeModal(): void {
    if (!submitting.value) {
        open.value = false;
    }
}

async function submit(): Promise<void> {
    if (
        !selectedChat.value?.can_use_chat_actions ||
        submitting.value ||
        crmStatus.value === 'sent'
    ) {
        return;
    }

    submitting.value = true;
    error.value = '';
    fieldErrors.value = {};

    try {
        const response = await fetch(
            props.storeUrlTemplate.replace(
                '__CHAT_ID__',
                String(selectedChat.value.id),
            ),
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(form.value),
            },
        );

        if (!response.ok) {
            const payload = (await response.json().catch(() => null)) as {
                message?: string;
                errors?: Record<string, string[]>;
                status?: 'none' | 'pending' | 'sent' | 'failed';
                request_id?: number | string | null;
            } | null;

            if (
                payload?.status === 'sent' ||
                payload?.request_id !== undefined
            ) {
                crmStatus.value = payload.status ?? 'sent';
                crmRequestId.value = payload.request_id ?? null;
            }

            fieldErrors.value = payload?.errors ?? {};
            throw new Error(
                payload?.message ||
                    'Не удалось создать обращение. Повторите попытку.',
            );
        }

        const payload = (await response.json()) as {
            status?: 'none' | 'pending' | 'sent' | 'failed';
            request_id?: number | string | null;
        };

        crmStatus.value = payload.status ?? 'pending';
        crmRequestId.value = payload.request_id ?? null;
        open.value = false;
        success.value = 'Обращение создано и отправляется в CRM';
        void loadCrmStatus();
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось создать обращение. Повторите попытку.';
    } finally {
        submitting.value = false;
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
    <div class="chat-crm-control">
        <div class="chat-crm-actions">
            <button
                class="btn small"
                type="button"
                :disabled="
                    !selectedChat ||
                    !selectedChat.can_use_chat_actions ||
                    crmStatus === 'sent' ||
                    crmStatus === 'pending' ||
                    statusLoading
                "
                @click="openModal"
            >
                {{ buttonLabel }}
            </button>

            <a
                v-if="crmStatus === 'sent' && openAppealUrl"
                class="btn small"
                :href="openAppealUrl"
                target="_blank"
                rel="noopener noreferrer"
            >
                Открыть обращение
            </a>
        </div>

        <div v-if="success" class="chat-crm-success" role="status">
            {{ success }}
        </div>

        <Teleport to="body">
            <div
                class="modal-bg"
                :class="{ active: open }"
                @click.self="closeModal"
            >
                <form class="modal" @submit.prevent="submit">
                    <div class="head">Создание обращения в CRM</div>
                    <div class="body">
                        <div class="form-row">
                            <label for="crm-phone">Номер телефона</label>
                            <input
                                id="crm-phone"
                                v-model="form.phone"
                                type="tel"
                                required
                                maxlength="32"
                            />
                            <span
                                v-if="fieldErrors.phone"
                                class="chat-crm-field-error"
                                role="alert"
                            >
                                {{ fieldErrors.phone[0] }}
                            </span>
                        </div>
                        <div class="form-row">
                            <label for="crm-name">Имя</label>
                            <input
                                id="crm-name"
                                v-model="form.name"
                                type="text"
                                required
                                maxlength="255"
                            />
                            <span
                                v-if="fieldErrors.name"
                                class="chat-crm-field-error"
                                role="alert"
                            >
                                {{ fieldErrors.name[0] }}
                            </span>
                        </div>
                        <div class="form-row">
                            <label for="crm-title">Заголовок</label>
                            <input
                                id="crm-title"
                                :value="title()"
                                type="text"
                                readonly
                            />
                        </div>
                        <div class="form-row">
                            <label for="crm-city">Город</label>
                            <input
                                id="crm-city"
                                v-model="form.city"
                                type="text"
                                maxlength="255"
                            />
                            <span
                                v-if="fieldErrors.city"
                                class="chat-crm-field-error"
                                role="alert"
                            >
                                {{ fieldErrors.city[0] }}
                            </span>
                        </div>
                        <div class="form-row">
                            <label for="crm-email">E-mail</label>
                            <input
                                id="crm-email"
                                v-model="form.email"
                                type="email"
                                maxlength="255"
                            />
                            <span
                                v-if="fieldErrors.email"
                                class="chat-crm-field-error"
                                role="alert"
                            >
                                {{ fieldErrors.email[0] }}
                            </span>
                        </div>
                        <div class="form-row">
                            <label for="crm-comment">Комментарий</label>
                            <textarea
                                id="crm-comment"
                                v-model="form.comment"
                                maxlength="5000"
                            ></textarea>
                            <span
                                v-if="fieldErrors.comment"
                                class="chat-crm-field-error"
                                role="alert"
                            >
                                {{ fieldErrors.comment[0] }}
                            </span>
                        </div>
                        <div v-if="error" class="chat-close-error" role="alert">
                            {{ error }}
                        </div>
                    </div>
                    <div class="foot">
                        <button
                            class="btn"
                            type="button"
                            :disabled="submitting"
                            @click="closeModal"
                        >
                            Отмена
                        </button>
                        <button
                            class="btn primary"
                            type="submit"
                            :disabled="submitting || crmStatus === 'sent'"
                        >
                            {{
                                submitting
                                    ? 'Отправка...'
                                    : 'Создать обращение в CRM'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </Teleport>
    </div>
</template>
