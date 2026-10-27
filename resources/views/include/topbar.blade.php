<div class="topbar">
    <div class="crumbs">
        jivo.itblag.ru / <b id="crumb">Дашборд</b>
    </div>
    <div class="actions">
        <button class="icon-btn" title="Уведомления">
            🔔 3
        </button>
        <a class="icon-btn" href="{{ route('profile.index') }}">
            👤 {{ auth()->user()->name }}
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="icon-btn" href="{{ route('logout') }}">
                Выйти
            </button>
        </form>
    </div>
</div>