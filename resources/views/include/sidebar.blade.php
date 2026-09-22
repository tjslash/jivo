<nav id="sidebar" aria-label="Main Navigation">
    <div class="content-header bg-primary">
        <a class="fw-semibold text-white tracking-wide" href="index.html">
            <span class="smini-visible">
                D<span class="opacity-75">x</span>
            </span>
            <span class="smini-hidden">
                Dash<span class="opacity-75">mix</span>
                <span class="fw-normal">Chat</span>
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
            <form class="push" action="db_chat.html" method="POST" onsubmit="return false;">
                <div class="input-group">
                    <input class="form-control form-control-alt" placeholder="Search People..">
                    <span class="input-group-text input-group-text-alt">
                        <i class="fa fa-fw fa-search"></i>
                    </span>
                </div>
            </form>
            <div class="block pull-x">
                <div class="block-content block-content-sm block-content-full bg-body-light">
                    <span class="text-uppercase fs-sm fw-bold">Online</span>
                </div>
                <div class="block-content px-0">
                    <ul class="nav-items">
                        <li>
                            <a class="d-flex py-2" href="javascript:void(0)">
                                <div class="flex-shrink-0 mx-3 overlay-container">
                                    <img class="img-avatar img-avatar48" src="images/avatar.jpg" alt="">
                                    <span class="overlay-item item item-tiny item-circle border border-2 border-white bg-success"></span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">Andrea Gardner</div>
                                    <div class="fs-sm text-muted">Photographer</div>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="block-content block-content-sm block-content-full bg-body-light">
                    <span class="text-uppercase fs-sm fw-bold">Offline</span>
                </div>
                <div class="block-content px-0">
                    <ul class="nav-items">
                        <li>
                            <a class="d-flex py-2" href="javascript:void(0)">
                                <div class="flex-shrink-0 mx-3 overlay-container">
                                    <img class="img-avatar img-avatar48" src="images/avatar.jpg" alt="">
                                    <span class="overlay-item item item-tiny item-circle border border-2 border-white bg-muted"></span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">Carl Wells</div>
                                    <div class="fw-normal fs-sm text-muted">Teacher</div>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>