/* The Davix H2I button in the panel of a heading or a text widget: the sidebar for that element, with the actions that suit it. What the AI suggests goes back into the widget. */
(function () {
    'use strict';
    var host = window.DavixBuilderHost;
    if (!host) { return; }
    function postId() { return window.elementor && elementor.config && elementor.config.document ? parseInt(elementor.config.document.id, 10) || 0 : 0; }

    // ------------------------------------------------------------ one widget
    // the widgets that hold a text, what kind of element each is for the sidebar, and the setting that holds the text
    var WIDGETS = { heading: { kind: 'heading', key: 'title' }, 'text-editor': { kind: 'text', key: 'editor' }, image: { kind: 'image', key: 'image' } };

    function plain(html) { var d = document.createElement('div'); d.innerHTML = String(html == null ? '' : html); return (d.textContent || '').replace(/\s+/g, ' ').trim(); }
    function escaped(text) { var d = document.createElement('div'); d.textContent = String(text); return d.innerHTML.split('\n').join('<br>'); }

    /** The words of the whole page, in reading order: what a title is written for. */
    function pageText(container, out) {
        out = out || [];
        (container.children || []).forEach(function (child) {
            var spec = WIDGETS[child.model.get('widgetType')];
            if (spec && spec.kind !== 'image') { out.push(plain(child.settings.get(spec.key))); }
            pageText(child, out);
        });
        return out.filter(Boolean).join('\n\n');
    }

    /** The texts of a widget that can be written: its controls of the kind text, text area and rich text that hold something, named as the panel names them. */
    var SKIP = { _element_id: 1, _css_classes: 1, custom_css: 1, html_tag: 1, header_size: 1 };
    function textFields(container) {
        var type = container.model.get('widgetType');
        var def = window.elementor && elementor.widgetsCache && elementor.widgetsCache[type];
        var controls = (def && def.controls) || {};
        var out = [];
        Object.keys(controls).forEach(function (name) {
            var c = controls[name];
            if (!c || SKIP[name] || name.charAt(0) === '_' || c.tab !== 'content' || /css_id|video_link|_custom|_url$/.test(name) || ['text', 'textarea', 'wysiwyg'].indexOf(c.type) < 0) { return; }
            var value = container.settings.get(name);
            if (typeof value !== 'string') { return; }
            var text = plain(value);
            if (!text) { return; }
            out.push({ id: name, label: c.label || name, text: text, heading: type === 'heading', wysiwyg: c.type === 'wysiwyg' });
        });
        return out;
    }

    /** Puts a made image into the image widget. */
    function applyImage(container, image) {
        var before = (container.settings.get('image') || {}).url || '';
        $e.run('document/elements/settings', { container: container, settings: { image: { id: image.id, url: image.url } } });
        return { before: before, after: (container.settings.get('image') || {}).url || '' };
    }

    /** Changes the widget, or adds a text widget under it, and reads it back so the sidebar can say what really happened. */
    function apply(container, spec, target, value) {
        var settings = {};
        if (target === 'block') {
            var before = plain(container.settings.get(spec.key));
            settings[spec.key] = spec.key === 'editor' ? '<p>' + escaped(value) + '</p>' : escaped(value);
            $e.run('document/elements/settings', { container: container, settings: settings });
            return { before: before, after: plain(container.settings.get(spec.key)) };
        }
        var at = container.model.collection.indexOf(container.model) + 1;
        $e.run('document/elements/create', { container: container.parent, model: { elType: 'widget', widgetType: 'text-editor', settings: { editor: '<p>' + escaped(value) + '</p>' } }, options: { at: at } });
        var made = container.parent.children[at];
        return { before: '', after: made ? plain(made.settings.get('editor')) : '' };
    }

    /** Opens the sidebar for a widget: its image, or the texts it holds. */
    function openFor(container) {
        var type = container.model.get('widgetType');
        var spec = WIDGETS[type];
        if (spec && spec.kind === 'image') {
            host.open(postId(), { kind: 'image', attachment: (container.settings.get('image') || {}).id || 0, apply: function (target, image) { return applyImage(container, image); } });
            return;
        }
        var fields = textFields(container);
        if (!fields.length) { return; }
        host.open(postId(), {
            kind: 'fields',
            label: (elementor.widgetsCache[type] || {}).title || 'Text',
            fields: fields.map(function (f) { return { id: f.id, label: f.label, text: f.text, heading: f.heading }; }),
            context: pageText(elementor.documents.getCurrent().container),
            apply: function (target, value) {
                var name = target.replace(/^el:/, '');
                var meta = fields.filter(function (f) { return f.id === name; })[0] || {};
                var before = plain(container.settings.get(name));
                var settings = {};
                settings[name] = meta.wysiwyg ? '<p>' + escaped(value) + '</p>' : String(value);
                $e.run('document/elements/settings', { container: container, settings: settings });
                return { before: before, after: plain(container.settings.get(name)) };
            }
        });
    }

    // the button of the row: small, in the brand colours
    (function () {
        var st = document.createElement('style');
        st.textContent = '.davix-el-open{display:inline-flex;align-items:center;justify-content:center;min-width:0;height:26px;padding:0 12px;border:1px solid rgba(255,100,180,.5);border-radius:999px;background:rgba(255,100,180,.1);color:#ff64b4;font:600 11px/1 inherit;cursor:pointer;transition:background .15s,box-shadow .15s}.davix-el-open:hover,.davix-el-open:focus-visible{background:rgba(255,100,180,.22);box-shadow:0 0 8px rgba(255,100,180,.3);outline:0}.davix-el-section .elementor-control-title{display:inline-flex;align-items:center}';
        document.head.appendChild(st);
    })();

    var LOGO = '<img src="' + (window.DavixBuilder ? window.DavixBuilder.logo : '') + '" alt="" width="16" height="16" style="vertical-align:-3px;margin-right:6px" />';

    /** One row of the Content tab, made like Elementor's own button rows: the name on the left, the button on the right. */
    function section(container, isImage) {
        var box = document.createElement('div');
        box.className = 'elementor-control elementor-control-type-button elementor-label-inline elementor-control-separator-default davix-el-section';
        box.setAttribute('data-id', container.id);
        box.innerHTML = '<div class="elementor-control-content"><div class="elementor-control-field"><label class="elementor-control-title">' + LOGO + 'Davix H2I</label>' +
            '<div class="elementor-control-input-wrapper"><button type="button" class="davix-el-open" title="' + (isImage ? 'Edit this picture, or make a new one' : 'Write, translate, rewrite or fix the texts of this widget') + '">' + (isImage ? 'Picture tools' : 'Open') + '</button></div></div></div>';
        box.querySelector('button').addEventListener('click', function () { openFor(container); });
        return box;
    }

    // the row sits at the end of the Content tab; Elementor redraws the panel when another widget or tab is chosen
    host.keep(function () {
        if (!window.elementor || !elementor.getPanelView) { return; }
        var controls = document.querySelector('#elementor-controls');
        var mine = document.querySelector('.davix-el-section');
        var tab = document.querySelector('.elementor-panel-navigation .elementor-tab-control-content');
        var view = elementor.getPanelView().getCurrentPageView && elementor.getPanelView().getCurrentPageView();
        var model = view && view.model;
        var container = model && model.get && model.get('widgetType') && elementor.getContainer ? elementor.getContainer(model.id) : null;
        var spec = container ? WIDGETS[container.model.get('widgetType')] : null;
        var isImage = !!spec && spec.kind === 'image';
        var wanted = controls && container && tab && tab.classList.contains('elementor-active') && (isImage || textFields(container).length);
        if (!wanted) { if (mine) { mine.remove(); } return; }
        if (mine && mine.getAttribute('data-id') === container.id && mine.parentNode === controls) { return; }
        if (mine) { mine.remove(); }
        // at the end of the first section (the widget's own content), before the next section heading
        var heads = controls.querySelectorAll('.elementor-control-type-section');
        var row = section(container, isImage);
        if (heads.length > 1) { controls.insertBefore(row, heads[1]); } else { controls.appendChild(row); }
    });
})();
