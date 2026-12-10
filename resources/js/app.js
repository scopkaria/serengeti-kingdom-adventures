// Alpine.js ships bundled with Livewire (loaded via @livewireScripts in the layout) and
// is available globally as window.Alpine on every page. Importing/starting a second
// copy here would run two Alpine instances at once and break $wire-aware directives.

// Admin toolbar (resources/js/admin-bar.js): only asked for where an admin has signed in.
const adminBarContext = document.getElementById('admin-bar-context');

if (adminBarContext && document.cookie.split('; ').some((cookie) => cookie.startsWith('es_admin='))) {
    import('./admin-bar.js').then(({ initAdminBar }) => initAdminBar(adminBarContext));
}

// Cookie consent banner and the analytics/marketing tags it allows (resources/js/consent.js).
const consentBanner = document.querySelector('[data-consent]');

if (consentBanner) {
    import('./consent.js').then(({ initConsent }) => initConsent(consentBanner));
}

// Leaflet maps (destination and tour pages) are loaded only when a map scrolls into view.
const safariMaps = document.querySelectorAll('[data-safari-map]');

if (safariMaps.length) {
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            observer.unobserve(entry.target);
            import('./safari-map.js').then(({ renderSafariMap }) => renderSafariMap(entry.target));
        });
    }, { rootMargin: '300px' });

    safariMaps.forEach((element) => observer.observe(element));
}

// Popups (promotion, newsletter): at most one per page view (resources/js/popups.js).
if (document.querySelector('[data-popup]')) {
    import('./popups.js').then(({ initPopups }) => initPopups());
}

// Newsletter sign-up forms in the footer and the popup (resources/js/newsletter.js).
const newsletterForms = document.querySelectorAll('[data-newsletter-form]');

if (newsletterForms.length) {
    import('./newsletter.js').then(({ initNewsletterForms }) => initNewsletterForms(newsletterForms));
}

// Wishlist hearts on tour cards and pages, and the header count (resources/js/wishlist.js).
const wishlistConfig = document.querySelector('[data-wishlist-config]');

if (wishlistConfig) {
    import('./wishlist.js').then(({ initWishlist }) => initWishlist(wishlistConfig));
}

// Mountain route maps (resources/js/mountain-map.js), loaded only when one scrolls into view.
const mountainMaps = document.querySelectorAll('[data-mountain-map]');

if (mountainMaps.length) {
    const mountainObserver = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            mountainObserver.unobserve(entry.target);
            import('./mountain-map.js').then(({ renderMountainMap }) => renderMountainMap(entry.target));
        });
    }, { rootMargin: '300px' });

    mountainMaps.forEach((element) => mountainObserver.observe(element));
}
