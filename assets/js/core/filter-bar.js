/* The filter button of every list: opens its panel, counts the filters that are on, and clears them. The lists read the controls themselves. */
(function () {
    'use strict';

    var open = null; // the bar whose panel is open

    function controls(bar) { return Array.prototype.slice.call(bar.querySelectorAll('[data-fbar-panel] select, [data-fbar-panel] input')); }

    function count(bar) {
        var n = controls(bar).filter(function (c) { return c.value !== ''; }).length;
        var badge = bar.querySelector('[data-fbar-count]');
        if (badge) { badge.textContent = String(n); badge.hidden = n === 0; }
        var btn = bar.querySelector('[data-fbar-toggle]');
        if (btn) { btn.classList.toggle('is-on', n > 0); }
        return n;
    }

    function setOpen(bar, on) {
        var panel = bar.querySelector('[data-fbar-panel]');
        var btn = bar.querySelector('[data-fbar-toggle]');
        if (!panel) { return; }
        panel.hidden = !on;
        btn.setAttribute('aria-expanded', String(on));
        bar.classList.toggle('is-open', on);
        document.documentElement.classList.toggle('dvx-fsheet-open', on && window.matchMedia('(max-width: 640px)').matches);
        open = on ? bar : (open === bar ? null : open);
        if (on) { place(bar, panel); var first = controls(bar)[0]; if (first) { first.focus({ preventScroll: true }); } }
    }

    /** The panel opens under the button and never past the edge of the screen (a phone has its own sheet, in the style sheet). */
    function place(bar, panel) {
        panel.style.left = ''; panel.style.width = '';
        if (window.matchMedia('(max-width: 640px)').matches) { return; }
        var vw = document.documentElement.clientWidth;
        var wrap = bar.querySelector('.dvx-fbar__wrap').getBoundingClientRect();
        var width = Math.min(520, vw - 24);
        var left = Math.max(12, Math.min(wrap.left, vw - 12 - width));
        panel.style.width = width + 'px';
        panel.style.left = (left - wrap.left) + 'px';
    }

    function fire(el) { el.dispatchEvent(new Event(el.tagName === 'SELECT' || el.type === 'date' ? 'change' : 'input', { bubbles: true })); }

    document.addEventListener('click', function (e) {
        var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null;
        if (bar && e.target.closest('[data-fbar-toggle]')) { setOpen(bar, !bar.classList.contains('is-open')); return; }
        if (bar && e.target.closest('[data-fbar-done]')) { setOpen(bar, false); return; }
        if (bar && e.target.closest('[data-fbar-clear]')) {
            controls(bar).forEach(function (c) { if (c.value !== '') { c.value = ''; fire(c); } });
            count(bar);
            return;
        }
        if (open && (!bar || bar !== open)) { setOpen(open, false); }
    });
    window.addEventListener('resize', function () { if (open) { place(open, open.querySelector('[data-fbar-panel]')); } });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && open) { var bar = open; setOpen(bar, false); var b = bar.querySelector('[data-fbar-toggle]'); if (b) { b.focus(); } }
    });
    document.addEventListener('change', function (e) { var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null; if (bar) { count(bar); } });
    document.addEventListener('input', function (e) { var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null; if (bar) { count(bar); } });

    Dvx.ready(function () {
        open = null;
        document.documentElement.classList.remove('dvx-fsheet-open');
        Dvx.qsa('[data-dvx-fbar]').forEach(count);
    });

    window.DvxFilterBar = { count: count };
})();
