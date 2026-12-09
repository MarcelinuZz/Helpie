@extends('auth.frame')
@section('title', 'Verify your email')
@section('auth-content')
    @if ($localPreview)
        <h1>Verify your account</h1>
        <p>Local demo mode shows the verification code here. It expires in 10 minutes.</p>
        @if ($localCode)
            <div class="local-otp">
                <span>Demo verification code</span><code>{{ $localCode }}</code>
            </div>
        @else
            <p>Use the code you received on this screen or request a new code.</p>
        @endif
    @else
        <h1>Check your email</h1>
        <p>Enter the six-digit code sent to <strong class="wrap-text">{{ $email }}</strong>. It expires in 10 minutes.</p>
    @endif
    @include('layout.errors')
    <form method="post" action="{{ route('register.verify') }}" class="field-list">
        @csrf
        <label class="field">Verification code<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus></label>
        <button class="button primary" type="submit">Verify and join <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <div class="button-row auth-alt">
        <form method="post" action="{{ route('register.resend') }}">@csrf <button class="text-button" type="submit">Resend code</button></form>
        <a class="back-link" href="{{ route('register') }}">Change email</a>
    </div>
@endsection
