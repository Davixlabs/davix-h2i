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

    // the new widgets (Elementor 4) keep each setting as { $$type, value }: the widgets that hold a text, and the setting that holds it
    var ATOMIC_TEXT = { 'e-heading': { key: 'title', label: 'Heading', heading: true }, 'e-paragraph': { key: 'paragraph', label: 'Paragraph' }, 'e-button': { key: 'text', label: 'Button text' } };
    function isAtomic(type) { return String(type).indexOf('e-') === 0; }
    function unwrap(v) { return v && typeof v === 'object' && '$$type' in v ? v.value : v; }
    /** The Media Library id of the picture an image widget holds (the old widget keeps it as { id, url }, the new one nested). */
    function imageId(container) {
        var v = container.settings.get('image');
        if (container.model.get('widgetType') === 'e-image') {
            var src = unwrap(unwrap(v) && unwrap(v).src);
            var id = src && unwrap(src.id);
            return parseInt(id, 10) || 0;
        }
        return (v || {}).id || 0;
    }
    function isImageWidget(type) { return type === 'image' || type === 'e-image'; }

    /** The words of the whole page, in reading order: what a title is written for. */
    function pageText(container, out) {
        out = out || [];
        (container.children || []).forEach(function (child) {
            var type = child.model.get('widgetType');
            var spec = WIDGETS[type];
            var own = ATOMIC_TEXT[type];
            if (spec && spec.kind !== 'image') { out.push(plain(child.settings.get(spec.key))); }
            if (own) { out.push(plain(unwrap(child.settings.get(own.key)))); }
            pageText(child, out);
        });
        return out.filter(Boolean).join('\n\n');
    }

    /** The texts of a widget that can be written: its controls of the kind text, text area and rich text that hold something, named as the panel names them. */
    var SKIP = { _element_id: 1, _css_classes: 1, custom_css: 1, html_tag: 1, header_size: 1 };
    function textFields(container) {
        var type = container.model.get('widgetType');
        if (ATOMIC_TEXT[type]) {
            var one = ATOMIC_TEXT[type];
            var t = plain(unwrap(container.settings.get(one.key)));
            return t ? [{ id: one.key, label: one.label, text: t, heading: !!one.heading, atomic: true }] : [];
        }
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
        // the texts of repeater items (the tabs of tabs, the items of an accordion or an icon list ...): one row for each text of each item
        Object.keys(controls).forEach(function (name) {
            var c = controls[name];
            if (!c || c.type !== 'repeater' || SKIP[name] || c.tab !== 'content') { return; }
            var items = container.settings.get(name);
            var models = items && items.models ? items.models : [];
            var fields = Array.isArray(c.fields) ? c.fields : Object.keys(c.fields || {}).map(function (k) { var f = c.fields[k]; f.name = f.name || k; return f; });
            models.forEach(function (item, i) {
                fields.forEach(function (f) {
                    if (!f || SKIP[f.name] || f.name.charAt(0) === '_' || /css_id|video_link|_custom|_url$/.test(f.name) || ['text', 'textarea', 'wysiwyg'].indexOf(f.type) < 0) { return; }
                    var value = item.get(f.name);
                    var text = typeof value === 'string' ? plain(value) : '';
                    if (!text) { return; }
                    out.push({ id: name + '--' + i + '--' + f.name, label: (c.label || name) + ' ' + (i + 1) + ' – ' + (f.label || f.name), text: text, wysiwyg: f.type === 'wysiwyg', repeater: { name: name, index: i, field: f.name } });
                });
            });
        });
        return out;
    }

    /** The settings of the thing a text field lives in (the widget, or one item of a repeater) and the setting's name. */
    function holder(container, meta, name) {
        if (meta.repeater) {
            var list = container.repeaters && container.repeaters[meta.repeater.name];
            var item = list && list.children && list.children[meta.repeater.index];
            return item ? { box: item, key: meta.repeater.field, read: function () { return plain(item.settings.get(meta.repeater.field)); } } : null;
        }
        return { box: container, key: name, read: function () { var v = container.settings.get(name); return plain(meta.atomic ? unwrap(v) : v); } };
    }

    /** Puts a made image into the image widget. */
    function applyImage(container, image) {
        if (container.model.get('widgetType') === 'e-image') {
            var held = unwrap(container.settings.get('image')) || {};
            var before = imageId(container);
            var size = held.size || { $$type: 'string', value: 'full' };
            $e.run('document/elements/settings', { container: container, settings: { image: { $$type: 'image', value: { src: { $$type: 'image-src', value: { id: { $$type: 'image-attachment-id', value: Number(image.id) }, url: null } }, size: size } } } });
            var after = imageId(container);
            return { before: before ? String(before) : '', after: after ? image.url || String(after) : '' };
        }
        var was = (container.settings.get('image') || {}).url || '';
        $e.run('document/elements/settings', { container: container, settings: { image: { id: image.id, url: image.url } } });
        return { before: was, after: (container.settings.get('image') || {}).url || '' };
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
        if (isImageWidget(type)) {
            host.open(postId(), { kind: 'image', attachment: imageId(container), apply: function (target, image) { return applyImage(container, image); } });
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
                var at = holder(container, meta, name);
                if (!at) { return { before: '', after: '' }; }
                var read = at.read;
                var before = read();
                var settings = {};
                settings[at.key] = meta.atomic ? { $$type: 'escaped-html', value: escaped(value) } : (meta.wysiwyg ? '<p>' + escaped(value) + '</p>' : String(value));
                $e.run('document/elements/settings', { container: at.box, settings: settings });
                return { before: before, after: read() };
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

    /** The row for the new widgets' panel: made like the list rows of that panel (a divider, then the name and the button). */
    function atomicRow(container, isImage) {
        var box = document.createElement('div');
        box.className = 'davix-el-section davix-el-atomic';
        box.setAttribute('data-id', container.id);
        box.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-top:1px solid rgba(127,127,127,.25)';
        box.innerHTML = '<span style="display:inline-flex;align-items:center;font-size:12px;font-weight:500">' + LOGO + 'Davix H2I</span><button type="button" class="davix-el-open">' + (isImage ? 'Picture tools' : 'Open') + '</button>';
        box.querySelector('button').addEventListener('click', function () { openFor(container); });
        return box;
    }

    /** The widget that is open in the panel. */
    function current() {
        var chosen = elementor.selection && elementor.selection.getElements ? elementor.selection.getElements() : [];
        if (chosen && chosen.length === 1) { return chosen[0]; }
        var view = elementor.getPanelView().getCurrentPageView && elementor.getPanelView().getCurrentPageView();
        var model = view && view.model;
        return model && model.get && model.get('widgetType') && elementor.getContainer ? elementor.getContainer(model.id) : null;
    }

    // the row sits in the panel of the widget: at the end of the Content tab (the old widgets), or of the General tab (the new ones); Elementor redraws the panel when another widget or tab is chosen
    host.keep(function () {
        if (!window.elementor || !elementor.getPanelView) { return; }
        var mine = document.querySelector('.davix-el-section');
        var container = current();
        var type = container ? container.model.get('widgetType') : '';
        var isImage = isImageWidget(type);
        var wanted = container && (isImage || textFields(container).length);
        var list = null;
        var controls = document.querySelector('#elementor-controls');
        if (isAtomic(type)) {
            var open = document.querySelector('#elementor-panel [role=tabpanel]:not([hidden])');
            list = open && open.querySelector('.MuiList-root');
            wanted = wanted && !!list && !!document.querySelector('#elementor-panel [role=tab][aria-selected=true]') && /settings/.test(document.querySelector('#elementor-panel [role=tab][aria-selected=true]').id);
        } else {
            var tab = document.querySelector('.elementor-panel-navigation .elementor-tab-control-content');
            wanted = wanted && !!controls && !!tab && tab.classList.contains('elementor-active');
        }
        if (!wanted) { if (mine) { mine.remove(); } return; }
        var parent = isAtomic(type) ? list : controls;
        if (mine && mine.getAttribute('data-id') === container.id && mine.parentNode === parent) { return; }
        if (mine) { mine.remove(); }
        if (isAtomic(type)) { list.appendChild(atomicRow(container, isImage)); return; }
        // at the end of the first section (the widget's own content), before the next section heading
        var heads = controls.querySelectorAll('.elementor-control-type-section');
        var row = section(container, isImage);
        if (heads.length > 1) { controls.insertBefore(row, heads[1]); } else { controls.appendChild(row); }
    });
})();

/* The Davix H2I button of the whole page, in the top bar of Elementor after its own icons on the left: the page's text, its files, and what can be made for it. */
(function () {
    'use strict';
    var host = window.DavixBuilderHost;
    if (!host) { return; }
    host.keep(function () {
        var grid = document.querySelector('#elementor-editor-wrapper-v2 header .MuiGrid-container');
        var stack = grid && grid.children[1];
        if (!stack || stack.querySelector('.davix-el-top')) { return; }
        // made like the icons beside it: the same classes, so it has their size, colour and hover
        var model = stack.querySelector('button[aria-label="History"], button[aria-label="Angie"]');
        if (!model) { return; }
        var cfg = window.DavixBuilder || {};
        var span = document.createElement('span');
        span.className = model.parentNode.className + ' davix-el-top';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = model.className.replace(/\bMui-selected\b/g, '').trim();
        btn.setAttribute('aria-label', 'Davix H2I');
        btn.setAttribute('title', 'Davix H2I: text, files and what can be made for this page');
        btn.innerHTML = '<img src="' + (cfg.logoWhite || cfg.logo) + '" alt="" width="18" height="18" style="display:block" />';
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var id = window.elementor && elementor.config && elementor.config.document ? parseInt(elementor.config.document.id, 10) || 0 : 0;
            host.open(id, { kind: 'post' });
        });
        span.appendChild(btn);
        stack.appendChild(span);
    });
})();
