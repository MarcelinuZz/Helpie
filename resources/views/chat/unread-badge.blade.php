<span class="unread-badge" @isset ($totalKey) data-chat-unread-total="{{ $totalKey }}" role="status" @else data-thread-unread @endisset @if (!$count) hidden @endif>
    <span data-unread-value aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
    <span class="visually-hidden" data-unread-description>{{ $count }} {{ str('unread message')->plural($count) }}</span>
</span>
