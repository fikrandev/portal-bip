/**
 * Lightweight Lazy Loading & Image Shimmer Helper
 * Uses native lazy loading + async decoding and a single shared IntersectionObserver.
 */

(function() {
    'use strict';

    let sharedObserver = null;

    function revealImage(img) {
        img.classList.remove('opacity-0', 'scale-95', 'blur-sm');
        img.classList.add('opacity-100', 'scale-100', 'blur-0');
        const shimmer = img.parentElement && img.parentElement.querySelector('.img-skeleton-shimmer');
        if (shimmer) shimmer.remove();
    }

    function loadSingleImage(img) {
        const dataSrc = img.getAttribute('data-src');
        if (dataSrc) {
            img.src = dataSrc;
            img.removeAttribute('data-src');
        }
        if (img.complete && img.naturalWidth > 0) {
            revealImage(img);
        } else {
            img.addEventListener('load', () => revealImage(img), { once: true });
            img.addEventListener('error', () => revealImage(img), { once: true });
        }
    }

    function initLazyImages() {
        // Auto-apply native lazy loading & async decoding to all standard images
        const allImgs = document.querySelectorAll('img:not([loading])');
        for (let i = 0; i < allImgs.length; i++) {
            allImgs[i].setAttribute('loading', 'lazy');
            allImgs[i].setAttribute('decoding', 'async');
        }

        const lazyImages = document.querySelectorAll('img[data-src], img.lazy-img:not([data-lazy-done])');
        if (!lazyImages.length) return;

        if ('IntersectionObserver' in window) {
            if (!sharedObserver) {
                sharedObserver = new IntersectionObserver((entries) => {
                    for (let i = 0; i < entries.length; i++) {
                        if (entries[i].isIntersecting) {
                            const img = entries[i].target;
                            img.setAttribute('data-lazy-done', '1');
                            loadSingleImage(img);
                            sharedObserver.unobserve(img);
                        }
                    }
                }, {
                    rootMargin: '150px 0px',
                    threshold: 0.01
                });
            }

            lazyImages.forEach(img => {
                if (img.getAttribute('data-lazy-done')) return;
                sharedObserver.observe(img);
            });
        } else {
            lazyImages.forEach(img => {
                img.setAttribute('data-lazy-done', '1');
                loadSingleImage(img);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', initLazyImages);
    window.initLazyImages = initLazyImages;
})();
