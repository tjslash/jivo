<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { dashboard } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="bg-muted flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10"
    >
        <div class="flex w-full max-w-md flex-col gap-6">
            <Link
                :href="dashboard()"
                class="flex items-center gap-2 self-center font-medium"
            >
                <div class="flex h-9 w-9 items-center justify-center">
                    <AppLogoIcon
                        class="size-9 fill-current text-black dark:text-white"
                    />
                </div>
            </Link>

            <div class="flex flex-col gap-6">
                <div
                    class="bg-card text-card-foreground rounded-xl border shadow"
                >
                    <div class="px-10 pt-8 pb-0 text-center">
                        <h2 class="text-xl font-semibold">{{ title }}</h2>
                        <p class="text-muted-foreground text-sm">
                            {{ description }}
                        </p>
                    </div>
                    <div class="px-10 py-8">
                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
