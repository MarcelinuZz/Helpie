@extends('layout.master')
@section('title', 'Your Place')
@section('content')
    <section class="page-block">
        <div class="page-heading"><h1>Your place</h1><p>See your listing and talk to the people helping you.</p></div>
        @include('layout.errors')
        <div class="place-owner-grid">
            @include('places.detail')
            <aside class="panel padded owner-status">
                @if ($place->status === 'pending')
                    <span class="section-icon amber-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                    <h2>Waiting for approval</h2>
                    <p>The Helpie team is reviewing your request. You can chat with us or start a voice or video call from the conversation.</p>
                @else
                    <span class="section-icon"><i class="bi bi-patch-check" aria-hidden="true"></i></span>
                    <h2>Published on Home</h2>
                    <p>People can find your place and contact you about donations or a visit.</p>
                @endif
                <div class="button-row">
                    @if ($place->status === 'pending')
                        <form action="{{ route('chat.review', $place) }}" method="post">
                            @csrf
                            <button class="button primary" type="submit"><i class="bi bi-chat-dots" aria-hidden="true"></i> Chat with Helpie</button>
                        </form>
                    @endif
                    <a class="button {{ $place->status === 'pending' ? 'outline' : 'primary' }}" href="{{ route('chat.index', ['inbox' => 1]) }}"><i class="bi bi-inbox" aria-hidden="true"></i> Your Place Chat ({{ $inboxCount }})</a>
                </div>
            </aside>
        </div>
    </section>
@endsection
