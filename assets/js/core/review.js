/* The second step of every run: look at the result before anything is saved.

   The service made something; the plugin kept it aside (nothing is in the Media Library, nothing was replaced, nothing is in History). This shows it - an image or
   PDF you can zoom and open in full view, a text you can edit, or the facts of a read-only answer - and offers Save or Retry. Retry throws the kept result away
   and goes back to the options exactly as they were; Save does what the options said (replace the original, or add a new copy). */
(function () {
    'use strict';
    var esc = Dvx.esc;

    function bytes(n) {
        n = Number(n) || 0;
        if (n < 1024) { return n + ' B'; }
        if (n < 1048576) { return (n / 1024).toFixed(n < 10240 ? 1 : 0) + ' KB'; }
        return (n / 1048576).toFixed(1) + ' MB';
    }

    function words(key) { var s = String(key).replace(/_/g, ' ').replace(/([a-z])([A-Z])/g, '$1 $2'); return s.charAt(0).toUpperCase() + s.slice(1); }

    function badge(text, tone) { return '<span class="dvs-badge dvs-badge--' + (tone || 'info') + '">' + esc(text) + '</span>'; }

    // ----------------------------------------------------------------- one file (image, PDF, other)
    function fileCard(item, f, preview) {
        var isImage = f.mime.indexOf('image/') === 0;
        var isPdf = f.mime === 'application/pdf';
        var card = document.createElement('div');
        card.className = 'dvx-rv-file';
        var orig = preview.original;
        var facts = [badge(f.mime.split('/')[1] || f.mime), badge(bytes(f.size))];
        if (f.width) { facts.push(badge(f.width + ' × ' + f.height)); }
        if (orig && orig.size && f.size < orig.size) { facts.push(badge('-' + Math.round(100 - 100 * f.size / orig.size) + '%', 'success')); }
        card.innerHTML =
            '<div class="dvx-rv-file__head"><strong>' + esc(item.title) + '</strong><span class="dvx-rv-file__facts">' + facts.join(' ') + '</span></div>' +
            (item.note ? '<p class="dvx-rv-note dvx-rv-note--change">' + esc(item.note) + '</p>' : '') +
            '<div class="dvx-rv-stage" data-stage></div>' +
            '<div class="dvx-rv-tools" data-tools></div>' +
            '<p class="dvx-rv-note" data-note></p>';
        var stage = card.querySelector('[data-stage]');
        var tools = card.querySelector('[data-tools]');
        var showing = 'result';
        var zoom = 0; // 0 = fit the width

        function applyZoom() {
            var img = stage.querySelector('img');
            if (!img) { return; }
            if (!zoom) { img.style.width = ''; img.style.maxWidth = '100%'; img.style.maxHeight = ''; } else { img.style.maxWidth = 'none'; img.style.maxHeight = 'none'; img.style.width = Math.round((img.naturalWidth || f.width || 400) * zoom) + 'px'; }
            var label = tools.querySelector('[data-zoom-label]');
            if (label) { label.textContent = zoom ? Math.round(zoom * 100) + '%' : 'Fit'; }
        }

        function toolbar() {
            var html = '';
            if (isImage) {
                html += '<button type="button" class="dvs-btn dvx-rv-tool" data-act="out" aria-label="Zoom out">−</button>' +
                    '<span class="dvx-rv-zoom" data-zoom-label>Fit</span>' +
                    '<button type="button" class="dvs-btn dvx-rv-tool" data-act="in" aria-label="Zoom in">+</button>' +
                    '<button type="button" class="dvs-btn dvx-rv-tool" data-act="fit">Fit</button>' +
                    '<button type="button" class="dvs-btn dvx-rv-tool" data-act="actual">100%</button>';
                if (orig && orig.url) { html += '<button type="button" class="dvs-btn dvx-rv-tool" data-act="toggle">Show original</button>'; }
            }
            html += '<a class="dvs-btn dvx-rv-tool" href="' + esc(f.url) + '" target="_blank" rel="noopener">Open full view ↗</a>';
            tools.innerHTML = html;
        }

        function draw() {
            if (isImage) {
                var src = showing === 'original' && orig && orig.url ? orig.url : f.url;
                stage.innerHTML = '<img src="' + esc(src) + '" alt="" draggable="false" />';
                var img = stage.querySelector('img');
                img.addEventListener('load', applyZoom);
                applyZoom();
            } else if (isPdf) {
                stage.innerHTML = '<iframe src="' + esc(f.url) + '#view=FitH" title="' + esc(item.title) + '" class="dvx-rv-pdf"></iframe>';
            } else {
                stage.innerHTML = '<div class="dvx-rv-plain"><span class="dashicons dashicons-media-default"></span><span>' + esc(f.name) + '</span></div>';
            }
        }

        toolbar();
        draw();

        tools.addEventListener('click', function (e) {
            var b = e.target.closest('[data-act]');
            if (!b) { return; }
            var act = b.getAttribute('data-act');
            var img = stage.querySelector('img');
            var current = zoom || (img && img.naturalWidth ? img.clientWidth / img.naturalWidth : 1);
            if (act === 'in') { zoom = Math.min(8, Math.round((current + 0.25) * 100) / 100); }
            if (act === 'out') { zoom = Math.max(0.1, Math.round((current - 0.25) * 100) / 100); }
            if (act === 'fit') { zoom = 0; }
            if (act === 'actual') { zoom = 1; }
            if (act === 'toggle') {
                showing = showing === 'result' ? 'original' : 'result';
                b.textContent = showing === 'result' ? 'Show original' : 'Show result';
                draw();
                return;
            }
            applyZoom();
        });
        stage.addEventListener('wheel', function (e) {
            if (!isImage || !(e.ctrlKey || e.metaKey)) { return; }
            e.preventDefault();
            var img = stage.querySelector('img');
            var current = zoom || (img && img.naturalWidth ? img.clientWidth / img.naturalWidth : 1);
            zoom = Math.max(0.1, Math.min(8, current + (e.deltaY < 0 ? 0.15 : -0.15)));
            applyZoom();
        }, { passive: false });

        var note = card.querySelector('[data-note]');
        var text = '';
        if (preview.save === 'replace') {
            text = (preview.optimize && orig && orig.size && f.size >= orig.size) ? 'This is not smaller than the original, so Save keeps the original as it is.' : 'Save replaces the original. A backup is kept, so you can restore it from History.';
        } else if (preview.save === 'copy') {
            text = item.name ? 'Save adds a new copy named "' + item.name + '". The original is not changed.' : 'Save adds a new copy. The original is not changed.';
        } else {
            text = 'Save adds it to your Media Library.';
        }
        note.textContent = text;
        return card;
    }

    // ----------------------------------------------------------------- a text result (editable)
    function textCard(item, text) {
        var card = document.createElement('div');
        card.className = 'dvx-rv-text';
        var html = '<div class="dvx-rv-file__head"><strong>' + esc(item.title) + '</strong></div><p class="dvx-rv-note">Change anything you like. Nothing is saved until you press Save.</p>';
        Object.keys(text).forEach(function (k) {
            var v = text[k];
            if (v === '' || v === null || v === undefined || (Array.isArray(v) && !v.length)) { return; }
            if (typeof v === 'object' && !Array.isArray(v)) { return; }
            var isList = Array.isArray(v);
            var value = isList ? v.join(', ') : String(v);
            html += '<label class="davix-h2i-label" for="">' + esc(words(k)) + '</label><textarea class="davix-h2i-textarea" rows="' + Math.min(8, Math.max(2, Math.ceil(value.length / 60))) + '" data-key="' + esc(k) + '" data-list="' + (isList ? '1' : '0') + '">' + esc(value) + '</textarea>';
        });
        card.innerHTML = html;
        // in a post: each text can be put where it belongs (title, excerpt, SEO description ...)
        if (item.targets) {
            Dvx.qsa('textarea[data-key]', card).forEach(function (t) {
                var opts = item.targets[t.getAttribute('data-key')];
                if (!opts || !opts.length) { return; }
                var row = document.createElement('div');
                row.className = 'dvx-rv-target';
                row.innerHTML = '<label>Use it as</label><select class="davix-h2i-select" data-target-for="' + esc(t.getAttribute('data-key')) + '">' +
                    '<option value="">Do not use it</option>' + opts.map(function (o, i) { return '<option value="' + esc(o.id) + '"' + (i === 0 && !o.optional ? ' selected' : '') + '>' + esc(o.label) + '</option>'; }).join('') + '</select>';
                t.parentNode.insertBefore(row, t.nextSibling);
            });
        }
        card.picks = function () {
            var picks = [];
            Dvx.qsa('textarea[data-key]', card).forEach(function (t) {
                var sel = Dvx.qs('[data-target-for="' + t.getAttribute('data-key') + '"]', card);
                if (sel && sel.value) { picks.push({ key: t.getAttribute('data-key'), target: sel.value, value: t.value }); }
            });
            return picks;
        };
        card.collect = function () {
            var out = JSON.parse(JSON.stringify(text));
            Dvx.qsa('textarea[data-key]', card).forEach(function (t) {
                var k = t.getAttribute('data-key');
                out[k] = t.getAttribute('data-list') === '1' ? t.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean) : t.value;
            });
            return out;
        };
        return card;
    }

    // ----------------------------------------------------------------- a read-only answer
    function dataCard(item, outcome) {
        var card = document.createElement('div');
        card.className = 'dvx-rv-text';
        var html = '<div class="dvx-rv-file__head"><strong>' + esc(item.title) + '</strong></div>';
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
        html += rows ? '<div class="dvx-table-wrap"><table class="dvx-table dvx-rv-table"><tbody>' + rows + '</tbody></table></div>' : '<p class="dvx-muted">' + esc(outcome.message || 'Done.') + '</p>';
        card.innerHTML = html;
        return card;
    }

    /**
     * Shows the results of a run for review.
     *
     * @param {object}   opts.host     where to draw (it is emptied)
     * @param {Array}    opts.items    { title, op, objectId, mode, name, outcome } - a finished first step per file
     * @param {Element}  [opts.actions] where the Save / Retry buttons go (the footer); otherwise a bar under the results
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
        var cards = [];
        var finished = false;

        var errors = document.createElement('div');
        errors.className = 'dvx-results';
        host.appendChild(errors);
        bad.forEach(function (i) { Dvx.renderResult(errors, i.title, i.outcome, i.error || null); });

        good.forEach(function (item) {
            var p = item.outcome.preview;
            if (p.token) { tokens.push(p.token); }
            var node;
            if (p.kind === 'files') {
                node = document.createElement('div');
                node.className = 'dvx-rv-group';
                p.files.forEach(function (f) { node.appendChild(fileCard(item, f, p)); });
            } else if (p.kind === 'text') {
                node = textCard(item, item.outcome.text || {});
            } else {
                node = dataCard(item, item.outcome);
            }
            cards.push({ item: item, node: node, kind: p.kind });
            host.appendChild(node);
        });

        var saveable = cards.some(function (c) { return c.kind === 'files' || c.kind === 'text'; });
        var bar = opts.actions || document.createElement('div');
        var own = !opts.actions;
        if (own) { bar.className = 'dvx-rv-bar'; host.appendChild(bar); }
        var saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'dvs-save-button dvx-rv-save';
        saveBtn.textContent = 'Save';
        var retryBtn = document.createElement('button');
        retryBtn.type = 'button';
        retryBtn.className = 'dvs-btn dvx-rv-retry';
        retryBtn.textContent = saveable ? 'Retry' : 'Back';
        if (saveable) { bar.appendChild(saveBtn); }
        bar.appendChild(retryBtn);

        function cleanup() { bar.removeChild(retryBtn); if (saveBtn.parentNode === bar) { bar.removeChild(saveBtn); } }

        function discard() {
            var list = tokens.slice();
            tokens = [];
            return Promise.all(list.map(function (t) { return Dvx.api('run/discard', { method: 'POST', body: { token: t } }).catch(function () {}); }));
        }

        retryBtn.addEventListener('click', function () {
            retryBtn.disabled = true;
            discard().then(function () { cleanup(); host.classList.remove('dvx-rv'); host.innerHTML = ''; opts.onRetry(); });
        });

        saveBtn.addEventListener('click', function () {
            saveBtn.disabled = true; retryBtn.disabled = true;
            saveBtn.textContent = Dvx.i18n.working || 'Working…';
            var done = [];
            var chain = Promise.resolve();
            cards.forEach(function (c) {
                chain = chain.then(function () {
                    var req;
                    if (c.kind === 'files') {
                        req = Dvx.api('run/commit', { method: 'POST', body: { token: c.item.outcome.preview.token, mode: c.item.mode || '', name: c.item.name || '' } });
                    } else if (c.kind === 'text' && c.item.save) {
                        req = c.item.save(c.node.picks());
                    } else if (c.kind === 'text') {
                        req = Dvx.api('run/commit-text', { method: 'POST', body: { operation: c.item.op, object_id: c.item.objectId, text: c.node.collect(), source: opts.source || 'drawer' } });
                    } else { return null; }
                    return req.then(function (out) { done.push({ title: c.item.title, out: out, err: null }); })
                        .catch(function (err) { done.push({ title: c.item.title, out: err.data && err.data.ok === false ? err.data : null, err: err }); });
                });
            });
            chain.then(function () {
                tokens = [];
                finished = true;
                host.classList.remove('dvx-rv');
                host.innerHTML = '';
                var box = document.createElement('div');
                box.className = 'dvx-results';
                host.appendChild(box);
                done.forEach(function (d) { Dvx.renderResult(box, d.title, d.out, d.err); });
                cleanup();
                var again = document.createElement('button');
                again.type = 'button';
                again.className = 'dvs-save-button';
                again.textContent = 'Done';
                bar.appendChild(again);
                again.addEventListener('click', function () { bar.removeChild(again); host.innerHTML = ''; opts.onDone(done); });
                if (opts.onSaved) { opts.onSaved(done); }
            });
        });

        return { discard: function () { return finished ? Promise.resolve() : discard(); }, tokens: function () { return tokens.slice(); } };
    }

    Dvx.review = review;
})();
