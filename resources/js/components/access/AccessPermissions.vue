<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import {
    data as permissionsDataRoute,
    destroy as destroyPermissionRoute,
} from '@/routes/access/permissions';
import AccessPage from './AccessPage.vue';
import {
    errorText,
    requestAccess,
    sortItems,
    type Permission,
} from './access-control';

const props = defineProps<{ csrfToken: string }>();

const permissions = ref<Permission[]>([]);
const search = ref('');
const sortKey = ref<keyof Permission>('name');
const sortDescending = ref(false);
const loading = ref(true);
const processing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const visiblePermissions = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();
    const filtered = permissions.value.filter((permission) =>
        `${permission.name} ${permission.description ?? ''}`
            .toLocaleLowerCase()
            .includes(query),
    );

    return sortItems(filtered, sortKey.value, sortDescending.value);
});

function toggleSort(key: keyof Permission): void {
    if (sortKey.value === key) {
        sortDescending.value = !sortDescending.value;
    } else {
        sortKey.value = key;
        sortDescending.value = false;
    }
}

async function loadPermissions(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{ permissions: Permission[] }>(
            props.csrfToken,
            permissionsDataRoute.url(),
        );
        permissions.value = result.permissions;
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось загрузить разрешения.',
        );
    } finally {
        loading.value = false;
    }
}

async function deletePermission(permission: Permission): Promise<void> {
    if (!window.confirm(`Удалить разрешение «${permission.name}»?`)) {
        return;
    }

    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await requestAccess(
            props.csrfToken,
            destroyPermissionRoute.url({ permission: String(permission.id) }),
            'DELETE',
        );
        successMessage.value = 'Разрешение удалено.';
        await loadPermissions();
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось удалить разрешение.');
    } finally {
        processing.value = false;
    }
}

onMounted(() => {
    void loadPermissions();
});
</script>

<template>
    <AccessPage
        active-page="permissions"
        :error-message="errorMessage"
        :loading="loading"
        :success-message="successMessage"
        title="Разрешения"
    >
        <div class="panel">
            <div class="body">
                <label class="access-filter">
                    Фильтр
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Имя или описание"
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
                                        Системное имя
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
                                        @click="toggleSort('description')"
                                    >
                                        Описание
                                        {{
                                            sortKey === 'description'
                                                ? sortDescending
                                                    ? '↓'
                                                    : '↑'
                                                : ''
                                        }}
                                    </button>
                                </th>
                                <th>Тип</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="permission in visiblePermissions"
                                :key="permission.id"
                            >
                                <td>{{ permission.name }}</td>
                                <td>{{ permission.description || '—' }}</td>
                                <td>
                                    {{
                                        permission.is_system
                                            ? 'Системное'
                                            : 'Пользовательское'
                                    }}
                                </td>
                                <td>
                                    <button
                                        v-if="!permission.is_system"
                                        class="btn small"
                                        :disabled="processing"
                                        type="button"
                                        @click="deletePermission(permission)"
                                    >
                                        Удалить
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="visiblePermissions.length === 0">
                                <td colspan="4">Разрешения не найдены.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AccessPage>
</template>
