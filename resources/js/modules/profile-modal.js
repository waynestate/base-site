(function() {
    "use strict";

    const toggles = document.querySelectorAll('.js-imageDropdownToggle');
    const panels = document.querySelectorAll('.js-imageDropdownPanel');

    if (toggles.length === 0) return;

    const closeAll = () => {
        panels.forEach(panel => panel.setAttribute('hidden', ''));
        toggles.forEach(toggle => toggle.setAttribute('aria-expanded', 'false'));
    };

    // Without JavaScript the panels are visible and the links jump to them,
    // so the button semantics and hidden state are only applied once it is running
    toggles.forEach(toggle => {
        toggle.setAttribute('role', 'button');
        toggle.setAttribute('aria-controls', toggle.hash.slice(1));
    });
    closeAll();

    toggles.forEach(toggle => {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!panel) return;

        toggle.addEventListener('click', e => {
            // Don't change the URL
            e.preventDefault();

            const wasOpen = toggle.getAttribute('aria-expanded') === 'true';

            // Only one panel is open at a time
            closeAll();

            if (!wasOpen) {
                panel.removeAttribute('hidden');
                toggle.setAttribute('aria-expanded', 'true');
                // Both cards in a row come before their panels in the tab order, so move focus to the panel
                panel.focus();
            }
        });

        // Links with role="button" also activate with the space bar
        toggle.addEventListener('keydown', e => {
            if (e.key === ' ') {
                e.preventDefault();
                toggle.click();
            }
        });

        // Escape closes the panel and returns focus to the card that opened it
        panel.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeAll();
                toggle.focus();
            }
        });
    });
})();
