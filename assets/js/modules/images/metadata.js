/* The metadata screen of the Media Library sidebar (images, PDFs and documents), the same steps as Studio.

   1. Read: the options of the reading, then Read. Nothing else happens; the person can read the answer and go back.
   2. The service's answer lists every tag. The person sees them, groups and all: change a value, remove one tag, remove a whole group, or choose a ready-made clean-up (location, personal data, everything).
   3. Run sends only what they decided; the result (the file without / with the new tags) is shown first, and kept only when they press Save. */
(function () {
    'use strict';
    if (!window.DvxDrawer) { return; }
    var esc = Dvx.esc;

    /** The first object in the answer that has a list of tags (the shape differs a little between images, PDFs and documents). */
    function findFile(data) {
        var hit = null;
        (function walk(v) {
            if (hit || !v || typeof v !== 'object') { return; }
            if (Array.isArray(v.tags)) { hit = v; return; }
            Object.keys(v).forEach(function (k) { walk(v[k]); });
        })(data);
        return hit;
    }

    function plain(v) {
        if (v === null || v === undefined) { return ''; }
        if (typeof v === 'object') { return JSON.stringify(v); }
        return String(v);
    }

    function size(n) { n = Number(n); return !isFinite(n) || n <= 0 ? '' : n < 1024 ? n + ' B' : n < 1048576 ? (n / 1024).toFixed(n < 10240 ? 1 : 0) + ' KB' : (n / 1048576).toFixed(1) + ' MB'; }

    function mount(slot, ctx) {
        var info = ctx.info || {};
        var state = { tags: [], writable: true, risks: {}, clean: '', removedGroups: {}, removed: {}, changed: {}, filter: '' };
        var options = {};
        var stage = 1;

        /** Step 1: the file and the options of the reading (the same the service offers in Studio), then Read. */
        function readScreen() {
            stage = 1;
            ctx.setRun(false);
            ctx.stage();
            var mime = String(info.mime || '');
            var raw = ctx.read === 'images.metadata';
            slot.innerHTML = '<div class="dvx-md-read"><div class="dvx-md-prev">' + (info.thumb ? '<img src="' + esc(info.thumb) + '" alt="" />' : '') + '</div>' +
                '<div class="dvx-md-read__body"><strong>' + esc(info.filename || info.title || 'This file') + '</strong><span class="dvx-muted">' + esc([mime.split('/').pop().toUpperCase(), size(info.size)].filter(Boolean).join(' · ')) + '</span></div></div>' +
                '<p class="description">First the file is read and you see every tag it carries. Nothing is changed until you choose what to change and press Run. You can also just read it and go back.</p>' +
                (raw ? '<div class="davix-h2i-field-group dvx-md-opts"><label class="dvx-md-opt"><input type="checkbox" class="dvx-check" data-md-opt="includeRawExif"' + (options.includeRawExif ? ' checked' : '') + ' /> <span>Include the raw EXIF data</span></label>' +
                    '<label class="dvx-md-opt"><input type="checkbox" class="dvx-check" data-md-opt="normalizeOrientation"' + (options.normalizeOrientation ? ' checked' : '') + ' /> <span>Report the size as the picture is shown (after its EXIF turn)</span></label></div>' : '') +
                '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-md-read>Read the metadata</button></div>';
        }

        function read(button) {
            button.disabled = true;
            button.textContent = 'Reading…';
            var params = {};
            Object.keys(options).forEach(function (k) { if (options[k]) { params[k] = true; } });
            Dvx.runOperation({ operation: ctx.read, object_id: ctx.id, params: params, source: 'drawer' }).then(function (out) {
                var file = out && out.ok ? findFile(out.data) : null;
                if (!file) { Dvx.toast((out && out.message) || 'The metadata could not be read.', 'error'); button.disabled = false; button.textContent = 'Read the metadata'; return; }
                state = { tags: file.tags, writable: file.writable !== false, risks: file.risks || {}, groups: file.groups || [], clean: '', removedGroups: {}, removed: {}, changed: {}, filter: '' };
                stage = 2;
                draw();
                ctx.setRun(true);
                ctx.stage();
                addPreset();
            }).catch(function (err) { Dvx.toast(err.message, 'error'); button.disabled = false; button.textContent = 'Read the metadata'; });
        }

        /** A preset of this endpoint decides what to remove, change or clean: it is applied to the choices on screen, which can still be changed. */
        function addPreset() {
            if (!window.Dvx.library || !Dvx.library.presetField || !ctx.read) { return; }
            var field = Dvx.library.presetField(ctx.read, function (preset) {
                var p = preset.parameters || {};
                var list = function (v) { if (typeof v === 'string') { v = v.split(','); } return Array.isArray(v) ? v.map(function (x) { return String(x).trim(); }).filter(Boolean) : []; };
                state.removed = {}; state.removedGroups = {}; state.changed = {};
                state.clean = p.mode === 'strip' ? 'all' : (['location', 'personal'].indexOf(p.clean) > -1 ? p.clean : '');
                list(p.remove).forEach(function (k) { state.removed[k] = true; });
                list(p.remove_groups).forEach(function (g) { state.removedGroups[g] = true; });
                var set = p.set && typeof p.set === 'object' ? p.set : {};
                Object.keys(set).forEach(function (k) { state.changed[k] = String(set[k]); });
                draw();
                addPreset.field = null;
                Dvx.toast('Preset "' + preset.name + '" applied.', 'success');
            });
            slot.insertBefore(field, slot.firstChild);
        }

        function groupsOf() {
            var order = [];
            var map = {};
            state.tags.forEach(function (t) {
                if (!map[t.group]) { map[t.group] = []; order.push(t.group); }
                map[t.group].push(t);
            });
            return order.map(function (g) { return { name: g, tags: map[g] }; });
        }

        function counts() {
            var removed = 0;
            state.tags.forEach(function (t) { if (state.removedGroups[t.group] || state.removed[t.key]) { removed++; } });
            return { removed: removed, changed: Object.keys(state.changed).filter(function (k) { return !state.removed[k]; }).length };
        }

        function summaryText() {
            var c = counts();
            var parts = [];
            if (state.clean === 'all') { parts.push('every tag removed'); }
            else if (state.clean) { parts.push(state.clean === 'location' ? 'location data removed' : 'personal data removed'); }
            if (c.removed) { parts.push(c.removed + (c.removed === 1 ? ' tag' : ' tags') + ' removed'); }
            if (c.changed) { parts.push(c.changed + (c.changed === 1 ? ' tag' : ' tags') + ' changed'); }
            return parts.length ? 'Changes: ' + parts.join(', ') + '.' : 'No changes yet.';
        }

        function refreshSummary() {
            var s = Dvx.qs('[data-md-summary]', slot);
            if (s) { s.textContent = summaryText(); }
        }

        function riskBadges() {
            var out = [];
            Object.keys(state.risks).forEach(function (k) {
                var v = state.risks[k];
                var on = v === true || (Array.isArray(v) && v.length) || (typeof v === 'number' && v > 0) || (v && typeof v === 'object' && Object.keys(v).length);
                if (on) { out.push('<span class="dvs-badge dvs-badge--warning">' + esc(k) + '</span>'); }
            });
            return out.join(' ');
        }

        function rowHtml(t) {
            var locked = t.readOnly || !state.writable;
            var value = plain(t.value);
            var scalar = t.value === null || typeof t.value !== 'object';
            var editable = !locked && scalar;
            return '<div class="dvx-md-row" data-key="' + esc(t.key) + '">' +
                '<div class="dvx-md-row__name"><span>' + esc(t.name) + '</span><code>' + esc(t.key) + '</code></div>' +
                '<div class="dvx-md-row__value">' + (editable
                    ? '<input type="text" class="davix-h2i-input" value="' + esc(value) + '" data-md-value />'
                    : '<input type="text" class="davix-h2i-input" value="' + esc(value) + '" disabled />') + '</div>' +
                (locked
                    ? '<span class="dvx-md-lock" title="' + (t.readOnly ? 'Information about the file itself: it cannot be removed' : 'This kind of file cannot be changed') + '"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg></span>'
                    : '<label class="dvx-md-row__remove"><input type="checkbox" class="dvx-check" data-md-remove /><span>Remove</span></label>') +
                '</div>';
        }

        function draw() {
            var groups = groupsOf();
            var html = '';
            html += '<div class="dvx-md-head"><strong>' + esc(String(state.tags.length)) + ' tags</strong> ' + riskBadges() + (state.writable ? '' : ' <span class="dvs-badge dvs-badge--info">Read only</span>') + '</div>';
            if (!state.writable) { html += '<p class="description">This kind of file can be read but not changed.</p>'; }
            if (state.writable) {
                html += '<div class="davix-h2i-field-group"><label class="davix-h2i-label">Quick clean-up</label><select class="davix-h2i-select" data-md-clean>' +
                    '<option value="">Keep everything unless I choose below</option><option value="location">Remove location data (GPS and place names)</option>' +
                    '<option value="personal">Remove personal data (location, author, device)</option><option value="all">Remove all metadata</option></select></div>';
            }
            html += '<div class="davix-h2i-field-group"><input type="search" class="davix-h2i-input" placeholder="Search the tags" data-md-search /></div>';
            html += '<div class="dvx-md-groups">';
            groups.forEach(function (g, i) {
                html += '<details class="dvx-md-group" data-group="' + esc(g.name) + '"' + (i < 2 ? ' open' : '') + '><summary><span>' + esc(g.name) + '</span><span class="dvx-muted">' + g.tags.length + '</span>' +
                    (state.writable ? '<label class="dvx-md-group__remove"><input type="checkbox" class="dvx-check" data-md-remove-group /> Remove the whole group</label>' : '') + '</summary>' +
                    g.tags.map(rowHtml).join('') + '</details>';
            });
            html += '</div><p class="dvx-md-summary" data-md-summary aria-live="polite"></p>';
            var keep = Dvx.qs('.dvx-lib__preset', slot);
            slot.innerHTML = html;
            if (keep) { slot.insertBefore(keep, slot.firstChild); }
            // what was changed or removed stays marked after a redraw
            Dvx.qsa('.dvx-md-row', slot).forEach(function (row) {
                var key = row.getAttribute('data-key');
                if (state.removed[key]) { row.classList.add('is-removed'); var cb = row.querySelector('[data-md-remove]'); if (cb) { cb.checked = true; } }
                if (Object.prototype.hasOwnProperty.call(state.changed, key)) { row.classList.add('is-changed'); var inp = row.querySelector('[data-md-value]'); if (inp) { inp.value = state.changed[key]; } }
            });
            Dvx.qsa('.dvx-md-group', slot).forEach(function (g) {
                if (state.removedGroups[g.getAttribute('data-group')]) { g.classList.add('is-removed'); var gc = g.querySelector('[data-md-remove-group]'); if (gc) { gc.checked = true; } }
            });
            var cl = Dvx.qs('[data-md-clean]', slot);
            if (cl) { cl.value = state.clean; }
            refreshSummary();
        }

        slot.addEventListener('click', function (e) {
            var rd = e.target.closest('[data-md-read]');
            if (rd) { read(rd); }
        });

        slot.addEventListener('input', function (e) {
            var row = e.target.closest('.dvx-md-row');
            if (e.target.matches('[data-md-value]') && row) {
                var key = row.getAttribute('data-key');
                var tag = state.tags.filter(function (t) { return t.key === key; })[0];
                if (e.target.value === plain(tag.value)) { delete state.changed[key]; row.classList.remove('is-changed'); } else { state.changed[key] = e.target.value; row.classList.add('is-changed'); }
                refreshSummary();
            }
            if (e.target.matches('[data-md-search]')) {
                var q = e.target.value.trim().toLowerCase();
                Dvx.qsa('.dvx-md-row', slot).forEach(function (r) { r.hidden = q !== '' && r.textContent.toLowerCase().indexOf(q) < 0 && (r.querySelector('input[type=text]').value || '').toLowerCase().indexOf(q) < 0; });
                if (q) { Dvx.qsa('.dvx-md-group', slot).forEach(function (g) { g.open = true; }); }
            }
        });

        slot.addEventListener('change', function (e) {
            if (e.target.getAttribute && e.target.getAttribute('data-md-opt')) { options[e.target.getAttribute('data-md-opt')] = e.target.checked; return; }
            if (e.target.matches('[data-md-remove]')) {
                var row = e.target.closest('.dvx-md-row');
                var key = row.getAttribute('data-key');
                if (e.target.checked) { state.removed[key] = true; } else { delete state.removed[key]; }
                row.classList.toggle('is-removed', e.target.checked);
                refreshSummary();
            }
            if (e.target.matches('[data-md-remove-group]')) {
                var g = e.target.closest('.dvx-md-group');
                var name = g.getAttribute('data-group');
                if (e.target.checked) { state.removedGroups[name] = true; } else { delete state.removedGroups[name]; }
                g.classList.toggle('is-removed', e.target.checked);
                refreshSummary();
            }
            if (e.target.matches('[data-md-clean]')) { state.clean = e.target.value; refreshSummary(); }
        });

        readScreen();

        return {
            /** From the tags back to the reading options. */
            back: function () { readScreen(); },
            canBack: function () { return stage === 2; },
            /** Only what the person decided is sent. */
            collect: function () {
                var remove = [];
                var set = {};
                state.tags.forEach(function (t) {
                    if (state.removedGroups[t.group]) { return; }
                    if (state.removed[t.key]) { remove.push(t.key); return; }
                    if (Object.prototype.hasOwnProperty.call(state.changed, t.key)) { set[t.key] = state.changed[t.key]; }
                });
                var groups = Object.keys(state.removedGroups);
                if (!state.clean && !remove.length && !groups.length && !Object.keys(set).length) { throw new Error('Nothing to change yet: edit a value or remove something first.'); }
                var params = { mode: 'merge' };
                if (state.clean === 'all') { params.mode = 'strip'; }
                else if (state.clean) { params.clean = state.clean; }
                if (remove.length) { params.remove = remove; }
                if (groups.length) { params.remove_groups = groups; }
                if (Object.keys(set).length) { params.set = set; }
                return params;
            },
            summary: summaryText
        };
    }

    window.DvxDrawer.registerFlow('metadata', { mount: mount });
})();
