@extends('layouts.index')
<div class="block hero flex-column mb-0 bg-body-dark">
    <div class="block-header w-100 bg-body-dark" style="min-height: 68px;">
        <h3 id="chat-header" class="block-title" data-default-name="Выберите чат">
            <img class="img-avatar img-avatar32" src="images/avatar.jpg" alt="">
            <a class="fs-sm fw-semibold ms-2" href="javascript:void(0)">Выберите чат</a>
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
    <div
        id="chat-messages-app"
        class="js-chat-messages block-content block-content-full text-break overflow-y-auto w-100 flex-grow-1 px-lg-8 px-xlg-10 bg-body"
        data-api-url="{{ url('/api/v1/chats/__CHAT_ID__/messages') }}"
        data-retry-url="{{ route('api.v1.jivo.message.retry', ['message' => '__MESSAGE_ID__']) }}"
    ></div>
    <div id="chat-composer-app" class="js-chat-form block-content p-3 w-100 d-flex align-items-center bg-body-dark" data-send-url="{{ route('api.v1.jivo.chat.send', ['chat' => '__CHAT_ID__']) }}" style="min-height: 70px; height: 70px;"></div>
</div>
<!-- <script src="//code.jivo.ru/widget/xDT3gG3J50" async></script> -->
