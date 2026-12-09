import '@fontsource-variable/dm-sans';
import '@fontsource-variable/outfit';
import 'bootstrap/dist/css/bootstrap-grid.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import '../css/app.css';
import { initializeChat } from './chat';
import { initializeRegions } from './location';
import { initializeDirectory } from './directory';
import { initializeListingGallery } from './listing-gallery';

const toast = document.querySelector('[data-toast]');
let toastTimer;

export function notify(message) {
    clearTimeout(toastTimer);
    toast.textContent = message;
    toast.hidden = false;
    toastTimer = setTimeout(() => { toast.hidden = true; }, 4500);
}

const navButton = document.querySelector('[data-nav-toggle]');
navButton?.addEventListener('click', () => {
    const expanded = navButton.getAttribute('aria-expanded') === 'true';
    navButton.setAttribute('aria-expanded', String(!expanded));
    navButton.setAttribute('aria-label', expanded ? 'Open navigation' : 'Close navigation');
    document.getElementById('main-nav').classList.toggle('is-open', !expanded);
});

const preview = document.querySelector('[data-preview-dialog]');
const previewContent = preview?.querySelector('[data-preview-content]');
const qrDialog = document.querySelector('[data-qr-dialog]');
let previewRequest;

function openPreview(link) {
    previewRequest?.abort();
    previewRequest = new AbortController();
    previewContent.textContent = 'Loading place details…';
    previewContent.className = 'preview-loading';
    preview.showModal();

    const url = new URL(link.href);
    url.searchParams.set('preview', '1');
    fetch(url, { signal: previewRequest.signal })
        .then(response => {
            if (!response.ok) throw new Error('Could not open place details.');
            return response.text();
        })
        .then(html => {
            previewContent.className = '';
            previewContent.innerHTML = html;
        })
        .catch(error => {
            if (error.name === 'AbortError') return;

            const fallback = document.createElement('a');
            fallback.href = link.href;
            fallback.className = 'back-link mt-2';
            fallback.textContent = 'Open the place page';
            previewContent.replaceChildren('Details couldn’t be loaded here. ', fallback);
        });
}

function openQr(button) {
    const image = document.createElement('img');
    image.setAttribute('data-qr-image', '');
    image.width = 216;
    image.height = 216;
    image.alt = 'Payment QR code';
    qrDialog.querySelector('[data-qr-visual]').replaceChildren(image);
    const note = qrDialog.querySelector('[data-qr-note]');
    qrDialog.querySelector('[data-qr-name]').textContent = button.dataset.qrName;
    note.textContent = button.dataset.qrDemo === '1'
        ? 'Demo QR only. This code does not accept payments.'
        : 'Scan with a compatible banking or wallet app. Confirm the recipient before sending.';
    image.hidden = false;
    image.onerror = () => {
        image.hidden = true;
        note.textContent = 'The QR image is unavailable. Please try again later.';
    };
    image.src = button.dataset.qrUrl;
    qrDialog.showModal();
}

document.addEventListener('click', event => {
    const galleryControl = event.target.closest('[data-photo-step]');
    if (galleryControl) {
        const strip = galleryControl.closest('[data-gallery]').querySelector('[data-gallery-strip]');
        strip.scrollBy({ left: strip.clientWidth * Number(galleryControl.dataset.photoStep), behavior: 'auto' });
    }
    const trigger = event.target.closest('[data-preview], [data-close], [data-open-dialog], [data-qr-url]');
    if (!trigger) return;

    if (trigger.matches('[data-preview]')) {
        if (!preview || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        openPreview(trigger);
    } else if (trigger.matches('[data-close]')) {
        trigger.closest('dialog').close();
    } else if (trigger.matches('[data-qr-url]')) {
        openQr(trigger);
    } else {
        document.getElementById(trigger.dataset.openDialog)?.showModal();
    }
});

document.querySelectorAll('dialog:not([data-call-dialog])').forEach(dialog => {
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
            dialog.close();
        }
    });
});
preview?.addEventListener('close', () => previewRequest?.abort());
const dialogToReopen = document.querySelector('[data-reopen-dialog]');
if (dialogToReopen) document.getElementById(dialogToReopen.dataset.reopenDialog)?.showModal();

document.addEventListener('submit', event => {
    const prompt = event.target.dataset.confirm;
    if (prompt && !window.confirm(prompt)) event.preventDefault();
});

document.querySelectorAll('[data-region-form]').forEach(initializeRegions);

const directoryForm = document.querySelector('[data-directory-form]');
if (directoryForm) initializeDirectory(directoryForm);

const directoryResults = document.querySelector('[data-directory-results]');
if (directoryResults) {
    initializeListingGallery(directoryResults);
    import('./listing-maps').then(({ initializeListingMaps }) => initializeListingMaps(directoryResults));
}

const picture = document.querySelector('[data-picture]');
let pictureUrl;
picture?.addEventListener('change', () => {
    const preview = document.querySelector('[data-picture-preview]');
    if (pictureUrl) URL.revokeObjectURL(pictureUrl);
    preview.hidden = !picture.files.length;
    if (picture.files.length) {
        pictureUrl = URL.createObjectURL(picture.files[0]);
        preview.src = pictureUrl;
    }
});

const mapForm = document.querySelector('[data-map-form]');
if (mapForm) import('./place-map').then(({ initializeMap }) => initializeMap(mapForm));

initializeChat(notify);


