for (const menu of document.querySelectorAll('[data-workspace-menu]')) {
    const summary = menu.querySelector('summary');

    const closeMenu = (restoreFocus = false) => {
        menu.open = false;
        if (restoreFocus) {
            summary.focus({ preventScroll: true });
        }
    };

    document.addEventListener('click', (event) => {
        if (!menu.open || !(event.target instanceof Element) || event.target.closest('dialog')) {
            return;
        }

        if (!menu.contains(event.target)) {
            closeMenu();
            return;
        }

        if (event.target.closest('a[href]') && !event.defaultPrevented &&
            event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
            closeMenu(true);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !event.defaultPrevented && menu.open &&
            menu.getClientRects().length && !document.querySelector('dialog[open]')) {
            event.preventDefault();
            closeMenu(true);
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            closeMenu();
        }
    });
}
