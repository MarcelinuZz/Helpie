<article class="place-detail">
    @if ($place->photos->isNotEmpty())
        <div class="detail-gallery" data-gallery>
            <div class="detail-photos" aria-label="Photos of {{ $place->name }}" data-gallery-strip>
                @foreach ($place->photos as $photo)
                    <img src="{{ route('places.photo', [$place, $photo]) }}" alt="{{ $place->name }} photo {{ $loop->iteration }}" width="768" height="512" @unless($loop->first) loading="lazy" @endunless>
                @endforeach
            </div>
            @if ($place->photos->count() > 1)
                <div class="gallery-controls button-row">
                    <button class="icon-button" type="button" aria-label="Previous photo" data-photo-step="-1"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button class="icon-button" type="button" aria-label="Next photo" data-photo-step="1"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
            @endif
        </div>
    @endif
    <div class="detail-content">
        <div class="button-row">
            <span class="tag green">{{ $place->category }}</span>
            @if ($place->demo)<span class="tag amber">Demo listing</span>@endif
            @if ($place->status !== 'approved')<span class="tag amber">Awaiting approval</span>@endif
        </div>
        <h2>{{ $place->name }}</h2>
        <p class="detail-location"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ collect([$place->address, $place->location_label])->unique()->implode(' · ') }}</p>
        <p class="pre-line">{{ $place->description }}</p>
        <div class="detail-needs"><i class="bi bi-box2-heart" aria-hidden="true"></i><div><strong>What they need</strong><p>{{ $place->needs }}</p></div></div>
        @if ($place->status === 'pending' && auth()->user()?->isAdmin())
            <p><strong>Contact number</strong> · {{ $place->phone }}</p>
        @endif
        <div class="button-row detail-actions">
            @if ($place->status === 'approved')
                @auth
                    @if (auth()->id() !== $place->user_id)
                        <form method="post" action="{{ route('chat.start', $place) }}">
                            @csrf
                            <button type="submit" class="button primary"><i class="bi bi-chat-dots" aria-hidden="true"></i> Start chatting</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login', ['place' => $place->id]) }}" class="button primary"><i class="bi bi-chat-dots" aria-hidden="true"></i> Sign in to chat</a>
                @endauth
                @if ($place->accepts_money && $place->qr)
                    @include('places.qr-button', ['place' => $place])
                @endif
            @endif
        </div>
    </div>
</article>
