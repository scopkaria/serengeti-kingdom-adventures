// Decides which popup, if any, opens on this page view, so visitors never get two at once:
//
// 1. "10 years of excellence": at most once every 24 hours per visitor.
// 2. The promotion (Marketing → Promotion Popups): at most once per its chosen hours.
// 3. The newsletter sign-up: never for subscribers; after being closed, again after the
//    chosen number of days.
//
// Each is remembered in this browser (localStorage) from the moment it opens. On a first
// visit, nothing opens until the cookie banner has been answered, and no popup opens within
// a couple of minutes of another one.
import { readConsent } from './consent.js';
import { isSubscribed } from './newsletter.js';

const HOUR = 60 * 60 * 1000;
const QUIET_AFTER_POPUP = 2 * 60 * 1000;
const LAST_POPUP_KEY = 'es_popup_last';

function storage() {
    try {
        const test = '__es_popup__';
        localStorage.setItem(test, test);
        localStorage.removeItem(test);

        return localStorage;
    } catch {
        return null;
    }
}

function lastShown(store, key) {
    return Number(store.getItem(key)) || 0;
}

function isDue(store, key, hours) {
    return Date.now() - lastShown(store, key) >= hours * HOUR;
}

function choosePopup(store) {
    if (Date.now() - lastShown(store, LAST_POPUP_KEY) < QUIET_AFTER_POPUP) {
        return null;
    }


    const promotion = document.querySelector('[data-promotion-popup]');

    if (promotion) {
        const key = `es_popup_promotion_${promotion.dataset.promotionPopup}`;

        if (isDue(store, key, Number(promotion.dataset.frequencyHours) || 24)) {
            return { key, delay: (Number(promotion.dataset.delay) || 0) * 1000, root: promotion };
        }
    }

    const newsletter = document.querySelector('[data-newsletter-popup]');

    if (newsletter && !isSubscribed() && isDue(store, 'es_popup_newsletter', (Number(newsletter.dataset.frequencyDays) || 7) * 24)) {
        return { key: 'es_popup_newsletter', delay: (Number(newsletter.dataset.delay) || 0) * 1000, root: newsletter };
    }

    return null;
}

async function openPopup(popup) {
    if (popup.open) {
        await popup.open();

        return;
    }

    const { createDialog } = await import('./popup-dialog.js');
    const dialog = createDialog(popup.root);

    // A new subscriber sees the thank-you message, then the popup closes by itself.
    popup.root.addEventListener('newsletter:subscribed', () => setTimeout(dialog.close, 3500), { once: true });
    dialog.open();
}

export function initPopups() {
    const store = storage();

    // Without storage nothing can be remembered, so no popup would ever stop opening.
    if (!store) {
        return;
    }

    const popup = choosePopup(store);

    if (!popup) {
        return;
    }

    const start = () => setTimeout(() => {
        // Not while another dialog (the cookie preferences, the mobile menu) is open.
        if (document.documentElement.style.overflow === 'hidden') {
            return;
        }

        store.setItem(popup.key, String(Date.now()));
        store.setItem(LAST_POPUP_KEY, String(Date.now()));
        openPopup(popup);
    }, popup.delay);

    const awaitingConsent = document.querySelector('[data-consent]') && !readConsent();

    if (awaitingConsent) {
        document.addEventListener('consent:chosen', start, { once: true });
    } else {
        start();
    }
}
