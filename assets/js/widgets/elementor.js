/* The Generate panel inside the Elementor editor. When one of the Davix H2I widgets is opened, the shared panel is put in its "Generate" section; the picture's id
   and the fingerprint it was made with are saved in the widget's two hidden settings (through Elementor's own command, so undo works). */
(function (root, $) {
    'use strict';
    if (!root.DavixWidgets) { return; }
    var D = root.DavixWidgets.data;

    function plain(type, model) {
        var out = {};
        var s = model.get('settings');
        type.fields.forEach(function (f) {
            var v = s.get(f.name);
            if (f.type === 'switch') { v = v === 'yes'; }
            if (f.type === 'media') { v = v && v.id ? v.id : 0; }
            out[f.name] = v;
        });
        return out;
    }

    function open(typeId, panel, model, view) {
        var type = D.types[typeId];
        var tries = 0;
        var mount = function () {
            var host = panel.$el.find('.dvw-elementor-host')[0];
            if (!host) { if (tries++ < 20) { setTimeout(mount, 100); } return; }
            if (host.__dvw) { return; }
            host.__dvw = 1;
            var settings = model.get('settings');
            var ctrl = new root.DavixWidgets.Controller({
                type: typeId,
                postId: root.elementor && root.elementor.config && root.elementor.config.document ? root.elementor.config.document.id : 0,
                getSettings: function () { return plain(type, model); },
                getStored: function () { return { image: parseInt(settings.get('image'), 10) || 0, hash: settings.get('hash') || '' }; },
                onStored: function (s) {
                    root.$e.run('document/elements/settings', { container: view.getContainer(), settings: { image: s.image, hash: s.hash } });
                }
            });
            if (typeId === 'pdf') {
                ctrl.getSettings = function () { return plain(type, model); };
            }
            root.DavixWidgets.mountPanel(host, ctrl);
            var timer;
            settings.on('change', function (m) {
                // changing the stored id / hash is our own doing; everything else may change how the widget stands
                clearTimeout(timer);
                timer = setTimeout(function () { ctrl.refresh(); }, 150);
            });
        };
        mount();
    }

    $(root).on('elementor:init', function () {
        Object.keys(D.types).forEach(function (id) {
            root.elementor.hooks.addAction('panel/open_editor/widget/davix_h2i_' + id.replace(/-/g, '_'), function (panel, model, view) { open(id, panel, model, view); });
        });
    });
})(window, window.jQuery);
