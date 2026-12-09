@extends('layout.master')
@section('main-class', 'auth-page')
@section('content')
    <section class="auth-frame">
        <div class="auth-image">
            <img src="{{ asset('media/hero.webp') }}" alt="Neighbors prepare a donation box" width="768" height="512">
        </div>
        <div class="auth-form">
            @yield('auth-content')
        </div>
    </section>
@endsection
