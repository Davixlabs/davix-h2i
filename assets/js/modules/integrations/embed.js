/* The Davix H2I sidebar in the frame over a page builder: opens as soon as the frame has loaded and every time the builder asks, and tells the builder when it is closed. */
(function () {
    'use strict';
    if (!window.Dvx || !window.DvxPost || !(window.DavixH2I || {}).embed) { return; }
    var parentWin = window.parent;
    function tell(what) { try { parentWin.postMessage({ davixEmbed: what }, window.location.origin); } catch (e) { /* the builder is gone */ } }

    var asked = {}; // requests to put a result into the builder's element, waiting for its answer
    var counter = 0;
    function putInElement(target, value) {
        return new Promise(function (resolve) {
            var id = ++counter;
            asked[id] = resolve;
            parentWin.postMessage({ davixEmbed: 'apply', id: id, target: target, value: value }, window.location.origin);
            setTimeout(function () { if (asked[id]) { delete asked[id]; resolve({ before: '', after: '' }); } }, 5000);
        });
    }

    window.addEventListener('message', function (e) {
        if (e.origin !== window.location.origin || !e.data || !e.data.davixEmbed) { return; }
        if (e.data.davixEmbed === 'applied' && asked[e.data.id]) { asked[e.data.id](e.data.result); delete asked[e.data.id]; }
        if (e.data.davixEmbed !== 'open') { return; }
        if (e.data.element && e.data.element.kind === 'post') { window.DvxPost.open({ tab: 'post-text' }); return; }
        if (e.data.element) { window.DvxPost.openElement(Object.assign({}, e.data.element, { apply: putInElement })); }
    });
    document.addEventListener('dvx:drawer-closed', function () { tell('closed'); });

    // the builder answers "ready" with what to show: the post's sidebar, or the element the person chose
    Dvx.ready(function () { tell('ready'); });
})();
