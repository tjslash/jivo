<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue';
import {
    data as notificationTemplatesDataRoute,
    destroy as destroyNotificationTemplateRoute,
    store as storeNotificationTemplateRoute,
    update as updateNotificationTemplateRoute,
} from '@/routes/settings/notification-templates';
import { errorText, requestAccess } from '@/components/access/access-control';

interface NotificationTemplate {
    id: number;
    channel: string;
    subject: string;
    body: string;
}

interface NotificationTemplateDraft {
    id: number | null;
    channel: string;
    subject: string;
    body: string;
}

interface SubjectOption {
    value: string;
    label: string;
}

const props = defineProps<{ csrfToken: string }>();

const channels = [
    { value: 'telegram', label: 'Telegram' },
    { value: 'sms', label: 'SMS' },
    { value: 'max', label: 'MAX' },
    { value: 'email', label: 'Email' },
    { value: 'push', label: 'Push в сервисе' },
];

const placeholders = [
    { value: '{client_name}', label: 'Имя клиента' },
    { value: '{channel}', label: 'Канал обращения клиента' },
    { value: '{minutes}', label: 'Минуты после появления обращения' },
    { value: '{user_name}', label: 'Имя менеджера' },
];

const templates = ref<NotificationTemplate[]>([]);
const subjectOptions = ref<SubjectOption[]>([]);
const draft = ref<NotificationTemplateDraft>(newDraft());
const bodyInput = ref<HTMLTextAreaElement | null>(null);
const loading = ref(true);
const processing = ref(false);
const editorOpen = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

function newDraft(): NotificationTemplateDraft {
    return {
        id: null,
        channel: 'telegram',
        subject: subjectOptions.value[0]?.value ?? '',
        body: '',
    };
}

function channelLabel(channel: string): string {
    return channels.find((item) => item.value === channel)?.label ?? channel;
}

async function loadTemplates(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{
            templates: NotificationTemplate[];
            subjects: SubjectOption[];
        }>(props.csrfToken, notificationTemplatesDataRoute.url());

        templates.value = result.templates;
        subjectOptions.value = result.subjects;
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось загрузить шаблоны оповещений.',
        );
    } finally {
        loading.value = false;
    }
}

function createTemplate(): void {
    draft.value = newDraft();
    editorOpen.value = true;
    errorMessage.value = '';
    successMessage.value = '';
}

function editTemplate(template: NotificationTemplate): void {
    draft.value = { ...template };
    editorOpen.value = true;
    errorMessage.value = '';
    successMessage.value = '';
}

async function insertPlaceholder(value: string): Promise<void> {
    const input = bodyInput.value;

    if (!input) {
        draft.value.body += value;
        return;
    }

    const start = input.selectionStart;
    const end = input.selectionEnd;

    draft.value.body =
        draft.value.body.slice(0, start) + value + draft.value.body.slice(end);

    await nextTick();
    input.focus();
    input.setSelectionRange(start + value.length, start + value.length);
}

async function saveTemplate(): Promise<void> {
    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    const payload = {
        channel: draft.value.channel,
        subject: draft.value.subject,
        body: draft.value.body,
    };

    try {
        if (draft.value.id === null) {
            await requestAccess(
                props.csrfToken,
                storeNotificationTemplateRoute.url(),
                'POST',
                payload,
            );
            successMessage.value = 'Шаблон создан.';
        } else {
            await requestAccess(
                props.csrfToken,
                updateNotificationTemplateRoute.url({
                    notificationTemplate: draft.value.id,
                }),
                'PATCH',
                payload,
            );
            successMessage.value = 'Шаблон сохранён.';
        }

        editorOpen.value = false;
        await loadTemplates();
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось сохранить шаблон оповещения.',
        );
    } finally {
        processing.value = false;
    }
}

async function deleteTemplate(template: NotificationTemplate): Promise<void> {
    if (!window.confirm(`Удалить шаблон «${template.subject}»?`)) {
        return;
    }

    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await requestAccess(
            props.csrfToken,
            destroyNotificationTemplateRoute.url({
                notificationTemplate: template.id,
            }),
            'DELETE',
        );
        successMessage.value = 'Шаблон удалён.';
        await loadTemplates();
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось удалить шаблон оповещения.',
        );
    } finally {
        processing.value = false;
    }
}

onMounted(() => {
    void loadTemplates();
});
</script>

<template>
    <div class="notification-templates">
        <p
            v-if="errorMessage"
            class="access-message access-message-error notification-templates-message"
            role="alert"
        >
            {{ errorMessage }}
        </p>
        <p
            v-if="successMessage"
            class="access-message access-message-success notification-templates-message"
            role="status"
        >
            {{ successMessage }}
        </p>

        <div class="panel">
            <div class="head notification-templates-heading">
                <span>Шаблоны оповещений</span>
                <button
                    class="btn small primary"
                    type="button"
                    :disabled="
                        loading || processing || subjectOptions.length === 0
                    "
                    @click="createTemplate"
                >
                    Добавить шаблон
                </button>
            </div>
            <div class="body notification-templates-list">
                <p v-if="loading" class="muted">Загрузка шаблонов…</p>
                <p v-else-if="templates.length === 0" class="muted">
                    Шаблоны ещё не созданы.
                </p>

                <article
                    v-for="template in templates"
                    :key="template.id"
                    class="notification-template"
                >
                    <div class="notification-template-header">
                        <div>
                            <strong>{{ template.subject }}</strong>
                            <div class="notification-template-meta">
                                <span class="notification-template-channel">
                                    {{ channelLabel(template.channel) }}
                                </span>
                            </div>
                        </div>
                        <div class="notification-template-actions">
                            <button
                                class="btn small"
                                type="button"
                                :disabled="processing"
                                @click="editTemplate(template)"
                            >
                                Изменить
                            </button>
                            <button
                                class="btn small danger"
                                type="button"
                                :disabled="processing"
                                @click="deleteTemplate(template)"
                            >
                                Удалить
                            </button>
                        </div>
                    </div>
                    <p class="notification-template-body">
                        {{ template.body }}
                    </p>
                </article>
            </div>
        </div>

        <div v-if="editorOpen" class="panel">
            <div class="head">
                {{ draft.id === null ? 'Новый шаблон' : 'Изменение шаблона' }}
            </div>
            <div class="body">
                <form
                    class="notification-template-form"
                    @submit.prevent="saveTemplate"
                >
                    <div class="notification-template-field">
                        <label for="notification-template-channel">
                            Канал оповещения
                        </label>
                        <select
                            id="notification-template-channel"
                            v-model="draft.channel"
                            required
                        >
                            <option
                                v-for="channel in channels"
                                :key="channel.value"
                                :value="channel.value"
                            >
                                {{ channel.label }}
                            </option>
                        </select>
                    </div>

                    <div class="notification-template-field">
                        <label for="notification-template-subject">
                            Тема оповещения
                        </label>
                        <select
                            id="notification-template-subject"
                            v-model="draft.subject"
                            required
                        >
                            <option
                                v-for="subject in subjectOptions"
                                :key="subject.value"
                                :value="subject.value"
                            >
                                {{ subject.label }}
                            </option>
                        </select>
                    </div>

                    <div class="notification-template-field">
                        <label for="notification-template-body">
                            Текст шаблона
                        </label>
                        <textarea
                            id="notification-template-body"
                            ref="bodyInput"
                            v-model="draft.body"
                            required
                            rows="5"
                            placeholder="Введите текст оповещения"
                        />
                        <div
                            class="notification-template-placeholders"
                            role="group"
                            aria-label="Плейсхолдеры шаблона"
                        >
                            <button
                                v-for="placeholder in placeholders"
                                :key="placeholder.value"
                                class="btn small notification-template-placeholder"
                                type="button"
                                :disabled="processing"
                                @mousedown.prevent
                                @click="insertPlaceholder(placeholder.value)"
                            >
                                <code>{{ placeholder.value }}</code>
                                <span>{{ placeholder.label }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="notification-template-form-actions">
                        <button
                            class="btn"
                            type="button"
                            :disabled="processing"
                            @click="editorOpen = false"
                        >
                            Отмена
                        </button>
                        <button
                            class="btn primary"
                            type="submit"
                            :disabled="processing"
                        >
                            {{ processing ? 'Сохранение…' : 'Сохранить' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
