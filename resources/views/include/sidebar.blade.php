<aside class="sidebar">
    <div class="brand">
        <span class="dot"></span>
        <span class="txt">jivo.itblag.ru</span>
    </div>
    <nav class="nav">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon" aria-hidden="true">🏠</span>
            <span class="txt">Дашборд</span>
        </a>
        @canany(collect(['chats.view.own', 'chats.view.department', 'chats.view.all']))
            <a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">💬</span>
                <span class="txt">Чаты</span>
                @if ($pendingAcceptanceChatCount > 0)
                    <span class="badge">{{ $pendingAcceptanceChatCount }}</span>
                @endif
            </a>
        @endcan
        @can('view', auth()->user())
            <a href="{{ route('profile.index') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">👤</span>
                <span class="txt">Профиль</span>
            </a>
        @endcan
        @hasanyrole('Администратор|РОП')
            <div class="nav-section">Настройки</div>
        @endhasanyrole
        @can('view-audit-logs')
            <a href="{{ route('audit-logs.index') }}" class="{{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">🧾</span>
                <span class="txt">Журнал действий</span>
            </a>
        @endcan
        @can('manage-settings')
            <a href="{{ route('settings.distribution-rules.index') }}" class="{{ request()->routeIs('settings.distribution-rules.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">⚙️</span>
                <span class="txt">Правила распределения</span>
            </a>
        @endcan
        @can('manage-notification-templates')
            <a href="{{ route('settings.notification-templates.index') }}" class="{{ request()->routeIs('settings.notification-templates.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">🔔</span>
                <span class="txt">Настройки оповещений</span>
            </a>
        @endcan
        @can('viewAny', App\Models\Department::class)
            <a href="{{ route('settings.departments.index') }}" class="{{ request()->routeIs('settings.departments.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">🏢</span>
                <span class="txt">Отделы</span>
            </a>
        @endcan
        @can('manage-access')
            <a href="{{ route('access.roles.index') }}" class="{{ request()->routeIs('access.*') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">🛡️</span>
                <span class="txt">Роли и права</span>
            </a>
        @endcan
        @can('test')
            <a href="{{ route('test') }}" class="{{ request()->routeIs('test') ? 'active' : '' }}">
                <span class="nav-icon" aria-hidden="true">🧪</span>
                <span class="txt">Виджет Jivo</span>
            </a>
        @endcan
    </nav>
    <div class="user">
        <b>{{ auth()->user()->name }}</b>
        <div style="margin-top: 5px;">
            <a href="{{ route('docs.index') }}" class="muted">Документация</a>
        </div>
        <div style="margin-top: 5px;">
            <a href="https://forms.yandex.ru/u/6ac32934902902d5015bd69a/" class="muted" target="_blank">Ошибки, идеи и предложения</a>
        </div>
    </div>
</aside>