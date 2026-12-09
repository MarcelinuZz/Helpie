@extends('auth.frame')
@section('title', 'Create an account')
@section('auth-content')
    <h1>Join Helpie</h1>
    <p>Connect with places that need support or register a place of your own.</p>
    @include('layout.errors')
    <form method="post" action="{{ route('register') }}" class="field-list">
        @csrf
        <label class="field">Full name<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="80" required autofocus></label>
        <label class="field">Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
        <label class="field">Password <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required><small>Use at least 8 characters.</small></label>
        <label class="field">Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        @if ($localPreview)
            <p class="field-note">For this localhost demo, the code appears on the next screen.</p>
        @endif
        <button type="submit" class="button primary">{{ $localPreview ? 'Get verification code' : 'Send verification code' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="auth-alt">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
