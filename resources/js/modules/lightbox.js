import baguetteBox from 'baguettebox.js';

(function() {
    "use strict";

    // Each .js-gallery is its own lightbox gallery
    if(document.querySelector('.js-gallery') !== null) {
        baguetteBox.run('.js-gallery', {
            animation: 'fadeIn',
            async: true,
            filter: /.*/,
            captions: function(element) {
                return element.getAttribute('data-caption');
            },
            afterShow: function() {
                // Tell screen readers the page behind the lightbox is not available
                document.getElementById('baguetteBox-overlay').setAttribute('aria-modal', 'true');
            }
        });
    }
})();
