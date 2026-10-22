/* The Davix H2I sidebar in the frame over a page builder: opens as soon as the frame has loaded and every time the builder asks, and tells the builder when it is closed. */
(function () {
    'use strict';
    if (!window.Dvx || !window.DvxPost || !(window.DavixH2I || {}).embed) { return; }
    var parentWin = window.parent;
    function tell(what) { try { parentWin.postMessage({ davixEmbed: what }, window.location.origin); } catch (e) { /* the builder is gone */ } }

    window.addEventListener('message', function (e) {
        if (e.origin !== window.location.origin || !e.data || !e.data.davixEmbed) { return; }
        if (e.data.davixEmbed === 'open') { window.DvxPost.open(e.data.tab ? { tab: e.data.tab } : {}); }
    });
    document.addEventListener('dvx:drawer-closed', function () { tell('closed'); });

    Dvx.ready(function () { tell('ready'); window.DvxPost.open(); });
})();
