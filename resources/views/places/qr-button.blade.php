<button type="button" class="button outline" data-qr-url="{{ route('places.qr', $place) }}" data-qr-name="{{ $place->name }}" data-qr-demo="{{ $place->demo ? '1' : '0' }}">
    <i class="bi bi-qr-code" aria-hidden="true"></i> Donate money
</button>
