export function initializeListingGallery(results) {
    const pending = new WeakMap();

    results.addEventListener('click', async event => {
        const control = event.target.closest('[data-listing-step], [data-listing-photo]');
        if (!control) return;

        const gallery = control.closest('[data-place-gallery]');
        const dots = [...gallery.querySelectorAll('[data-listing-photo]')];
        const active = dots.findIndex(dot => dot.getAttribute('aria-pressed') === 'true');
        const current = pending.get(gallery)?.index ?? active;
        const index = control.matches('[data-listing-photo]')
            ? dots.indexOf(control)
            : (current + Number(control.dataset.listingStep) + dots.length) % dots.length;
        if (pending.get(gallery)?.index === index) return;
        if (index === active) {
            pending.delete(gallery);
            return;
        }

        const request = { index };
        const photo = new Image();
        const status = gallery.querySelector('[data-gallery-status]');
        pending.set(gallery, request);
        status.textContent = '';
        photo.src = dots[index].dataset.listingPhoto;

        try {
            await photo.decode();
            if (pending.get(gallery) !== request || !gallery.isConnected) return;

            const currentPhoto = gallery.querySelector('img');
            photo.alt = currentPhoto.alt;
            photo.width = currentPhoto.width;
            photo.height = currentPhoto.height;
            currentPhoto.replaceWith(photo);
            dots[active].setAttribute('aria-pressed', 'false');
            dots[index].setAttribute('aria-pressed', 'true');
            status.textContent = dots[index].getAttribute('aria-label');
        } catch {
            if (pending.get(gallery) === request) status.textContent = 'This photo could not be loaded.';
        } finally {
            if (pending.get(gallery) === request) pending.delete(gallery);
        }
    });
}
