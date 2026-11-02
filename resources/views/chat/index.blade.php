@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('chat') }}
@endsection

@section('content')
    <section class="page active" id="chat-page">
        <div class="small-hide">
            <h1>Чаты</h1>
            <div class="sub">Ваши диалоги с клиентами</div>
        </div>

        <div id="chat-filters-app"></div>

        <div class="chat-wrap">
            <div class="panel chat-list">
                <div
                    id="chat-sidebar-app"
                    data-api-url="{{ route('api.v1.chats.index') }}"
                    data-chat-summary-url-template="{{ route('api.v1.chats.active-summary', ['chat' => '__CHAT_ID__']) }}"
                    data-initial-chat-id="{{ request()->query('chat_id', '') }}"
                ></div>
            </div>

            <div class="dialog">
                <div class="head">
                    <div class="chat-head-main">
                        <button
                            class="chat-mobile-back"
                            id="chat-mobile-back"
                            type="button"
                            aria-label="Вернуться к списку чатов"
                        >
                            ←
                        </button>
                        <div>
                            <div class="title" id="chatTitle">Выберите чат</div>
                            <div class="sub" id="chatSub">
                                Переписка с клиентом появится здесь
                            </div>
                        </div>
                        <div class="chat-action-menu" id="chat-action-menu">
                            <button
                                class="chat-action-menu-toggle"
                                id="chat-action-menu-toggle"
                                type="button"
                                aria-label="Действия чата"
                                aria-haspopup="true"
                                aria-expanded="false"
                                aria-controls="chat-actions"
                            >
                                ⋮
                            </button>
                            <div class="chat-actions" id="chat-actions">
                                <div id="chat-accept-app"></div>
                                <div id="chat-transfer-app"></div>
                                <div
                                    id="chat-crm-app"
                                    data-store-url="{{ route('api.v1.chats.crm-requests.store', ['chat' => '__CHAT_ID__']) }}"
                                    data-status-url="{{ route('api.v1.chats.crm-requests.status', ['chat' => '__CHAT_ID__']) }}"
                                    data-crm-url="{{ config('services.crm.url') }}"
                                ></div>
                                <div
                                    id="chat-rating-request-app"
                                    data-request-url="{{ route('api.v1.chats.rating-request', ['chat' => '__CHAT_ID__']) }}"
                                ></div>
                                <div
                                    id="chat-close-app"
                                    data-close-url="{{ route('api.v1.chats.close', ['chat' => '__CHAT_ID__']) }}"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="messages"
                    id="chat-messages-app"
                    data-api-url="{{ route('api.v1.chats.messages', ['chat' => '__CHAT_ID__']) }}"
                    data-retry-url="{{ route('api.v1.jivo.message.retry', ['message' => '__MESSAGE_ID__']) }}"
                ></div>

                <div
                    class="composer"
                    id="chat-composer-app"
                    data-send-url="{{ route('api.v1.jivo.chat.send', ['chat' => '__CHAT_ID__']) }}"
                ></div>
            </div>
        </div>
    </section>
@endsection
