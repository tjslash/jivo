@extends('layouts.index')

@section('content')
    <section class="page active">
        <h1>Чаты</h1>
        <div class="sub">
            Ваши диалоги с клиентами
        </div>
        <div class="filters">
            <select>
                <option>Все статусы</option>
                <option>Новые</option>
                <option>В работе</option>
                <option>Переданные</option>
                <option>Закрытые</option>
            </select>
            <select>
                <option>Все каналы</option>
                <option>Авито</option>
                <option>Дром.ру</option>
                <option>Сайт</option>
            </select>
            <select>
                <option>За сегодня</option>
                <option>За неделю</option>
                <option>За месяц</option>
            </select>
            <input
                type="text"
                placeholder="Поиск по имени или телефону"
            />
        </div>

        <div class="chat-wrap">
            <div class="panel chat-list">
                <div
                    class="chat-item active"
                    onclick="
                        selectChat(
                            this,
                            'Иван Петров',
                            'Авито',
                            '+7 999 123-45-67',
                        )
                    "
                >
                    <div class="avatar">ИП</div>
                    <div class="info">
                        <div class="name">
                            <span
                                class="status-dot s-new"
                            ></span
                            >Иван Петров
                        </div>
                        <div class="meta">
                            Авито • 2 мин назад
                        </div>
                    </div>
                </div>
                <div
                    class="chat-item"
                    onclick="
                        selectChat(
                            this,
                            'Мария Кузнецова',
                            'Дром.ру',
                            '+7 999 222-33-44',
                        )
                    "
                >
                    <div class="avatar">МК</div>
                    <div class="info">
                        <div class="name">
                            <span
                                class="status-dot s-active"
                            ></span
                            >Мария Кузнецова
                        </div>
                        <div class="meta">Дром.ру • 5 мин</div>
                    </div>
                </div>
                <div
                    class="chat-item"
                    onclick="
                        selectChat(
                            this,
                            'Пётр Сидоров',
                            'Сайт top-ctm.ru',
                            '+7 999 555-66-77',
                        )
                    "
                >
                    <div class="avatar">ПС</div>
                    <div class="info">
                        <div class="name">
                            <span
                                class="status-dot s-transferred"
                            ></span
                            >Пётр Сидоров
                        </div>
                        <div class="meta">Сайт • 1 ч</div>
                    </div>
                </div>
                <div
                    class="chat-item"
                    onclick="
                        selectChat(
                            this,
                            'Анна Лебедева',
                            'Авито',
                            '+7 999 888-99-00',
                        )
                    "
                >
                    <div class="avatar">АЛ</div>
                    <div class="info">
                        <div class="name">
                            <span
                                class="status-dot s-closed"
                            ></span
                            >Анна Лебедева
                        </div>
                        <div class="meta">Авито • закрыт</div>
                    </div>
                </div>
            </div>

            <!-- Диалог -->
            <div class="dialog">
                <div class="head">
                    <div>
                        <div class="title" id="chatTitle">
                            Иван Петров
                        </div>
                        <div class="sub" id="chatSub">
                            Авито • +7 999 123-45-67
                        </div>
                    </div>
                    <div
                        style="
                            display: flex;
                            gap: 8px;
                            flex-wrap: wrap;
                        "
                    >
                        <button
                            class="btn small primary"
                            id="acceptBtn"
                            onclick="acceptChat()"
                        >
                            Принять чат
                        </button>
                        <button
                            class="btn small"
                            onclick="openModal('modalTransfer')"
                        >
                            Передать
                        </button>
                        <button
                            class="btn small"
                            onclick="
                                alert(
                                    'Создание обращения в CRM itblag.ru',
                                )
                            "
                        >
                            Создать в CRM
                        </button>
                        <button
                            class="btn small danger"
                            onclick="closeChat()"
                        >
                            Закрыть
                        </button>
                    </div>
                </div>
                <div class="messages" id="messages">
                    <div class="msg in">
                        Здравствуйте, интересует ремонт
                        двигателя. Сколько будет стоить?
                        <div class="time">10:01</div>
                    </div>
                    <div class="msg out">
                        Добрый день! Уточните, пожалуйста,
                        модель автомобиля и год выпуска.
                        <div class="time">10:02 ✓✓</div>
                    </div>
                    <div class="msg in">
                        Toyota Camry, 2015
                        <span class="attach"
                            >📷 фото_авто.jpg</span
                        >
                        <div class="time">10:03</div>
                    </div>
                </div>
                <div class="composer">
                    <button
                        class="tool"
                        title="Прикрепить файл"
                    >
                        📎
                    </button>
                    <button class="tool" title="Фото">🖼</button>
                    <button class="tool" title="Голосовое">
                        🎤
                    </button>
                    <button class="tool" title="Геопозиция">
                        📍
                    </button>
                    <button class="tool" title="Стикер">
                        😊
                    </button>
                    <input
                        type="text"
                        id="msgInput"
                        placeholder="Введите сообщение…"
                        onkeydown="
                            if (event.key === 'Enter')
                                sendMsg();
                        "
                    />
                    <button
                        class="btn primary"
                        onclick="sendMsg()"
                    >
                        Отправить
                    </button>
                </div>
            </div>
        </div>
    </section>
@endsection
