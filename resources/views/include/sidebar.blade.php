<aside class="sidebar">
    <div class="brand">
        <span class="dot"></span>
        <span class="txt">jivo.itblag.ru</span>
    </div>
    <nav class="nav" id="mainNav">
        <a href="#" data-page="dashboard" class="active">
            <span class="txt">Дашборд</span>
        </a>
        <a href="#" data-page="chats">
            <span class="txt">Чаты</span>
            <span class="badge">3</span>
        </a>
        <a href="#" data-page="stats">
            <span class="txt">Статистика</span>
        </a>
        <a href="#" data-page="journal">
            <span class="txt">Журнал</span>
        </a>
        <a href="#" data-page="settings">
            <span class="txt">Настройки</span>
        </a>
        <a href="#" data-page="profile">
            <span class="txt">Профиль</span>
        </a>
    </nav>
    <div class="user">
        <b>{{ auth()->user()->name }}</b>
        {{ auth()->user()->position }} • Отдел «Ремонт»
    </div>
</aside>