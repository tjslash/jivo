<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';

interface DashboardChat {
    id: number;
    client_name: string;
    channel_type: string | null;
    status: 'active' | 'accepted';
    status_title: string;
    last_message_at: string | null;
}

interface DashboardManager {
    id: number;
    name: string;
    status: string;
    departments: string[];
    can_change_status: boolean;
}

interface DashboardData {
    summary: {
        new_chats: {
            today: number;
            week: number;
            month: number;
        };
        active_chats: number;
        closed_today: number;
        average_rating: number | null;
    };
    active_chats: DashboardChat[];
    availability_scope: 'own' | 'department' | 'all' | 'none';
    managers: DashboardManager[];
}

interface StatusOption {
    value: string;
    label: string;
}

const props = defineProps<{
    apiUrl: string;
    statusUrlTemplate: string;
    chatUrl: string;
    csrfToken: string;
}>();

const dashboard = ref<DashboardData | null>(null);
const loading = ref(true);
const savingManagerId = ref<number | null>(null);
const errorMessage = ref('');

const statusOptions: StatusOption[] = [
    { value: 'available', label: 'Доступен' },
    { value: 'pause', label: 'Пауза' },
    { value: 'vacation', label: 'Отпуск' },
    { value: 'sick', label: 'Больничный' },
];

const availabilityTitle = computed(() => {
    switch (dashboard.value?.availability_scope) {
        case 'department':
        case 'all':
            return 'Статусы доступности менеджеров';
        default:
            return 'Статус доступности';
    }
});

function statusLabel(status: string): string {
    return (
        statusOptions.find((option) => option.value === status)?.label ?? status
    );
}

function channelLabel(channel: string | null): string {
    switch (channel) {
        case 'avito':
            return 'Авито';
        case 'drom':
            return 'Дром.ру';
        case 'widget':
            return 'Сайт';
        default:
            return channel ?? '—';
    }
}

function formatLastMessage(timestamp: string | null): string {
    if (!timestamp) {
        return 'Нет сообщений';
    }

    const messageDate = new Date(timestamp);
    const elapsedMinutes = Math.floor(
        (Date.now() - messageDate.getTime()) / 60_000,
    );

    if (Number.isNaN(elapsedMinutes)) {
        return '—';
    }

    if (elapsedMinutes < 1) {
        return 'Только что';
    }

    if (elapsedMinutes < 60) {
        return `${elapsedMinutes} мин назад`;
    }

    if (elapsedMinutes < 1_440) {
        return `${Math.floor(elapsedMinutes / 60)} ч назад`;
    }

    return new Intl.DateTimeFormat('ru-RU', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(messageDate);
}

function chatHref(chat: DashboardChat): string {
    const url = new URL(props.chatUrl, window.location.origin);
    url.searchParams.set('chat_id', String(chat.id));

    return url.toString();
}

async function loadDashboard(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch(props.apiUrl, {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error(
                `Не удалось загрузить данные дашборда: ${response.status}`,
            );
        }

        dashboard.value = (await response.json()) as DashboardData;
    } catch (exception) {
        errorMessage.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось загрузить данные дашборда.';
    } finally {
        loading.value = false;
    }
}

async function updateStatus(
    manager: DashboardManager,
    status: string,
): Promise<void> {
    if (
        manager.status === status ||
        !manager.can_change_status ||
        savingManagerId.value !== null
    ) {
        return;
    }

    const previousStatus = manager.status;
    manager.status = status;
    savingManagerId.value = manager.id;
    errorMessage.value = '';

    try {
        const response = await fetch(
            props.statusUrlTemplate.replace('__USER_ID__', String(manager.id)),
            {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': props.csrfToken,
                },
                body: JSON.stringify({ status }),
            },
        );

        if (!response.ok) {
            throw new Error(`Не удалось изменить статус: ${response.status}`);
        }

        const result = (await response.json()) as {
            manager: { id: number; status: string };
        };
        manager.status = result.manager.status;
    } catch (exception) {
        manager.status = previousStatus;
        errorMessage.value =
            exception instanceof Error
                ? exception.message
                : 'Не удалось изменить статус доступности.';
    } finally {
        savingManagerId.value = null;
    }
}

onMounted(() => {
    void loadDashboard();
});
</script>

<template>
    <section class="page active dashboard-page">
        <h1>Дашборд</h1>
        <div class="sub">Сводка по доступным вам диалогам</div>

        <div v-if="errorMessage" class="dashboard-error" role="alert">
            {{ errorMessage }}
            <button
                v-if="!dashboard"
                class="btn small"
                type="button"
                @click="loadDashboard"
            >
                Повторить
            </button>
        </div>

        <div v-if="loading && !dashboard" class="dashboard-loading">
            Загрузка данных дашборда...
        </div>

        <template v-else-if="dashboard">
            <div class="cards">
                <div class="card dashboard-new-chats">
                    <div class="label">Новые обращения</div>
                    <div class="dashboard-new-chat-counts">
                        <div>
                            <span>Сегодня</span>
                            <strong>{{
                                dashboard.summary.new_chats.today
                            }}</strong>
                        </div>
                        <div>
                            <span>За неделю</span>
                            <strong>{{
                                dashboard.summary.new_chats.week
                            }}</strong>
                        </div>
                        <div>
                            <span>За месяц</span>
                            <strong>{{
                                dashboard.summary.new_chats.month
                            }}</strong>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="label">Активные диалоги</div>
                    <div class="value green">
                        {{ dashboard.summary.active_chats }}
                    </div>
                </div>
                <div class="card">
                    <div class="label">Закрыто сегодня</div>
                    <div class="value">
                        {{ dashboard.summary.closed_today }}
                    </div>
                </div>
                <div class="card">
                    <div class="label">Средняя оценка</div>
                    <div class="value warn">
                        {{ dashboard.summary.average_rating ?? '—' }}
                    </div>
                </div>
            </div>

            <div class="panel dashboard-panel">
                <div class="head">
                    <span>Активные чаты</span>
                    <a class="btn small" :href="chatUrl">Все чаты →</a>
                </div>
                <div class="dashboard-table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Имя клиента</th>
                                <th>Канал</th>
                                <th>Статус</th>
                                <th>Время последнего сообщения</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody v-if="dashboard.active_chats.length > 0">
                            <tr
                                v-for="chat in dashboard.active_chats"
                                :key="chat.id"
                            >
                                <td>{{ chat.client_name }}</td>
                                <td>{{ channelLabel(chat.channel_type) }}</td>
                                <td>
                                    <span
                                        class="status-dot"
                                        :class="
                                            chat.status === 'active'
                                                ? 's-new'
                                                : 's-active'
                                        "
                                    ></span>
                                    {{ chat.status_title }}
                                </td>
                                <td>
                                    <time
                                        v-if="chat.last_message_at"
                                        :datetime="chat.last_message_at"
                                        :title="
                                            new Date(
                                                chat.last_message_at,
                                            ).toLocaleString('ru-RU')
                                        "
                                    >
                                        {{
                                            formatLastMessage(
                                                chat.last_message_at,
                                            )
                                        }}
                                    </time>
                                    <span v-else>Нет сообщений</span>
                                </td>
                                <td>
                                    <a
                                        class="btn small primary"
                                        :href="chatHref(chat)"
                                    >
                                        Открыть
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                        <tbody v-else>
                            <tr>
                                <td colspan="5" class="dashboard-empty">
                                    Сейчас активных чатов нет.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel dashboard-panel">
                <div class="head">{{ availabilityTitle }}</div>
                <div class="body">
                    <div
                        v-if="dashboard.managers.length === 0"
                        class="dashboard-empty"
                    >
                        Нет менеджеров для отображения.
                    </div>
                    <div
                        v-for="manager in dashboard.managers"
                        :key="manager.id"
                        class="dashboard-manager"
                    >
                        <div class="dashboard-manager-info">
                            <strong>{{ manager.name }}</strong>
                            <span
                                v-if="manager.departments.length > 0"
                                class="muted"
                            >
                                {{ manager.departments.join(', ') }}
                            </span>
                        </div>
                        <div
                            v-if="manager.can_change_status"
                            class="status-toggle dashboard-status-toggle"
                            :aria-label="`Статус доступности: ${manager.name}`"
                        >
                            <button
                                v-for="option in statusOptions"
                                :key="option.value"
                                class="opt"
                                :class="{
                                    active: manager.status === option.value,
                                }"
                                type="button"
                                :disabled="savingManagerId !== null"
                                :aria-pressed="manager.status === option.value"
                                @click="updateStatus(manager, option.value)"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                        <span v-else class="chip">
                            {{ statusLabel(manager.status) }}
                        </span>
                    </div>
                    <p class="muted dashboard-status-note">
                        В статусах «Пауза», «Отпуск» и «Больничный» новые
                        обращения не назначаются.
                    </p>
                </div>
            </div>
        </template>
    </section>
</template>
