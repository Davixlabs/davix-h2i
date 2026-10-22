/* Shows the Davix H2I sidebar over a page builder: a frame with the sidebar's own page, opened by the button the builder's script adds. */
(function () {
    'use strict';
    var cfg = window.DavixBuilder;
    if (!cfg || window.DavixBuilderHost) { return; }
    var frame = null;
    var shownPost = 0;

    function show(postId, tab) {
        if (!postId) { return; }
        if (frame && shownPost !== postId) { frame.remove(); frame = null; }
        if (!frame) {
            frame = document.createElement('iframe');
            frame.className = 'davix-builder-frame';
            frame.title = cfg.label;
            frame.setAttribute('allowtransparency', 'true');
            frame.src = cfg.frameUrl.replace(/post=0\b/, 'post=' + postId);
            shownPost = postId;
            document.body.appendChild(frame); // the sidebar opens by itself when the page has loaded
            return;
        }
        frame.hidden = false;
        frame.contentWindow.postMessage({ davixEmbed: 'open', tab: tab || '' }, window.location.origin);
    }

    window.addEventListener('message', function (e) {
        if (e.origin !== window.location.origin || !e.data || e.data.davixEmbed !== 'closed' || !frame) { return; }
        setTimeout(function () { if (frame) { frame.hidden = true; } }, 320);
    });

    function img() { return '<img src="' + cfg.logo + '" alt="" width="20" height="20" />'; }

    /** The builder's script passes its own button classes so the button looks like the others in the bar. */
    function button(tag, cls, postId) {
        var el = document.createElement(tag);
        el.className = (cls ? cls + ' ' : '') + 'davix-builder-btn';
        el.setAttribute('title', cfg.label);
        el.setAttribute('aria-label', cfg.label);
        el.innerHTML = img();
        el.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); show(typeof postId === 'function' ? postId() : postId); });
        return el;
    }

    /** Runs fn now and whenever the builder redraws its bar (the builders are single-page apps that rebuild their bars). */
    function keep(fn) {
        var queued = false;
        var run = function () { queued = false; try { fn(); } catch (err) { /* the bar is not ready yet */ } };
        new MutationObserver(function () { if (!queued) { queued = true; setTimeout(run, 150); } }).observe(document.body, { childList: true, subtree: true });
        run();
    }

    window.DavixBuilderHost = { open: show, button: button, keep: keep };
})();
