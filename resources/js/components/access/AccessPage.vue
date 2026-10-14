<script setup lang="ts">
import accessRoutes from '@/routes/access';
import { index as permissionsIndex } from '@/routes/access/permissions';
import { index as usersIndex } from '@/routes/access/users';

defineProps<{
    title: string;
    activePage: 'roles' | 'permissions' | 'users';
    loading: boolean;
    errorMessage: string;
    successMessage: string;
}>();
</script>

<template>
    <div class="access-control">
        <nav class="access-pages" aria-label="Управление доступом">
            <a
                :href="accessRoutes.roles.index.url()"
                :aria-current="activePage === 'roles' ? 'page' : undefined"
            >
                Роли
            </a>
            <a
                :href="permissionsIndex.url()"
                :aria-current="
                    activePage === 'permissions' ? 'page' : undefined
                "
            >
                Разрешения
            </a>
            <a
                :href="usersIndex.url()"
                :aria-current="activePage === 'users' ? 'page' : undefined"
            >
                Сотрудники
            </a>
        </nav>

        <div class="access-heading">
            <h2>{{ title }}</h2>
            <slot name="action" />
        </div>

        <p
            v-if="errorMessage"
            class="access-message access-message-error"
            role="alert"
        >
            {{ errorMessage }}
        </p>
        <p
            v-if="successMessage"
            class="access-message access-message-success"
            role="status"
        >
            {{ successMessage }}
        </p>
        <p v-if="loading" class="muted">Загрузка…</p>

        <slot v-else />
    </div>
</template>
