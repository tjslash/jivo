<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import {
    data as usersDataRoute,
    role as assignUserRoleRoute,
} from '@/routes/access/users';
import AccessPage from './AccessPage.vue';
import {
    errorText,
    requestAccess,
    sortItems,
    type AccessUser,
    type Role,
} from './access-control';

const props = defineProps<{ csrfToken: string }>();

const users = ref<AccessUser[]>([]);
const roles = ref<Role[]>([]);
const search = ref('');
const roleFilter = ref('');
const sortKey = ref<keyof AccessUser>('name');
const sortDescending = ref(false);
const loading = ref(true);
const processing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const userRoleDrafts = reactive<Record<number, number | ''>>({});

const visibleUsers = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();
    const filtered = users.value.filter((user) => {
        const matchesSearch = `${user.name} ${user.email}`
            .toLocaleLowerCase()
            .includes(query);
        const matchesRole =
            roleFilter.value === '' ||
            String(user.role_id ?? '') === roleFilter.value;

        return matchesSearch && matchesRole;
    });

    return sortItems(filtered, sortKey.value, sortDescending.value);
});

function toggleSort(key: keyof AccessUser): void {
    if (sortKey.value === key) {
        sortDescending.value = !sortDescending.value;
    } else {
        sortKey.value = key;
        sortDescending.value = false;
    }
}

async function loadUsers(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{
            roles: Role[];
            users: AccessUser[];
        }>(props.csrfToken, usersDataRoute.url());
        users.value = result.users;
        roles.value = result.roles;
        for (const user of users.value) {
            userRoleDrafts[user.id] = user.role_id ?? '';
        }
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось загрузить сотрудников.',
        );
    } finally {
        loading.value = false;
    }
}

async function assignRole(user: AccessUser): Promise<void> {
    const roleId = userRoleDrafts[user.id];
    if (roleId === '') {
        return;
    }

    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await requestAccess(
            props.csrfToken,
            assignUserRoleRoute.url({ user: user.id }),
            'PUT',
            { role_id: roleId },
        );
        successMessage.value = `Роль сотрудника «${user.name}» изменена.`;
        await loadUsers();
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось изменить роль сотрудника.',
        );
    } finally {
        processing.value = false;
    }
}

onMounted(() => {
    void loadUsers();
});
</script>

<template>
    <AccessPage
        active-page="users"
        :error-message="errorMessage"
        :loading="loading"
        :success-message="successMessage"
        title="Сотрудники"
    >
        <div class="panel">
            <div class="body">
                <div class="access-filters">
                    <label class="access-filter">
                        Фильтр по имени или email
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Сотрудник"
                        />
                    </label>
                    <label class="access-filter">
                        Фильтр по роли
                        <select v-model="roleFilter">
                            <option value="">Все роли</option>
                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="String(role.id)"
                            >
                                {{ role.name }}
                            </option>
                        </select>
                    </label>
                </div>
                <div class="access-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>
                                    <button
                                        class="access-sort"
                                        type="button"
                                        @click="toggleSort('name')"
                                    >
                                        Сотрудник
                                        {{
                                            sortKey === 'name'
                                                ? sortDescending
                                                    ? '↓'
                                                    : '↑'
                                                : ''
                                        }}
                                    </button>
                                </th>
                                <th>
                                    <button
                                        class="access-sort"
                                        type="button"
                                        @click="toggleSort('email')"
                                    >
                                        Email
                                        {{
                                            sortKey === 'email'
                                                ? sortDescending
                                                    ? '↓'
                                                    : '↑'
                                                : ''
                                        }}
                                    </button>
                                </th>
                                <th>
                                    <button
                                        class="access-sort"
                                        type="button"
                                        @click="toggleSort('role_name')"
                                    >
                                        Текущая роль
                                        {{
                                            sortKey === 'role_name'
                                                ? sortDescending
                                                    ? '↓'
                                                    : '↑'
                                                : ''
                                        }}
                                    </button>
                                </th>
                                <th>Назначить роль</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in visibleUsers" :key="user.id">
                                <td>{{ user.name }}</td>
                                <td>{{ user.email }}</td>
                                <td>{{ user.role_name || 'Не назначена' }}</td>
                                <td>
                                    <select
                                        v-model.number="userRoleDrafts[user.id]"
                                    >
                                        <option :value="''" disabled>
                                            Выберите роль
                                        </option>
                                        <option
                                            v-for="role in roles"
                                            :key="role.id"
                                            :value="role.id"
                                        >
                                            {{ role.name }}
                                        </option>
                                    </select>
                                </td>
                                <td>
                                    <button
                                        class="btn small"
                                        :disabled="
                                            processing ||
                                            userRoleDrafts[user.id] === ''
                                        "
                                        type="button"
                                        @click="assignRole(user)"
                                    >
                                        Сохранить
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="visibleUsers.length === 0">
                                <td colspan="5">Сотрудники не найдены.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AccessPage>
</template>
