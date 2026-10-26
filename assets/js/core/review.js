/* The second step of every run: look at the result before anything is saved. Laid out like Davix H2I Studio's results.

   - A large preview at the top (an image, a PDF, a text you can edit, or the facts of an answer). Click it to open it full screen, where it can be zoomed.
   - Below it, one row per result (thumbnail, name, details). Click a row and its preview replaces the one at the top.
   - Save (does what the options said) or back (throws the result away and goes back to the options; the original was never touched).

   The service made the result; the plugin kept it aside. Nothing is in the Media Library, nothing was replaced and nothing is in History until Save. */
(function () {
    'use strict';
    var esc = Dvx.esc;

    function bytes(n) {
        n = Number(n) || 0;
        if (n < 1024) { return n + ' B'; }
        if (n < 1048576) { return (n / 1024).toFixed(n < 10240 ? 1 : 0) + ' KB'; }
        return (n / 1048576).toFixed(1) + ' MB';
    }

    // the names WordPress gives these fields
    var NAMES = { alt_text: 'Alternative text', long_description: 'Description', meta_description: 'Meta description', ocr_text: 'Text in the image', rewritten_text: 'Rewritten text', written_text: 'New text', corrected_text: 'Corrected text', translated_text: 'Translation', post_text: 'Post text' };
    function words(key) { if (NAMES[key]) { return NAMES[key]; } var s = String(key).replace(/_/g, ' ').replace(/([a-z])([A-Z])/g, '$1 $2'); return s.charAt(0).toUpperCase() + s.slice(1); }

    var ICON_BACK = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>';
    var ICON_FILE = '<span class="dashicons dashicons-media-default" aria-hidden="true"></span>';
    var ICON_DATA = '<span class="dashicons dashicons-editor-code" aria-hidden="true"></span>';
    var ICON_TEXT = '<span class="dashicons dashicons-edit" aria-hidden="true"></span>';

    // ----------------------------------------------------------------- the full-screen viewer (zoom, original, open in a tab)
    function openViewer(v) {
        var isImage = v.mime.indexOf('image/') === 0;
        var el = document.createElement('div');
        el.className = 'dvx-viewer davix-admin davix-h2i-theme';
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-modal', 'true');
        el.style.zIndex = '2147483300';
        el.innerHTML =
            '<div class="dvx-viewer__bar"><strong class="dvx-viewer__title">' + esc(v.name) + '</strong><span class="dvx-viewer__tools">' +
            (isImage ? '<button type="button" class="dvs-btn" data-act="out" aria-label="Zoom out">−</button><span class="dvx-viewer__zoom" data-zoom>Fit</span><button type="button" class="dvs-btn" data-act="in" aria-label="Zoom in">+</button>' +
                '<button type="button" class="dvs-btn" data-act="fit">Fit</button><button type="button" class="dvs-btn" data-act="actual">100%</button>' : '') +
            (isImage && v.original ? '<button type="button" class="dvs-btn" data-act="toggle">Show original</button>' : '') +
            '<a class="dvs-btn" href="' + esc(v.url) + '" target="_blank" rel="noopener">Open in a tab ↗</a>' +
            '<button type="button" class="dvs-btn" data-act="close" aria-label="Close">Close</button></span></div>' +
            '<div class="dvx-viewer__stage" data-stage></div>';
        document.body.appendChild(el);
        var stage = el.querySelector('[data-stage]');
        var zoom = 0;
        var showing = 'result';

        function apply() {
            var img = stage.querySelector('img');
            if (!img) { return; }
            if (!zoom) { img.style.width = ''; img.style.maxWidth = '100%'; img.style.maxHeight = '100%'; }
            else { img.style.maxWidth = 'none'; img.style.maxHeight = 'none'; img.style.width = Math.round((img.naturalWidth || 400) * zoom) + 'px'; }
            el.querySelector('[data-zoom]').textContent = zoom ? Math.round(zoom * 100) + '%' : 'Fit';
        }
        function draw() {
            if (isImage) {
                stage.innerHTML = '<img src="' + esc(showing === 'original' && v.original ? v.original : v.url) + '" alt="" draggable="false" />';
                stage.querySelector('img').addEventListener('load', apply);
                apply();
            } else if (v.mime === 'application/pdf') {
                stage.innerHTML = '<iframe src="' + esc(v.url) + '#view=FitH" title="' + esc(v.name) + '"></iframe>';
            } else {
                stage.innerHTML = '<div class="dvx-rv-plain">' + ICON_FILE + '<span>' + esc(v.name) + '</span></div>';
            }
        }
        function current() { var img = stage.querySelector('img'); return zoom || (img && img.naturalWidth ? img.clientWidth / img.naturalWidth : 1); }
        function onKey(e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } }
        function close() { document.removeEventListener('keydown', onKey, true); el.remove(); }
        document.addEventListener('keydown', onKey, true);
        el.addEventListener('click', function (e) {
            var b = e.target.closest('[data-act]');
            if (!b) { return; }
            var a = b.getAttribute('data-act');
            if (a === 'close') { close(); return; }
            if (a === 'in') { zoom = Math.min(8, Math.round((current() + 0.25) * 100) / 100); }
            if (a === 'out') { zoom = Math.max(0.1, Math.round((current() - 0.25) * 100) / 100); }
            if (a === 'fit') { zoom = 0; }
            if (a === 'actual') { zoom = 1; }
            if (a === 'toggle') { showing = showing === 'result' ? 'original' : 'result'; b.textContent = showing === 'result' ? 'Show original' : 'Show result'; draw(); return; }
            apply();
        });
        stage.addEventListener('wheel', function (e) {
            if (!isImage) { return; }
            e.preventDefault();
            zoom = Math.max(0.1, Math.min(8, current() + (e.deltaY < 0 ? 0.15 : -0.15)));
            apply();
        }, { passive: false });
        draw();
    }

    // ----------------------------------------------------------------- the editable text of a result (it is the preview of a text row)
    function textEditor(item, text, compact) {
        var card = document.createElement('div');
        card.className = 'dvx-rv-text' + (compact ? ' is-compact' : '');
        var html = compact ? '' : '<p class="dvx-rv-note">Compare with what is there now, change anything you like, and untick what you do not want. Nothing is saved until you press Save.</p>';
        var shown = Object.keys(text).filter(function (k) {
            var v = text[k];
            if (v === '' || v === null || v === undefined || (Array.isArray(v) && !v.length) || (typeof v === 'object' && !Array.isArray(v))) { return false; }
            return !item.targets || !!(item.targets[k] && item.targets[k].length);
        }).length;
        var now = (item.outcome && item.outcome.preview && item.outcome.preview.current) || {};
        Object.keys(text).forEach(function (k) {
            var v = text[k];
            if (v === '' || v === null || v === undefined || (Array.isArray(v) && !v.length)) { return; }
            if (typeof v === 'object' && !Array.isArray(v)) { return; }
            var isList = Array.isArray(v);
            var value = isList ? v.join(', ') : String(v);
            var opts = item.targets && item.targets[k];
            if (item.targets && !(opts && opts.length)) { return; } // a part of the answer that has no field to go to is not shown
            var was = item.current ? item.current(k) : (now[k] === undefined ? null : now[k]);
            if (!compact || shown > 1) { html += '<label class="davix-h2i-label">' + esc(words(k)) + '</label>'; }
            if (was !== null) { html += '<div class="dvx-rv-was"><span>Now</span>' + (String(was).trim() ? esc(String(was)) : '<em>empty</em>') + '</div>'; }
            if (!item.targets && !compact) { html += '<label class="dvx-rv-use"><input type="checkbox" class="dvx-check" data-use="' + esc(k) + '" checked /> Use this</label>'; }
            html += '<textarea class="davix-h2i-textarea" rows="' + Math.min(8, Math.max(2, Math.ceil(value.length / 60))) + '" data-key="' + esc(k) + '" data-list="' + (isList ? '1' : '0') + '">' + esc(value) + '</textarea>';
            if (opts && opts.length && !compact) {
                html += '<div class="dvx-rv-target"><label>Use it as</label><select class="davix-h2i-select" data-target-for="' + esc(k) + '"><option value="">Do not use it</option>' +
                    opts.map(function (o, i) { return '<option value="' + esc(o.id) + '"' + (i === 0 && !o.optional ? ' selected' : '') + '>' + esc(o.label) + '</option>'; }).join('') + '</select></div>';
            }
        });
        card.innerHTML = html;
        card.picks = function () {
            var picks = [];
            Dvx.qsa('textarea[data-key]', card).forEach(function (t) {
                var sel = Dvx.qs('[data-target-for="' + t.getAttribute('data-key') + '"]', card);
                if (sel && sel.value) { picks.push({ key: t.getAttribute('data-key'), target: sel.value, value: t.value }); }
                if (!sel && compact) {
                    var first = ((item.targets || {})[t.getAttribute('data-key')] || []).filter(function (o) { return !o.optional; })[0];
                    if (first) { picks.push({ key: t.getAttribute('data-key'), target: first.id, value: t.value }); }
                }
            });
            return picks;
        };
        card.collect = function () {
            var out = JSON.parse(JSON.stringify(text));
            Dvx.qsa('textarea[data-key]', card).forEach(function (t) {
                var k = t.getAttribute('data-key');
                var use = Dvx.qs('[data-use="' + k + '"]', card);
                if (use && !use.checked) { out[k] = Array.isArray(text[k]) ? [] : ''; return; }
                out[k] = t.getAttribute('data-list') === '1' ? t.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean) : t.value;
            });
            return out;
        };
        return card;
    }

    // ----------------------------------------------------------------- the facts of an answer that is not a file
    function dataView(outcome) {
        var card = document.createElement('div');
        card.className = 'dvx-rv-text';
        var data = outcome.data || {};
        var rows = '';
        (function walk(obj, prefix) {
            Object.keys(obj || {}).forEach(function (k) {
                var v = obj[k];
                if (v !== null && typeof v === 'object' && !Array.isArray(v)) { walk(v, prefix + words(k) + ' › '); return; }
                if (v === '' || v === null) { return; }
                rows += '<tr><th>' + esc(prefix + words(k)) + '</th><td>' + esc(Array.isArray(v) ? JSON.stringify(v) : String(v)) + '</td></tr>';
            });
        })(data.result && typeof data.result === 'object' ? data.result : data, '');
        card.innerHTML = rows ? '<div class="dvx-table-wrap"><table class="dvx-table dvx-rv-table"><tbody>' + rows + '</tbody></table></div>' : '<p class="dvx-muted">' + esc(outcome.message || 'Done.') + '</p>';
        return card;
    }

    /**
     * Shows the results of a run for review.
     *
     * @param {object}   opts.host     where to draw (it is emptied)
     * @param {Array}    opts.items    { title, op, objectId, mode, name, note, outcome, targets, save } - a finished first step per file
     * @param {Element}  [opts.actions] where the Save button goes (the footer); otherwise a bar under the rows
     * @param {Function} opts.onRetry  back to the options
     * @param {Function} opts.onDone   after Save, when the person is finished
     * @param {string}   opts.source   where it was started from (for History)
     */
    function review(opts) {
        var host = opts.host;
        host.innerHTML = '';
        host.classList.add('dvx-rv');
        var good = opts.items.filter(function (i) { return i.outcome && i.outcome.ok && i.outcome.preview; });
        var bad = opts.items.filter(function (i) { return !(i.outcome && i.outcome.ok && i.outcome.preview); });
        var tokens = [];
        var cards = [];      // one per item: what Save does for it
        var rows = [];       // one per row: what the preview shows
        var finished = false;

        var errors = document.createElement('div');
        errors.className = 'dvx-results dvx-rv-errors';
        host.appendChild(errors);
        bad.forEach(function (i) { Dvx.renderResult(errors, i.title, i.outcome, i.error || null); });

        // only texts: one card for each, with what is there now and the new text, and a box to keep it (when there are several)
        var textOnly = good.length > 0 && good.every(function (i) { return i.outcome.preview.kind === 'text'; });

        good.forEach(function (item) {
            var p = item.outcome.preview;
            if (p.token) { tokens.push(p.token); }
            if (p.kind === 'files') {
                cards.push({ item: item, kind: 'files' });
                p.files.forEach(function (f, n) {
                    var orig = p.original;
                    var facts = [(f.mime.split('/')[1] || f.mime).toUpperCase(), f.width && f.height ? f.width + '×' + f.height : '', bytes(f.size)];
                    if (orig && orig.size && f.size < orig.size) { facts.push('-' + Math.round(100 - 100 * f.size / orig.size) + '%'); }
                    var note;
                    if (p.save === 'replace') { note = (p.optimize && orig && orig.size && f.size >= orig.size) ? 'This is not smaller than the original, so Save keeps the original as it is.' : 'Save replaces the original. A backup is kept, so you can restore it from History.'; }
                    else if (p.save === 'copy') { note = item.name ? 'Save adds a new copy named "' + item.name + '". The original is not changed.' : 'Save adds a new copy. The original is not changed.'; }
                    else { note = 'Save adds it to your Media Library.'; }
                    rows.push({ type: 'file', item: item, n: n, picked: true, f: f, orig: orig, title: item.title + (p.files.length > 1 ? ' (' + (n + 1) + ')' : ''), meta: facts.filter(Boolean).join(' · '), note: [item.note, note].filter(Boolean).join(' ') });
                });
            } else if (p.kind === 'text') {
                var editor = textEditor(item, item.outcome.text || {}, textOnly);
                cards.push({ item: item, kind: 'text', node: editor });
                rows.push({ type: 'text', item: item, picked: true, node: editor, title: item.title, meta: 'Text · you can edit it', note: '' });
            } else {
                cards.push({ item: item, kind: 'data' });
                rows.push({ type: 'data', item: item, picked: true, node: dataView(item.outcome), title: item.title, meta: 'Details', note: '' });
            }
        });

        var wrap = document.createElement('div');
        wrap.className = 'dvx-rv-previewwrap';
        wrap.innerHTML = '<div class="dvx-rv-preview" data-preview></div><p class="dvx-rv-note" data-note></p>';
        var preview = wrap.querySelector('[data-preview]');
        var noteEl = wrap.querySelector('[data-note]');
        var list = document.createElement('div');
        list.className = 'dvx-rv-rows';
        var picker = null;
        if (rows.length > 1) {
            picker = document.createElement('div');
            picker.className = 'dvx-rv-pick';
            picker.innerHTML = '<span class="dvx-muted" data-pick-count></span><span class="dvx-rv-pick__links"><button type="button" class="dvx-pill" data-pick-all="1">Select all</button><button type="button" class="dvx-pill" data-pick-all="0">Deselect all</button></span>';
        }
        if (rows.length && textOnly) {
            list.className = 'dvx-rv-cards';
            if (picker) { host.appendChild(picker); }
            host.appendChild(list);
        } else if (rows.length) { host.appendChild(wrap); if (picker) { host.appendChild(picker); } host.appendChild(list); }

        function thumb(r) {
            if (r.type === 'file' && r.f.mime.indexOf('image/') === 0) { return '<div class="dvx-rr-thumb" style="background-image:url(\'' + esc(r.f.url) + '\')"></div>'; }
            if (r.type === 'file') { return '<div class="dvx-rr-thumb">' + ICON_FILE + '<span class="ext">' + esc((r.f.mime.split('/')[1] || 'file').toUpperCase().slice(0, 4)) + '</span></div>'; }
            return '<div class="dvx-rr-thumb is-data">' + (r.type === 'text' ? ICON_TEXT : ICON_DATA) + '</div>';
        }

        if (textOnly) {
            rows.forEach(function (r, i) {
                var card = document.createElement('section');
                card.className = 'dvx-rv-card';
                var cut = r.title.lastIndexOf(': ');
                var name = cut > 0 ? r.title.slice(0, cut) : r.title;
                var field = cut > 0 ? r.title.slice(cut + 2) : '';
                if (rows.length > 1) {
                    var head = document.createElement('label');
                    head.className = 'dvx-rv-card__head';
                    head.innerHTML = '<input type="checkbox" class="dvx-check" data-pick="' + i + '" checked aria-label="Save ' + esc(r.title) + '" /><span class="dvx-rv-card__name" title="' + esc(r.title) + '">' + esc(name) + '</span>' + (field ? '<span class="dvx-muted">' + esc(field) + '</span>' : '');
                    card.appendChild(head);
                }
                card.appendChild(r.node);
                list.appendChild(card);
                r.row = card;
            });
        }
        if (!textOnly) { rows.forEach(function (r, i) {
            var row = document.createElement('div');
            row.className = 'dvx-rr';
            row.tabIndex = 0;
            row.setAttribute('role', 'button');
            row.setAttribute('data-row', String(i));
            row.innerHTML = (rows.length > 1 ? '<label class="dvx-rr-check" title="Save this one"><input type="checkbox" class="dvx-check" data-pick="' + i + '" checked aria-label="Save ' + esc(r.title) + '" /></label>' : '') + thumb(r) + '<div class="dvx-rr-main"><div class="dvx-rr-name" title="' + esc(r.title) + '">' + esc(r.title) + '</div><div class="dvx-rr-meta">' + esc(r.meta) + '</div></div>' +
                '<div class="dvx-rr-actions">' + (r.type === 'file' ? '<a class="dvs-btn" href="' + esc(r.f.url) + '" target="_blank" rel="noopener">Open ↗</a>' : '') + '</div>';
            list.appendChild(row);
            r.row = row;
        }); }

        function select(i) {
            var r = rows[i];
            rows.forEach(function (x) { x.row.classList.toggle('is-selected', x === r); });
            preview.innerHTML = '';
            noteEl.textContent = r.note || '';
            if (r.type === 'text' || r.type === 'data') { preview.className = 'dvx-rv-preview is-text'; preview.appendChild(r.node); return; }
            var f = r.f;
            preview.className = 'dvx-rv-preview';
            var open = function () { openViewer({ name: f.name, url: f.url, mime: f.mime, original: r.orig && r.orig.url ? r.orig.url : '' }); };
            if (f.mime.indexOf('image/') === 0) {
                preview.innerHTML = '<img class="dvx-rv-img" src="' + esc(f.url) + '" alt="' + esc(r.title) + '" title="Click to open full screen" />';
                preview.firstChild.addEventListener('click', open);
                // a small picture is shown big and sharp; a normal one smoothly; one that cannot be loaded says so
                preview.firstChild.addEventListener('load', function () { if (this.naturalWidth > 160 || this.naturalHeight > 160) { this.classList.add('is-large'); } });
                preview.firstChild.addEventListener('error', function () { preview.innerHTML = '<div class="dvx-rv-plain">' + ICON_FILE + '<span>' + esc(f.name) + '</span></div>'; });
            } else if (f.mime === 'application/pdf') {
                preview.innerHTML = '<iframe class="dvx-rv-pdf" src="' + esc(f.url) + '#view=FitH" title="' + esc(r.title) + '"></iframe><button type="button" class="dvs-btn dvx-rv-expand">Open full screen</button>';
                preview.querySelector('.dvx-rv-expand').addEventListener('click', open);
            } else {
                preview.innerHTML = '<div class="dvx-rv-plain">' + ICON_FILE + '<span>' + esc(f.name) + '</span></div>';
            }
        }

        list.addEventListener('click', function (e) {
            if (e.target.closest('a, button, label, input')) { return; }
            var row = e.target.closest('.dvx-rr');
            if (row) { select(Number(row.getAttribute('data-row'))); wrap.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
        });
        list.addEventListener('keydown', function (e) {
            var row = e.target.closest('.dvx-rr');
            if (row && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); select(Number(row.getAttribute('data-row'))); }
        });
        if (rows.length && !textOnly) { select(0); }

        /** What is ticked decides what Save keeps; with nothing ticked there is nothing to save. */
        var saveBtn;
        function picked() { return rows.filter(function (r) { return r.picked; }); }
        function sync() {
            if (!picker) { return; }
            Dvx.qsa('[data-pick]', list).forEach(function (c) { var r = rows[Number(c.getAttribute('data-pick'))]; c.checked = r.picked; if (textOnly) { r.row.classList.toggle('is-off', !r.picked); } });
            var n = picked().length;
            Dvx.qs('[data-pick-count]', picker).textContent = n + ' of ' + rows.length + ' will be saved';
            if (saveBtn) { saveBtn.disabled = n === 0 || finished; }
        }
        list.addEventListener('change', function (e) {
            var c = e.target.closest('[data-pick]');
            if (c) { rows[Number(c.getAttribute('data-pick'))].picked = c.checked; sync(); }
        });
        if (picker) {
            picker.addEventListener('click', function (e) {
                var b = e.target.closest('[data-pick-all]');
                if (b) { rows.forEach(function (r) { r.picked = b.getAttribute('data-pick-all') === '1'; }); sync(); }
            });
        }

        var saveable = cards.some(function (c) { return c.kind === 'files' || c.kind === 'text'; });
        var bar = opts.actions || document.createElement('div');
        var own = !opts.actions;
        if (own) { bar.className = 'dvx-rv-bar'; host.appendChild(bar); }
        saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'dvs-save-button dvx-rv-save';
        saveBtn.textContent = 'Save';
        // the way back to the options: in the sidebar it is the arrow in its header; anywhere else a small arrow button next to Save
        var retryBtn = null;
        if (own) {
            retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'dvx-iconbtn dvx-rv-retry';
            retryBtn.innerHTML = ICON_BACK;
            retryBtn.title = 'Back';
            retryBtn.setAttribute('aria-label', 'Back');
        }
        if (saveable) { bar.appendChild(saveBtn); }
        sync();
        if (retryBtn) { bar.appendChild(retryBtn); }

        function cleanup() { if (retryBtn && retryBtn.parentNode === bar) { bar.removeChild(retryBtn); } if (saveBtn.parentNode === bar) { bar.removeChild(saveBtn); } }

        function discard() {
            var pending = tokens.slice();
            tokens = [];
            return Promise.all(pending.map(function (t) { return Dvx.api('run/discard', { method: 'POST', body: { token: t } }).catch(function () {}); }));
        }

        /** Throws the results away and goes back to the options (the originals were never touched). */
        function back() {
            if (retryBtn) { retryBtn.disabled = true; }
            return discard().then(function () { cleanup(); host.classList.remove('dvx-rv'); host.innerHTML = ''; opts.onRetry(); });
        }
        if (retryBtn) { retryBtn.addEventListener('click', back); }

        saveBtn.addEventListener('click', function () {
            saveBtn.disabled = true;
            if (retryBtn) { retryBtn.disabled = true; }
            saveBtn.textContent = Dvx.i18n.working || 'Working…';
            var done = [];
            var chain = Promise.resolve();
            cards.forEach(function (c) {
                // the rows of this one that are ticked; none ticked: it is not saved (its result is thrown away)
                var mine = rows.filter(function (r) { return r.item === c.item && r.picked; });
                var all = rows.filter(function (r) { return r.item === c.item; });
                chain = chain.then(function () {
                    var req;
                    if (c.kind !== 'data' && !mine.length) { return null; }
                    if (c.kind === 'files') {
                        var body = { token: c.item.outcome.preview.token, mode: c.item.mode || '', name: c.item.name || '', place: c.item.place || '' };
                        if (mine.length < all.length) { body.only = mine.map(function (r) { return r.n; }); }
                        req = Dvx.api('run/commit', { method: 'POST', body: body });
                    } else if (c.kind === 'text' && c.item.save) {
                        req = c.item.save(c.node.picks());
                    } else if (c.kind === 'text') {
                        req = Dvx.api('run/commit-text', { method: 'POST', body: { operation: c.item.op, object_id: c.item.objectId, text: c.node.collect(), source: opts.source || 'drawer' } });
                    } else { return null; }
                    return Promise.resolve(req).then(function (out) { done.push({ title: c.item.title, out: out, err: null, place: c.item.place || '' }); })
                        .catch(function (err) { done.push({ title: c.item.title, out: err.data && err.data.ok === false ? err.data : null, err: err, place: c.item.place || '' }); });
                });
            });
            chain.then(function () {
                tokens = [];
                finished = true;
                host.classList.remove('dvx-rv');
                host.innerHTML = '';
                var box = document.createElement('div');
                box.className = 'dvx-results dvx-rv-done';
                host.appendChild(box);
                done.forEach(function (d) { Dvx.renderResult(box, d.title, d.out, d.err); });
                cleanup();
                var again = document.createElement('button');
                again.type = 'button';
                again.className = 'dvs-save-button dvx-rv-finish';
                again.textContent = 'Done';
                bar.appendChild(again);
                again.addEventListener('click', function () { bar.removeChild(again); host.innerHTML = ''; opts.onDone(done); });
                if (opts.onSaved) { opts.onSaved(done); }
            });
        });

        return { discard: function () { return finished ? Promise.resolve() : discard(); }, tokens: function () { return tokens.slice(); }, back: back, canBack: function () { return !finished; } };
    }

    Dvx.review = review;
})();
