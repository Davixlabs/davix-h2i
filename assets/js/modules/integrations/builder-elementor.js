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

    if (window.elementor && elementor.hooks) {
        elementor.hooks.addAction('panel/open_editor/widget', function (panel, model, view) {
            var spec = WIDGETS[model.get('widgetType')];
            if (!spec || !panel.$el || panel.$el.find('.davix-element-bar').length) { return; }
            var bar = document.createElement('div');
            bar.className = 'davix-element-bar';
            bar.style.cssText = 'padding:10px 20px;border-bottom:1px solid rgba(127,127,127,.25)';
            bar.innerHTML = '<button type="button" class="elementor-button e-btn-txt" style="display:inline-flex;align-items:center;gap:8px;cursor:pointer"><img src="' + window.DavixBuilder.logo + '" alt="" width="18" height="18" /><span>' + (spec.kind === 'image' ? 'Davix H2I: edit or make this image' : 'Davix H2I: what can be done with this text') + '</span></button>';
            bar.firstChild.addEventListener('click', function () {
                var container = view.getContainer();
                if (spec.kind === 'image') {
                    host.open(postId(), { kind: 'image', attachment: (container.settings.get('image') || {}).id || 0, apply: function (target, image) { return applyImage(container, image); } });
                    return;
                }
                var text = plain(container.settings.get(spec.key));
                if (!text) { return; }
                host.open(postId(), {
                    kind: spec.kind,
                    text: text,
                    context: pageText(elementor.documents.getCurrent().container),
                    apply: function (target, value) { return apply(container, spec, target, value); }
                });
            });
            panel.$el.prepend(bar);
        });
    }
})();
