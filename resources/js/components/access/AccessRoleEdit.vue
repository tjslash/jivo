<script setup lang="ts">
import AccessRoleForm from './AccessRoleForm.vue';

defineProps<{
    csrfToken: string;
    roleId: string;
}>();
</script>

<template>
    <AccessRoleForm :csrf-token="csrfToken" :role-id="roleId" />
</template>
