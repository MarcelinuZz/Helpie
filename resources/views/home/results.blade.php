<div class="place-list">
    @forelse ($places as $place)
        <article class="place-listing">
            <div class="place-listing-content">
                <div class="place-image" @if ($place->photos->count() > 1) data-place-gallery @endif>
                    <img src="{{ $place->cover_url }}" width="768" height="512" loading="{{ $loop->first ? 'eager' : 'lazy' }}" alt="{{ $place->name }}">
                    @if ($place->photos->count() > 1)
                        <div class="listing-gallery-controls" role="group" aria-label="Photos of {{ $place->name }}">
                            <button type="button" class="gallery-arrow" data-listing-step="-1" aria-label="Previous photo">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </button>
                            @foreach ($place->photos as $photo)
                                <button type="button" class="gallery-dot" data-listing-photo="{{ route('places.photo', [$place, $photo]) }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="Photo {{ $loop->iteration }} of {{ $loop->count }}"></button>
                            @endforeach
                            <button type="button" class="gallery-arrow" data-listing-step="1" aria-label="Next photo">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </button>
                            <span class="visually-hidden" role="status" data-gallery-status></span>
                        </div>
                    @endif
                </div>
                <div class="place-body">
                    <div class="place-meta">
                        <span class="place-category">{{ $place->category }}</span>
                        <span class="place-location"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $place->location_label }}</span>
                        @if (isset($place->distance))
                            <span class="distance">{{ number_format($place->distance, 1) }} km</span>
                        @endif
                    </div>
                    <h3>{{ $place->name }}</h3>
                    <p class="place-description">{{ $place->description }}</p>
                    <div class="listing-needs">
                        <i class="bi bi-box2-heart" aria-hidden="true"></i>
                        <div><strong>What they need</strong><p>{{ $place->needs }}</p></div>
                    </div>
                    <div class="button-row listing-actions">
                        @auth
                            @if (auth()->id() !== $place->user_id)
                                <form method="post" action="{{ route('chat.start', $place) }}">
                                    @csrf
                                    <button type="submit" class="button primary"><i class="bi bi-chat-dots" aria-hidden="true"></i> Start chatting</button>
                                </form>
                            @endif
                        @else
                            <a href="{{ route('login', ['chat_place' => $place->id]) }}" class="button primary">
                                <i class="bi bi-chat-dots" aria-hidden="true"></i> Start chatting
                            </a>
                        @endauth
                        @if ($place->accepts_money && $place->qr)
                            @include('places.qr-button', ['place' => $place])
                        @endif
                    </div>
                </div>
                @include('home.map', ['place' => $place])
            </div>
            <svg class="listing-outline" aria-hidden="true" focusable="false">
                <path></path>
            </svg>
        </article>
    @empty
        <div class="empty-state panel">
            <span class="section-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
            <h3>No places found</h3>
            <p>Try another province, city, or neighborhood.</p>
        </div>
    @endforelse
</div>
{{ $places->fragment('discover')->links('layout.pagination') }}
@if ($places->contains('demo', true))
    <p class="sample-listing-note">Example listings use fictional names, illustrative photos, and approximate locations.</p>
@endif
