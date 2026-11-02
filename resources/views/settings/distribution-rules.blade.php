@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('distribution-rules') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Правила распределения</h1>
        <div class="sub">
            Определяйте порядок применения условий и назначение обращений сотрудникам.
        </div>

        <div
            id="distribution-rules-app"
            data-csrf-token="{{ csrf_token() }}"
        ></div>
    </section>
@endsection
