<nav id="sidebar" aria-label="Main Navigation">
    <div class="content-header bg-primary">
        <a class="fw-semibold text-white tracking-wide" href="index.html">
            <span class="smini-visible">
                J<span class="opacity-75">чат</span>
            </span>
            <span class="smini-hidden">
                J<span class="opacity-75">ivo</span>
                <span class="fw-normal">Чат</span>
            </span>
        </a>
        <div>
            <a class="d-lg-none text-white ms-2" data-toggle="layout" data-action="sidebar_close" href="javascript:void(0)">
                <i class="fa fa-times-circle"></i>
            </a>
        </div>
    </div>
    <div class="js-sidebar-scroll">
        <div class="content-side">
            <div class="block pull-x">
                <div id="chat-sidebar-app" data-api-url="{{ route('api.v1.chats.index') }}"></div>
            </div>
        </div>
    </div>
</nav>