<aside class="sidebar">
    <div class="brand">
        <span class="dot"></span>
        <span class="txt">jivo.itblag.ru</span>
    </div>
    <nav class="nav">
        <a href="{{ route('dashboard') }}" data-page="dashboard" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="txt">Дашборд</span>
        </a>
        <a href="#" data-page="chats" class="{{ request()->routeIs('chats') ? 'active' : '' }}">
            <span class="txt">Чаты</span>
            <span class="badge">3</span>
        </a>
        <a href="#" data-page="stats" class="{{ request()->routeIs('stats') ? 'active' : '' }}">
            <span class="txt">Статистика</span>
        </a>
        <a href="#" data-page="journal" class="{{ request()->routeIs('journal') ? 'active' : '' }}">
            <span class="txt">Журнал</span>
        </a>
        <a href="#" data-page="settings" class="{{ request()->routeIs('settings') ? 'active' : '' }}">
            <span class="txt">Настройки</span>
        </a>
        @can('manage-access')
            <a href="{{ route('access.roles.index') }}" class="{{ request()->routeIs('access.*') ? 'active' : '' }}">
                <span class="txt">Роли и права</span>
            </a>
        @endcan
        <a href="#" data-page="profile" class="{{ request()->routeIs('profile') ? 'active' : '' }}">
            <span class="txt">Профиль</span>
        </a>
    </nav>
    <div class="user">
        <b>{{ auth()->user()->name }}</b>
        {{ auth()->user()->position }} • Отдел «Ремонт»
    </div>
</aside>