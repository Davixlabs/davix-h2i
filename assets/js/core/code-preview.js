/* Preview of an HTML / CSS field: a button beside the { } menu opens a window with the code as it is sent to the service.
   The site variables ({site_name}, {post_title} ...) are filled in by the plugin (the server does it, for what is open), and each {{name}}
   gets the value the person typed in its field. A second tab shows how the result looks. */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var VAR = /\{\{\s*([A-Za-z_][A-Za-z0-9_.\-]*)\s*\}\}/g;
    var EYE = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var modal = null, lastFocus = null;

    function fieldOf(scope, key) { return Dvx.qs('[data-p="' + key + '"], [data-vp="' + key + '"]', scope); }

    /** The values of the person's own variables, from the fields under the HTML / CSS. */
    function valuesIn(scope) {
        var out = {};
        var box = scope && scope.__vars ? scope.__vars.box : null;
        if (box) {
            Dvx.qsa('[data-var]', box).forEach(function (row) { out[row.getAttribute('data-var')] = Dvx.qs('input', row).value; });
        }
        return out;
    }

    function fill(text, values) {
        return String(text).replace(VAR, function (all, name) {
            return Object.prototype.hasOwnProperty.call(values, name) && values[name] !== '' ? values[name] : all;
        });
    }

    function close() {
        if (!modal) { return; }
        modal.remove(); modal = null;
        document.removeEventListener('keydown', onKey, true);
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    }
    function onKey(e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } }

    function block(title, code) {
        return '<div class="dvx-cp__block"><div class="dvx-cp__bar"><b>' + esc(title) + '</b><button type="button" class="dvx-pill" data-cp-copy>Copy</button></div>' +
            '<pre class="dvx-cp__code" tabindex="0">' + (code.trim() === '' ? '<span class="dvx-muted">Empty</span>' : esc(code)) + '</pre></div>';
    }

    function show(btn, textarea) {
        // in the full-screen editor the code is the one being edited there, and the other field is the one of the form behind it
        var open = textarea.closest('.dvs-fullscreen-editor') && Dvx.expandOpen ? Dvx.expandOpen() : null;
        var home = open ? open.target : textarea;
        var scope = home.closest('[data-op-form]') || home.closest('table') || document;
        var htmlEl = fieldOf(scope, 'html'), cssEl = fieldOf(scope, 'css');
        var text = function (el) { return el ? (open && el === open.target ? open.text : el.value) : ''; };
        var ctx = window.DvxDrawer && window.DvxDrawer.context && home.closest('#davix-h2i-modal') ? window.DvxDrawer.context() : {};
        lastFocus = btn;
        close();
        lastFocus = btn;
        modal = document.createElement('div');
        modal.className = 'dvx-cp';
        modal.innerHTML = '<div class="dvx-cp__box" role="dialog" aria-modal="true" aria-label="Preview of the code"><div class="dvx-cp__head"><h3>Preview</h3>' +
            '<div class="dvx-cp__tabs" role="tablist"><button type="button" role="tab" class="is-on" data-cp-tab="code">Code</button><button type="button" role="tab" data-cp-tab="look">How it looks</button></div>' +
            '<button type="button" class="dvs-icon-btn dvs-icon-btn--ghost" data-cp-close aria-label="Close"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>' +
            '<p class="dvx-cp__note">This is the code that is sent. Site variables are replaced with their data, and each <code>{{name}}</code> with what you typed in its field. A variable you left empty stays as it is.</p>' +
            '<div class="dvx-cp__body" data-cp-body><p class="dvx-muted">Loading…</p></div></div>';
        document.body.appendChild(modal);
        document.addEventListener('keydown', onKey, true);
        modal.addEventListener('mousedown', function (e) { if (e.target === modal) { close(); } });
        var html = '', css = '';
        var body = Dvx.qs('[data-cp-body]', modal);

        function paint(tab) {
            Dvx.qsa('[data-cp-tab]', modal).forEach(function (t) { t.classList.toggle('is-on', t.getAttribute('data-cp-tab') === tab); });
            if (tab === 'look') {
                body.innerHTML = '<iframe class="dvx-cp__frame" sandbox="" title="How the result looks"></iframe>';
                Dvx.qs('iframe', body).srcdoc = '<!doctype html><meta charset="utf-8"><style>' + css + '</style>' + html;
            } else {
                body.innerHTML = block('HTML', html) + block('CSS', css);
            }
        }
        modal.addEventListener('click', function (e) {
            if (e.target.closest('[data-cp-close]')) { close(); return; }
            var t = e.target.closest('[data-cp-tab]');
            if (t) { paint(t.getAttribute('data-cp-tab')); return; }
            var c = e.target.closest('[data-cp-copy]');
            if (c) {
                var code = Dvx.qs('pre', c.closest('.dvx-cp__block')).textContent;
                if (navigator.clipboard) { navigator.clipboard.writeText(code).then(function () { Dvx.toast('Copied.', 'success'); }); }
            }
        });

        Dvx.api('render/preview', { method: 'POST', body: { html: text(htmlEl), css: text(cssEl), attachment_id: ctx.attachment_id || 0, post_id: ctx.post_id || 0 } })
            .then(function (res) {
                if (!modal) { return; }
                var d = (res && (res.data || res)) || {};
                var values = valuesIn(scope);
                html = fill(d.html !== undefined ? d.html : text(htmlEl), values);
                css = fill(d.css !== undefined ? d.css : text(cssEl), values);
                paint('code');
            })
            .catch(function (err) { if (modal) { body.innerHTML = '<p class="dvx-muted">' + esc(err && err.message ? err.message : 'The preview could not be made.') + '</p>'; } });
    }

    /** Adds the Preview button as the first thing in the group of the { } button, so both sit at the same height. */
    function mount(wrap, textarea) {
        if (Dvx.qs('.dvx-cp__btn', wrap)) { return; }
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'dvs-icon-btn dvs-icon-btn--ghost dvx-cp__btn';
        btn.title = 'Preview the code that is sent';
        btn.setAttribute('aria-label', 'Preview the code that is sent');
        btn.innerHTML = EYE;
        btn.addEventListener('click', function (e) { e.stopPropagation(); show(btn, textarea); });
        wrap.insertBefore(btn, wrap.firstChild);
    }

    /** The { } menus are made by the library script, which may run before this one: add the button to each that is already there, and to the next ones. */
    function scan() { Dvx.qsa('.dvx-wpvars').forEach(function (w) { if (w.__textarea) { mount(w, w.__textarea); } }); }
    Dvx.ready(function () { scan(); new MutationObserver(scan).observe(document.body, { childList: true, subtree: true }); });

    Dvx.codePreview = { mount: mount, fill: fill };
})();
