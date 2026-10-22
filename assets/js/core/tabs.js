/* The sidebar of the shell: the same behaviour as in every Davix plugin (the Davix AI Engine's is the reference; keep them in step).
     > 960px     expanded sidebar <-> icon rail with the hamburger, remembered between visits.
     783-960px   icon rail by default; the hamburger opens and closes the full sidebar.
     <= 782px    a horizontal, scrollable tab bar: the hamburger is hidden by the stylesheet (core/davix-shell.css), nothing to toggle.
   The widths match core/davix-shell.css. It runs once: the sidebar is not replaced when a tab is opened (core/spa.js). */
(function () {
    'use strict';

    Dvx.boot(function () {
        var sidebar = document.getElementById('davix-h2i-sidebar');
        var toggle = document.getElementById('davix-h2i-sidebar-toggle');
        if (!sidebar || !toggle) { return; }

        var STORAGE_KEY = 'davix_h2i_sidebar_collapsed';
        var TABLET_MAX = 960;
        var MOBILE_MAX = 782;

        function readStored() {
            try { return window.localStorage.getItem(STORAGE_KEY) === '1'; } catch (e) { return false; }
        }
        function writeStored(collapsed) {
            try { window.localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0'); } catch (e) { /* storage blocked: keep working without it */ }
        }
        function setToggleState(open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            var label = open ? (toggle.dataset.labelCollapse || 'Collapse sidebar') : (toggle.dataset.labelExpand || 'Expand sidebar');
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
        }
        function applyState() {
            var w = window.innerWidth;
            if (w <= MOBILE_MAX) {
                sidebar.classList.remove('is-collapsed', 'is-expanded');
                return;
            }
            if (w <= TABLET_MAX) {
                sidebar.classList.remove('is-collapsed');
                setToggleState(sidebar.classList.contains('is-expanded'));
                return;
            }
            sidebar.classList.remove('is-expanded');
            var collapsed = readStored();
            sidebar.classList.toggle('is-collapsed', collapsed);
            setToggleState(!collapsed);
        }

        applyState();
        window.addEventListener('resize', applyState);

        toggle.addEventListener('click', function () {
            var w = window.innerWidth;
            if (w <= MOBILE_MAX) { return; }
            if (w <= TABLET_MAX) {
                setToggleState(sidebar.classList.toggle('is-expanded'));
                return;
            }
            var collapsed = sidebar.classList.toggle('is-collapsed');
            setToggleState(!collapsed);
            writeStored(collapsed);
        });
    });

    /* The phone tab bar (the sidebar at <= 782px) and the sub-tab strips scroll sideways: the active tab is brought to the middle of the view,
       the same way for both, when a screen opens (smoothly after the first one) and when the window changes size. */
    function centerActive(scroller, active, smooth) {
        if (!scroller || !active || scroller.scrollWidth <= scroller.clientWidth + 1) { return; }
        var s = scroller.getBoundingClientRect();
        var a = active.getBoundingClientRect();
        var delta = (a.left + a.width / 2) - (s.left + s.width / 2);
        if (Math.abs(delta) < 2) { return; }
        var target = Math.max(0, Math.min(scroller.scrollWidth - scroller.clientWidth, scroller.scrollLeft + delta));
        if (smooth && scroller.scrollTo) { scroller.scrollTo({ left: target, behavior: 'smooth' }); } else { scroller.scrollLeft = target; }
    }

    function centerAll(smooth) {
        var bar = document.getElementById('davix-h2i-sidebar');
        if (bar && window.innerWidth <= 782) { centerActive(bar, bar.querySelector('.davix-admin-nav-item.is-active'), smooth); }
        Dvx.qsa('.davix-page-subtabs').forEach(function (strip) {
            centerActive(strip, strip.querySelector('.nav-tab-active, .is-active'), smooth);
        });
    }

    var firstScreen = true;
    Dvx.ready(function () {
        centerAll(!firstScreen);
        firstScreen = false;
    });
    Dvx.boot(function () {
        var timer = 0;
        window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(function () { centerAll(false); }, 120); });
        // the first paint can still be settling (fonts, icons): once more when everything has loaded
        window.addEventListener('load', function () { centerAll(false); });
    });

    /* The "Choose what to do" list of a tab with several screens opens the chosen one. */
    document.addEventListener('change', function (e) {
        var s = e.target;
        if (s && s.hasAttribute && s.hasAttribute('data-davix-h2i-picker') && s.value) {
            if (window.DvxNav) { window.DvxNav.go(s.value); } else { window.location.href = s.value; }
        }
    });
})();
