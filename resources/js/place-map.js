import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { currentPosition } from './location';

export function initializeMap(form) {
    const mapStatus = form.querySelector('[data-map-status]');
    const address = form.querySelector('[data-address]');
    const latitude = form.querySelector('[data-lat]');
    const longitude = form.querySelector('[data-lng]');
    const options = form.querySelector('[data-address-options]');
    const findButton = form.querySelector('[data-find-address]');
    const locationButton = form.querySelector('[data-my-location]');
    const map = L.map(form.querySelector('[data-place-map]'), { scrollWheelZoom: false });
    map.setView([-6.195, 106.81], 11);
    L.tileLayer(form.dataset.tiles, {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    const pin = L.divIcon({
        className: 'helpie-pin',
        html: '<i class="bi bi-geo-alt-fill" aria-hidden="true"></i>',
        iconSize: [32, 38],
        iconAnchor: [16, 37],
    });
    let marker;
    let fetchAddress;
    let findRequest;
    let typingTimer;
    let selectedOption = -1;
    let pinVersion = 0;

    function setPin(lat, lng, { center = true, zoom = 15, confirmed = true } = {}) {
        latitude.value = confirmed ? Number(lat).toFixed(7) : '';
        longitude.value = confirmed ? Number(lng).toFixed(7) : '';
        if (marker) marker.setLatLng([lat, lng]);
        else marker = L.marker([lat, lng], { icon: pin, interactive: false, keyboard: false }).addTo(map);
        marker.getElement().classList.toggle('is-approximate', !confirmed);
        if (center) map.setView([lat, lng], zoom);
        mapStatus.textContent = 'Location selected. Check that the address is correct.';
    }

    if (latitude.value && longitude.value) setPin(Number(latitude.value), Number(longitude.value));

    function hideOptions() {
        options.hidden = true;
        address.setAttribute('aria-expanded', 'false');
        address.removeAttribute('aria-activedescendant');
        selectedOption = -1;
    }

    function beginPinChange() {
        clearTimeout(typingTimer);
        fetchAddress?.abort();
        findRequest?.abort();
        findRequest = null;
        findButton.disabled = false;
        findButton.removeAttribute('aria-busy');
        hideOptions();

        return ++pinVersion;
    }

    function selectOption(result) {
        beginPinChange();
        address.value = result.label;
        setPin(result.lat, result.lng);
    }

    async function findAddress() {
        const term = address.value.trim();
        if (term.length < 3) {
            mapStatus.textContent = 'Enter a street address or landmark to find it on the map.';
            address.focus();
            return;
        }

        beginPinChange();
        const request = new AbortController();
        findRequest = request;
        findButton.disabled = true;
        findButton.setAttribute('aria-busy', 'true');
        mapStatus.textContent = 'Finding the address…';

        try {
            const response = await fetch(form.dataset.findAddressUrl, {
                method: 'POST',
                signal: request.signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({ q: term }),
            });
            if (!response.ok) throw new Error();
            const { result } = await response.json();
            if (findRequest !== request) return;

            if (!result) {
                mapStatus.textContent = 'No matching address. Check the spelling or click the map to drop a pin.';
                return;
            }

            const confirmed = result.precision === 'address';
            const zoom = { address: 18, street: 17, area: 15 }[result.precision];
            setPin(result.lat, result.lng, { confirmed, zoom });
            mapStatus.textContent = confirmed
                ? `Found ${result.label}. Check that the pin is correct.`
                : `Found ${result.label}. Click the exact spot on the map to confirm the pin.`;
        } catch (error) {
            if (!request.signal.aborted) mapStatus.textContent = 'Address search is unavailable. Try again or click the map to drop a pin.';
        } finally {
            if (findRequest === request) {
                findRequest = null;
                findButton.disabled = false;
                findButton.removeAttribute('aria-busy');
            }
        }
    }

    function showOptions(results) {
        options.replaceChildren();
        selectedOption = -1;
        for (const [index, result] of results.entries()) {
            const entry = document.createElement('div');
            entry.id = 'address-result-' + index;
            entry.setAttribute('role', 'option');
            entry.setAttribute('aria-selected', 'false');
            entry.textContent = result.label;
            entry.addEventListener('mousedown', event => event.preventDefault());
            entry.addEventListener('click', () => selectOption(result));
            options.append(entry);
        }
        options.hidden = !results.length;
        address.setAttribute('aria-expanded', String(!!results.length));
    }

    address.addEventListener('input', () => {
        beginPinChange();
        const term = address.value.trim();
        if (term.length < 3) {
            mapStatus.textContent = 'Enter an address or click the map to drop a pin.';
            return;
        }
        if (term.length > 120 || /[,;]|\b(?:no|rt|rw)\.?\s*\d/i.test(term)) {
            mapStatus.textContent = 'Select Find address to search for the full address.';
            return;
        }

        typingTimer = setTimeout(async () => {
            fetchAddress = new AbortController();
            const url = new URL(form.dataset.search);
            url.searchParams.set('q', term);
            try {
                const response = await fetch(url, { signal: fetchAddress.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const results = await response.json();
                if (address.value.trim() !== term || document.activeElement !== address) return;
                showOptions(results);
                mapStatus.textContent = results.length ? 'Choose an address to put it on the map.' : 'No matching addresses. You can click the map to drop a pin.';
            } catch (error) {
                if (error.name !== 'AbortError') mapStatus.textContent = 'Address search is unavailable. You can still drop a pin.';
            }
        }, 330);
    });

    address.addEventListener('blur', hideOptions);
    address.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            if (!options.hidden && selectedOption >= 0) options.children[selectedOption].click();
            else if (!findRequest) findAddress();
            return;
        }
        if (options.hidden) return;
        const entries = [...options.children];
        if (event.key === 'Escape') {
            hideOptions();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            selectedOption = Math.max(0, Math.min(selectedOption + step, entries.length - 1));
            entries.forEach((entry, index) => entry.setAttribute('aria-selected', String(index === selectedOption)));
            address.setAttribute('aria-activedescendant', entries[selectedOption].id);
            entries[selectedOption].scrollIntoView({ block: 'nearest' });
        }
    });
    findButton.addEventListener('click', findAddress);

    async function reverse(lat, lng, center, version) {
        setPin(lat, lng, { center });
        if (address.value.trim()) return;

        const url = new URL(form.dataset.reverse);
        url.searchParams.set('lat', lat);
        url.searchParams.set('lng', lng);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const match = await response.json();
            if (match?.label && version === pinVersion) address.value = match.label;
        } catch {
        }
    }

    map.on('click', event => reverse(event.latlng.lat, event.latlng.lng, false, beginPinChange()));
    locationButton.addEventListener('click', async () => {
        const version = beginPinChange();
        locationButton.disabled = true;
        mapStatus.textContent = 'Getting your location…';
        try {
            const { latitude, longitude } = await currentPosition();
            if (version === pinVersion) await reverse(latitude, longitude, true, version);
        } catch (error) {
            if (version === pinVersion) mapStatus.textContent = error.message;
        } finally {
            locationButton.disabled = false;
        }
    });

    const donation = form.querySelector('[data-donation-toggle]');
    const qr = form.querySelector('[data-payment-qr]');
    qr.required = donation.checked;
    donation.addEventListener('change', () => { qr.required = donation.checked; });

    const photo = form.querySelector('[data-place-photos]');
    const previews = form.querySelector('[data-photo-preview]');
    const photoStatus = form.querySelector('[data-photo-status]');
    const maxPhotos = Number(photo.dataset.maxPhotos);
    let photoUrls = [];
    photo.addEventListener('change', () => {
        for (const url of photoUrls) URL.revokeObjectURL(url);
        photoUrls = [];
        previews.replaceChildren();
        const files = [...photo.files];
        const tooMany = files.length > maxPhotos;
        const error = tooMany ? `Choose up to ${maxPhotos} place photos.` : '';
        photo.setCustomValidity(error);
        photo.setAttribute('aria-invalid', String(tooMany));
        photoStatus.hidden = !files.length;
        photoStatus.textContent = error || `${files.length} of ${maxPhotos} photos selected`;
        photoStatus.classList.toggle('field-error', tooMany);
        for (const file of files.slice(0, maxPhotos)) {
            const image = document.createElement('img');
            image.alt = 'Selected photo: ' + file.name;
            image.width = 90;
            image.height = 72;
            image.src = URL.createObjectURL(file);
            photoUrls.push(image.src);
            previews.append(image);
        }
        previews.hidden = !files.length;
    });

    form.addEventListener('submit', event => {
        if (findRequest) {
            event.preventDefault();
            mapStatus.textContent = 'Wait for the address search to finish before submitting.';
            return;
        }
        if (!latitude.value || !longitude.value) {
            event.preventDefault();
            mapStatus.textContent = marker
                ? 'Click the map to confirm the exact spot before submitting.'
                : 'Find an address or drop a pin before submitting.';
            if (marker) map.getContainer().focus();
            else address.focus();
        }
    });
}

