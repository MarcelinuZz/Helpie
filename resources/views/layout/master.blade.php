<!doctype html>
<html lang="en" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#faf8f1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Find people and places that need a hand. Give supplies, donate, or arrange a visit through Helpie.">
    <meta property="og:title" content="Helpie">
    <meta property="og:description" content="Find a place that needs a hand and give what you can.">
    <meta property="og:image" content="{{ asset('media/hero.webp') }}">
    <title>@yield('title', 'Home') · Helpie</title>
    <link rel="icon" href="{{ asset('media/logo.webp') }}" type="image/webp">
    @vite('resources/js/app.js')
</head>
<body>
    @include('layout.background')
    <a class="skip-link" href="#main-content">Skip to content</a>
    @include('layout.header')
    <main id="main-content" class="shell @yield('main-class')">
        @if (session('status'))
            <div class="notice success" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i>{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
    @include('layout.footer')
    <div class="toast-message" data-toast role="status" hidden></div>
    <dialog class="modal-shell qr-dialog" data-qr-dialog aria-labelledby="qr-title">
        <button class="icon-button modal-close" type="button" data-close aria-label="Close donation"><i class="bi bi-x-lg"></i></button>
        <span class="section-icon"><i class="bi bi-qr-code" aria-hidden="true"></i></span>
        <h2 id="qr-title">Give a money donation</h2>
        <p data-qr-name></p>
        <div data-qr-visual></div>
        <p class="small-text" data-qr-note>Scan with a compatible banking or wallet app. Confirm the recipient before sending.</p>
    </dialog>
    @auth
        <div id="realtime-config" hidden data-user="{{ auth()->id() }}"
            data-key="{{ config('broadcasting.connections.reverb.key') }}"
            data-host="{{ config('broadcasting.connections.reverb.options.host') }}"
            data-port="{{ config('broadcasting.connections.reverb.options.port') }}"
            data-tls="{{ config('broadcasting.connections.reverb.options.useTLS') ? '1' : '0' }}"
            data-auth-url="{{ url('/broadcasting/auth') }}"
            data-unread-url="{{ route('chat.unread') }}"
            data-chat-root="{{ url('/chat') }}"
            data-ice="{{ json_encode(config('helpie.ice_servers')) }}"></div>
        @if (request()->routeIs('chat.index', 'chat.show'))
            <dialog class="modal-shell call-dialog" data-call-dialog aria-labelledby="call-title">
                <span class="section-icon"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                <h2 id="call-title">Call</h2>
                <p data-call-status aria-live="polite"></p>
                <div class="call-video" data-call-video hidden>
                    <video data-remote-video autoplay playsinline aria-label="Remote camera"></video>
                    <video data-local-video autoplay muted playsinline aria-label="Your camera preview"></video>
                </div>
                <audio data-call-audio autoplay></audio>
                <div class="button-row justify-content-center">
                    <button type="button" class="button primary" data-accept-call hidden><i class="bi bi-telephone-inbound"></i> Accept</button>
                    <button type="button" class="button danger" data-end-call><i class="bi bi-telephone-x"></i> <span>End call</span></button>
                </div>
            </dialog>
        @endif
    @endauth
</body>
</html>

