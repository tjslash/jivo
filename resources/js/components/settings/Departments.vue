<script setup lang="ts">
import { onMounted, ref } from 'vue';
import {
    data as departmentsDataRoute,
    destroy as destroyDepartmentRoute,
    store as storeDepartmentRoute,
    update as updateDepartmentRoute,
} from '@/routes/settings/departments';
import { errorText, requestAccess } from '@/components/access/access-control';

interface Department {
    id: number;
    name: string;
    rop_id: number | null;
    user_ids: number[];
    rules_count: number;
    chats_count: number;
    acceptance_timeout_seconds: number;
    manager_search_retries: number;
    can_update: boolean;
    can_delete: boolean;
}

interface UserOption {
    id: number;
    name: string;
}

interface Draft {
    id: number | null;
    name: string;
    rop_id: number | null;
    user_ids: number[];
    acceptance_timeout_seconds: number;
    manager_search_retries: number;
}

const props = defineProps<{ csrfToken: string }>();

const departments = ref<Department[]>([]);
const users = ref<UserOption[]>([]);
const canCreate = ref(false);
const canAssignRop = ref(false);
const loading = ref(true);
const saving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const draft = ref<Draft | null>(null);

/**
 * Загружает отделы и список сотрудников.
 */
async function load(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{
            departments: Department[];
            users: UserOption[];
            can_create: boolean;
            can_assign_rop: boolean;
        }>(props.csrfToken, departmentsDataRoute.url());

        departments.value = result.departments;
        users.value = result.users;
        canCreate.value = result.can_create;
        canAssignRop.value = result.can_assign_rop;
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось загрузить отделы.');
    } finally {
        loading.value = false;
    }
}

/**
 * Открывает форму создания отдела.
 */
function startCreate(): void {
    successMessage.value = '';
    draft.value = {
        id: null,
        name: '',
        rop_id: null,
        user_ids: [],
        acceptance_timeout_seconds: 30,
        manager_search_retries: 2,
    };
}

/**
 * Открывает форму редактирования отдела.
 * @param department Редактируемый отдел.
 */
function startEdit(department: Department): void {
    successMessage.value = '';
    draft.value = {
        id: department.id,
        name: department.name,
        rop_id: department.rop_id,
        user_ids: [...department.user_ids],
        acceptance_timeout_seconds: department.acceptance_timeout_seconds,
        manager_search_retries: department.manager_search_retries,
    };
}

/**
 * Сохраняет отдел: создаёт новый или обновляет существующий.
 */
async function save(): Promise<void> {
    if (draft.value === null) {
        return;
    }

    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    const payload = {
        name: draft.value.name,
        rop_id: draft.value.rop_id,
        user_ids: draft.value.user_ids,
        acceptance_timeout_seconds: draft.value.acceptance_timeout_seconds,
        manager_search_retries: draft.value.manager_search_retries,
    };

    try {
        if (draft.value.id === null) {
            await requestAccess(
                props.csrfToken,
                storeDepartmentRoute.url(),
                'POST',
                payload,
            );
            successMessage.value = 'Отдел создан.';
        } else {
            await requestAccess(
                props.csrfToken,
                updateDepartmentRoute.url({ department: draft.value.id }),
                'PATCH',
                payload,
            );
            successMessage.value = 'Отдел сохранён.';
        }

        draft.value = null;
        await load();
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось сохранить отдел.');
    } finally {
        saving.value = false;
    }
}

/**
 * Удаляет отдел после подтверждения.
 * @param department Удаляемый отдел.
 */
async function remove(department: Department): Promise<void> {
    if (!window.confirm(`Удалить отдел «${department.name}»?`)) {
        return;
    }

    errorMessage.value = '';
    successMessage.value = '';

    try {
        await requestAccess(
            props.csrfToken,
            destroyDepartmentRoute.url({ department: department.id }),
            'DELETE',
        );
        successMessage.value = 'Отдел удалён.';
        await load();
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось удалить отдел.');
    }
}

/**
 * Возвращает имя пользователя по идентификатору.
 * @param id Идентификатор пользователя.
 */
function userName(id: number | null): string {
    return users.value.find((user) => user.id === id)?.name ?? '—';
}

onMounted(load);
</script>

<template>
    <div class="access-control">
        <p v-if="errorMessage" class="access-message access-message-error">
            {{ errorMessage }}
        </p>
        <p v-if="successMessage" class="access-message access-message-success">
            {{ successMessage }}
        </p>

        <div class="access-heading">
            <h2>Отделы</h2>
            <button
                v-if="canCreate"
                type="button"
                class="btn primary"
                @click="startCreate"
            >
                Добавить отдел
            </button>
        </div>

        <div class="panel">
            <div class="body">
                <div class="access-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Отдел</th>
                                <th>РОП</th>
                                <th>Сотрудников / Правил / Чатов</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="department in departments"
                                :key="department.id"
                            >
                                <td>{{ department.name }}</td>
                                <td>{{ userName(department.rop_id) }}</td>
                                <td class="muted">
                                    Сотрудников: {{ department.user_ids.length
                                    }}<br />
                                    Правил: {{ department.rules_count }}<br />
                                    Чатов: {{ department.chats_count }}
                                </td>
                                <td>
                                    <button
                                        v-if="department.can_update"
                                        type="button"
                                        class="btn small"
                                        @click="startEdit(department)"
                                    >
                                        Изменить
                                    </button>
                                    <button
                                        v-if="department.can_delete"
                                        type="button"
                                        class="btn small danger"
                                        @click="remove(department)"
                                    >
                                        Удалить
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="loading">
                                <td colspan="4" class="muted">
                                    Загрузка отделов…
                                </td>
                            </tr>
                            <tr v-else-if="departments.length === 0">
                                <td colspan="4" class="muted">
                                    Отделы не найдены.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="draft" class="panel">
            <div class="head">
                {{
                    draft.id === null ? 'Новый отдел' : 'Редактирование отдела'
                }}
            </div>
            <div class="body">
                <form class="access-role-form" @submit.prevent="save">
                    <label class="access-filter">
                        <span>Название отдела</span>
                        <input v-model="draft.name" type="text" required />
                    </label>
                    <label v-if="canAssignRop" class="access-filter">
                        <span>РОП</span>
                        <select v-model="draft.rop_id">
                            <option :value="null">Не назначен</option>
                            <option
                                v-for="user in users"
                                :key="user.id"
                                :value="user.id"
                            >
                                {{ user.name }}
                            </option>
                        </select>
                    </label>
                    <label class="access-filter">
                        <span>Таймаут принятия чата, секунд</span>
                        <input
                            v-model.number="draft.acceptance_timeout_seconds"
                            type="number"
                            min="1"
                            max="3600"
                            step="1"
                            required
                        />
                    </label>
                    <label class="access-filter">
                        <span>Повторы поиска менеджера</span>
                        <input
                            v-model.number="draft.manager_search_retries"
                            type="number"
                            min="0"
                            max="20"
                            step="1"
                            required
                        />
                    </label>
                    <fieldset class="access-permission-options">
                        <legend>Сотрудники отдела</legend>
                        <label
                            v-for="user in users"
                            :key="user.id"
                            class="distribution-rule-active"
                        >
                            <input
                                v-model="draft.user_ids"
                                type="checkbox"
                                :value="user.id"
                            />
                            <span>
                                <span class="span-grid">
                                    <strong>{{ user.name }}</strong>
                                </span>
                            </span>
                        </label>
                    </fieldset>
                    <div class="access-actions">
                        <button
                            type="submit"
                            class="btn primary"
                            :disabled="saving"
                        >
                            Сохранить
                        </button>
                        <button type="button" class="btn" @click="draft = null">
                            Отмена
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
