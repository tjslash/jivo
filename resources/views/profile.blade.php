@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('profile') }}
@endsection

@section('content')
    <section class="page active">
        <div class="small-hide">
            <h1>Профиль</h1>
            <div class="sub">
                Личные данные и настройки аккаунта
            </div>
        </div>
        <div
            id="profile-app"
            data-csrf-token="{{ csrf_token() }}"
        ></div>
    </section>
@endsection
