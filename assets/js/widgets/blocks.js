/* The Davix H2I blocks (QR code, chart, AI image, PDF button). Their settings come from the description each widget gives of itself (DavixWidgetsData), the
   same one Bricks and Elementor use. Written without a build step: plain wp.element calls. */
(function (wp, root) {
    'use strict';
    if (!wp || !wp.blocks || !root.DavixWidgets) { return; }

    var el = wp.element.createElement;
    var useRef = wp.element.useRef;
    var useState = wp.element.useState;
    var C = wp.components;
    var BE = wp.blockEditor;
    var D = root.DavixWidgets.data;
    var T = D.i18n || {};

    function show(field, attrs) {
        var req = field.requires;
        if (!req) { return true; }
        return Object.keys(req).every(function (k) { return req[k].indexOf(String(attrs[k])) > -1; });
    }

    function control(field, attrs, setAttributes) {
        var name = field.name;
        var value = attrs[name];
        var set = function (v) { var o = {}; o[name] = v; setAttributes(o); };
        var common = { key: name, label: field.label, help: field.help || undefined };
        switch (field.type) {
            case 'select':
                return el(C.SelectControl, Object.assign({}, common, { value: String(value), options: Object.keys(field.options).map(function (k) { return { value: k, label: field.options[k] }; }), onChange: set, __nextHasNoMarginBottom: true }));
            case 'switch':
                return el(C.ToggleControl, Object.assign({}, common, { checked: !!value, onChange: set, __nextHasNoMarginBottom: true }));
            case 'textarea':
                return el(C.TextareaControl, Object.assign({}, common, { value: value || '', rows: field.rows || 4, placeholder: field.placeholder, onChange: set, __nextHasNoMarginBottom: true }));
            case 'number':
                return el(C.__experimentalNumberControl || C.TextControl, Object.assign({}, common, { type: 'number', value: value, min: field.min, max: field.max, onChange: function (v) { set(v === '' ? field.default : Number(v)); }, __nextHasNoMarginBottom: true }));
            case 'color':
                return el('div', { key: name, className: 'dvw-color' },
                    el('label', { style: { display: 'block', fontWeight: 600, marginBottom: 4 } }, field.label),
                    el('input', { type: 'color', value: value || field.default, onChange: function (e) { set(e.target.value); }, style: { width: '100%', height: 32, padding: 0, border: '1px solid #ccc', borderRadius: 4 } }),
                    field.help ? el('p', { className: 'components-base-control__help' }, field.help) : null);
            case 'media':
                return el('div', { key: name, style: { marginBottom: 16 } },
                    el('label', { style: { display: 'block', fontWeight: 600, marginBottom: 4 } }, field.label),
                    el(BE.MediaUploadCheck, null, el(BE.MediaUpload, {
                        allowedTypes: ['image'], value: value || 0, onSelect: function (m) { set(m.id); },
                        render: function (p) { return el(C.Button, { variant: 'secondary', onClick: p.open }, value ? ('#' + value) : (T.chooseFile || 'Choose')); }
                    })),
                    value ? el(C.Button, { variant: 'link', isDestructive: true, onClick: function () { set(0); }, style: { marginLeft: 8 } }, T.remove || 'Remove') : null,
                    field.help ? el('p', { className: 'components-base-control__help' }, field.help) : null);
            default:
                return el(C.TextControl, Object.assign({}, common, { value: value || '', placeholder: field.placeholder, onChange: set, __nextHasNoMarginBottom: true }));
        }
    }

    function groups(type) {
        var order = [];
        var map = {};
        type.fields.forEach(function (f) {
            var g = f.group || 'Settings';
            if (!map[g]) { map[g] = []; order.push(g); }
            map[g].push(f);
        });
        return order.map(function (g) { return { title: g, fields: map[g] }; });
    }

    function settingsOf(type, attrs) {
        var o = {};
        type.fields.forEach(function (f) { o[f.name] = attrs[f.name]; });
        return o;
    }

    function register(typeId) {
        var type = D.types[typeId];
        var attributes = { image: { type: 'number', default: 0 }, hash: { type: 'string', default: '' } };
        type.fields.forEach(function (f) {
            attributes[f.name] = { type: f.type === 'number' || f.type === 'media' ? 'number' : (f.type === 'switch' ? 'boolean' : 'string'), default: f.default };
        });

        wp.blocks.registerBlockType('davix-h2i/' + typeId, {
            apiVersion: 2,
            title: type.label,
            description: type.description,
            category: 'davix-h2i',
            icon: type.icon.replace('dashicons-', ''),
            attributes: attributes,
            supports: { html: false, align: ['wide', 'full'] },

            edit: function (props) {
                var attrs = props.attributes;
                var setAttributes = props.setAttributes;
                var postId = wp.data.useSelect(function (select) { var ed = select('core/editor'); return ed && ed.getCurrentPostId ? ed.getCurrentPostId() : 0; }, []);
                var tick = useState(0);
                var attrsRef = useRef(attrs);
                attrsRef.current = attrs;
                var ctrlRef = useRef(null);
                if (!ctrlRef.current) {
                    ctrlRef.current = new root.DavixWidgets.Controller({
                        type: typeId,
                        postId: postId,
                        getSettings: function () { return settingsOf(type, attrsRef.current); },
                        getStored: function () { return { image: attrsRef.current.image, hash: attrsRef.current.hash }; },
                        onStored: function (s) { setAttributes({ image: s.image, hash: s.hash }); }
                    });
                    ctrlRef.current.on(function () { tick[1](function (n) { return n + 1; }); });
                }
                var ctrl = ctrlRef.current;
                ctrl.postId = postId;

                // the settings changed: ask how the widget stands (this never makes anything)
                var sig = JSON.stringify(settingsOf(type, attrs)) + '|' + attrs.image + '|' + attrs.hash;
                var last = useRef('');
                if (last.current !== sig) { last.current = sig; if (ctrl.state || ctrl.mounted) { ctrl.refresh(); } }

                var live = typeId === 'pdf' && attrs.mode === 'live';
                var state = ctrl.state;
                var img = state && state.image ? state.image : null;

                var panelNode = live
                    ? el('p', { className: 'dvw-note' }, T.live)
                    : el('div', {
                        ref: function (node) { if (node && !node.__dvw) { node.__dvw = 1; ctrl.mounted = true; root.DavixWidgets.mountPanel(node, ctrl); } }
                    });

                var inspector = el(BE.InspectorControls, null,
                    el(C.PanelBody, { title: type.label, initialOpen: true }, panelNode),
                    groups(type).map(function (g, i) {
                        var visible = g.fields.filter(function (f) { return show(f, attrs); });
                        return el(C.PanelBody, { key: g.title, title: g.title, initialOpen: i === 0 }, visible.map(function (f) { return control(f, attrs, setAttributes); }));
                    }));

                var canvas;
                if (typeId === 'pdf') {
                    canvas = el('div', { className: 'dvw-canvas' },
                        el('div', { className: 'dvw-canvas__title' }, el('span', { className: 'dashicons ' + type.icon }), type.label),
                        el('span', { style: { display: 'inline-block', padding: '10px 18px', borderRadius: 8, background: attrs.style === 'solid' ? attrs.color : 'transparent', color: attrs.style === 'solid' ? attrs.text_color : attrs.color, border: '2px solid ' + attrs.color, fontWeight: 600 } }, attrs.label || 'Download PDF'),
                        el('div', { className: 'dvw-canvas__hint' }, live ? T.live : (attrs.image ? (state && state.state === 'stale' ? T.stale : T.current) : T.none)));
                } else {
                    canvas = el('div', { className: 'dvw-canvas' + (state && state.state === 'stale' ? ' is-stale' : '') },
                        img ? el('img', { src: img.url, alt: '', style: { maxWidth: attrs.display_width > 0 ? attrs.display_width : '100%' } }) : el('div', null,
                            el('div', { className: 'dvw-canvas__title' }, el('span', { className: 'dashicons ' + type.icon }), type.label),
                            el('div', { className: 'dvw-canvas__hint' }, T.none + '. ' + (T.generate || 'Generate') + ' ->')),
                        state && state.state === 'stale' ? el('div', { className: 'dvw-canvas__hint' }, T.stale) : null);
                }
                return el('div', BE.useBlockProps(), inspector, canvas);
            },

            save: function () { return null; }
        });
    }

    Object.keys(D.types).forEach(register);
})(window.wp, window);
