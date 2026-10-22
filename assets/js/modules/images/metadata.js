/* The metadata screen of the Media Library sidebar (images, PDFs and documents).

   1. The service reads the file and lists every tag.
   2. The person sees them, groups and all: change a value, remove one tag, remove a whole group, or choose a ready-made clean-up (location, personal data, everything).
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

    function mount(slot, ctx) {
        var state = { tags: [], writable: true, risks: {}, clean: '', removedGroups: {}, removed: {}, changed: {}, filter: '' };
        slot.innerHTML = '<div class="dvs-empty-state"><p>Reading the file…</p></div>';

        Dvx.runOperation({ operation: ctx.read, object_id: ctx.id, params: {}, source: 'drawer' }).then(function (out) {
            var file = out && out.ok ? findFile(out.data) : null;
            if (!file) { slot.innerHTML = '<p class="dvx-muted">' + esc((out && out.message) || 'The metadata could not be read.') + '</p>'; return; }
            state.tags = file.tags;
            state.writable = file.writable !== false;
            state.risks = file.risks || {};
            state.groups = file.groups || [];
            draw();
            ctx.ready();
            addPreset();
        }).catch(function (err) { slot.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });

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
                '<label class="dvx-md-row__remove' + (locked ? ' is-locked' : '') + '"><input type="checkbox" class="dvx-check" data-md-remove' + (locked ? ' disabled' : '') + ' /><span>Remove</span></label>' +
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

        return {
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
