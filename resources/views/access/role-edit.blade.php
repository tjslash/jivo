@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('roles-and-permissions.edit', $roleId) }}
@endsection

@section('content')
    <section class="page active">
        <h1>Роли и права доступа</h1>
        <div class="sub">
            Управление ролями и правами доступа
        </div>

        <div
            id="access-role-edit-app"
            data-csrf-token="{{ csrf_token() }}"
            data-role-id="{{ $roleId }}"
        ></div>
    </section>
@endsection
