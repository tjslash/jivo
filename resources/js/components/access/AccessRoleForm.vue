<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import accessRoutes from '@/routes/access';
import {
    show as roleDataRoute,
    store as roleStoreRoute,
    update as roleUpdateRoute,
} from '@/routes/access/roles';
import { data as permissionsDataRoute } from '@/routes/access/permissions';
import AccessPage from './AccessPage.vue';
import { errorText, requestAccess, type Permission } from './access-control';

const props = defineProps<{
    csrfToken: string;
    roleId?: string;
}>();

const permissions = ref<Permission[]>([]);
const form = reactive({
    name: '',
    permission_ids: [] as number[],
});
const loading = ref(true);
const processing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const title = props.roleId ? 'Редактирование роли' : 'Создание роли';

async function loadForm(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        if (props.roleId) {
            const result = await requestAccess<{
                role: { name: string; permission_ids: number[] };
                permissions: Permission[];
            }>(
                props.csrfToken,
                roleDataRoute.url({ role: Number(props.roleId) }),
            );
            form.name = result.role.name;
            form.permission_ids = result.role.permission_ids;
            permissions.value = result.permissions;
        } else {
            const result = await requestAccess<{ permissions: Permission[] }>(
                props.csrfToken,
                permissionsDataRoute.url(),
            );
            permissions.value = result.permissions;
        }
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось загрузить данные роли.',
        );
    } finally {
        loading.value = false;
    }
}

async function saveRole(): Promise<void> {
    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        if (props.roleId) {
            await requestAccess(
                props.csrfToken,
                roleUpdateRoute.url({ role: Number(props.roleId) }),
                'PATCH',
                {
                    name: form.name,
                    permissions: form.permission_ids,
                },
            );
        } else {
            await requestAccess(props.csrfToken, roleStoreRoute.url(), 'POST', {
                name: form.name,
                permissions: form.permission_ids,
            });
        }

        window.location.assign(accessRoutes.roles.index.url());
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось сохранить роль.');
    } finally {
        processing.value = false;
    }
}

onMounted(() => {
    void loadForm();
});
</script>

<template>
    <AccessPage
        active-page="roles"
        :error-message="errorMessage"
        :loading="loading"
        :success-message="successMessage"
        :title="title"
    >
        <div class="panel">
            <div class="body">
                <form class="access-role-form" @submit.prevent="saveRole">
                    <label class="access-filter">
                        Название роли
                        <input
                            v-model="form.name"
                            maxlength="125"
                            required
                            type="text"
                        />
                    </label>
                    <fieldset class="access-permission-options">
                        <legend>Разрешения</legend>
                        <label
                            v-for="permission in permissions"
                            :key="permission.id"
                            class="access-permission-option"
                        >
                            <input
                                v-model="form.permission_ids"
                                :value="permission.id"
                                type="checkbox"
                            />
                            <span>
                                <span class="span-grid">
                                    <strong>{{
                                        permission.description ||
                                        permission.name
                                    }}</strong>
                                    <small>{{ permission.name }}</small>
                                </span>
                            </span>
                        </label>
                    </fieldset>
                    <div class="access-actions">
                        <button
                            class="btn primary"
                            :disabled="processing"
                            type="submit"
                        >
                            {{
                                roleId ? 'Сохранить изменения' : 'Создать роль'
                            }}
                        </button>
                        <a class="btn" :href="accessRoutes.roles.index.url()"
                            >Отмена</a
                        >
                    </div>
                </form>
            </div>
        </div>
    </AccessPage>
</template>
