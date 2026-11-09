/* Opening a tab or sub-tab of the plugin does not reload the page. The next screen is fetched (and fetched ahead when the pointer comes near a link),
   its content replaces the current one, the address and the history are updated, and the files that screen needs are loaded the first time.
   Every function given to Dvx.ready runs again on the new content (see core/dvx.js), so the screens need no code of their own for this.
   Anything unexpected falls back to a normal page load, so a link never ends nowhere. */
(function () {
    'use strict';

    var ROOT_ID = 'davix-h2i-admin';
    var TTL = 90000;               // a screen fetched ahead is shown at once for this long ...
    var REFRESH = 15000;           // ... and one older than this is fetched again in the background for the next visit
    var cache = {};
    var seq = 0;                   // the latest navigation wins

    function plain(url) { return String(url).split('#')[0]; }

    function isPluginUrl(url) {
        try {
            var u = new URL(url, window.location.href);
            return u.origin === window.location.origin && /\/wp-admin\/admin\.php$/.test(u.pathname) && u.searchParams.get('page') === 'davix-h2i';
        } catch (e) { return false; }
    }

    function fetchPage(url, fresh) {
        var key = plain(url);
        var hit = cache[key];
        if (!fresh && hit && Date.now() - hit.at < TTL) { return hit.promise; }
        var promise = window.fetch(key, { credentials: 'same-origin', headers: { 'X-Davix-Nav': '1' } }).then(function (res) {
            if (!res.ok || !isPluginUrl(res.url)) { throw new Error('not a plugin screen'); }
            return res.text();
        });
        var entry = { at: Date.now(), promise: promise };
        cache[key] = entry;
        promise.catch(function () { if (cache[key] === entry) { delete cache[key]; } });
        return promise;
    }

    // Anything the person saves or runs can change what a screen shows, so nothing fetched before it is kept.
    document.addEventListener('dvx:mutated', function () { cache = {}; });

    function have(selector, attr, value) {
        var list = document.querySelectorAll(selector);
        for (var i = 0; i < list.length; i++) { if (list[i].getAttribute(attr) === value) { return true; } }
        return false;
    }

    function loadStyle(node) {
        return new Promise(function (resolve) {
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.id = node.id;
            link.href = node.href;
            link.onload = link.onerror = function () { resolve(); };
            document.head.appendChild(link);
            setTimeout(resolve, 3000);
        });
    }

    function loadScript(node) {
        return new Promise(function (resolve) {
            var s = document.createElement('script');
            if (node.id) { s.id = node.id; }
            if (node.src) {
                s.src = node.src;
                s.onload = s.onerror = function () { resolve(); };
                document.body.appendChild(s);
            } else {
                s.textContent = node.textContent;
                document.body.appendChild(s);
                resolve();
            }
        });
    }

    /** The plugin's own styles the new screen needs and the page does not have yet. */
    function newStyles(doc) {
        var out = [];
        Array.prototype.forEach.call(doc.querySelectorAll('link[rel="stylesheet"][id^="davix-h2i-"]'), function (n) {
            if (!document.getElementById(n.id)) { out.push(n); }
        });
        return out;
    }

    /** The plugin's own scripts (and the data printed for them) the new screen needs, in page order. */
    function newScripts(doc) {
        var out = [];
        Array.prototype.forEach.call(doc.querySelectorAll('script[id^="davix-h2i-"]'), function (n) {
            if (!document.getElementById(n.id)) { out.push(n); }
        });
        return out;
    }

    function swap(html, url, push) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var next = doc.getElementById(ROOT_ID);
        var root = document.getElementById(ROOT_ID);
        var holder = root && root.querySelector('.davix-admin-content');
        var fresh = next && next.querySelector('.davix-admin-content');
        if (!root || !holder || !fresh) { throw new Error('no content'); }

        return Promise.all(newStyles(doc).map(loadStyle)).then(function () {
            // the screen itself
            holder.innerHTML = fresh.innerHTML;
            root.setAttribute('data-dvx-tab', next.getAttribute('data-dvx-tab') || '');
            var sub = next.querySelector('.davix-admin-header-subtitle');
            var cur = root.querySelector('.davix-admin-header-subtitle');
            if (sub && cur) { cur.textContent = sub.textContent; }
            var actions = next.querySelector('.davix-admin-header-actions');
            var curActions = root.querySelector('.davix-admin-header-actions');
            if (actions && curActions) { curActions.innerHTML = actions.innerHTML; }
            Array.prototype.forEach.call(root.querySelectorAll('.davix-admin-sidebar a[data-tab]'), function (a) {
                var on = next.querySelector('.davix-admin-sidebar a[data-tab="' + a.getAttribute('data-tab') + '"]');
                var active = !!(on && on.classList.contains('is-active'));
                a.classList.toggle('is-active', active);
                a.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            if (doc.title) { document.title = doc.title; }
            if (push) { window.history.pushState({ dvx: 1 }, '', url); }
            window.scrollTo(0, 0);

            // the screens' own code, on the new content; then the files of this screen that were never loaded
            window.Dvx.rerun();
            var scripts = newScripts(doc);
            return scripts.reduce(function (chain, node) { return chain.then(function () { return loadScript(node); }); }, Promise.resolve());
        }).then(function () {
            document.dispatchEvent(new CustomEvent('dvx:navigated', { detail: { url: url } }));
            document.dispatchEvent(new CustomEvent('davix:screen'));
        });
    }

    function go(url, options) {
        var push = !options || options.push !== false;
        var target = new URL(url, window.location.href).href;
        if (!isPluginUrl(target)) { window.location.href = target; return; }
        if (push && plain(target) === plain(window.location.href)) { return; }
        var mine = ++seq;
        var root = document.getElementById(ROOT_ID);
        if (root) { root.classList.add('is-navigating'); }
        fetchPage(target).then(function (html) {
            if (mine !== seq) { return null; }
            var hit = cache[plain(target)];
            if (hit && Date.now() - hit.at > REFRESH) { fetchPage(target, true).catch(function () {}); }
            return swap(html, target, push);
        }).catch(function () {
            if (mine === seq) { window.location.href = target; }
        }).then(function () {
            if (mine === seq && root) { root.classList.remove('is-navigating'); }
        });
    }

    function anchor(e) {
        var root = document.getElementById(ROOT_ID);
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || !root || !root.contains(a) || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-no-spa')) { return null; }
        return isPluginUrl(a.href) ? a : null;
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = anchor(e);
        if (!a || plain(a.href) === plain(window.location.href)) { return; }
        e.preventDefault();
        go(a.href);
    });

    // fetched ahead as soon as the pointer or a finger is on a link, so the click shows it at once
    ['mouseover', 'touchstart', 'focusin'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            var a = anchor(e);
            if (a && plain(a.href) !== plain(window.location.href)) { fetchPage(a.href).catch(function () {}); }
        }, { passive: true });
    });

    /* Once the page is quiet, the other screens of the sidebar (and the sub-tabs of this one) are fetched one at a time, so opening them is instant. */
    var warming = false;
    function warm() {
        if (warming || (navigator.connection && (navigator.connection.saveData || /2g/.test(navigator.connection.effectiveType || '')))) { return; }
        var urls = [];
        Array.prototype.forEach.call(document.querySelectorAll('#' + ROOT_ID + ' .davix-admin-sidebar a[href], #' + ROOT_ID + ' .davix-page-subtabs a[href]'), function (a) {
            var key = plain(a.href);
            if (isPluginUrl(a.href) && key !== plain(window.location.href) && !cache[key] && urls.indexOf(a.href) < 0) { urls.push(a.href); }
        });
        if (!urls.length) { return; }
        warming = true;
        (function next() {
            var url = urls.shift();
            if (!url) { warming = false; return; }
            fetchPage(url).catch(function () {}).then(function () { setTimeout(next, 250); });
        })();
    }
    function warmLater() { setTimeout(function () { (window.requestIdleCallback || function (f) { f(); })(warm); }, 1200); }
    document.addEventListener('dvx:navigated', warmLater);
    Dvx.boot(warmLater);

    window.addEventListener('popstate', function () { go(window.location.href, { push: false }); });
    try { window.history.replaceState({ dvx: 1 }, '', window.location.href); } catch (e) { /* ignore */ }

    window.DvxNav = { go: go };
})();
