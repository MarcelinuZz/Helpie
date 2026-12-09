@extends('layout.master')
@section('title', 'Find a place to help')
@section('main-class', 'home-page')
@section('content')
    <section class="home-intro" aria-labelledby="home-title">
        <div class="hero" data-enter>
            <div class="hero-copy">
                <h1 id="home-title">Give a little.<br><em>Help a lot.</em></h1>
                <p>Find children’s homes, community spaces, and neighbors who could use a hand.</p>
                <a class="button primary" href="#discover">Explore places <i class="bi bi-arrow-down-right" aria-hidden="true"></i></a>
            </div>
            <figure class="hero-photo">
                <img src="{{ asset('media/hero.webp') }}" alt="Two volunteers packing a box of groceries together" width="768" height="512" fetchpriority="high">
                <span class="hero-stamp" aria-hidden="true"><i class="bi bi-heart-fill"></i></span>
            </figure>
        </div>
    </section>
    <section id="discover" class="discover" aria-labelledby="discover-title">
        <div class="section-heading">
            <div><h2 id="discover-title">Places that need a hand</h2><p>Find a place and see what you can give.</p></div>
            <span class="visually-hidden" role="status" aria-atomic="true" data-directory-total></span>
        </div>
        <div class="directory-tools">
            <form action="{{ route('home') }}#discover" method="get" class="filters" data-region-form data-directory-form>
                <div class="filter-field search-filter">
                    <label for="place-query">Search</label>
                    <div class="search-control">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input id="place-query" name="q" value="{{ $filters['q'] ?? '' }}" type="search" maxlength="100" placeholder="Place or neighborhood">
                    </div>
                </div>
                <div class="filter-field province-filter">
                    <label for="province-filter">Province</label>
                    <select id="province-filter" name="province" data-province>
                        <option value="">All provinces</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region['code'] }}" @selected(($filters['province'] ?? '') === $region['code'])>{{ $region['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field city-filter">
                    <label for="city-filter">City or regency</label>
                    <select id="city-filter" name="city" data-city @disabled(empty($filters['province']))>
                        <option value="">All cities</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city['code'] }}" @selected(($filters['city'] ?? '') === $city['code'])>{{ $city['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="sort" value="{{ $nearest ? 'nearest' : '' }}" @disabled(!$nearest)>
                <input type="hidden" name="lat" value="{{ $nearest ? $filters['lat'] : '' }}" @disabled(!$nearest)>
                <input type="hidden" name="lng" value="{{ $nearest ? $filters['lng'] : '' }}" @disabled(!$nearest)>
                <button type="button" class="button outline nearby-button" data-nearby aria-pressed="{{ $nearest ? 'true' : 'false' }}"><i class="bi bi-crosshair" aria-hidden="true"></i> Nearest</button>
            </form>
            <div class="filter-status">
                <span role="status" data-nearby-feedback></span>
                <span role="status" data-directory-error></span>
                <a href="{{ route('home') }}#discover" data-clear-directory @if (!$nearest && empty($filters['province']) && ($filters['q'] ?? '') === '') hidden @endif>
                    Clear filters <i class="bi bi-x" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <div class="directory-results" data-directory-results data-map-tiles="{{ config('helpie.map_tiles') }}">
            @include('home.results')
        </div>
    </section>
@endsection


