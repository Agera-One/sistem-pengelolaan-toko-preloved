(function () {
    'use strict';

    const GAP = 4;
    const MARGIN = 8;

    let activeToggle = null;

    function menuOf(toggle) {
        return document.getElementById(toggle.dataset.menuToggle);
    }

    function menuItems(toggle) {
        return Array.from(
            menuOf(toggle).querySelectorAll('[role="menuitem"]')
        );
    }

    function closeMenu() {
        if (!activeToggle) return;

        menuOf(activeToggle).hidden = true;
        activeToggle.setAttribute('aria-expanded', 'false');
        activeToggle = null;
    }

    function positionMenu(toggle, menu) {
        const rect = toggle.getBoundingClientRect();
        let top = rect.bottom + GAP;

        if (top + menu.offsetHeight > window.innerHeight - MARGIN) {
            top = rect.top - menu.offsetHeight - GAP;
        }

        const left = Math.min(
            rect.right - menu.offsetWidth,
            window.innerWidth - menu.offsetWidth - MARGIN
        );

        menu.style.top = Math.max(MARGIN, top) + 'px';
        menu.style.left = Math.max(MARGIN, left) + 'px';
    }

    function openMenu(toggle, focusFirst) {
        closeMenu();

        const menu = menuOf(toggle);
        menu.hidden = false;
        positionMenu(toggle, menu);

        toggle.setAttribute('aria-expanded', 'true');
        activeToggle = toggle;

        if (focusFirst) {
            const first = menu.querySelector('[role="menuitem"]');
            if (first) first.focus({ preventScroll: true });
        }
    }

    function moveFocus(key) {
        const items = menuItems(activeToggle);
        const index = items.indexOf(document.activeElement);
        const isDown = key === 'ArrowDown';
        let next;

        if (index === -1) {
            next = isDown ? 0 : items.length - 1;
        } else {
            next = isDown ? index + 1 : index - 1;
        }

        items[(next + items.length) % items.length].focus();
    }

    function handleDocumentClick(e) {
        const toggle = e.target.closest('[data-menu-toggle]');

        if (toggle) {
            toggle === activeToggle ? closeMenu() : openMenu(toggle, e.detail === 0);
            return;
        }

        if (activeToggle && !e.target.closest('[role="menu"]')) {
            closeMenu();
        }
    }

    function handleDocumentKeydown(e) {
        if (!activeToggle) return;

        if (e.key === 'Escape') {
            const toggle = activeToggle;
            closeMenu();
            toggle.focus();
            return;
        }

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            moveFocus(e.key);
        }
    }

    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleDocumentKeydown);
    window.addEventListener('resize', closeMenu);
    window.addEventListener('scroll', closeMenu, true);
    document.addEventListener('dropdown:close', closeMenu);
})();
