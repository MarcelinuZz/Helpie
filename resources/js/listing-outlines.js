export function observeListingOutlines(results) {
    if (!('ResizeObserver' in window)) return () => {};

    const desktop = matchMedia('(min-width: 731px)');
    const hasCurves = CSS.supports('clip-path', 'shape(from 0 0, line to 100% 100%, close)');
    const observer = new ResizeObserver(entries => {
        const rowGap = parseFloat(getComputedStyle(results.querySelector('.place-list')).rowGap);
        const outlineGap = Math.min(12, (rowGap - 3) / 2);

        for (const { target: card, contentRect: { width, height } } of entries) {
            if (!width || !height) continue;

            const layout = { width, height, hasCurves, mirrored: card.matches(':nth-child(even)') };
            if (hasCurves && desktop.matches) {
                layout.photoWidth = card.querySelector('.place-image').getBoundingClientRect().width;
                layout.depth = parseFloat(getComputedStyle(card.querySelector('.listing-map')).marginBlockStart);
            }

            const svg = card.querySelector('.listing-outline');
            svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
            svg.querySelector('path').setAttribute('d', listingOutline(layout, outlineGap));
            if (hasCurves) {
                card.querySelector('.place-listing-content').style.clipPath = `path("${listingOutline(layout, 0)}")`;
            }
        }
    });

    function refresh() {
        observer.disconnect();
        results.querySelectorAll('.place-listing').forEach(card => observer.observe(card));
    }

    refresh();
    return refresh;
}

function listingOutline({ width, height, hasCurves, mirrored, photoWidth, depth }, gap) {
    const point = (x, y) => `${(mirrored ? width - x : x).toFixed(2)} ${y.toFixed(2)}`;
    const top = (x, y) => point(x, y - gap);
    const bottom = (x, y) => point(x, y + gap);
    const start = -gap;
    const end = width + gap;

    if (!hasCurves) {
        return `M ${top(start, 0)} L ${top(end, 0)} L ${bottom(end, height)} L ${bottom(start, height)} Z`;
    }

    if (!photoWidth) {
        return [
            `M ${top(start, 16)}`,
            `C ${top(width * .26, 0)} ${top(width * .69, -8)} ${top(end, 22)}`,
            `L ${bottom(end, height)} L ${bottom(start, height)} Z`,
        ].join(' ');
    }

    const crest = photoWidth * .57;
    const join = photoWidth * 1.23;
    const bottomJoin = height - depth;

    return [
        `M ${top(start, 18)}`,
        `C ${top(crest * .24, 5)} ${top(crest * .6, 0)} ${top(crest, 0)}`,
        `C ${top(photoWidth, 0)} ${top(photoWidth, depth)} ${top(join, depth)}`,
        `L ${top(end, depth)} L ${bottom(end, bottomJoin)} L ${bottom(join, bottomJoin)}`,
        `C ${bottom(photoWidth, bottomJoin)} ${bottom(photoWidth, height)} ${bottom(crest, height)}`,
        `C ${bottom(crest * .6, height)} ${bottom(crest * .24, height - 5)} ${bottom(start, height - 18)} Z`,
    ].join(' ');
}
