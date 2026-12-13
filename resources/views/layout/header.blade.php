@php
    $viewer = auth()->user();
    $unreadSummary = $unreadSummary ?? $viewer?->unreadChatSummary();
    $isAdmin = $viewer?->isAdmin() ?? false;
    $hasPlace = $viewer && !$isAdmin && $viewer->place !== null;
    $inPlaceChat = ($inbox ?? false) && request()->routeIs('chat.index', 'chat.show');
    $placeLabel = $isAdmin ? 'Place Requests' : ($hasPlace ? 'Your Place' : 'Register Place');
    $placeRoute = $isAdmin ? 'requests.index' : 'places.mine';
    $nav = [
        ['home', 'Home', 'house-door', 'home'],
        ['chat.index', 'Chat', 'chat-dots', 'chat.*'],
        ['schedule.index', 'Schedule', 'calendar-week', 'schedule.*'],
        [$placeRoute, $placeLabel, $isAdmin ? 'clipboard-check' : 'geo-alt', $placeRoute],
    ];
@endphp
<header class="masthead">
    <div class="shell header-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="Helpie home">
            <img src="{{ asset('media/logo.webp') }}" width="38" height="38" alt="">
            <span>helpie<span class="brand-period">.</span></span>
        </a>
        <button type="button" class="icon-button nav-toggle" aria-label="Open navigation" aria-controls="main-nav" aria-expanded="false" data-nav-toggle><i class="bi bi-list"></i></button>
        <nav id="main-nav" class="main-nav" aria-label="Main navigation">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}" @if ($inPlaceChat ? $route === $placeRoute : request()->routeIs($pattern)) aria-current="page" @endif>
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}
                    @if ($viewer && $route === 'chat.index')
                        @include('chat.unread-badge', ['count' => $unreadSummary['chatTotal'], 'totalKey' => 'chatTotal'])
                    @elseif ($hasPlace && $route === $placeRoute)
                        @include('chat.unread-badge', ['count' => $unreadSummary['placeTotal'], 'totalKey' => 'placeTotal'])
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="account-tools">
            @auth
                <a class="profile-link" aria-label="Your profile" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit')) aria-current="page" @endif>
                    @include('layout.avatar', ['avatarName' => $viewer->name, 'avatarUrl' => $viewer->avatar_url])
                    <span>{{ str($viewer->name)->before(' ')->limit(16) }}</span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            @else
                <a class="button subtle" href="{{ route('login') }}">Sign in <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            @endauth
        </div>
    </div>
</header>

