@extends('layouts.index')

@section('navigation')
    {{ Breadcrumbs::render('test') }}
@endsection

@section('content')
    <section class="page active">
        <h1>Тестовый раздел</h1>
        <div class="sub">
            Тестовый раздел в котором отображается виджет "Jivo" для тестирования чата
        </div>
        <script src="//code.jivo.ru/widget/xDT3gG3J50" async></script>
    </section>
@endsection
