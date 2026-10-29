@extends('layouts.index')

@section('content')
    <section class="page active">
        <h1>Чаты</h1>
        <div class="sub">Ваши диалоги с клиентами</div>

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
                    <div>
                        <div class="title" id="chatTitle">Выберите чат</div>
                        <div class="sub" id="chatSub">
                            Переписка с клиентом появится здесь
                        </div>
                    </div>
                    <div class="chat-actions">
                        <div id="chat-accept-app"></div>
                        <button class="btn small" type="button" disabled>
                            Передать
                        </button>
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
