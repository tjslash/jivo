<script setup lang="ts">
import { onMounted, ref } from 'vue';
import {
    data as profileDataRoute,
    update as updateProfileRoute,
} from '@/routes/profile';
import { errorText, requestAccess } from '@/components/access/access-control';

interface ProfileData {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    position: string | null;
    avatar_url: string | null;
    status: string;
    departments: string[];
    channels: Record<string, ChannelData>;
}

interface ChannelData {
    is_active: boolean;
    address: string | null;
}

interface ToggleOption {
    value: string;
    label: string;
}

interface ChannelOption extends ToggleOption {
    addressLabel: string;
    addressPlaceholder: string;
    inputType: string;
    hasAddress: boolean;
}

const props = defineProps<{ csrfToken: string }>();

const loading = ref(true);
const saving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const name = ref('');
const email = ref('');
const phone = ref('');
const position = ref('');
const status = ref('available');
const departments = ref<string[]>([]);
const channels = ref<string[]>([]);
const channelAddresses = ref<Record<string, string>>({});
const avatarUrl = ref<string | null>(null);
const avatarPreview = ref<string | null>(null);
const avatarFile = ref<File | null>(null);

const statusOptions: ToggleOption[] = [
    { value: 'available', label: 'Доступен' },
    { value: 'pause', label: 'Пауза' },
    { value: 'vacation', label: 'Отпуск' },
    { value: 'sick', label: 'Больничный' },
];

const channelOptions: ChannelOption[] = [
    {
        value: 'telegram',
        label: 'Telegram',
        addressLabel: 'Telegram ID или @username',
        addressPlaceholder: 'Например, 123456789',
        inputType: 'text',
        hasAddress: true,
    },
    {
        value: 'sms',
        label: 'SMS',
        addressLabel: 'Номер телефона для SMS',
        addressPlaceholder: '79000000000',
        inputType: 'tel',
        hasAddress: true,
    },
    {
        value: 'max',
        label: 'MAX',
        addressLabel: 'Номер телефона для уведомлений',
        addressPlaceholder: 'Например, 79000000000',
        inputType: 'text',
        hasAddress: true,
    },
    {
        value: 'email',
        label: 'Email',
        addressLabel: 'Адрес электронной почты',
        addressPlaceholder: 'name@example.com',
        inputType: 'email',
        hasAddress: true,
    },
    {
        value: 'push',
        label: 'Push в браузер',
        addressLabel: '',
        addressPlaceholder: '',
        inputType: 'text',
        hasAddress: false,
    },
];

/**
 * Применяет данные профиля к полям формы.
 * @param profile Данные профиля.
 */
function applyProfile(profile: ProfileData): void {
    name.value = profile.name;
    email.value = profile.email;
    phone.value = profile.phone ?? '';
    position.value = profile.position ?? '';
    status.value = profile.status;
    departments.value = profile.departments;
    channels.value = Object.entries(profile.channels)
        .filter(([, data]) => data.is_active)
        .map(([channel]) => channel);
    channelAddresses.value = Object.fromEntries(
        Object.entries(profile.channels).map(([channel, data]) => [
            channel,
            data.address ?? '',
        ]),
    );
    avatarUrl.value = profile.avatar_url;
    avatarPreview.value = profile.avatar_url;
}

/**
 * Загружает данные профиля.
 */
async function load(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{ profile: ProfileData }>(
            props.csrfToken,
            profileDataRoute.url(),
        );

        applyProfile(result.profile);
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось загрузить профиль.');
    } finally {
        loading.value = false;
    }
}

/**
 * Переключает канал оповещений.
 * @param value Значение канала.
 */
function toggleChannel(value: string): void {
    const index = channels.value.indexOf(value);

    if (index === -1) {
        channels.value.push(value);

        if (
            value === 'push' &&
            typeof Notification !== 'undefined' &&
            Notification.permission === 'default'
        ) {
            void Notification.requestPermission();
        }
    } else {
        channels.value.splice(index, 1);
    }
}

/**
 * Обрабатывает выбор нового файла аватара.
 * @param event Событие изменения поля выбора файла.
 */
function onAvatarChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    avatarFile.value = file;

    if (
        avatarPreview.value !== null &&
        avatarPreview.value.startsWith('blob:')
    ) {
        URL.revokeObjectURL(avatarPreview.value);
    }

    avatarPreview.value =
        file !== null ? URL.createObjectURL(file) : avatarUrl.value;
}

/**
 * Сохраняет изменения профиля.
 */
async function save(): Promise<void> {
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    const formData = new FormData();
    formData.append('name', name.value);
    formData.append('email', email.value);
    formData.append('phone', phone.value);
    formData.append('position', position.value);
    formData.append('status', status.value);

    for (const channel of channels.value) {
        formData.append('channels[]', channel);
    }

    for (const option of channelOptions) {
        formData.append(
            `channel_addresses[${option.value}]`,
            channelAddresses.value[option.value] ?? '',
        );
    }

    if (avatarFile.value !== null) {
        formData.append('avatar', avatarFile.value);
    }

    try {
        const response = await fetch(updateProfileRoute.url(), {
            method: 'PATCH',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': props.csrfToken,
            },
            body: formData,
        });
        const result = (await response.json()) as {
            profile: ProfileData;
            message?: string;
            errors?: Record<string, string[]>;
        };

        if (!response.ok) {
            const validationMessage = result.errors
                ? Object.values(result.errors).flat()[0]
                : undefined;

            throw new Error(
                validationMessage ||
                    result.message ||
                    `Запрос завершился с ошибкой ${response.status}.`,
            );
        }

        if (avatarPreview.value?.startsWith('blob:')) {
            URL.revokeObjectURL(avatarPreview.value);
        }

        applyProfile(result.profile);
        avatarFile.value = null;
        successMessage.value = 'Профиль сохранён.';
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось сохранить профиль.');
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="profile">
        <p v-if="errorMessage" class="access-message access-message-error">
            {{ errorMessage }}
        </p>
        <p v-if="successMessage" class="access-message access-message-success">
            {{ successMessage }}
        </p>

        <div class="panel">
            <div class="head">Данные менеджера</div>
            <div class="body">
                <p v-if="loading" class="muted">Загрузка профиля…</p>
                <form v-else class="profile-form" @submit.prevent="save">
                    <div class="form-row">
                        <label for="profile-name">Имя и фамилия</label>
                        <input
                            id="profile-name"
                            v-model="name"
                            type="text"
                            required
                        />
                    </div>
                    <div class="form-row">
                        <label for="profile-email">Электронная почта</label>
                        <input
                            id="profile-email"
                            v-model="email"
                            type="email"
                            required
                        />
                    </div>
                    <div class="form-row">
                        <label for="profile-phone">Номер телефона</label>
                        <input id="profile-phone" v-model="phone" type="tel" />
                    </div>
                    <div class="form-row">
                        <label for="profile-position">Должность</label>
                        <input
                            id="profile-position"
                            v-model="position"
                            type="text"
                        />
                    </div>
                    <div class="form-row">
                        <label for="profile-avatar"
                            >Аватар (передаётся в Jivo)</label
                        >
                        <div class="profile-avatar-row">
                            <img
                                v-if="avatarPreview"
                                :src="avatarPreview"
                                class="profile-avatar"
                                alt="Аватар"
                            />
                            <input
                                id="profile-avatar"
                                type="file"
                                accept="image/*"
                                @change="onAvatarChange"
                            />
                        </div>
                    </div>
                    <div class="form-row">
                        <label for="profile-department">Отдел</label>
                        <input
                            id="profile-department"
                            :value="departments.join(', ')"
                            type="text"
                            disabled
                        />
                    </div>
                    <div class="form-row">
                        <label>Каналы оповещений</label>
                        <div class="profile-channels">
                            <div
                                v-for="option in channelOptions"
                                :key="option.value"
                                class="profile-channel form-row"
                            >
                                <div class="profile-channel-row">
                                    <div
                                        class="opt"
                                        :class="{
                                            active: channels.includes(
                                                option.value,
                                            ),
                                        }"
                                        @click="toggleChannel(option.value)"
                                    >
                                        {{ option.label }}
                                    </div>
                                </div>
                                <div class="profile-channel-row">
                                    <label
                                        v-if="
                                            option.hasAddress &&
                                            channels.includes(option.value)
                                        "
                                    >
                                        <input
                                            v-model="
                                                channelAddresses[option.value]
                                            "
                                            :type="option.inputType"
                                            :placeholder="option.addressLabel"
                                        />
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <label>Статус доступности</label>
                        <div class="status-toggle">
                            <div
                                v-for="option in statusOptions"
                                :key="option.value"
                                class="opt"
                                :class="{ active: status === option.value }"
                                @click="status = option.value"
                            >
                                {{ option.label }}
                            </div>
                        </div>
                    </div>
                    <p class="muted">
                        В статусе «Отпуск», «Пауза» и «Больничный» новые
                        обращения не назначаются.
                    </p>
                    <div class="profile-actions">
                        <button
                            type="submit"
                            class="btn primary"
                            :disabled="saving"
                        >
                            {{ saving ? 'Сохранение…' : 'Сохранить' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
