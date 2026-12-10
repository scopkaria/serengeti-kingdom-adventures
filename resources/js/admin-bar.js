// The admin toolbar (App\Support\AdminBar). Pages are cached for everyone, so the
// toolbar is fetched fresh, and only in browsers where an admin has signed in.

const HINT = 'es_admin';

export function initAdminBar(contextElement) {
    const context = contextElement.textContent.trim();

    fetch(`/admin-bar?context=${encodeURIComponent(context)}`, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'text/html' },
    })
        .then((response) => {
            if (response.status === 204) {
                // Signed out since: forget the hint so the site stops asking.
                document.cookie = `${HINT}=; Max-Age=0; Path=/; SameSite=Lax`;

                return null;
            }

            return response.ok ? response.text() : null;
        })
        .then((html) => {
            if (!html || document.getElementById('admin-bar')) {
                return;
            }

            document.body.insertAdjacentHTML('afterbegin', html);
            document.body.classList.add('has-admin-bar');
        })
        .catch(() => {});
}
