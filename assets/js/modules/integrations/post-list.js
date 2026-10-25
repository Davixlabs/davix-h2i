/* The bulk action "Davix H2I" of the Posts, Pages and Products lists: opens the sidebar on the ticked items, with the same tools as the
   Media Library's (the AI writing tools for each post, and the images of all of them). Nothing is sent until the person runs an action. */
(function () {
    'use strict';
    Dvx.ready(function () {
        var list = document.getElementById('posts-filter');
        if (!list || !window.DvxPost || !window.DvxPost.openMany) { return; }
        list.addEventListener('submit', function (e) {
            var a = (list.querySelector('select[name="action"]') || {}).value;
            var b = (list.querySelector('select[name="action2"]') || {}).value;
            if (a !== 'davix_h2i_open' && b !== 'davix_h2i_open') { return; }
            e.preventDefault();
            var picked = Dvx.qsa('input[name="post[]"]:checked', list).map(function (c) { return c.value; });
            if (!picked.length) { Dvx.toast('Tick the items you want to work on first.', 'info'); return; }
            Dvx.api('integrations/posts/context', { query: { ids: picked.join(',') } })
                .then(function (res) {
                    if (!res.posts.length) { Dvx.toast('You are not allowed to change these items.', 'error'); return; }
                    window.DvxPost.openMany(res.posts);
                })
                .catch(function (err) { Dvx.toast(err.message, 'error'); });
        });
    });
})();
