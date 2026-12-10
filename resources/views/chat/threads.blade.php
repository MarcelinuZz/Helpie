@forelse ($conversations as $friend)
    <a class="person-link" href="{{ route('chat.show', ['conversation' => $friend, 'inbox' => $inbox ? 1 : null]) }}"
        data-thread-link="{{ $friend->id }}" @if ($selectedId === $friend->id) aria-current="page" @endif>
        @include('layout.avatar', ['avatarName' => $friend->labelFor($user->id), 'avatarUrl' => $friend->pictureFor($user->id)])
        <span><strong>{{ $friend->labelFor($user->id) }}</strong><small data-thread-preview>{{ $friend->latestMessage?->body ?? 'Start a conversation' }}</small></span>
        @include('chat.unread-badge', ['count' => $unreadCounts->get($friend->id, 0)])
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
    </a>
@empty
    <p class="rail-empty">{{ $inbox ? 'No messages yet.' : 'Friends appear here when you start a chat.' }}</p>
    @unless($inbox)<a class="button outline rail-action" href="{{ route('home') }}#discover">Explore places</a>@endunless
@endforelse
