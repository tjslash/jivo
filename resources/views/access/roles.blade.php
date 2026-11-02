@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('roles-and-permissions') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Роли и права доступа</h1>
        <div class="sub">
            Управление ролями и правами доступа
        </div>

        <div
            id="access-roles-app"
            data-csrf-token="{{ csrf_token() }}"
        ></div>
    </section>
@endsection
