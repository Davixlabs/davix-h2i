/* Every dropdown menu of the plugin opens fully inside the visible part of the screen.
   The menu is placed below its button when it fits, above when there is more room there (never under the WordPress admin bar,
   the plugin header or a sticky bar, and never under a bar stuck to the bottom), and gets a scrollbar when neither side has enough room.
   It works for the menus of whichever dropdown kit built them (this plugin's or the shared one of another Davix plugin). */
(function () {
    'use strict';

    /** The visible band of the screen: below every wide bar stuck to the top, above every bar stuck to the bottom. */
    function band(trigger) {
        var top = 0, bottom = window.innerHeight, bars = [];
        Array.prototype.forEach.call(document.body.querySelectorAll('*'), function (el) {
            if (el.closest('.dvs-select-menu, .dvx-wpvars__menu, .davix-nc-panel, .hint-pop') || (trigger && el.contains(trigger))) { return; }
            var cs = window.getComputedStyle(el);
            if (cs.position !== 'fixed' && cs.position !== 'sticky' && !el.matches('.davix-admin-header')) { return; }
            if (cs.visibility === 'hidden' || cs.display === 'none' || cs.pointerEvents === 'none') { return; }
            var r = el.getBoundingClientRect();
            if (r.height < 8 || r.width < Math.min(320, window.innerWidth * 0.5) || r.height > window.innerHeight * 0.5) { return; }
            bars.push(r);
        });
        bars.sort(function (a, b) { return a.top - b.top; }).forEach(function (r) { if (r.top <= top + 14 && r.bottom > top) { top = r.bottom; } });
        bars.sort(function (a, b) { return b.bottom - a.bottom; }).forEach(function (r) { if (r.bottom >= bottom - 2 && r.top < bottom) { bottom = r.top; } });
        return { top: top, bottom: bottom };
    }
    window.DvxBand = band;

    function fit(menu) {
        var trigger = (menu._dvsWrap && menu._dvsWrap.querySelector('.dvs-select-trigger')) || document.querySelector('.dvs-select-trigger[aria-expanded="true"]');
        if (!trigger) { return; }
        var b = band(trigger), r = trigger.getBoundingClientRect(), m = 6;
        var below = b.bottom - r.bottom - m * 2, above = r.top - b.top - m * 2;
        var wanted = Math.min(280, (menu.children.length || 1) * 38 + 14);
        var up = below < wanted && above > below;
        var room = Math.max(96, Math.floor(up ? above : below));
        menu.style.setProperty('--dvs-select-menu-max-height', Math.min(280, room) + 'px');
        menu.style.maxHeight = Math.min(280, room) + 'px';
        if (up) { menu.style.top = 'auto'; menu.style.bottom = Math.round(window.innerHeight - r.top + m) + 'px'; }
        else { menu.style.bottom = 'auto'; menu.style.top = Math.round(r.bottom + m) + 'px'; }
    }

    new MutationObserver(function (list) {
        list.forEach(function (rec) {
            var el = rec.target;
            if (rec.type === 'attributes' && el.classList && el.classList.contains('dvs-select-menu') && !el.hasAttribute('hidden')) { fit(el); }
        });
    }).observe(document.documentElement, { subtree: true, attributes: true, attributeFilter: ['hidden'] });
    // an open menu follows its button when the page moves
    function refit() { Array.prototype.forEach.call(document.querySelectorAll('.dvs-select-menu:not([hidden])'), fit); }
    window.addEventListener('resize', refit);
    window.addEventListener('scroll', refit, true);
})();
