<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    jivo_chat_id: number;
    status: 'active' | 'accepted' | 'offline' | 'closed' | 'finished';
    status_title: string;
    can_use_chat_actions: boolean;
    last_message_at: string | null;
    assigned_user_id: number | null;
    can_accept: boolean;
    can_transfer: boolean;
    rating_pending?: boolean;
    rating: {
        value: 'bad' | 'badnormal' | 'normal' | 'goodnormal' | 'good';
        comment: string | null;
    } | null;
    url: string | null;
    channel_type: string | null;
    assigned_user: {
        name: string;
    } | null;
    client: {
        name: string | null;
        description: string | null;
        has_contacts: boolean;
    } | null;
}

interface ChatListResponse {
    data: Chat[];
    meta: {
        current_page: number;
        has_more: boolean;
        per_page: number;
    };
}

interface ChatFilters {
    status: string;
    channel: string;
    period: string;
    search: string;
}

const props = defineProps<{
    apiUrl: string;
    chatSummaryUrlTemplate: string;
    initialChatId: string;
}>();

const chats = ref<Chat[]>([]);
const filters = ref<ChatFilters>({
    status: '',
    channel: '',
    period: 'all',
    search: '',
});
const selectedChatId = ref<number | null>(null);
const loading = ref(true);
const loadingMore = ref(false);
const hasMore = ref(false);
const error = ref(false);
const refreshError = ref(false);
const currentPage = ref(1);
let chatListRequest = 0;
let echoClient: typeof import('../echo').default | null = null;
let componentIsMounted = false;
const chatListChannel = 'jivo-chats';

const onlineChats = computed(() =>
    chats.value.filter(
        (chat) =>
            chat.status === 'accepted' ||
            chat.status === 'active' ||
            chat.status === 'offline',
    ),
);

const offlineChats = computed(() =>
    chats.value.filter(
        (chat) => chat.status === 'closed' || chat.status === 'finished',
    ),
);

function chatName(chat: Chat): string {
    return chat.client?.name || `Чат #${chat.jivo_chat_id}`;
}

function chatDescription(chat: Chat): string {
    return (
        chat.channel_type || chat.client?.description || chat.url || 'Чат Jivo'
    );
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

function chatStatusClass(chat: Chat): string {
    switch (chat.status) {
        case 'active':
            return 's-new';
        case 'accepted':
            return 's-active';
        case 'offline':
            return 's-transferred';
        case 'closed':
        case 'finished':
            return 's-closed';
    }
}

function formatLastMessageAt(timestamp: string): string {
    const messageDate = new Date(timestamp);
    const elapsedMinutes = Math.floor(
        (Date.now() - messageDate.getTime()) / 60_000,
    );

    if (elapsedMinutes < 1) {
        return 'Только что';
    }

    if (elapsedMinutes < 60) {
        return `${elapsedMinutes} мин назад`;
    }

    const elapsedHours = Math.floor(elapsedMinutes / 60);
    if (elapsedHours < 24) {
        return `${elapsedHours} ч назад`;
    }

    const elapsedDays = Math.floor(elapsedHours / 24);
    if (elapsedDays < 2) {
        return '1 д назад';
    }

    return new Intl.DateTimeFormat('ru-RU').format(messageDate);
}

function formatLastMessageTitle(timestamp: string): string {
    return new Date(timestamp).toLocaleString('ru-RU');
}

function chatInitials(chat: Chat): string {
    const name = chatName(chat);
    const words = name.trim().split(/\s+/);

    return words.length > 1
        ? `${words[0][0]}${words[1][0]}`.toLocaleUpperCase()
        : name.slice(0, 2).toLocaleUpperCase();
}

function selectChat(chat: Chat): void {
    selectedChatId.value = chat.id;
    window.dispatchEvent(new CustomEvent('chat-selected', { detail: chat }));
}

function deduplicateChats(chatList: Chat[]): Chat[] {
    const uniqueChats = new Map<number, Chat>();

    for (const chat of chatList) {
        uniqueChats.set(chat.id, chat);
    }

    return [...uniqueChats.values()];
}

function handleChatClosed(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    chats.value = chats.value.map((chat) =>
        chat.id === chatId
            ? {
                  ...chat,
                  status: 'closed',
                  status_title: 'Закрыт',
                  rating_pending: false,
              }
            : chat,
    );
}

function handleChatAccepted(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    chats.value = chats.value.map((chat) =>
        chat.id === chatId
            ? {
                  ...chat,
                  status: 'accepted',
                  status_title: 'В работе',
                  can_accept: false,
              }
            : chat,
    );
}

function handleChatTransferred(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    chats.value = chats.value.filter((chat) => chat.id !== chatId);

    if (selectedChatId.value === chatId) {
        selectedChatId.value = null;
        window.dispatchEvent(new CustomEvent('chat-deselected'));
    }

    void loadChats(true, Math.max(currentPage.value, 1));
}

function handleChatDeselected(): void {
    selectedChatId.value = null;
}

async function loadChats(reset = true, pagesToLoad = 1): Promise<void> {
    const requestId = ++chatListRequest;
    const pages = reset
        ? Array.from({ length: pagesToLoad }, (_, index) => index + 1)
        : [currentPage.value + 1];

    if (reset) {
        loadingMore.value = false;
        loading.value = true;
    } else {
        loadingMore.value = true;
    }

    error.value = false;
    refreshError.value = false;

    try {
        const payloads = await Promise.all(
            pages.map(async (page) => {
                const url = new URL(props.apiUrl, window.location.origin);
                url.searchParams.set('page', String(page));

                if (filters.value.status) {
                    url.searchParams.set('status', filters.value.status);
                }

                if (filters.value.channel) {
                    url.searchParams.set('channel', filters.value.channel);
                }

                if (filters.value.period) {
                    url.searchParams.set('period', filters.value.period);
                }

                if (filters.value.search) {
                    url.searchParams.set('search', filters.value.search);
                }

                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(
                        `Не удалось загрузить чаты: ${response.status}`,
                    );
                }

                return (await response.json()) as ChatListResponse;
            }),
        );

        if (requestId === chatListRequest) {
            const loadedChats = payloads.flatMap((payload) => payload.data);
            chats.value = deduplicateChats(
                reset ? loadedChats : [...chats.value, ...loadedChats],
            );
            currentPage.value =
                payloads.at(-1)?.meta.current_page ?? currentPage.value;
            hasMore.value = payloads.at(-1)?.meta.has_more ?? false;

            const selectedChat = chats.value.find(
                (chat) => chat.id === selectedChatId.value,
            );

            if (selectedChat) {
                window.dispatchEvent(
                    new CustomEvent('chat-rating-updated', {
                        detail: {
                            chatId: selectedChat.id,
                            rating: selectedChat.rating,
                        },
                    }),
                );
                window.dispatchEvent(
                    new CustomEvent('chat-state-updated', {
                        detail: selectedChat,
                    }),
                );
            }
        }
    } catch {
        if (requestId === chatListRequest) {
            if (chats.value.length === 0) {
                error.value = true;
            } else {
                refreshError.value = true;
            }
        }
    } finally {
        if (requestId === chatListRequest) {
            loading.value = false;
            loadingMore.value = false;
        }
    }
}

async function loadInitialChat(): Promise<void> {
    if (window.matchMedia('(max-width: 900px)').matches) {
        return;
    }

    const chatId = Number(props.initialChatId);

    if (
        !Number.isSafeInteger(chatId) ||
        chatId < 1 ||
        !props.chatSummaryUrlTemplate
    ) {
        return;
    }

    const listedChat = chats.value.find((chat) => chat.id === chatId);

    if (listedChat) {
        selectChat(listedChat);

        return;
    }

    try {
        const url = props.chatSummaryUrlTemplate.replace(
            '__CHAT_ID__',
            String(chatId),
        );
        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error(
                `Не удалось открыть выбранный чат: ${response.status}`,
            );
        }

        const payload = (await response.json()) as { data: Chat };
        chats.value = deduplicateChats([payload.data, ...chats.value]);
        const selectedChat =
            chats.value.find((chat) => chat.id === payload.data.id) ??
            payload.data;
        selectChat(selectedChat);
    } catch {
        refreshError.value = true;
    }
}

function handleChatFiltersChanged(event: Event): void {
    filters.value = (event as CustomEvent<ChatFilters>).detail;
    void loadChats();
}

onMounted(() => {
    componentIsMounted = true;
    window.addEventListener('chat-filters-changed', handleChatFiltersChanged);
    void import('../echo').then(({ default: echo }) => {
        if (!componentIsMounted) {
            return;
        }

        echoClient = echo;
        echoClient.channel(chatListChannel).listen('.chat.updated', () => {
            void loadChats(true, Math.max(currentPage.value, 1));
        });
    });
    window.addEventListener('chat-closed', handleChatClosed);
    window.addEventListener('chat-accepted', handleChatAccepted);
    window.addEventListener('chat-transferred', handleChatTransferred);
    window.addEventListener('chat-deselected', handleChatDeselected);
    void loadChats().then(loadInitialChat);
});

onUnmounted(() => {
    componentIsMounted = false;
    chatListRequest++;
    window.removeEventListener(
        'chat-filters-changed',
        handleChatFiltersChanged,
    );
    window.removeEventListener('chat-closed', handleChatClosed);
    window.removeEventListener('chat-accepted', handleChatAccepted);
    window.removeEventListener('chat-transferred', handleChatTransferred);
    window.removeEventListener('chat-deselected', handleChatDeselected);

    if (echoClient) {
        echoClient.leave(chatListChannel);
    }
});
</script>

<template>
    <div class="chat-sidebar-content">
        <div v-if="refreshError" class="text-danger px-3 py-2">
            Не удалось обновить список чатов.
            <button
                class="btn btn-link p-0"
                type="button"
                @click="() => loadChats()"
            >
                Повторить
            </button>
        </div>
        <section class="chat-group">
            <h2 class="chat-group-title">В работе</h2>
            <div v-if="loading" class="text-muted chat-empty px-3 py-2">
                Загрузка чатов...
            </div>
            <div v-else-if="error" class="text-danger chat-empty px-3 py-2">
                Не удалось загрузить чаты.
                <button
                    class="btn btn-link p-0"
                    type="button"
                    @click="() => loadChats()"
                >
                    Повторить
                </button>
            </div>
            <div v-else-if="onlineChats.length === 0" class="chat-empty">
                Нет чатов по выбранным фильтрам.
            </div>
            <ul v-else class="chat-items">
                <li v-for="chat in onlineChats" :key="chat.id">
                    <button
                        class="chat-item"
                        :class="{ active: selectedChatId === chat.id }"
                        type="button"
                        :aria-pressed="selectedChatId === chat.id"
                        @click="selectChat(chat)"
                    >
                        <div class="avatar">
                            {{ chatInitials(chat) }}
                        </div>
                        <div class="info">
                            <div class="name">
                                <span
                                    class="status-dot"
                                    :class="chatStatusClass(chat)"
                                    :title="chat.status_title"
                                    :aria-label="chat.status_title"
                                ></span>
                                {{ chatName(chat) }}
                            </div>
                            <div class="meta">
                                {{ chatChannelType(chat) }} •
                                {{ chat.assigned_user?.name ?? 'Не назначен' }}
                            </div>
                            <div
                                v-if="chat.last_message_at"
                                class="chat-last-message"
                                :title="
                                    formatLastMessageTitle(chat.last_message_at)
                                "
                            >
                                {{ formatLastMessageAt(chat.last_message_at) }}
                            </div>
                        </div>
                    </button>
                </li>
            </ul>
        </section>

        <section class="chat-group">
            <h2 class="chat-group-title">Завершённые</h2>
            <div
                v-if="!loading && !error && offlineChats.length === 0"
                class="chat-empty"
            >
                Нет чатов по выбранным фильтрам.
            </div>
            <ul v-else-if="!loading && !error" class="chat-items">
                <li v-for="chat in offlineChats" :key="chat.id">
                    <button
                        class="chat-item"
                        :class="{ active: selectedChatId === chat.id }"
                        type="button"
                        :aria-pressed="selectedChatId === chat.id"
                        @click="selectChat(chat)"
                    >
                        <div class="avatar">
                            {{ chatInitials(chat) }}
                        </div>
                        <div class="info">
                            <div class="name">
                                <span
                                    class="status-dot"
                                    :class="chatStatusClass(chat)"
                                    :title="chat.status_title"
                                    :aria-label="chat.status_title"
                                ></span>
                                {{ chatName(chat) }}
                            </div>
                            <div class="meta">
                                {{ chatChannelType(chat) }} •
                                {{ chat.assigned_user?.name ?? 'Не назначен' }}
                            </div>
                            <div
                                v-if="chat.last_message_at"
                                class="chat-last-message"
                                :title="
                                    formatLastMessageTitle(chat.last_message_at)
                                "
                            >
                                {{ formatLastMessageAt(chat.last_message_at) }}
                            </div>
                        </div>
                    </button>
                </li>
            </ul>
        </section>
        <div v-if="hasMore" class="chat-load-more">
            <button
                class="btn"
                type="button"
                :disabled="loadingMore"
                @click="loadChats(false)"
            >
                {{ loadingMore ? 'Загрузка...' : 'Показать еще' }}
            </button>
        </div>
    </div>
</template>
