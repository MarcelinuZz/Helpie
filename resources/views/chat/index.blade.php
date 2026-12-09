@extends('layout.master')
@section('title', $inbox ? 'Place inbox' : 'Chat')
@section('content')
    <section class="page-block">
        <div class="page-heading"><h1>{{ $inbox ? 'Place inbox' : 'Chat' }}</h1><p>{{ $inbox ? 'Messages from people who want to help your place.' : 'Talk to your friends, ask what they need, and plan a visit.' }}</p></div>
        <div class="chat-shell {{ $conversation ? 'has-thread' : '' }}">
            <aside class="chat-rail">
                <div class="rail-heading">
                    <h2>{{ $inbox ? 'Incoming chats' : 'Friends' }}</h2>
                    @if ($inbox)<a class="back-link" href="{{ route('chat.index') }}">All chats</a>@endif
                </div>
                @forelse ($conversations as $friend)
                    <a class="person-link" href="{{ route('chat.show', ['conversation' => $friend, 'inbox' => $inbox ? 1 : null]) }}"
                        data-thread-link="{{ $friend->id }}" @if($conversation?->id === $friend->id) aria-current="page" @endif>
                        @include('layout.avatar', ['avatarName' => $friend->labelFor($user->id), 'avatarUrl' => $friend->pictureFor($user->id)])
                        <span><strong>{{ $friend->labelFor($user->id) }}</strong><small data-thread-preview>{{ $friend->latestMessage?->body ?? 'Start a conversation' }}</small></span>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                @empty
                    <p class="rail-empty">{{ $inbox ? 'No messages yet.' : 'Friends appear here when you start a chat.' }}</p>
                    @unless($inbox)<a class="button outline rail-action" href="{{ route('home') }}#discover">Explore places</a>@endunless
                @endforelse
            </aside>
            @if ($conversation)
                <section class="chat-thread" data-chat-thread data-id="{{ $conversation->id }}" data-history="{{ route('chat.history', $conversation) }}">
                    <header class="thread-head">
                        <a class="icon-button mobile-thread-back" href="{{ route('chat.index', $inbox ? ['inbox' => 1] : []) }}" aria-label="Back to friends"><i class="bi bi-arrow-left"></i></a>
                        @include('layout.avatar', ['avatarName' => $conversation->labelFor($user->id), 'avatarUrl' => $conversation->pictureFor($user->id)])
                        <div class="thread-person"><h2>{{ $conversation->labelFor($user->id) }}</h2>
                            <span data-live-label>Connecting…</span>
                            @if ($conversation->kind === 'review')<span> · Place review</span>@endif
                        </div>
                        <button class="icon-button" type="button" data-start-call="audio" data-call-name="{{ $conversation->labelFor($user->id) }}" aria-label="Voice call" title="Voice call"><i class="bi bi-telephone"></i></button>
                        <button class="icon-button" type="button" data-start-call="video" data-call-name="{{ $conversation->labelFor($user->id) }}" aria-label="Video call" title="Video call"><i class="bi bi-camera-video"></i></button>
                    </header>
                    <div class="thread-tools button-row">
                        @if ($conversation->kind === 'place' && $user->id === $conversation->visitor_id && $conversation->place->accepts_money && $conversation->place->qr)
                            @include('places.qr-button', ['place' => $conversation->place])
                        @endif
                        <button class="button outline" type="button" data-open-dialog="appointment-dialog"><i class="bi bi-calendar-plus" aria-hidden="true"></i> Make an appointment</button>
                    </div>
                    @include('chat.messages')
                </section>
                <dialog id="appointment-dialog" class="modal-shell appointment-dialog" aria-labelledby="appointment-title">
                    <button class="icon-button modal-close" type="button" data-close aria-label="Close appointment"><i class="bi bi-x-lg"></i></button>
                    <span class="section-icon"><i class="bi bi-calendar-plus" aria-hidden="true"></i></span>
                    <h2 id="appointment-title">Make an appointment</h2>
                    <p>{{ $conversation->labelFor($user->id) }} will see it in their schedule.</p>
                    @include('layout.errors')
                    <form method="post" action="{{ route('appointments.store', $conversation) }}" class="field-list">
                        @csrf
                        <label class="field">What are you meeting for?<input name="title" value="{{ old('title') }}" maxlength="100" required></label>
                        <label class="field">Date and time<input type="datetime-local" name="starts_at" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('starts_at') }}" required><small>Western Indonesian Time (WIB)</small></label>
                        <label class="field">Meeting location<input name="location" value="{{ old('location') }}" maxlength="160" required></label>
                        <label class="field">Notes <small>(optional)</small><textarea name="notes" rows="2" maxlength="800">{{ old('notes') }}</textarea></label>
                        <button class="button primary" type="submit">Save appointment <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </form>
                </dialog>
                @if ($errors->any())<span hidden data-reopen-dialog="appointment-dialog"></span>@endif
            @else
                <div class="thread-placeholder empty-state">
                    <span class="section-icon"><i class="bi bi-chat-heart" aria-hidden="true"></i></span>
                    <h2>Open a conversation</h2><p>Choose a friend to see your messages.</p>
                </div>
            @endif
        </div>
    </section>
@endsection

