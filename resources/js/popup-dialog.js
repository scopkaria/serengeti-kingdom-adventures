// A popup dialog ([data-popup]: the promotion and newsletter popups): opens with a
// transition, closes on the close buttons, the backdrop and Escape, and keeps keyboard
// focus inside while it is open.

const CLOSE_DURATION = 350;

export function createDialog(root) {
    let previousFocus = null;
    let isOpen = false;

    const focusable = () => [...root.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]):not([tabindex="-1"])')]
        .filter((element) => element.offsetParent !== null);

    function onKeydown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();

            return;
        }

        if (event.key === 'Tab') {
            const items = focusable();
            const first = items[0];
            const last = items[items.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }

    function open() {
        root.querySelectorAll('[data-popup-src]').forEach((image) => {
            image.src = image.dataset.popupSrc;
        });

        previousFocus = document.activeElement;
        root.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        document.addEventListener('keydown', onKeydown);

        // Next frame, so the opening transition runs from the hidden state.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            root.dataset.open = '';
            isOpen = true;
            // The close button, not a field: focusing a field would open the keyboard on phones.
            root.querySelector('button[data-popup-close][aria-label]')?.focus({ preventScroll: true });
        }));
    }

    function close() {
        if (!isOpen) {
            return;
        }
        isOpen = false;
        delete root.dataset.open;
        document.removeEventListener('keydown', onKeydown);

        setTimeout(() => {
            root.hidden = true;
            document.documentElement.style.overflow = '';
            previousFocus?.focus?.({ preventScroll: true });
        }, CLOSE_DURATION);
    }

    root.querySelectorAll('[data-popup-close]').forEach((element) => element.addEventListener('click', close));

    return { open, close };
}
