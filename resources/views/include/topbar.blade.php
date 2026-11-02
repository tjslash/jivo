<div class="topbar">
    <div class="crumbs">
        @hasSection('navigation')
            @yield('navigation')
        @endif
    </div>
    <div class="actions">
        @if ($pendingAcceptanceChatCount > 0)
            <a class="icon-btn" title="Уведомления" href="{{ route('chat.index') }}">
                🔔 <span class="badge">{{ $pendingAcceptanceChatCount }}</span>
            </a>
        @endif
        <a class="icon-btn topbar-profile-action" href="{{ route('profile.index') }}">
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