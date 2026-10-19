@extends('layouts.index')

@section('content')
    <section class="page active">
        <h1>Чаты</h1>
        <div class="sub">Ваши диалоги с клиентами</div>

        <div class="filters">
            <select aria-label="Фильтр по статусу" disabled>
                <option>Все статусы</option>
                <option>Новые</option>
                <option>В работе</option>
                <option>Переданные</option>
                <option>Закрытые</option>
            </select>
            <select aria-label="Фильтр по каналу" disabled>
                <option>Все каналы</option>
                <option>Авито</option>
                <option>Дром.ру</option>
                <option>Сайт</option>
            </select>
            <select aria-label="Фильтр по периоду" disabled>
                <option>За сегодня</option>
                <option>За неделю</option>
                <option>За месяц</option>
            </select>
            <input
                type="text"
                placeholder="Поиск по имени или телефону"
                aria-label="Поиск по имени или телефону"
                disabled
            />
        </div>

        <div class="chat-wrap">
            <div class="panel chat-list">
                <div
                    id="chat-sidebar-app"
                    data-api-url="{{ route('api.v1.chats.index') }}"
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
                        <button class="btn small primary" type="button" disabled>
                            Принять чат
                        </button>
                        <button class="btn small" type="button" disabled>
                            Передать
                        </button>
                        <button class="btn small" type="button" disabled>
                            Создать в CRM
                        </button>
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
