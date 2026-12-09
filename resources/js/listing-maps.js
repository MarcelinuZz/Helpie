import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

export function initializeListingMaps(results) {
    const tileUrl = results.dataset.mapTiles;
    if (!tileUrl || !('IntersectionObserver' in window)) return;

    const previews = new Map();
    const observer = new IntersectionObserver(entries => {
        for (const { target, isIntersecting, intersectionRatio } of entries) {
            if (!isIntersecting || intersectionRatio === 0 || !target.isConnected) continue;
            observer.unobserve(target);
            previews.set(target, renderMap(target, tileUrl));
        }
    }, { threshold: 0.1 });

    function refreshPreviews() {
        observer.disconnect();
        for (const [element, map] of previews) {
            if (!results.contains(element)) {
                map.remove();
                previews.delete(element);
            }
        }

        for (const element of results.querySelectorAll('[data-listing-map]')) {
            if (!previews.has(element)) observer.observe(element);
        }
    }

    refreshPreviews();
    new MutationObserver(refreshPreviews).observe(results, { childList: true });
}

function renderMap(element, tileUrl) {
    const coordinates = [Number(element.dataset.latitude), Number(element.dataset.longitude)];
    const zoom = Number(element.dataset.zoom);
    const map = L.map(element, {
        center: coordinates, zoom, zoomControl: false, attributionControl: false,
        dragging: false, scrollWheelZoom: false, doubleClickZoom: false, touchZoom: false,
        boxZoom: false, keyboard: false, tapHold: false, fadeAnimation: false,
    });
    L.tileLayer(tileUrl, { keepBuffer: 0, maxZoom: 19 }).addTo(map);

    return map;
}
