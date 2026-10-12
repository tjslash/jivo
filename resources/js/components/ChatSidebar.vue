<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Chat {
    id: number;
    jivo_chat_id: number;
    status: string;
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
    filteredChats.value.filter((chat) => ['accepted'].includes(chat.status)),
);

const offlineChats = computed(() =>
    filteredChats.value.filter((chat) => ['closed'].includes(chat.status)),
);

function chatName(chat: Chat): string {
    return chat.client?.name || `Чат #${chat.jivo_chat_id}`;
}

function chatDescription(chat: Chat): string {
    return (
        chat.url || chat.client?.description || chat.channel_type || 'Чат Jivo'
    );
}

function selectChat(chat: Chat): void {
    window.dispatchEvent(new CustomEvent('chat-selected', { detail: chat }));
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
    void loadChats();
});

onUnmounted(() => {
    componentIsMounted = false;

    if (echoClient) {
        echoClient.leave(chatListChannel);
    }
});
</script>

<template>
    <div>
        <form class="push" @submit.prevent>
            <div class="input-group">
                <input
                    v-model="search"
                    class="form-control form-control-alt"
                    placeholder="Поиск чатов..."
                    type="search"
                />
                <span class="input-group-text input-group-text-alt">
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
        <div
            class="block-content block-content-sm block-content-full bg-body-light"
        >
            <span class="text-uppercase fs-sm fw-bold">Онлайн</span>
        </div>
        <div class="block-content px-0">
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
            <div
                v-else-if="onlineChats.length === 0"
                class="text-muted px-3 py-2"
            >
                Нет активных чатов.
            </div>
            <ul v-else class="nav-items">
                <li v-for="chat in onlineChats" :key="chat.id">
                    <a
                        class="d-flex py-2"
                        href="javascript:void(0)"
                        @click.prevent="selectChat(chat)"
                    >
                        <div class="overlay-container mx-3 flex-shrink-0">
                            <img
                                class="img-avatar img-avatar48"
                                src="images/avatar.jpg"
                                alt=""
                            />
                            <span
                                class="overlay-item item item-tiny item-circle bg-success border border-2 border-white"
                            ></span>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ chatName(chat) }}</div>
                            <div class="fs-sm text-muted">
                                {{ chatDescription(chat) }}
                            </div>
                        </div>
                    </a>
                </li>
            </ul>
        </div>
        <div
            class="block-content block-content-sm block-content-full bg-body-light"
        >
            <span class="text-uppercase fs-sm fw-bold">Оффлайн</span>
        </div>
        <div class="block-content px-0">
            <div
                v-if="!loading && !error && offlineChats.length === 0"
                class="text-muted px-3 py-2"
            >
                Нет завершённых чатов.
            </div>
            <ul v-else-if="!loading && !error" class="nav-items">
                <li v-for="chat in offlineChats" :key="chat.id">
                    <a
                        class="d-flex py-2"
                        href="javascript:void(0)"
                        @click.prevent="selectChat(chat)"
                    >
                        <div class="overlay-container mx-3 flex-shrink-0">
                            <img
                                class="img-avatar img-avatar48"
                                src="images/avatar.jpg"
                                alt=""
                            />
                            <span
                                class="overlay-item item item-tiny item-circle bg-muted border border-2 border-white"
                            ></span>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ chatName(chat) }}</div>
                            <div class="fw-normal fs-sm text-muted">
                                {{ chatDescription(chat) }}
                            </div>
                        </div>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</template>
