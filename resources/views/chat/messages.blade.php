<div class="message-scroll" data-message-scroll role="log" aria-live="polite" aria-label="Chat messages" tabindex="0">
    @if ($messages->count() === 100)
        <button class="text-button older-messages" type="button" data-older-messages>Load earlier messages</button>
    @endif
    <div class="message-list" data-message-list>
        @forelse ($messages as $message)
            <div class="message {{ $message->user_id === $user->id ? 'mine' : '' }}" data-message-id="{{ $message->id }}">
                <p>{{ $message->body }}</p><time>{{ $message->created_at->format('g:i A') }}</time>
            </div>
        @empty
            <p class="thread-empty" data-empty-message>Say hello and let them know how you can help.</p>
        @endforelse
    </div>
</div>
<form action="{{ route('chat.send', $conversation) }}" method="post" class="message-form" data-message-form>
    @csrf
    <textarea name="body" rows="1" maxlength="2000" placeholder="Write a message…" aria-label="Write a message" required></textarea>
    <button class="button primary" type="submit" aria-label="Send message"><i class="bi bi-send" aria-hidden="true"></i><span>Send</span></button>
</form>
<p class="message-error" data-message-error role="status" hidden></p>
