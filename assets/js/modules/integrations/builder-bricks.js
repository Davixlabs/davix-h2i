/* The Davix H2I button in the Bricks toolbar, with the other actions on the right (before "Edit in WordPress"). */
(function () {
    'use strict';
    var host = window.DavixBuilderHost;
    if (!host) { return; }
    function postId() { return window.bricksData ? parseInt(window.bricksData.postId, 10) || 0 : 0; }

    host.keep(function () {
        var end = document.querySelector('#bricks-toolbar-top .group-wrapper.end');
        if (!end || end.querySelector('.davix-builder-btn')) { return; }
        var ref = end.querySelector('li.wordpress') || end.querySelector('li.preview');
        var li = host.button('li', ref ? ref.className.replace(/\b(wordpress|new-tab|preview|active)\b/g, '').trim() : '', postId);
        li.setAttribute('data-balloon', 'Davix H2I');
        li.setAttribute('data-balloon-pos', 'bottom');
        end.insertBefore(li, ref || null);
    });
})();
