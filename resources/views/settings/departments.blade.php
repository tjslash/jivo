@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('departments') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Отделы</h1>
        <div class="sub">
            Управляйте отделами, руководителями и составом сотрудников.
        </div>

        <div
            id="departments-app"
            data-csrf-token="{{ csrf_token() }}"
        ></div>
    </section>
@endsection
