import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Replace broken uploaded images (missing file / storage link) with a soft placeholder
// instead of the browser's broken-image icon.
const IMAGE_PLACEHOLDER =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 90">' +
            '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2b2430"/><stop offset="1" stop-color="#221b27"/></linearGradient></defs>' +
            '<rect width="160" height="90" fill="url(#g)"/>' +
            '<path d="M62 58l12-14 9 10 6-6 11 10z" fill="#f6d48b" fill-opacity=".55"/><circle cx="92" cy="36" r="5" fill="#f6d48b" fill-opacity=".55"/>' +
        '</svg>'
    );

const applyImageFallback = (img) => {
    if (img instanceof HTMLImageElement && !img.dataset.fallbackApplied) {
        img.dataset.fallbackApplied = '1';
        img.src = IMAGE_PLACEHOLDER;
    }
};

// Images that fail from now on…
document.addEventListener('error', (event) => applyImageFallback(event.target), true);

// …and images that already failed before this (deferred) module ran.
document.querySelectorAll('img').forEach((img) => {
    if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) {
        applyImageFallback(img);
    }
});
