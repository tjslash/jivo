<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import {
    create as createRoleRoute,
    data as rolesDataRoute,
    destroy as destroyRoleRoute,
    edit as editRoleRoute,
} from '@/routes/access/roles';
import AccessPage from './AccessPage.vue';
import {
    errorText,
    requestAccess,
    sortItems,
    type Role,
} from './access-control';

const props = defineProps<{ csrfToken: string }>();

const roles = ref<Role[]>([]);
const search = ref('');
const sortKey = ref<keyof Role>('name');
const sortDescending = ref(false);
const loading = ref(true);
const processing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const visibleRoles = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();
    const filtered = roles.value.filter((role) =>
        role.name.toLocaleLowerCase().includes(query),
    );

    return sortItems(filtered, sortKey.value, sortDescending.value);
});

function toggleSort(key: keyof Role): void {
    if (sortKey.value === key) {
        sortDescending.value = !sortDescending.value;
    } else {
        sortKey.value = key;
        sortDescending.value = false;
    }
}

async function loadRoles(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{ roles: Role[] }>(
            props.csrfToken,
            rolesDataRoute.url(),
        );
        roles.value = result.roles;
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось загрузить роли.');
    } finally {
        loading.value = false;
    }
}

async function deleteRole(role: Role): Promise<void> {
    if (!window.confirm(`Удалить роль «${role.name}»?`)) {
        return;
    }

    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await requestAccess(
            props.csrfToken,
            destroyRoleRoute.url({ role: String(role.id) }),
            'DELETE',
        );
        successMessage.value = 'Роль удалена.';
        await loadRoles();
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось удалить роль.');
    } finally {
        processing.value = false;
    }
}

onMounted(() => {
    void loadRoles();
});
</script>

<template>
    <AccessPage
        active-page="roles"
        :error-message="errorMessage"
        :loading="loading"
        :success-message="successMessage"
        title="Роли"
    >
        <template #action>
            <a class="btn primary" :href="createRoleRoute.url()"
                >Создать роль</a
            >
        </template>

        <div class="panel">
            <div class="body">
                <label class="access-filter">
                    Фильтр по названию
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Название роли"
                    />
                </label>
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
                                        Роль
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
                                        @click="toggleSort('permission_count')"
                                    >
                                        Разрешения
                                        {{
                                            sortKey === 'permission_count'
                                                ? sortDescending
                                                    ? '↓'
                                                    : '↑'
                                                : ''
                                        }}
                                    </button>
                                </th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="role in visibleRoles" :key="role.id">
                                <td>{{ role.name }}</td>
                                <td>{{ role.permission_count }}</td>
                                <td class="access-actions">
                                    <a
                                        v-if="!role.is_system"
                                        class="btn small"
                                        :href="
                                            editRoleRoute.url({
                                                role: String(role.id),
                                            })
                                        "
                                    >
                                        Изменить
                                    </a>
                                    <span v-else class="muted"
                                        >Полный доступ</span
                                    >
                                    <button
                                        v-if="!role.is_system"
                                        class="btn small"
                                        :disabled="processing"
                                        type="button"
                                        @click="deleteRole(role)"
                                    >
                                        Удалить
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="visibleRoles.length === 0">
                                <td colspan="3">Роли не найдены.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AccessPage>
</template>
