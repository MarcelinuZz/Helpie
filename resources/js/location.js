let regionsRequest;

export function initializeRegions(form) {
    const province = form.querySelector('[data-province]');
    const city = form.querySelector('[data-city]');
    const firstOption = city.options[0].text;
    let updateId = 0;

    province.addEventListener('change', async () => {
        const id = ++updateId;
        city.replaceChildren(new Option(firstOption, ''));
        city.disabled = true;
        const code = province.value;
        if (!code) return;

        const regions = await (regionsRequest ??= fetch(new URL('/data/regions.json', document.baseURI)).then(response => response.json()));
        if (id !== updateId) return;
        const cities = regions.find(region => region.code === code)?.cities ?? [];
        for (const option of cities) city.add(new Option(option.name.trim(), option.code));
        city.disabled = !cities.length;
    });
}

export function currentPosition() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Location is unavailable. Use HTTPS or localhost and try again.'));
            return;
        }
        navigator.geolocation.getCurrentPosition(({ coords }) => resolve(coords), error => {
            const message = error.code === 1
                ? 'Allow location access in your browser to use this option.'
                : 'Your location could not be found. Try again or choose a place manually.';
            reject(new Error(message));
        }, { timeout: 10000, maximumAge: 60000 });
    });
}
