(function() {
    "use strict";

    const toggles = document.querySelectorAll('[data-profile-modal]');

    toggles.forEach(toggle => {
        const modal = document.getElementById(toggle.getAttribute('data-profile-modal'));

        // Keep the profile link working when dialogs are unavailable.
        if (!modal || typeof modal.showModal !== 'function') return;

        toggle.setAttribute('aria-haspopup', 'dialog');
        toggle.setAttribute('aria-controls', modal.id);

        toggle.addEventListener('click', e => {
            // Preserve opening the profile page in another tab or window.
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;

            e.preventDefault();
            if (!modal.open) modal.showModal();
        });

        modal.addEventListener('click', e => {
            if (e.target !== modal) return;

            const bounds = modal.getBoundingClientRect();
            if (e.clientX < bounds.left || e.clientX > bounds.right ||
                e.clientY < bounds.top || e.clientY > bounds.bottom) {
                modal.close();
            }
        });
    });
})();
