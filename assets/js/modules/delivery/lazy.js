/* Delivery: images that a theme or plugin lazy-loads with its own placeholder (data-src / data-srcset) cannot sit in a picture element.
   The server marks the ones whose WebP copies all exist (data-davix-webp); a browser that can show WebP takes the copies by adding ".webp" to those
   addresses before the lazy loader reads them. Browsers without WebP are not touched. */
(function () {
    'use strict';
    var ok = false;
    try { ok = document.createElement('canvas').toDataURL('image/webp').indexOf('data:image/webp') === 0; } catch (e) { ok = false; }
    if (!ok) { return; }

    function swap(value) { return value ? value.replace(/(\.(?:jpe?g|png))(?=\s|,|$)/gi, '$1.webp') : value; }

    function run(root) {
        var list = (root || document).querySelectorAll('img[data-davix-webp]');
        for (var i = 0; i < list.length; i++) {
            var img = list[i];
            ['data-src', 'data-srcset'].forEach(function (name) {
                var v = img.getAttribute(name);
                if (v) { img.setAttribute(name, swap(v)); }
            });
            img.removeAttribute('data-davix-webp');
        }
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { run(); }); } else { run(); }
    if (window.MutationObserver) {
        new MutationObserver(function (records) {
            records.forEach(function (r) { if (r.addedNodes.length) { run(); } });
        }).observe(document.documentElement, { childList: true, subtree: true });
    }
})();
