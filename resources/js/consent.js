// Cookie consent (resources/views/components/cookie-consent.blade.php): a banner, and a
// preferences window with a switch for each kind of cookie.
//
// The choice is kept for 6 months in the "es_consent" cookie. Tags are only loaded after
// the matching kind is allowed, and Google tags are told the choice through Consent Mode v2
// (the defaults, all denied, are set in the page head). "Functional" lets embedded videos
// play straight away (resources/views/partials/tour-video.blade.php).

const COOKIE = 'es_consent';
// Version 2 added the "functional" kind, so earlier choices are asked again.
const VERSION = 2;
const MAX_AGE = 60 * 60 * 24 * 182;
const KINDS = ['functional', 'analytics', 'marketing'];

export function readConsent() {
    const raw = document.cookie.split('; ').find((cookie) => cookie.startsWith(`${COOKIE}=`));

    if (!raw) {
        return null;
    }

    try {
        const consent = JSON.parse(decodeURIComponent(raw.slice(COOKIE.length + 1)));

        return consent.v === VERSION ? consent : null;
    } catch {
        return null;
    }
}

function saveConsent(choice) {
    const consent = { v: VERSION, ...choice, t: Date.now() };
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';

    document.cookie = `${COOKIE}=${encodeURIComponent(JSON.stringify(consent))}; Max-Age=${MAX_AGE}; Path=/; SameSite=Lax${secure}`;

    return consent;
}

function loadScript(src) {
    const script = document.createElement('script');
    script.async = true;
    script.src = src;
    document.head.appendChild(script);
}

const loaded = new Set();

function applyConsent(consent, trackers) {
    document.documentElement.dataset.consentFunctional = consent.functional ? 'true' : 'false';

    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments); };

    window.gtag('consent', 'update', {
        functionality_storage: consent.functional ? 'granted' : 'denied',
        analytics_storage: consent.analytics ? 'granted' : 'denied',
        ad_storage: consent.marketing ? 'granted' : 'denied',
        ad_user_data: consent.marketing ? 'granted' : 'denied',
        ad_personalization: consent.marketing ? 'granted' : 'denied',
    });

    if (consent.analytics && trackers.ga4 && !loaded.has('ga4')) {
        loaded.add('ga4');
        loadScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(trackers.ga4)}`);
        window.gtag('js', new Date());
        window.gtag('config', trackers.ga4);
    }

    if ((consent.analytics || consent.marketing) && trackers.gtm && !loaded.has('gtm')) {
        loaded.add('gtm');
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
        loadScript(`https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(trackers.gtm)}`);
    }

    if (consent.marketing && trackers.pixel && !loaded.has('pixel')) {
        loaded.add('pixel');
        /* eslint-disable */
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        /* eslint-enable */
        window.fbq('init', trackers.pixel);
        window.fbq('track', 'PageView');
    }
}

export function initConsent(root) {
    let trackers = {};

    try {
        trackers = JSON.parse(root.dataset.trackers || '{}') || {};
    } catch {
        trackers = {};
    }

    const banner = root.querySelector('[data-consent-banner]');
    const modal = root.querySelector('[data-consent-modal]');
    const toggle = (kind) => root.querySelector(`[data-consent-category="${kind}"]`);
    let returnFocus = null;

    const all = (value) => Object.fromEntries(KINDS.map((kind) => [kind, value]));

    const openModal = () => {
        const current = readConsent();
        KINDS.forEach((kind) => { toggle(kind).checked = Boolean(current?.[kind]); });
        returnFocus = document.activeElement;
        banner.hidden = true;
        modal.hidden = false;
        document.documentElement.classList.add('overflow-hidden');
        modal.querySelector('[data-consent-modal-close]').focus();
    };

    const closeModal = () => {
        modal.hidden = true;
        document.documentElement.classList.remove('overflow-hidden');
        // Without a choice yet, the banner comes back.
        banner.hidden = readConsent() !== null;
        returnFocus?.focus?.();
    };

    const choose = (choice) => {
        applyConsent(saveConsent(choice), trackers);
        banner.hidden = true;

        if (!modal.hidden) {
            closeModal();
        }

        document.dispatchEvent(new CustomEvent('consent:chosen', { detail: choice }));
    };

    root.querySelectorAll('[data-consent-accept]').forEach((button) => button.addEventListener('click', () => choose(all(true))));
    root.querySelectorAll('[data-consent-reject]').forEach((button) => button.addEventListener('click', () => choose(all(false))));
    // Closing the banner allows nothing but the necessary cookies.
    root.querySelector('[data-consent-close]').addEventListener('click', () => choose(all(false)));
    root.querySelector('[data-consent-preferences]').addEventListener('click', openModal);
    root.querySelector('[data-consent-save]').addEventListener('click', () => choose(Object.fromEntries(KINDS.map((kind) => [kind, toggle(kind).checked]))));
    root.querySelector('[data-consent-modal-close]').addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });

    document.querySelectorAll('[data-consent-open]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            openModal();
        });
    });

    const consent = readConsent();

    if (consent) {
        applyConsent(consent, trackers);
    } else {
        banner.hidden = false;
    }
}
