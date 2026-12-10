// Newsletter sign-up forms (resources/views/components/newsletter-form.blade.php), in the
// footer and the newsletter popup: sent in the background, with the answer shown in place.

export const SUBSCRIBED_KEY = 'es_newsletter_subscribed';

export function isSubscribed() {
    try {
        return localStorage.getItem(SUBSCRIBED_KEY) === '1';
    } catch {
        return false;
    }
}

function rememberSubscribed() {
    try {
        localStorage.setItem(SUBSCRIBED_KEY, '1');
    } catch {
        // Storage unavailable: the popup may ask again on a later visit.
    }
}

function showMessage(form, text, isError = false) {
    const message = form.querySelector('[data-newsletter-message]');
    message.textContent = text;
    message.classList.remove('hidden');
    message.classList.toggle('text-red-600', isError && !form.closest('footer'));
    message.classList.toggle('text-red-300', isError && Boolean(form.closest('footer')));
}

async function submit(event) {
    event.preventDefault();

    const form = event.currentTarget;
    const button = form.querySelector('button[type="submit"]');

    button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json' },
        });
        const data = await response.json().catch(() => ({}));

        if (response.ok) {
            rememberSubscribed();
            form.querySelector('[data-newsletter-fields]').hidden = true;
            showMessage(form, data.message);
            form.dispatchEvent(new CustomEvent('newsletter:subscribed', { bubbles: true }));

            return;
        }

        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        showMessage(form, firstError || data.message || form.dataset.errorMessage, true);
    } catch {
        showMessage(form, form.dataset.errorMessage, true);
    } finally {
        button.disabled = false;
    }
}

export function initNewsletterForms(forms) {
    forms.forEach((form) => {
        if (!form.dataset.initialised) {
            form.dataset.initialised = 'true';
            form.addEventListener('submit', submit);
        }
    });
}
