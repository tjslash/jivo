<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    jivo_chat_id: number;
    status: string;
    assigned_user_id: number | null;
    can_accept: boolean;
    rating_pending?: boolean;
    rating: {
        value: 'bad' | 'badnormal' | 'normal' | 'goodnormal' | 'good';
        comment: string | null;
    } | null;
    url: string | null;
    channel_type: string | null;
    client: {
        name: string | null;
        description: string | null;
        has_contacts: boolean;
    } | null;
}

const props = defineProps<{
    apiUrl: string;
}>();

const chats = ref<Chat[]>([]);
const search = ref('');
const selectedChatId = ref<number | null>(null);
const loading = ref(true);
const error = ref(false);
const refreshError = ref(false);
let chatListRequest = 0;
let echoClient: typeof import('../echo').default | null = null;
let componentIsMounted = false;
const chatListChannel = 'jivo-chats';

const filteredChats = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (!query) {
        return chats.value;
    }

    return chats.value.filter((chat) => {
        const name = chat.client?.name ?? '';
        const url = chat.url ?? '';
        const externalId = String(chat.jivo_chat_id);

        return `${name} ${url} ${externalId}`.toLowerCase().includes(query);
    });
});

const onlineChats = computed(() =>
    filteredChats.value.filter((chat) =>
        ['accepted', 'active'].includes(chat.status),
    ),
);

const offlineChats = computed(() =>
    filteredChats.value.filter((chat) =>
        ['closed', 'offline'].includes(chat.status),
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

function handleChatClosed(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    chats.value = chats.value.map((chat) =>
        chat.id === chatId
            ? { ...chat, status: 'closed', rating_pending: false }
            : chat,
    );
}

function handleChatAccepted(event: Event): void {
    const { chatId } = (event as CustomEvent<{ chatId: number }>).detail;

    chats.value = chats.value.map((chat) =>
        chat.id === chatId
            ? { ...chat, status: 'accepted', can_accept: false }
            : chat,
    );
}

async function loadChats(): Promise<void> {
    const requestId = ++chatListRequest;

    if (chats.value.length === 0) {
        loading.value = true;
    }

    error.value = false;
    refreshError.value = false;

    try {
        const response = await fetch(props.apiUrl, {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error(`Не удалось загрузить чаты: ${response.status}`);
        }

        const payload = (await response.json()) as { data?: Chat[] };
        if (requestId === chatListRequest) {
            chats.value = payload.data ?? [];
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
        }
    }
}

onMounted(() => {
    componentIsMounted = true;
    void import('../echo').then(({ default: echo }) => {
        if (!componentIsMounted) {
            return;
        }

        echoClient = echo;
        echoClient.channel(chatListChannel).listen('.chat.updated', () => {
            void loadChats();
        });
    });
    window.addEventListener('chat-closed', handleChatClosed);
    window.addEventListener('chat-accepted', handleChatAccepted);
    void loadChats();
});

onUnmounted(() => {
    componentIsMounted = false;
    window.removeEventListener('chat-closed', handleChatClosed);
    window.removeEventListener('chat-accepted', handleChatAccepted);

    if (echoClient) {
        echoClient.leave(chatListChannel);
    }
});
</script>

<template>
    <div class="chat-sidebar-content">
        <form class="chat-search" @submit.prevent>
            <div class="chat-search-input">
                <input
                    v-model="search"
                    class="form-control"
                    placeholder="Поиск чатов..."
                    type="search"
                />
                <span aria-hidden="true">
                    <i class="fa fa-fw fa-search"></i>
                </span>
            </div>
        </form>
        <div v-if="refreshError" class="text-danger px-3 py-2">
            Не удалось обновить список чатов.
            <button class="btn btn-link p-0" type="button" @click="loadChats">
                Повторить
            </button>
        </div>
        <section class="chat-group">
            <h2 class="chat-group-title">В работе</h2>
            <div v-if="loading" class="text-muted px-3 py-2">
                Загрузка чатов...
            </div>
            <div v-else-if="error" class="text-danger px-3 py-2">
                Не удалось загрузить чаты.
                <button
                    class="btn btn-link p-0"
                    type="button"
                    @click="loadChats"
                >
                    Повторить
                </button>
            </div>
            <div v-else-if="onlineChats.length === 0" class="chat-empty">
                Нет активных чатов.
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
                                <span class="status-dot s-active"></span>
                                {{ chatName(chat) }}
                            </div>
                            <div class="meta">
                                {{ chatChannelType(chat) }}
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
                Нет завершённых чатов.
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
                                <span class="status-dot s-closed"></span>
                                {{ chatName(chat) }}
                            </div>
                            <div class="meta">
                                {{ chatChannelType(chat) }}
                            </div>
                        </div>
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>
