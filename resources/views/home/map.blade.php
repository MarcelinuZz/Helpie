@php
    $approximate = $place->demo || $place->category === 'Individual';
    $precision = $place->category === 'Individual' ? 2 : 5;
    $latitude = round($place->latitude, $precision);
    $longitude = round($place->longitude, $precision);
    $zoom = $approximate ? 13 : 15;
    $mapUrl = 'https://www.openstreetmap.org/?mlat='.$latitude.'&mlon='.$longitude.'#map='.$zoom.'/'.$latitude.'/'.$longitude;
@endphp

<div class="listing-map">
    <div class="listing-map-canvas" data-listing-map data-latitude="{{ $latitude }}" data-longitude="{{ $longitude }}" data-zoom="{{ $zoom }}" aria-hidden="true"></div>
    <span class="listing-map-pin" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
    <div class="listing-map-caption">
        <a class="listing-map-link" href="{{ $mapUrl }}" target="_blank" rel="noopener" aria-label="{{ $approximate ? 'Open approximate area' : 'Open map' }} for {{ $place->name }} (opens in a new tab)">
            <i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $approximate ? 'Approximate area' : 'Open map' }}
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
        </a>
        <a class="listing-map-credit" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap contributors</a>
    </div>
</div>
