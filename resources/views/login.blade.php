@extends('layouts.login')
<div class="login-screen">
    <div class="login-card">
        <h1>jivo.itblag.ru</h1>
        <p>
            Вход в сервис управления диалогами с клиентами. 
            Авторизация по токену CRM https://itblag.ru.
        </p>
        @if (auth()->check())
            <p>Вы вошли как {{ auth()->user()->name }}.</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn primary" type="submit">Выйти</button>
            </form>
        @else
            @error('crm')
                <p role="alert">{{ $message }}</p>
            @enderror
            <a class="btn primary" href="{{ route('auth.crm.start') }}">
                Войти через CRM
            </a>
        @endif
        <p style="margin-top: 18px; font-size: 12px">
            Нет доступа? Обратитесь к администратору сервиса.
        </p>
    </div>
</div>