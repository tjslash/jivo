import { createApp } from 'vue';
import ChatMessages from './components/ChatMessages.vue';
import ChatSidebar from './components/ChatSidebar.vue';
import ChatFilters from './components/ChatFilters.vue';
import ChatComposer from './components/ChatComposer.vue';
import ChatAcceptButton from './components/ChatAcceptButton.vue';
import ChatTransferButton from './components/ChatTransferButton.vue';
import ChatCloseButton from './components/ChatCloseButton.vue';
import ChatCrmButton from './components/ChatCrmButton.vue';
import ChatRatingRequestButton from './components/ChatRatingRequestButton.vue';
import AccessRoles from './components/access/AccessRoles.vue';
import AccessRoleCreate from './components/access/AccessRoleCreate.vue';
import AccessRoleEdit from './components/access/AccessRoleEdit.vue';
import AccessPermissions from './components/access/AccessPermissions.vue';
import AccessUsers from './components/access/AccessUsers.vue';
import Departments from './components/settings/Departments.vue';
import DistributionRules from './components/settings/DistributionRules.vue';
import NotificationTemplates from './components/settings/NotificationTemplates.vue';
import BrowserPushListener from './components/BrowserPushListener.vue';
import Dashboard from './components/Dashboard.vue';
import Profile from './components/Profile.vue';

if (typeof document !== 'undefined') {
    const dashboard = document.querySelector<HTMLElement>('#dashboard-app');

    if (
        dashboard?.dataset.apiUrl &&
        dashboard.dataset.statusUrlTemplate &&
        dashboard.dataset.chatUrl
    ) {
        createApp(Dashboard, {
            apiUrl: dashboard.dataset.apiUrl,
            statusUrlTemplate: dashboard.dataset.statusUrlTemplate,
            chatUrl: dashboard.dataset.chatUrl,
            csrfToken: dashboard.dataset.csrfToken ?? '',
        }).mount(dashboard);
    }

    const browserPush =
        document.querySelector<HTMLElement>('#browser-push-app');

    if (browserPush?.dataset.userId) {
        createApp(BrowserPushListener, {
            userId: browserPush.dataset.userId,
        }).mount(browserPush);
    }

    const sidebar = document.querySelector<HTMLElement>('#chat-sidebar-app');

    if (sidebar?.dataset.apiUrl) {
        createApp(ChatSidebar, {
            apiUrl: sidebar.dataset.apiUrl,
            chatSummaryUrlTemplate:
                sidebar.dataset.chatSummaryUrlTemplate ?? '',
            initialChatId: sidebar.dataset.initialChatId ?? '',
        }).mount(sidebar);
    }

    const chatFilters =
        document.querySelector<HTMLElement>('#chat-filters-app');

    if (chatFilters) {
        createApp(ChatFilters).mount(chatFilters);
    }

    const composer = document.querySelector<HTMLElement>('#chat-composer-app');

    if (composer?.dataset.sendUrl) {
        createApp(ChatComposer, {
            sendUrlTemplate: composer.dataset.sendUrl,
        }).mount(composer);
    }

    const chatClose = document.querySelector<HTMLElement>('#chat-close-app');

    if (chatClose?.dataset.closeUrl) {
        createApp(ChatCloseButton, {
            closeUrlTemplate: chatClose.dataset.closeUrl,
        }).mount(chatClose);
    }

    const chatCrm = document.querySelector<HTMLElement>('#chat-crm-app');

    if (chatCrm?.dataset.storeUrl && chatCrm.dataset.statusUrl) {
        createApp(ChatCrmButton, {
            storeUrlTemplate: chatCrm.dataset.storeUrl,
            statusUrlTemplate: chatCrm.dataset.statusUrl,
            crmUrl: chatCrm.dataset.crmUrl ?? '',
        }).mount(chatCrm);
    }

    const chatAccept = document.querySelector<HTMLElement>('#chat-accept-app');

    if (chatAccept) {
        createApp(ChatAcceptButton).mount(chatAccept);
    }

    const chatTransfer =
        document.querySelector<HTMLElement>('#chat-transfer-app');

    if (chatTransfer) {
        createApp(ChatTransferButton).mount(chatTransfer);
    }

    const ratingRequest = document.querySelector<HTMLElement>(
        '#chat-rating-request-app',
    );

    if (ratingRequest?.dataset.requestUrl) {
        createApp(ChatRatingRequestButton, {
            requestUrlTemplate: ratingRequest.dataset.requestUrl,
        }).mount(ratingRequest);
    }

    const messages = document.querySelector<HTMLElement>('#chat-messages-app');

    if (messages?.dataset.apiUrl) {
        createApp(ChatMessages, {
            apiUrlTemplate: messages.dataset.apiUrl,
            retryUrlTemplate: messages.dataset.retryUrl ?? '',
        }).mount(messages);
    }

    const chatPage = document.querySelector<HTMLElement>('#chat-page');
    const chatMobileBack =
        document.querySelector<HTMLButtonElement>('#chat-mobile-back');

    if (chatPage) {
        const mobileChatMediaQuery = window.matchMedia('(max-width: 900px)');
        const closeMobileDialog = (): void => {
            chatPage.classList.remove('chat-mobile-dialog-open');
        };
        const openMobileDialog = (): void => {
            if (mobileChatMediaQuery.matches) {
                chatPage.classList.add('chat-mobile-dialog-open');
            }
        };
        const handleMobileBackClick = (): void => {
            closeMobileDialog();
            window.dispatchEvent(new CustomEvent('chat-deselected'));
        };
        const handleViewportChange = (event: MediaQueryListEvent): void => {
            if (!event.matches) {
                closeMobileDialog();
            }
        };

        window.addEventListener('chat-selected', openMobileDialog);
        window.addEventListener('chat-deselected', closeMobileDialog);
        chatMobileBack?.addEventListener('click', handleMobileBackClick);
        mobileChatMediaQuery.addEventListener('change', handleViewportChange);
    }

    const chatActionMenu =
        document.querySelector<HTMLElement>('#chat-action-menu');
    const chatActionMenuToggle = document.querySelector<HTMLButtonElement>(
        '#chat-action-menu-toggle',
    );
    const chatActions = document.querySelector<HTMLElement>('#chat-actions');

    if (chatActionMenu && chatActionMenuToggle && chatActions) {
        const closeChatActionMenu = (): void => {
            chatActionMenu.classList.remove('is-open');
            chatActionMenuToggle.setAttribute('aria-expanded', 'false');
        };
        const toggleChatActionMenu = (): void => {
            const isOpen = chatActionMenu.classList.toggle('is-open');
            chatActionMenuToggle.setAttribute('aria-expanded', String(isOpen));
        };
        const handleDocumentClick = (event: MouseEvent): void => {
            if (
                event.target instanceof Node &&
                !chatActionMenu.contains(event.target)
            ) {
                closeChatActionMenu();
            }
        };
        const handleDocumentKeydown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                closeChatActionMenu();
                chatActionMenuToggle.focus();
            }
        };

        chatActionMenuToggle.addEventListener('click', toggleChatActionMenu);
        chatActions.addEventListener('click', closeChatActionMenu);
        document.addEventListener('click', handleDocumentClick);
        document.addEventListener('keydown', handleDocumentKeydown);
    }

    const accessRoles =
        document.querySelector<HTMLElement>('#access-roles-app');

    if (accessRoles?.dataset.csrfToken) {
        createApp(AccessRoles, {
            csrfToken: accessRoles.dataset.csrfToken,
        }).mount(accessRoles);
    }

    const accessRoleCreate = document.querySelector<HTMLElement>(
        '#access-role-create-app',
    );

    if (accessRoleCreate?.dataset.csrfToken) {
        createApp(AccessRoleCreate, {
            csrfToken: accessRoleCreate.dataset.csrfToken,
        }).mount(accessRoleCreate);
    }

    const accessRoleEdit = document.querySelector<HTMLElement>(
        '#access-role-edit-app',
    );

    if (accessRoleEdit?.dataset.csrfToken && accessRoleEdit.dataset.roleId) {
        createApp(AccessRoleEdit, {
            csrfToken: accessRoleEdit.dataset.csrfToken,
            roleId: accessRoleEdit.dataset.roleId,
        }).mount(accessRoleEdit);
    }

    const accessPermissions = document.querySelector<HTMLElement>(
        '#access-permissions-app',
    );

    if (accessPermissions?.dataset.csrfToken) {
        createApp(AccessPermissions, {
            csrfToken: accessPermissions.dataset.csrfToken,
        }).mount(accessPermissions);
    }

    const accessUsers =
        document.querySelector<HTMLElement>('#access-users-app');

    if (accessUsers?.dataset.csrfToken) {
        createApp(AccessUsers, {
            csrfToken: accessUsers.dataset.csrfToken,
        }).mount(accessUsers);
    }

    const distributionRules = document.querySelector<HTMLElement>(
        '#distribution-rules-app',
    );

    if (distributionRules?.dataset.csrfToken) {
        createApp(DistributionRules, {
            csrfToken: distributionRules.dataset.csrfToken,
        }).mount(distributionRules);
    }

    const departments = document.querySelector<HTMLElement>('#departments-app');

    if (departments?.dataset.csrfToken) {
        createApp(Departments, {
            csrfToken: departments.dataset.csrfToken,
        }).mount(departments);
    }

    const notificationTemplates = document.querySelector<HTMLElement>(
        '#notification-templates-app',
    );

    if (notificationTemplates?.dataset.csrfToken) {
        createApp(NotificationTemplates, {
            csrfToken: notificationTemplates.dataset.csrfToken,
        }).mount(notificationTemplates);
    }

    const profile = document.querySelector<HTMLElement>('#profile-app');

    if (profile?.dataset.csrfToken) {
        createApp(Profile, {
            csrfToken: profile.dataset.csrfToken,
        }).mount(profile);
    }
}
