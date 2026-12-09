@extends('layout.master')
@section('title', 'Place Requests')
@section('content')
    <section class="page-block">
        <div class="page-heading"><h1>Place requests</h1><p>Check who’s asking for support before publishing their place.</p></div>
        @include('layout.errors')
        <div class="requests">
            @forelse ($pending as $place)
                <article class="request-row panel">
                    <img src="{{ $place->cover_url }}" width="160" height="112" alt="{{ $place->name }}" loading="lazy">
                    <div class="request-info">
                        <span class="tag amber">Awaiting approval</span>
                        <h2>{{ $place->name }}</h2>
                        <p>{{ $place->owner->name }} · {{ $place->location_label }}</p>
                        <a class="back-link" data-preview href="{{ route('places.show', $place) }}">View request <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                    <div class="button-row">
                        <form method="post" action="{{ route('chat.review', $place) }}">@csrf
                            <button type="submit" class="button outline"><i class="bi bi-chat-dots" aria-hidden="true"></i> Open review chat</button>
                        </form>
                        <form method="post" action="{{ route('requests.approve', $place) }}" data-confirm="Publish this place on Home?">
                            @csrf @method('PATCH')
                            <button type="submit" class="button primary"><i class="bi bi-check2" aria-hidden="true"></i> Approve place</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="empty-state panel">
                    <span class="section-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span>
                    <h2>You’re all caught up</h2><p>New place requests appear here when members submit them.</p>
                </div>
            @endforelse
        </div>
        {{ $pending->links('layout.pagination') }}
    </section>
    <dialog class="modal-shell preview-dialog" data-preview-dialog aria-label="Place details">
        <button class="icon-button modal-close" type="button" data-close aria-label="Close details"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        <div data-preview-content></div>
    </dialog>
@endsection
