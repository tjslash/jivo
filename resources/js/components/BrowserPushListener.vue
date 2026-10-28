<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue';

const props = defineProps<{ userId: string }>();

interface BrowserPushPayload {
    title: string;
    message: string;
}

let echoClient: typeof import('../echo').default | null = null;
let componentIsMounted = false;
const channelName = `App.Models.User.${props.userId}`;

/**
 * Показывает системное уведомление браузера, если разрешение выдано.
 * @param payload Заголовок и текст оповещения.
 */
function showNotification(payload: BrowserPushPayload): void {
    if (
        typeof Notification === 'undefined' ||
        Notification.permission !== 'granted'
    ) {
        return;
    }

    new Notification(payload.title, { body: payload.message });
}

onMounted(() => {
    componentIsMounted = true;
    void import('../echo').then(({ default: echo }) => {
        if (!componentIsMounted) {
            return;
        }

        echoClient = echo;
        echoClient
            .private(channelName)
            .listen('.browser.push', showNotification);
    });
});

onUnmounted(() => {
    componentIsMounted = false;
    echoClient?.leave(channelName);
});
</script>

<template>
    <span hidden></span>
</template>
