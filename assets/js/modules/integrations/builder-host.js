/* Shows the Davix H2I sidebar over a page builder: a frame with the sidebar's own page, opened by the button the builder's script adds. */
(function () {
    'use strict';
    var cfg = window.DavixBuilder;
    if (!cfg || window.DavixBuilderHost) { return; }
    var frame = null;
    var shownPost = 0;
    var pending = { tab: '', element: null }; // what the frame is asked to show when it is ready: the post's sidebar, or one element of the page

    /** Only what can travel to the frame; the way back into the builder (apply) stays here. */
    function sendable(element) { return element ? { kind: element.kind, text: element.text, context: element.context || '' } : null; }

    /**
     * @param {number} postId
     * @param {string} [tab]     a tab of the post's sidebar
     * @param {object} [element] one element of the page: { kind, text, context, apply(target, value) -> { before, after } }
     */
    function show(postId, tab, element) {
        if (!postId) { return; }
        pending = { tab: tab || '', element: element || null };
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
        open();
    }

    function open() {
        frame.contentWindow.postMessage({ davixEmbed: 'open', tab: pending.tab, element: sendable(pending.element) }, window.location.origin);
    }

    window.addEventListener('message', function (e) {
        if (e.origin !== window.location.origin || !e.data || !frame || e.source !== frame.contentWindow) { return; }
        var what = e.data.davixEmbed;
        if (what === 'ready') { open(); }
        if (what === 'closed') { setTimeout(function () { if (frame) { frame.hidden = true; } }, 320); }
        if (what === 'apply' && pending.element) {
            // the frame asks for a result to be put into the element; the answer is what the element holds afterwards
            var result;
            try { result = pending.element.apply(e.data.target, e.data.value); } catch (err) { result = { before: '', after: '' }; }
            frame.contentWindow.postMessage({ davixEmbed: 'applied', id: e.data.id, result: result }, window.location.origin);
        }
    });

    function img() { return '<img src="' + cfg.logo + '" alt="" width="20" height="20" />'; }

    /** The Davix H2I button, drawn like the builder's other buttons (the builder's script passes its own classes); a click runs onClick. */
    function icon(tag, cls, onClick) {
        var el = document.createElement(tag);
        el.className = (cls ? cls + ' ' : '') + 'davix-builder-btn';
        el.setAttribute('title', cfg.label);
        el.setAttribute('aria-label', cfg.label);
        el.innerHTML = img();
        el.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); onClick(); });
        return el;
    }

    /** The button of a builder's bar: it opens the sidebar of the post. */
    function button(tag, cls, postId) {
        return icon(tag, cls, function () { show(typeof postId === 'function' ? postId() : postId); });
    }

    /** Runs fn now and whenever the builder redraws its bar (the builders are single-page apps that rebuild their bars). */
    function keep(fn) {
        var queued = false;
        var run = function () { queued = false; try { fn(); } catch (err) { /* the bar is not ready yet */ } };
        new MutationObserver(function () { if (!queued) { queued = true; setTimeout(run, 150); } }).observe(document.body, { childList: true, subtree: true });
        run();
    }

    window.DavixBuilderHost = { open: show, button: button, icon: icon, keep: keep };
})();
