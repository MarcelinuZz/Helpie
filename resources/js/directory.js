import { currentPosition } from './location';

export function initializeDirectory(form) {
    const directory = form.closest('.discover');
    const results = directory.querySelector('[data-directory-results]');
    const total = directory.querySelector('[data-directory-total]');
    const clearLink = directory.querySelector('.filter-status [data-clear-directory]');
    const updateError = directory.querySelector('[data-directory-error]');
    const locationFeedback = directory.querySelector('[data-nearby-feedback]');
    const nearby = form.querySelector('[data-nearby]');
    const { q: search, province, city, sort, lat, lng } = form.elements;
    let updateTimer;
    let activeRequest;
    let locationRequest = 0;

    function updateFilters(delay = 0) {
        clearTimeout(updateTimer);
        activeRequest?.abort();

        const url = new URL(form.action);
        url.hash = window.location.hash;
        for (const [name, rawValue] of new FormData(form)) {
            const value = rawValue.trim();
            if (value) url.searchParams.set(name, value);
        }

        clearLink.hidden = !url.search;
        updateError.textContent = '';
        results.setAttribute('aria-busy', 'true');
        if (delay) updateTimer = setTimeout(() => loadResults(url), delay);
        else loadResults(url);
    }

    async function loadResults(url) {
        const request = new AbortController();
        activeRequest = request;

        try {
            const response = await fetch(url, {
                signal: request.signal,
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Unable to load places.');

            const data = await response.json();
            if (request.signal.aborted) return;
            results.innerHTML = data.html;
            total.textContent = data.total + (data.total === 1 ? ' place found' : ' places found');
            window.history.replaceState(window.history.state, '', url);
        } catch (error) {
            if (!request.signal.aborted) updateError.textContent = 'Places couldn’t be updated. Try changing a filter or press Enter to retry.';
        } finally {
            if (activeRequest === request && !request.signal.aborted) {
                activeRequest = null;
                results.removeAttribute('aria-busy');
            }
        }
    }

    function setNearest(coords = null) {
        sort.value = coords ? 'nearest' : '';
        lat.value = coords ? coords.latitude.toFixed(3) : '';
        lng.value = coords ? coords.longitude.toFixed(3) : '';
        for (const field of [sort, lat, lng]) field.disabled = !coords;
        nearby.setAttribute('aria-pressed', String(!!coords));
    }

    search.addEventListener('input', event => {
        if (!event.isComposing) updateFilters(180);
    });
    search.addEventListener('compositionend', () => updateFilters(180));
    province.addEventListener('change', () => updateFilters());
    city.addEventListener('change', () => updateFilters());
    form.addEventListener('submit', event => {
        event.preventDefault();
        updateFilters();
    });

    directory.addEventListener('click', event => {
        if (!event.target.closest('[data-clear-directory]') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        locationRequest++;
        nearby.removeAttribute('aria-busy');
        locationFeedback.textContent = '';
        setNearest();
        search.value = '';
        province.value = '';
        province.dispatchEvent(new Event('change'));
        search.focus({ preventScroll: true });
    });

    nearby.addEventListener('click', async () => {
        const id = ++locationRequest;
        locationFeedback.textContent = '';
        if (nearby.getAttribute('aria-busy') === 'true') {
            nearby.removeAttribute('aria-busy');
            return;
        }
        if (nearby.getAttribute('aria-pressed') === 'true') {
            setNearest();
            updateFilters();
            return;
        }

        nearby.setAttribute('aria-busy', 'true');
        locationFeedback.textContent = 'Getting your location…';
        try {
            const coords = await currentPosition();
            if (id !== locationRequest) return;
            setNearest(coords);
            locationFeedback.textContent = '';
            updateFilters();
        } catch (error) {
            if (id === locationRequest) locationFeedback.textContent = error.message;
        } finally {
            if (id === locationRequest) nearby.removeAttribute('aria-busy');
        }
    });
}
