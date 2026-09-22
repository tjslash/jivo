@extends('layouts.index')
<div class="block hero flex-column mb-0 bg-body-dark">
    <div class="block-header w-100 bg-body-dark" style="min-height: 68px;">
    <h3 class="block-title">
        <img class="img-avatar img-avatar32" src="images/avatar.jpg" alt="">
        <a class="fs-sm fw-semibold ms-2" href="javascript:void(0)">Lisa Smith</a>
    </h3>
    <div class="block-options">
        <button type="button" class="btn-block-option">
        <i class="fa fa-cog"></i>
        </button>
        <button type="button" class="btn-block-option d-lg-none" data-toggle="layout" data-action="sidebar_toggle">
        <i class="fa fa-users"></i>
        </button>
    </div>
    </div>
    <div class="js-chat-messages block-content block-content-full text-break overflow-y-auto w-100 flex-grow-1 px-lg-8 px-xlg-10 bg-body" data-chat-id="5"></div>
    <div class="js-chat-form block-content p-3 w-100 d-flex align-items-center bg-body-dark" style="min-height: 70px; height: 70px;">
    <form class="w-100" action="db_chat.html" method="POST">
        <div class="input-group dropup">
        <button type="button" class="btn btn-link d-sm-none" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-plus"></i>
        </button>
        <div class="dropdown-menu">
            <a class="dropdown-item" href="javascript:void(0)">
            <i class="fa fa-file-alt fa-fw me-1"></i> Upload File
            </a>
            <a class="dropdown-item" href="javascript:void(0)">
            <i class="fa fa-image fa-fw me-1"></i> Upload Image
            </a>
            <a class="dropdown-item" href="javascript:void(0)">
            <i class="fa fa-microphone-alt fa-fw me-1"></i> Record Audio
            </a>
            <a class="dropdown-item" href="javascript:void(0)">
            <i class="fa fa-smile fa-fw me-1"></i> Add Stickers
            </a>
        </div>
        <button type="button" class="btn btn-link d-none d-sm-inline-block">
            <i class="fa fa-file-alt"></i>
        </button>
        <button type="button" class="btn btn-link d-none d-sm-inline-block">
            <i class="fa fa-image"></i>
        </button>
        <button type="button" class="btn btn-link d-none d-sm-inline-block">
            <i class="fa fa-microphone-alt"></i>
        </button>
        <button type="button" class="btn btn-link d-none d-sm-inline-block">
            <i class="fa fa-smile"></i>
        </button>
        <input type="text" class="js-chat-input form-control form-control-alt border-0 bg-transparent" data-target-chat-id="5" placeholder="Type a message..">
        <button type="submit" class="btn btn-link">
            <i class="fab fa-telegram-plane opacity-50"></i>
            <span class="d-none d-sm-inline ms-1 fw-semibold">Send</span>
        </button>
        </div>
    </form>
    </div>
</div>