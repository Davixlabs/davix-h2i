/* The filter bar of every list: a Filter button that opens one container with the search box and every filter of the list. The filters are applied when the
   person presses Apply (or Enter in the search box); Clear all takes them all off. The lists read the controls themselves: while the container is being filled in,
   what is typed is held back from them, and Apply lets it through as one change. */
(function () {
    'use strict';

    function controls(bar) { return Array.prototype.slice.call(bar.querySelectorAll('[data-fbar-panel] select, [data-fbar-panel] input')); }

    /** The filters that are on (applied), shown on the button. */
    function count(bar) {
        var n = controls(bar).filter(function (c) { return (c.getAttribute('data-applied') || '') !== ''; }).length;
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

    /** Lets what was chosen through to the list: each control that changed since the last time fires its event, marked so it is not held back. */
    function apply(bar) {
        controls(bar).forEach(function (c) {
            if ((c.getAttribute('data-applied') || '') === c.value) { return; }
            c.setAttribute('data-applied', c.value);
            var ev = new Event(c.tagName === 'SELECT' || c.type === 'date' ? 'change' : 'input', { bubbles: true });
            ev.dvxApply = true;
            c.dispatchEvent(ev);
        });
        count(bar);
    }

    function init(bar) {
        controls(bar).forEach(function (c) { if (!c.hasAttribute('data-applied')) { c.setAttribute('data-applied', c.value); } });
        count(bar);
    }

    // what is typed or chosen in the container is held back from the lists until Apply
    ['input', 'change'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            if (e.dvxApply || !e.target.closest) { return; }
            var panel = e.target.closest('[data-fbar-panel]');
            if (panel && panel.closest('[data-dvx-fbar]')) { e.stopPropagation(); }
        }, true);
    });

    document.addEventListener('click', function (e) {
        var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null;
        if (!bar) { return; }
        if (e.target.closest('[data-fbar-toggle]')) { setOpen(bar, !bar.classList.contains('is-open')); return; }
        if (e.target.closest('[data-fbar-apply]')) { apply(bar); return; }
        if (e.target.closest('[data-fbar-clear]')) {
            controls(bar).forEach(function (c) { c.value = ''; });
            apply(bar);
        }
    });
    document.addEventListener('keydown', function (e) {
        var bar = e.target.closest ? e.target.closest('[data-dvx-fbar]') : null;
        if (!bar) { return; }
        if (e.key === 'Enter' && e.target.closest('[data-fbar-panel]') && e.target.tagName === 'INPUT') { e.preventDefault(); apply(bar); }
        if (e.key === 'Escape' && bar.classList.contains('is-open')) { setOpen(bar, false); var b = bar.querySelector('[data-fbar-toggle]'); if (b) { b.focus(); } }
    });

    Dvx.ready(function () { Dvx.qsa('[data-dvx-fbar]').forEach(init); });

    /** What a list should use for a filter: the value that was applied, not what is being typed. */
    function value(el) { return el.hasAttribute('data-applied') ? el.getAttribute('data-applied') : el.value; }

    window.DvxFilterBar = { count: count, apply: apply, value: value };
})();
