/* The "Write" tab of the Media Library sidebar: the AI suggests the alternative text, caption, title or description of one image; the person reads it,
   changes it if they like and presses "Use it". Only then is it saved, and the open Media Library window shows the new text at once. */
(function () {
    'use strict';
    if (!window.Dvx) { return; }

    var cache = {}; // what the last alt-text answer also said (the description), so asking for it costs nothing more

    function root() { return Dvx.qs('#davix-h2i-modal [data-wr-root]'); }
    function fileId() { return window.DvxDrawer && DvxDrawer.ids ? DvxDrawer.ids()[0] : 0; }

    function field(box) {
        return { key: box.getAttribute('data-wr-field'), op: box.getAttribute('data-wr-op'), input: Dvx.qs('[data-wr-input]', box), suggest: Dvx.qs('[data-wr-suggest]', box), use: Dvx.qs('[data-wr-use]', box), note: Dvx.qs('[data-wr-note]', box), saved: '' };
    }

    function refreshUse(f) { f.use.disabled = f.input.disabled || f.input.value.trim() === '' || f.input.value === f.saved; }

    /** The open Media Library window (and the list behind it) shows what was just saved. */
    function syncLibrary(id, key, value) {
        try {
            if (window.wp && wp.media && wp.media.attachment) {
                var att = wp.media.attachment(id);
                var map = { alt: 'alt', caption: 'caption', title: 'title', description: 'description' };
                var data = {}; data[map[key]] = value;
                att.set(data);
                var inputs = {
                    alt: '[data-setting="alt"] textarea, [data-setting="alt"] input',
                    caption: '[data-setting="caption"] textarea',
                    title: '[data-setting="title"] input',
                    description: '[data-setting="description"] textarea'
                };
                Dvx.qsa('.attachment-details ' + inputs[key]).forEach(function (el) { el.value = value; });
            }
        } catch (e) { /* the window may not be there (the list view): the text is saved anyway */ }
    }

    function load() {
        var box = root();
        var id = fileId();
        if (!box || !id) { return; }
        cache = {};
        Dvx.api('write/current', { query: { id: id } }).then(function (res) {
            Dvx.qsa('[data-wr-field]', box).forEach(function (b) {
                var f = field(b);
                f.saved = (res.values || {})[f.key] || '';
                f.input.value = f.saved;
                f.input.disabled = false;
                var info = window.DvxGate && window.DvxGate.info(f.op);
                f.suggest.textContent = f.saved ? 'Write again with AI' : 'Write with AI';
                f.note.textContent = info ? 'Cost: ' + info.cost + ' ' + (Dvx.i18n.units || 'units') : '';
                refreshUse(f);
            });
        }).catch(function (err) { Dvx.toast(err.message, 'error'); });
    }

    document.addEventListener('dvx:drawer-tab', function (e) { if (e.detail && e.detail.id === 'write') { load(); } });

    document.addEventListener('input', function (e) {
        var b = e.target.closest ? e.target.closest('[data-wr-field]') : null;
        if (b && e.target.matches('[data-wr-input]')) { refreshUse(field(b)); }
    });

    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-wr-field]') : null;
        if (!b) { return; }
        var f = field(b);
        var id = fileId();
        if (e.target.closest('[data-wr-suggest]')) {
            // the description comes with the alt text answer already
            if (f.key === 'description' && cache.description) { f.input.value = cache.description; refreshUse(f); f.note.textContent = 'Suggestion ready. Change it if you like, then press Use it.'; return; }
            f.suggest.disabled = true;
            f.note.textContent = 'Writing…';
            Dvx.api('write/suggest', { method: 'POST', body: { id: id, field: f.key } }).then(function (res) {
                f.input.value = res.value;
                if (res.extra && res.extra.description) { cache.description = res.extra.description; }
                f.note.textContent = 'Suggestion ready. Change it if you like, then press Use it.';
                refreshUse(f);
            }).catch(function (err) { f.note.textContent = err.message; Dvx.toast(err.message, 'error'); }).then(function () { f.suggest.disabled = false; });
        }
        if (e.target.closest('[data-wr-use]')) {
            f.use.disabled = true;
            Dvx.api('write/apply', { method: 'POST', body: { id: id, field: f.key, value: f.input.value } }).then(function (res) {
                f.saved = res.saved;
                f.input.value = res.saved;
                f.suggest.textContent = 'Write again with AI';
                f.note.textContent = 'Saved.';
                syncLibrary(id, f.key, res.saved);
                refreshUse(f);
            }).catch(function (err) { f.note.textContent = err.message; Dvx.toast(err.message, 'error'); f.use.disabled = false; });
        }
    });
})();
