import baguetteBox from 'baguettebox.js';

(function() {
    "use strict";

    // Each .js-gallery is its own lightbox gallery
    if(document.querySelector('.js-gallery') === null) {
        return;
    }

    let status = null;
    let position = '';

    const announce = function() {
        // Screen readers only announce a change, so empty the region before filling it
        status.textContent = '';
        window.setTimeout(function() {
            status.textContent = position;
        }, 100);
    };

    baguetteBox.run('.js-gallery', {
        animation: 'fadeIn',
        async: true,
        filter: /.*/,
        // Keep previous and next on touch devices too, for screen reader users
        buttons: true,
        captions: function(element) {
            return element.getAttribute('data-caption');
        },
        onChange: function(currentIndex, count) {
            position = 'Item ' + (currentIndex + 1) + ' of ' + count;

            // A single image has nowhere to move to
            document.getElementById('previous-button').style.display = count > 1 ? '' : 'none';
            document.getElementById('next-button').style.display = count > 1 ? '' : 'none';

            if(document.getElementById('baguetteBox-overlay').classList.contains('visible')) {
                announce();
            }
        },
        afterShow: function() {
            const overlay = document.getElementById('baguetteBox-overlay');

            // Tell screen readers the page behind the lightbox is not available
            overlay.setAttribute('aria-modal', 'true');

            // The library labels the dialog with every image and caption, so use a short name instead
            overlay.removeAttribute('aria-labelledby');
            overlay.removeAttribute('aria-describedby');
            overlay.setAttribute('aria-label', 'Image gallery');

            document.getElementById('close-button').focus();
            announce();
        }
    });

    const overlay = document.getElementById('baguetteBox-overlay');

    status = document.createElement('div');
    status.className = 'sr-only';
    status.setAttribute('role', 'status');
    overlay.appendChild(status);

    // Keep Tab and Shift + Tab on the previous, next and close buttons
    document.addEventListener('keydown', function(event) {
        if(event.key !== 'Tab' || !overlay.classList.contains('visible')) {
            return;
        }

        const buttons = Array.from(overlay.querySelectorAll('button')).filter(function(button) {
            return button.style.display !== 'none';
        });
        const step = event.shiftKey ? -1 : 1;
        const current = buttons.indexOf(document.activeElement);
        const next = current === -1 ? 0 : (current + step + buttons.length) % buttons.length;

        event.preventDefault();
        buttons[next].focus();
    });
})();
