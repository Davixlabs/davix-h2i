/* The Generate panel inside the Bricks builder. The "Generate" group of each Davix H2I element holds an empty box; when the group is opened, the shared panel is
   put in it. The picture's id and the fingerprint it was made with are written to the element's own settings, so Bricks saves and redraws it. The builder
   has no hook for "this element's settings changed", so while the panel is open the settings are looked at a few times a second. */
(function (root) {
    'use strict';
    if (!root.DavixWidgets) { return; }
    var D = root.DavixWidgets.data;

    function app() {
        var el = root.document.querySelector('[data-v-app]');
        return el && el.__vue_app__ ? el.__vue_app__.config.globalProperties : null;
    }

    function active() {
        var gp = app();
        return gp && gp.$_state && gp.$_state.activeElement ? gp.$_state.activeElement : null;
    }

    function plain(type, settings) {
        var out = {};
        type.fields.forEach(function (f) {
            var v = settings[f.name];
            if (f.type === 'switch') { v = !!v; }
            if (f.type === 'media') { v = v && v.id ? v.id : 0; }
            if (f.type === 'color' && v && typeof v === 'object') { v = v.hex || v.raw || ''; }
            out[f.name] = v;
        });
        return out;
    }

    function mount(host) {
        var typeId = host.getAttribute('data-dvw-type');
        var type = D.types[typeId];
        var first = active();
        if (!type || !first) { return; }
        var elementId = first.id;
        var current = function () { var a = active(); return a && a.id === elementId ? a : null; };
        var ctrl = new root.DavixWidgets.Controller({
            type: typeId,
            postId: root.bricksData && root.bricksData.postId ? parseInt(root.bricksData.postId, 10) : 0,
            getSettings: function () { var a = current(); return a ? plain(type, a.settings || {}) : {}; },
            getStored: function () { var a = current(); var s = a ? a.settings || {} : {}; return { image: parseInt(s.image, 10) || 0, hash: s.hash || '' }; },
            onStored: function (s) {
                var a = current();
                if (a) { a.settings = a.settings || {}; a.settings.image = s.image; a.settings.hash = s.hash; }
            }
        });
        host.setAttribute('data-dvw-mounted', '1');
        root.DavixWidgets.mountPanel(host, ctrl);

        var last = '';
        var timer = root.setInterval(function () {
            if (!root.document.body.contains(host)) { root.clearInterval(timer); return; }
            var a = current();
            if (!a) { return; }
            var sig = JSON.stringify(plain(type, a.settings || {})) + '|' + (a.settings || {}).image + '|' + (a.settings || {}).hash;
            if (last && sig !== last) { ctrl.refresh(); }
            last = sig;
        }, 500);
    }

    function scan() {
        root.document.querySelectorAll('.dvw-bricks-host:not([data-dvw-mounted])').forEach(mount);
    }

    new root.MutationObserver(scan).observe(root.document.body, { childList: true, subtree: true });
    scan();
})(window);
