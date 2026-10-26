/* The filter bar of every list: a Filter button that opens one container with the search box and every filter of the list. Every change is applied at once
   (a letter in the search box, a drop-down, a date); Clear all takes them all off. The lists read the controls themselves. */
(function () {
    'use strict';

    function controls(bar) { return Array.prototype.slice.call(bar.querySelectorAll('[data-fbar-panel] select, [data-fbar-panel] input')); }

    /** The filters that are on, shown on the button. */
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
        if (on) { var first = controls(bar)[0]; if (first && window.matchMedia('(min-width: 783px)').matches) { first.focus({ preventScroll: true }); } }
    }

    function fire(el) { el.dispatchEvent(new Event(el.tagName === 'SELECT' || el.type === 'date' ? 'change' : 'input', { bubbles: true })); }

    document.addEventListener('click', function (e) {
        var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null;
        if (!bar) { return; }
        if (e.target.closest('[data-fbar-toggle]')) { setOpen(bar, !bar.classList.contains('is-open')); return; }
        if (e.target.closest('[data-fbar-clear]')) {
            controls(bar).forEach(function (c) { if (c.value !== '') { c.value = ''; fire(c); } });
            count(bar);
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        var bar = e.target.closest ? e.target.closest('[data-dvx-fbar].is-open') : null;
        if (bar) { setOpen(bar, false); var b = bar.querySelector('[data-fbar-toggle]'); if (b) { b.focus(); } }
    });
    document.addEventListener('change', function (e) { var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null; if (bar) { count(bar); } });
    document.addEventListener('input', function (e) { var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null; if (bar) { count(bar); } });

    Dvx.ready(function () { Dvx.qsa('[data-dvx-fbar]').forEach(count); });

    window.DvxFilterBar = { count: count, value: function (el) { return el.value; } };
})();
