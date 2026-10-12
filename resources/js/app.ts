import { createApp } from 'vue';
import ChatMessages from './components/ChatMessages.vue';
import ChatSidebar from './components/ChatSidebar.vue';
import ChatComposer from './components/ChatComposer.vue';

if (typeof document !== 'undefined') {
    const sidebar = document.querySelector<HTMLElement>('#chat-sidebar-app');

    if (sidebar?.dataset.apiUrl) {
        createApp(ChatSidebar, {
            apiUrl: sidebar.dataset.apiUrl,
        }).mount(sidebar);
    }

    const composer = document.querySelector<HTMLElement>('#chat-composer-app');

    if (composer?.dataset.sendUrl) {
        createApp(ChatComposer, {
            sendUrlTemplate: composer.dataset.sendUrl,
        }).mount(composer);
    }

    const messages = document.querySelector<HTMLElement>('#chat-messages-app');

    if (messages?.dataset.apiUrl) {
        createApp(ChatMessages, {
            apiUrlTemplate: messages.dataset.apiUrl,
            retryUrlTemplate: messages.dataset.retryUrl ?? '',
        }).mount(messages);
    }
}
