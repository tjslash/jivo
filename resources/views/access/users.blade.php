@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('users') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Роли и права доступа</h1>
        <div class="sub">
            Управление ролями и правами доступа
        </div>

        <div
            id="access-users-app"
            data-csrf-token="{{ csrf_token() }}"
        ></div>
    </section>
@endsection
