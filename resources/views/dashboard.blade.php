@extends('layouts.index')
@section('content')
    <div
        id="dashboard-app"
        data-api-url="{{ route('api.v1.dashboard.index') }}"
        data-status-url-template="{{ route('api.v1.dashboard.managers.status', ['user' => '__USER_ID__']) }}"
        data-chat-url="{{ route('chat.index') }}"
        data-csrf-token="{{ csrf_token() }}"
    ></div>
@endsection

@section('navigation')
    {{ Breadcrumbs::render('dashboard') }}
@endsection