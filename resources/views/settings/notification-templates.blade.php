@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('notification-settings') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Настройки оповещений</h1>
        <div class="sub">
            Создавайте шаблоны для каналов и тем оповещений.
        </div>

        <div
            id="notification-templates-app"
            data-csrf-token="{{ csrf_token() }}"
        ></div>
    </section>
@endsection
