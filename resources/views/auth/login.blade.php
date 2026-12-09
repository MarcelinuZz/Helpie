@extends('auth.frame')
@section('title', 'Sign in')
@section('auth-content')
    <h1>Welcome back</h1>
    <p>Sign in to chat with places and plan your next visit.</p>
    @include('layout.errors')
    <form method="post" action="{{ route('login') }}" class="field-list">
        @csrf
        @if ($chatPlace)
            <input type="hidden" name="chat_place" value="{{ $chatPlace }}">
        @endif
        <label class="field">Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
        <label class="field">Password<input type="password" name="password" autocomplete="current-password" required></label>
        <label class="check-line"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button type="submit" class="button primary">Sign in <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="auth-alt">New to Helpie? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
