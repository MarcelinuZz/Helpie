@extends('layout.master')
@section('title', 'Register a place')
@section('content')
    <section class="page-block">
        <div class="page-heading"><h1>Register a place</h1><p>Tell us what you need so neighbors can help.</p></div>
        @include('layout.errors')
        <form method="post" action="{{ route('places.store') }}" enctype="multipart/form-data" class="place-form" data-region-form data-map-form
            data-tiles="{{ config('helpie.map_tiles') }}" data-search="{{ route('locations.search') }}"
            data-find-address-url="{{ route('locations.find') }}" data-reverse="{{ route('locations.reverse') }}">
            @csrf
            <div class="row g-4">
                <div class="col-lg-6">
                    <section class="panel padded field-list">
                        <h2><i class="bi bi-house-heart" aria-hidden="true"></i> About your place</h2>
                        <label class="field">Place name<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
                        <div class="row g-3">
                            <label class="field col-sm-6">Type of place
                                <select name="category" required>
                                    <option value="">Choose a type</option>
                                    @foreach (App\Models\Place::CATEGORIES as $category)
                                        <option @selected(old('category') === $category)>{{ $category }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="field col-sm-6">Contact phone<input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="35" required></label>
                        </div>
                        <label class="field">What do you need?<input name="needs" value="{{ old('needs') }}" maxlength="160" placeholder="e.g. Rice and school supplies" required></label>
                        <label class="field">Why are you asking for help?<textarea name="description" rows="4" minlength="20" maxlength="2000" required>{{ old('description') }}</textarea></label>
                        <label class="field">
                            Place photos
                            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required
                                data-place-photos data-max-photos="{{ App\Models\Place::MAX_PHOTOS }}" aria-describedby="place-photo-help place-photo-status">
                            <small id="place-photo-help">Upload 1–{{ App\Models\Place::MAX_PHOTOS }} photos, up to 4 MB each.</small>
                            <small id="place-photo-status" role="status" data-photo-status hidden></small>
                        </label>
                        <div class="upload-grid" data-photo-preview hidden></div>
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="panel padded field-list">
                        <h2><i class="bi bi-geo-alt" aria-hidden="true"></i> Where to find you</h2>
                        <div class="row g-3">
                            <label class="field col-sm-6">Province
                                <select name="province" required data-province>
                                    <option value="">Choose a province</option>
                                    @foreach ($regions as $region)
                                        <option value="{{ $region['code'] }}" @selected(old('province') === $region['code'])>{{ $region['name'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="field col-sm-6">City or regency
                                <select name="city" required data-city @disabled(!old('province'))>
                                    <option value="">Choose a city</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city['code'] }}" @selected(old('city') === $city['code'])>{{ $city['name'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <label class="field">Neighborhood <small>(optional)</small><input name="area" value="{{ old('area') }}" maxlength="100" placeholder="e.g. Gading Serpong"></label>
                        <div class="location-field">
                            <label class="field" for="address">Street address or landmark</label>
                            <input id="address" name="address" value="{{ old('address') }}" maxlength="255" placeholder="Enter a street address or landmark" autocomplete="off"
                                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="address-options" aria-describedby="location-status" data-address>
                            <div class="button-row">
                                <button class="button primary" type="button" aria-controls="location-map" data-find-address>
                                    <i class="bi bi-search" aria-hidden="true"></i> Find address
                                </button>
                                <button class="button outline" type="button" data-my-location>
                                    <i class="bi bi-crosshair" aria-hidden="true"></i> Use my location
                                </button>
                            </div>
                            <div class="address-options" id="address-options" role="listbox" data-address-options hidden></div>
                        </div>
                        <input type="hidden" name="latitude" data-lat value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" data-lng value="{{ old('longitude') }}">
                        <div id="location-map" class="place-map" data-place-map role="region" aria-label="Location map"></div>
                        <p id="location-status" class="field-note" data-map-status aria-live="polite">Enter an address and select Find address, or click the map to drop a pin.</p>
                        @if(config('helpie.public_geocoding_fallback'))<p class="field-note small-text">Locality search by <a href="https://open-meteo.com/en/docs/geocoding-api">Open-Meteo</a> and <a href="https://www.geonames.org/">GeoNames</a> (<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>).</p>@endif
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="panel padded field-list">
                        <h2><i class="bi bi-qr-code" aria-hidden="true"></i> Money donations</h2>
                        <label class="check-line"><input type="checkbox" name="accepts_money" value="1" @checked(old('accepts_money')) data-donation-toggle> Accept money donations</label>
                        <label class="field">Payment QR image<input type="file" name="qr" accept="image/jpeg,image/png,image/webp" data-payment-qr><small>Required when money donations are enabled.</small></label>
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="panel review-summary">
                        <div><h2>Ready for review?</h2><p>Our team reviews your information before your place appears on Home. You can message us while you wait.</p></div>
                        <button class="button primary" type="submit">Submit for approval <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </section>
                </div>
            </div>
        </form>
    </section>
@endsection

