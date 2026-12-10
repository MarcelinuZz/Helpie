<span class="unread-badge" @if ($isTotal ?? false) data-chat-unread-total role="status" @else data-thread-unread @endif @if (!$count) hidden @endif>
    <span data-unread-value aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
    <span class="visually-hidden" data-unread-description>{{ $count }} {{ str('unread message')->plural($count) }}</span>
</span>
