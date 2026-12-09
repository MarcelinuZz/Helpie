<span class="avatar {{ $avatarClass ?? '' }}" aria-hidden="true">
    @if ($avatarUrl)
        <img src="{{ $avatarUrl }}" alt="" width="46" height="46">
    @else
        {{ mb_strtoupper(mb_substr($avatarName, 0, 1)) }}
    @endif
</span>
