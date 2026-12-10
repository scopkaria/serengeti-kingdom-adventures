// Wishlist hearts. Pages can be served from the page cache, so they never contain anyone's
// wishlist or CSRF token: both are fetched here from /wishlist/state (never cached), then
// the hearts and the header count are filled in for this visitor.

export function initWishlist(config) {
    const { stateUrl, toggleUrl, signInUrl } = config.dataset;
    let state = { signedIn: false, tourIds: new Set(), csrfToken: null };

    const loadState = () => fetch(stateUrl, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
    })
        .then((response) => response.json())
        .then((data) => {
            state = { signedIn: data.signedIn, tourIds: new Set(data.tourIds), csrfToken: data.csrfToken };
            render();
        })
        .catch(() => {});

    let ready = loadState();

    function render() {
        document.querySelectorAll('[data-wishlist-toggle]').forEach((button) => {
            const saved = state.tourIds.has(Number(button.dataset.wishlistToggle));

            if (button.getAttribute('aria-pressed') !== String(saved)) {
                button.setAttribute('aria-pressed', String(saved));
                button.setAttribute('aria-label', saved ? button.dataset.labelRemove : button.dataset.labelSave);
            }
        });

        // Only touch the DOM when something changed, or the MutationObserver below would loop.
        document.querySelectorAll('[data-wishlist-count]').forEach((badge) => {
            if (badge.textContent !== String(state.tourIds.size)) {
                badge.textContent = state.tourIds.size;
            }

            badge.hidden = state.tourIds.size === 0;
        });
    }

    async function toggle(button, retried = false) {
        await ready;
        const tourId = Number(button.dataset.wishlistToggle);

        if (! state.signedIn) {
            window.location.href = `${signInUrl}?add=${tourId}`;

            return;
        }

        button.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(toggleUrl.replace(/\/0$/, `/${tourId}`), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': state.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 401) {
                window.location.href = (await response.json()).signInUrl;

                return;
            }

            // Session or token changed (e.g. signed in on another tab): refresh once and retry.
            if (response.status === 419 && ! retried) {
                ready = loadState();
                button.removeAttribute('aria-busy');

                return toggle(button, true);
            }

            if (! response.ok) {
                return;
            }

            const { saved } = await response.json();
            saved ? state.tourIds.add(tourId) : state.tourIds.delete(tourId);
            render();

            if (saved) {
                button.classList.remove('is-popping');
                void button.offsetWidth;
                button.classList.add('is-popping');
            } else if (button.closest('[data-wishlist-page]')) {
                button.closest('[data-wishlist-card]')?.remove();
            }
        } finally {
            button.removeAttribute('aria-busy');
        }
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-wishlist-toggle]');

        if (button) {
            event.preventDefault();
            toggle(button);
        }
    });

    // Livewire re-renders the tour grids (filters, "load more"): apply the state to new cards.
    let scheduled = false;
    new MutationObserver(() => {
        if (! scheduled) {
            scheduled = true;
            requestAnimationFrame(() => {
                scheduled = false;
                render();
            });
        }
    }).observe(document.body, { childList: true, subtree: true });
}
