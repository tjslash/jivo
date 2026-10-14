@extends('layouts.index')
@section('content')
    <section class="page active" id="page-dashboard">
        <h1>Дашборд</h1>
        <div class="sub">
            Сводка по вашим диалогам за сегодня
        </div>

        <div class="cards">
            <div class="card">
                <div class="label">Новые обращения</div>
                <div class="value">5</div>
            </div>
            <div class="card">
                <div class="label">Активные диалоги</div>
                <div class="value green">3</div>
            </div>
            <div class="card">
                <div class="label">Закрыто сегодня</div>
                <div class="value">12</div>
            </div>
            <div class="card">
                <div class="label">Средняя оценка</div>
                <div class="value warn">4.7</div>
            </div>
        </div>

        <div class="panel">
            <div class="head">
                Активные чаты
                <button class="btn small" onclick="go('chats')">
                    Все чаты →
                </button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Клиент</th>
                        <th>Канал</th>
                        <th>Статус</th>
                        <th>Время</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Иван Петров</td>
                        <td>Авито</td>
                        <td>
                            <span
                                class="status-dot s-new"
                            ></span
                            >Новый
                        </td>
                        <td>2 мин назад</td>
                        <td>
                            <button
                                class="btn small primary"
                                onclick="go('chats')"
                            >
                                Открыть
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td>Мария Кузнецова</td>
                        <td>Дром.ру</td>
                        <td>
                            <span
                                class="status-dot s-active"
                            ></span
                            >В работе
                        </td>
                        <td>5 мин</td>
                        <td>
                            <button
                                class="btn small"
                                onclick="go('chats')"
                            >
                                Открыть
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td>Пётр Сидоров</td>
                        <td>Сайт top-ctm.ru</td>
                        <td>
                            <span
                                class="status-dot s-transferred"
                            ></span
                            >Передан
                        </td>
                        <td>1 ч</td>
                        <td>
                            <button
                                class="btn small"
                                onclick="go('chats')"
                            >
                                Открыть
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="panel">
            <div class="head">Статус доступности</div>
            <div class="body">
                <div class="status-toggle" id="statusToggle">
                    <div
                        class="opt active"
                        onclick="setStatus(this)"
                    >
                        Доступен
                    </div>
                    <div class="opt" onclick="setStatus(this)">
                        Пауза
                    </div>
                    <div class="opt" onclick="setStatus(this)">
                        Отпуск
                    </div>
                    <div class="opt" onclick="setStatus(this)">
                        Больничный
                    </div>
                </div>
                <p
                    class="muted"
                    style="font-size: 12.5px; margin: 12px 0 0"
                >
                    В статусе «Отпуск» и «Больничный» новые
                    обращения не назначаются.
                </p>
            </div>
        </div>
    </section>
@endsection
