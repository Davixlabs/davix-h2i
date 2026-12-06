/* A sub-tab of the "Automatic" screen: the rules that start from one thing (a kind of file that is uploaded, or a kind of post that is published or updated),
   as a table in the order they run, each on the result of the one before. A row is dragged by its handle to change the order. "New rule" opens a side panel
   that already knows what starts the rule and lists only what can be done for it. The switch that turns a rule on or off is in the footer of that panel. */
(function () {
    'use strict';
    var esc = Dvx.esc;

    var KIND_MIME = function (mime) { return mime.indexOf('image/') === 0 ? 'image' : (mime === 'application/pdf' ? 'pdf' : 'other'); };
    var GROUPS = { images: 'Images', ai: 'AI', text: 'Text of a post', pdf: 'PDF', documents: 'Documents', render: 'Render: HTML to image or PDF' };
    var TARGET_ORDER = ['file', 'post', 'files:image', 'files:pdf', 'files:other'];

    Dvx.ready(function () {
        var root = Dvx.qs('[data-auto-root]');
        if (!root) { return; }
        var triggers = JSON.parse(root.getAttribute('data-triggers') || '[]');
        var scopeId = root.getAttribute('data-scope') || '';
        var body = Dvx.qs('[data-auto-body]', root);
        var totalEl = Dvx.qs('[data-auto-total]', root);
        var editor = Dvx.qs('[data-auto-editor]', root);
        var backdrop = Dvx.qs('[data-auto-backdrop]', root);
        // On <body>, so no sticky panel or header can sit above the side panel (the ones of the screen that was left are removed).
        Dvx.qsa('body > [data-auto-editor], body > [data-auto-backdrop]').forEach(function (old) { old.remove(); });
        document.body.appendChild(backdrop);
        document.body.appendChild(editor);
        var newBtn = Dvx.qs('[data-auto-new]');
        var titleEl = Dvx.qs('[data-auto-title]', editor);
        var triggerSel = Dvx.qs('[data-auto-trigger]', editor);
        var postBox = Dvx.qs('[data-auto-postbox]', editor);
        var whenSel = Dvx.qs('[data-auto-when]', editor);
        var targetSel = Dvx.qs('[data-auto-target]', editor);
        var targetNote = Dvx.qs('[data-auto-targetnote]', editor);
        var actionBox = Dvx.qs('[data-auto-actionbox]', editor);
        var actionSel = Dvx.qs('[data-auto-action]', editor);
        var descEl = Dvx.qs('[data-auto-desc]', editor);
        var costEl = Dvx.qs('[data-auto-cost]', editor);
        var settingsBox = Dvx.qs('[data-auto-settings]', editor);
        var formBox = Dvx.qs('[data-auto-form]', editor);
        var filtersBox = Dvx.qs('[data-auto-filters]', editor);
        var typesBox = Dvx.qs('[data-auto-types]', editor);
        var typesWrap = Dvx.qs('[data-auto-typesbox]', editor);
        var minEl = Dvx.qs('[data-auto-min]', editor);
        var genEl = Dvx.qs('[data-auto-generated]', editor);
        var modeEl = Dvx.qs('[data-auto-mode]', editor);
        var modeWrap = Dvx.qs('[data-auto-modebox]', editor);
        var enabledEl = Dvx.qs('[data-auto-enabled]', editor);
        var saveBtn = Dvx.qs('[data-auto-save]', editor);
        var delBtn = Dvx.qs('[data-auto-delete]', editor);
        var nameEl = Dvx.qs('[data-auto-name]', editor);
        var fromBox = Dvx.qs('[data-auto-from]', editor);
        var fromTypesBox = Dvx.qs('[data-auto-fromtypes]', editor);
        var fromTypesWrap = Dvx.qs('[data-auto-fromtypesbox]', editor);
        var visitNote = Dvx.qs('[data-auto-visitnote]', editor);
        var rolesBox = Dvx.qs('[data-auto-roles]', editor);
        var stopEl = Dvx.qs('[data-auto-stop]', editor);
        var recipeBox = Dvx.qs('[data-auto-recipebox]', editor);
        var recipeSel = Dvx.qs('[data-auto-recipe]', editor);
        var recipeNote = Dvx.qs('[data-auto-recipenote]', editor);
        var saveRecipeBtn = Dvx.qs('[data-auto-saverecipe]', editor);
        var state = { rules: [], actions: {}, choices: {}, recipes: [] };
        var CONTENT_SOURCES = ['editor', 'product', 'elementor', 'bricks', 'builder'];
        var current = null;      // the rule being edited, or null for a new one
        var virtual = false;     // the open form belongs to a made-up action (the image chips)
        var extraSel = {};       // files chosen from the Media Library for the action (a logo, a mask ...): field => attachment id

        function actionOf(rule) { return state.actions[rule.action] || { label: rule.action, types: {}, kinds: [] }; }
        function triggerById(id) { return triggers.filter(function (t) { return t.id === id; })[0] || null; }

        /** The start of a rule, as one of the triggers the page offers. */
        function triggerOf(rule) {
            if (rule.target === 'file') { return triggerById('file:' + rule.kind) || triggerById('file:image'); }
            var hit = triggers.filter(function (t) { return t.post_types && (rule.post_types || []).some(function (p) { return t.post_types.indexOf(p) > -1; }); })[0];
            return hit || triggers.filter(function (t) { return !!t.post_types; })[0];
        }
        function nounOf(trigger) { return (trigger && trigger.noun) || 'post'; }

        function targetsFor(trigger) {
            var n = nounOf(trigger);
            return [['post', 'The ' + n + ' itself'], ['files:image', 'Its pictures'], ['files:pdf', 'Its PDFs'], ['files:other', 'Its other files']];
        }
        function targetLabel(rule) {
            var t = triggerOf(rule);
            if (rule.target === 'file') { return 'The uploaded ' + nounOf(t); }
            return targetsFor(t).filter(function (x) { return x[0] === rule.target; }).map(function (x) { return x[1]; })[0] || rule.target;
        }
        function whenText(rule) {
            var on = rule.on || [];
            if (rule.target === 'file') { return 'Uploaded'; }
            return on.length > 1 ? 'Published or updated' : (on[0] === 'update' ? 'Updated' : 'Published');
        }
        /** Rules in one pipeline: the same start and the same thing worked on. */

        /** The actions that fit what the rule works on: a file of one kind, or the post itself. */
        function actionsFor(trigger, target) {
            if (!trigger) { return []; }
            return Object.keys(state.actions).map(function (id) { return state.actions[id]; }).filter(function (a) {
                if (a.legacy) { return false; }
                if (target === 'post') {
                    if (a.trigger !== 'publish') { return false; }
                    var keys = Object.keys(a.types || {});
                    return !keys.length || keys.some(function (t) { return (trigger.post_types || []).indexOf(t) > -1; });
                }
                var kind = target === 'file' ? trigger.kind : target.slice(6);
                return a.trigger === 'upload' && (a.kinds || []).indexOf(kind) > -1;
            });
        }

        // ------------------------------------------------------------ the table
        function wanted() {
            var f = {};
            Dvx.qsa('[data-auto-filter]', root).forEach(function (el) { var v = (window.DvxFilterBar ? window.DvxFilterBar.value(el) : el.value); if (v) { f[el.getAttribute('data-auto-filter')] = String(v).toLowerCase(); } });
            return f;
        }

        function inScope(rule) { return (triggerOf(rule) || {}).id === scopeId; }

        function matches(rule, f) {
            var a = actionOf(rule);
            if (f.search && (a.label + ' ' + (a.description || '')).toLowerCase().indexOf(f.search) < 0) { return false; }
            if (f.target && rule.target.toLowerCase() !== f.target) { return false; }
            if (f.group && String(a.group || '').toLowerCase() !== f.group) { return false; }
            if (f.event && (rule.on || []).indexOf(f.event) < 0) { return false; }
            if (f.state && (f.state === 'on') !== !!rule.enabled) { return false; }
            return true;
        }

        function recipeById(id) { return state.recipes.filter(function (r) { return r.id === id; })[0] || null; }

        /** The conditions of a rule in words (where it comes from, then what the file must be like). */
        function conditionText(rule) {
            var bits = [], src = (state.choices && state.choices.sources) || {}, o = rule.only || {};
            if (rule.from && rule.from.length) { bits.push('From ' + rule.from.map(function (s) { return src[s] || s; }).join(', ')); }
            if (o.max_kb) { bits.push('up to ' + o.max_kb + ' KB'); }
            if (o.min_w || o.max_w || o.min_h || o.max_h) { bits.push('with size limits'); }
            if (o.shape) { bits.push(o.shape); }
            if (o.name_has) { bits.push('name has "' + o.name_has + '"'); }
            if (o.name_not) { bits.push('name has no "' + o.name_not + '"'); }
            if (o.roles && o.roles.length) { bits.push('uploaded by ' + o.roles.join(', ')); }
            return bits.join(' · ');
        }

        function summary(rule) {
            var a = actionOf(rule);
            var bits = [];
            if (rule.target !== 'file') { bits.push(whenText(rule)); }
            if (rule.types && rule.types.length) { bits.push('Only ' + rule.types.map(function (t) { return (a.types && a.types[t]) || t; }).join(', ')); }
            if (rule.min_kb) { bits.push(rule.min_kb + ' KB or more'); }
            var cond = conditionText(rule);
            if (cond) { bits.push(cond); }
            if (rule.recipe) { var rc = recipeById(rule.recipe); if (rc) { bits.push('Recipe: ' + rc.name); } }
            if (rule.stop) { bits.push('Stops the rules after it'); }
            if (a.choose_mode && rule.target !== 'post') { bits.push(rule.mode === 'copy' ? 'New copy' : 'Replaces the original'); }
            if (rule.generated && rule.target !== 'post') { bits.push('Also files already changed'); }
            if (a.cost) { bits.push(Dvx.units(a.cost) + ' each'); }
            return bits.join(' · ');
        }

        /** The rules of this sub-tab in the order they run: by what they work on, then by place in the list. */
        function ordered() {
            return state.rules.map(function (r, i) { return { r: r, i: i }; }).filter(function (x) { return inScope(x.r); }).sort(function (a, b) {
                var ta = TARGET_ORDER.indexOf(a.r.target), tb = TARGET_ORDER.indexOf(b.r.target);
                return ta !== tb ? ta - tb : a.i - b.i;
            }).map(function (x) { return x.r; });
        }

        var GRIP = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 7h14M5 12h14M5 17h14"/></svg>';

        function draw() {
            var f = wanted();
            var filtering = Object.keys(f).length > 0;
            var all = ordered();
            var place = {}; // the place of each rule in its pipeline
            var count = {};
            all.forEach(function (r) { count[r.target] = (count[r.target] || 0) + 1; place[r.id] = count[r.target]; });
            var shown = all.filter(function (r) { return matches(r, f); });
            totalEl.textContent = all.length ? (shown.length === all.length ? all.length + (all.length === 1 ? ' rule' : ' rules') : shown.length + ' of ' + all.length) : '';
            if (!all.length) {
                body.innerHTML = '<tr><td colspan="4"><div class="dvs-empty-state"><span class="dashicons dashicons-update"></span><p>No rules yet. Press "New rule" to add one.</p></div></td></tr>';
                return;
            }
            if (!shown.length) {
                body.innerHTML = '<tr><td colspan="4"><div class="dvs-empty-state"><p>No rule matches these filters.</p></div></td></tr>';
                return;
            }
            var isPost = triggers.filter(function (t) { return t.id === scopeId; }).some(function (t) { return !!t.post_types; });
            var last = null;
            var rows = '';
            shown.forEach(function (r) {
                var a = actionOf(r);
                if (isPost && r.target !== last) {
                    last = r.target;
                    rows += '<tr class="dvx-auto-grouprow" data-group="' + esc(r.target) + '"><th colspan="4">' + esc(targetLabel(r)) + '</th></tr>';
                }
                rows += '<tr class="dvx-row-click' + (r.enabled ? '' : ' is-off') + '" tabindex="0" role="button" data-id="' + esc(r.id) + '" data-group="' + esc(r.target) + '">' +
                    '<td class="dvx-auto-table__grip"><span class="dvx-auto-grip' + (filtering ? ' is-locked' : '') + '" data-grip title="' + (filtering ? 'Clear the filters to change the order' : 'Drag to change the order') + '" aria-label="Drag to change the order">' + GRIP + '</span></td>' +
                    '<td class="dvx-auto-pos">' + place[r.id] + '</td>' +
                    '<td><strong>' + esc(r.name || a.label) + '</strong>' + (r.enabled ? '' : ' <span class="dvs-badge dvs-badge--info">Off</span>') + (a.description ? '<div class="dvx-muted">' + esc(a.description) + '</div>' : '') + '</td>' +
                    '<td class="dvx-muted">' + esc(summary(r)) + '</td></tr>';
            });
            body.innerHTML = rows;
        }

        function load() {
            return Dvx.api('auto/rules').then(function (res) {
                state.rules = res.rules || [];
                state.actions = res.actions || {};
                state.choices = res.choices || {};
                state.recipes = res.recipes || [];
                draw();
            }).catch(function (err) { body.innerHTML = '<tr><td colspan="4">' + esc(err.message) + '</td></tr>'; });
        }

        var typing;
        Dvx.qsa('[data-auto-filter]', root).forEach(function (el) {
            el.addEventListener(el.type === 'search' ? 'input' : 'change', function () { clearTimeout(typing); typing = setTimeout(draw, 120); });
        });

        // ------------------------------------------------------------ dragging a row by its handle changes the order
        var drag = null;
        body.addEventListener('pointerdown', function (e) {
            var grip = e.target.closest ? e.target.closest('[data-grip]') : null;
            if (!grip || grip.classList.contains('is-locked') || e.button > 0) { return; }
            var row = grip.closest('tr[data-id]');
            e.preventDefault();
            drag = { row: row, group: row.getAttribute('data-group'), moved: false, pointer: e.pointerId, from: row.nextElementSibling };
            row.classList.add('is-dragging');
            document.body.classList.add('dvx-auto-dragging');
            try { grip.setPointerCapture(e.pointerId); } catch (err) { /* the pointer is gone */ }
        });
        body.addEventListener('pointermove', function (e) {
            if (!drag || e.pointerId !== drag.pointer) { return; }
            var peers = Array.prototype.slice.call(body.querySelectorAll('tr[data-id][data-group="' + drag.group + '"]')).filter(function (r) { return r !== drag.row; });
            var target = null;
            for (var i = 0; i < peers.length; i++) {
                var box = peers[i].getBoundingClientRect();
                if (e.clientY < box.top + box.height / 2) { target = peers[i]; break; }
            }
            if (target) {
                if (drag.row.nextElementSibling !== target) { body.insertBefore(drag.row, target); drag.moved = true; }
            } else if (peers.length) {
                var lastPeer = peers[peers.length - 1];
                if (lastPeer.nextElementSibling !== drag.row) { body.insertBefore(drag.row, lastPeer.nextElementSibling); drag.moved = true; }
            }
            // the numbers follow the row while it moves
            var n = 0;
            Array.prototype.forEach.call(body.querySelectorAll('tr[data-id][data-group="' + drag.group + '"]'), function (r) { n++; r.querySelector('.dvx-auto-pos').textContent = n; });
        });
        function endDrag(e, cancel) {
            if (!drag || (e && e.pointerId !== drag.pointer)) { return; }
            var d = drag;
            drag = null;
            d.row.classList.remove('is-dragging');
            document.body.classList.remove('dvx-auto-dragging');
            if (cancel || !d.moved) { draw(); return; }
            // the rules of this pipeline take the places they had, in the new order
            var ids = Array.prototype.map.call(body.querySelectorAll('tr[data-id][data-group="' + d.group + '"]'), function (r) { return r.getAttribute('data-id'); });
            var slots = [];
            state.rules.forEach(function (r, i) { if (inScope(r) && r.target === d.group) { slots.push(i); } });
            var byId = {};
            state.rules.forEach(function (r) { byId[r.id] = r; });
            var rules = state.rules.slice();
            slots.forEach(function (slot, k) { rules[slot] = byId[ids[k]]; });
            Dvx.api('auto/rules', { method: 'POST', body: { rules: rules } }).then(function (res) {
                state.rules = res.rules || [];
                draw();
                Dvx.toast('Order saved.', 'success');
            }).catch(function (err) { draw(); Dvx.toast(err.message, 'error'); });
        }
        body.addEventListener('pointerup', function (e) { endDrag(e, false); });
        body.addEventListener('pointercancel', function (e) { endDrag(e, true); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drag) { endDrag(null, true); } });

        // ------------------------------------------------------------ the side panel
        function open() {
            editor.hidden = false; backdrop.hidden = false;
            requestAnimationFrame(function () { editor.classList.add('is-open'); backdrop.classList.add('is-open'); });
        }
        function close() {
            editor.classList.remove('is-open'); backdrop.classList.remove('is-open');
            setTimeout(function () { if (!editor.classList.contains('is-open')) { editor.hidden = true; backdrop.hidden = true; } }, 280);
        }

        function fillParams(params) {
            Dvx.qsa('[data-p]', formBox).forEach(function (el) {
                var key = el.getAttribute('data-p');
                var sub = el.getAttribute('data-pkey');
                var v;
                if (!params) { return; }
                if (sub !== null) { v = params[key] && typeof params[key] === 'object' ? params[key][sub] : undefined; } else { v = params[key]; }
                if (v === undefined) { return; }
                var type = el.getAttribute('data-ptype');
                if (type === 'switch') { el.checked = !!v; }
                else if (type === 'json') { el.value = typeof v === 'string' ? v : JSON.stringify(v); }
                else { el.value = v; }
            });
        }

        function chosenTrigger() { return triggerById(triggerSel.value); }
        function chosenTarget() { var t = chosenTrigger(); return !t ? '' : (t.kind ? 'file' : targetSel.value); }
        function chosenKind() { var t = chosenTrigger(); var target = chosenTarget(); return !t ? '' : (target === 'file' ? t.kind : (target.indexOf('files:') === 0 ? target.slice(6) : '')); }

        function showTypes(action, chosen, kind) {
            var types = (action && action.types) || {};
            var keys = Object.keys(types).filter(function (t) { return !kind || KIND_MIME(t) === kind; });
            typesWrap.hidden = !keys.length;
            typesBox.innerHTML = keys.map(function (t) {
                return '<label class="davix-h2i-checkbox-item"><input type="checkbox" value="' + esc(t) + '"' + (chosen && chosen.indexOf(t) > -1 ? ' checked' : '') + ' /> ' + esc(types[t]) + '</label>';
            }).join('');
        }

        var SECTION_ORDER = ['main', 'write', 'analyze', 'render'];

        /** The list of actions, organized like the tabs of the Media Library sidebar for that kind of file: Image (or PDF, or File), Write, Analyze, Render. */
        function setActions(chosen) {
            var target = chosenTarget();
            var ids = actionsFor(chosenTrigger(), target);
            var option = function (a) { return '<option value="' + esc(a.id) + '"' + (a.locked ? ' disabled' : '') + '>' + esc(a.label) + (a.locked ? ' (not in your plan)' : '') + '</option>'; };
            var html;
            if (target === 'post') {
                var groups = [];
                ids.forEach(function (a) { if (groups.indexOf(a.group || '') < 0) { groups.push(a.group || ''); } });
                var order = Object.keys(GROUPS);
                groups.sort(function (x, y) { var i = order.indexOf(x), j = order.indexOf(y); return (i < 0 ? 99 : i) - (j < 0 ? 99 : j); });
                html = groups.length < 2 ? ids.map(option).join('') : groups.map(function (g) {
                    return '<optgroup label="' + esc(GROUPS[g] || g || 'Other') + '">' + ids.filter(function (a) { return (a.group || '') === g; }).map(option).join('') + '</optgroup>';
                }).join('');
            } else {
                var kind = chosenKind();
                var secOf = function (a) { return (a.sections || {})[kind] || { id: 'main', label: 'Image' }; };
                var secs = [];
                ids.forEach(function (a) { var sc = secOf(a); if (!secs.filter(function (x) { return x.id === sc.id; })[0]) { secs.push(sc); } });
                secs.sort(function (x, y) { return SECTION_ORDER.indexOf(x.id) - SECTION_ORDER.indexOf(y.id); });
                html = secs.map(function (sc) {
                    var inSec = ids.filter(function (a) { return secOf(a).id === sc.id; });
                    // the pipeline of several steps comes first in the main section
                    inSec.sort(function (x, y) { return (y.id === 'images.chips') - (x.id === 'images.chips'); });
                    return '<optgroup label="' + esc(sc.label) + '">' + inSec.map(option).join('') + '</optgroup>';
                }).join('');
            }
            actionSel.innerHTML = '<option value="">' + (ids.length ? 'Choose what to do…' : 'Nothing can be done here yet') + '</option>' + html;
            actionSel.value = chosen || '';
        }

        function loadForm(actionId, rule) {
            formBox.innerHTML = '';
            extraSel = rule && rule.params && rule.params._extra && typeof rule.params._extra === 'object' ? Object.assign({}, rule.params._extra) : {};
            descEl.textContent = '';
            costEl.textContent = '';
            var action = state.actions[actionId];
            var target = chosenTarget();
            settingsBox.hidden = !action;
            filtersBox.hidden = !action || target === 'post';
            if (!action) { return Promise.resolve(); }
            showTypes(action, rule ? rule.types : [], chosenKind());
            modeWrap.hidden = !action.choose_mode;
            descEl.textContent = action.description || '';
            costEl.textContent = action.cost ? 'Costs ' + Dvx.units(action.cost) + ' for each ' + (target === 'post' ? nounOf(chosenTrigger()) : 'file') + ' on your plan.' : '';
            formBox.innerHTML = '<div class="dvs-empty-state"><p>Loading…</p></div>';
            return Dvx.api('auto/form', { query: { action: actionId, rule: rule ? rule.id : '' } }).then(function (res) {
                virtual = !!res.virtual;
                formBox.innerHTML = res.html;
                Dvx.qsa('.dvx-hidden', formBox).forEach(function (n) { n.classList.remove('dvx-hidden'); });
                if (window.DvxChips) { Dvx.qsa('[data-chip-row]', formBox).forEach(function (r) { window.DvxChips.sync(r.getAttribute('data-chip-row')); }); }
                if (!virtual) { fillParams(rule ? rule.params : null); } else { fillVirtual(rule ? rule.params : null); }
                Object.keys(extraSel).forEach(function (field) { showExtra(field, extraSel[field]); });
            }).catch(function (err) { formBox.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
        }

        /** A made-up action prints its own form already filled with the rule's values: nothing to fill here. */
        function fillVirtual() { /* the form of the action is rendered with the rule's settings */ }

        function showExtra(field, id) {
            var lab = Dvx.qs('[data-extra-label="' + field + '"]', formBox);
            if (!lab) { return; }
            lab.textContent = 'File #' + id;
            if (window.wp && wp.media && wp.media.attachment) {
                var a = wp.media.attachment(id);
                a.fetch().then(function () { lab.textContent = a.get('title') || a.get('filename') || ('File #' + id); });
            }
        }

        // A logo, a mask or a second file for the action is chosen from the Media Library, as in the sidebar.
        formBox.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-dvx-pick-extra]');
            if (!btn) { return; }
            if (!window.wp || !wp.media) { Dvx.toast('The Media Library is not available here.', 'error'); return; }
            var field = btn.getAttribute('data-dvx-pick-extra');
            var frame = Dvx.frontFrame(wp.media({ title: Dvx.i18n.chooseFiles, multiple: false, library: {} }));
            frame.on('select', function () {
                var a = frame.state().get('selection').first().toJSON();
                extraSel[field] = a.id;
                showExtra(field, a.id);
            });
            frame.open();
        });

        /** After a start is chosen: for a post, when it happens and what to work on; then what can be done. */
        function startChosen(rule) {
            var t = chosenTrigger();
            var isPost = !!(t && t.post_types);
            postBox.hidden = !isPost;
            actionBox.hidden = !t;
            if (isPost) {
                var n = nounOf(t);
                whenSel.innerHTML = '<option value="publish">A ' + n + ' is published</option><option value="update">A ' + n + ' is updated</option><option value="both">A ' + n + ' is published or updated</option>';
                var on = rule ? rule.on || [] : ['publish'];
                whenSel.value = on.length > 1 ? 'both' : (on[0] === 'update' ? 'update' : 'publish');
                targetSel.innerHTML = targetsFor(t).map(function (x) { return '<option value="' + x[0] + '">' + esc(x[1]) + '</option>'; }).join('');
                targetSel.value = rule ? rule.target : 'post';
                targetSel.disabled = !!rule;
                targetNote.textContent = noteFor(targetSel.value, n);
            }
            setActions(rule ? rule.action : '');
        }

        function noteFor(target, n) {
            if (target === 'post') { return 'What is made for the ' + n + ' itself: a text of it (title, excerpt, search engine texts ...), a social card or a PDF copy.'; }
            return 'Each ' + (target === 'files:image' ? 'picture' : (target === 'files:pdf' ? 'PDF' : 'other file')) + ' the ' + n + ' uses goes through these rules, one after the other. Files that were already done are left alone.';
        }

        function checks(box, map, chosen, name) {
            box.innerHTML = Object.keys(map || {}).map(function (k) {
                return '<label class="davix-h2i-checkbox-item"><input type="checkbox" data-c="' + name + '" value="' + esc(k) + '"' + (chosen && chosen.indexOf(k) > -1 ? ' checked' : '') + ' /> ' + esc(map[k]) + '</label>';
            }).join('');
        }
        function ticked(box) { return Dvx.qsa('input[type=checkbox]', box).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }); }

        /** Where it comes from, and what the file must be like: filled from the rule, and the parts that only matter sometimes are shown when they do. */
        function showConditions(rule) {
            var ch = state.choices || {}, o = (rule && rule.only) || {};
            checks(fromBox, ch.sources, rule ? rule.from : [], 'from');
            checks(fromTypesBox, ch.post_types, rule ? rule.from_types : [], 'fromtypes');
            checks(rolesBox, ch.roles, o.roles || [], 'roles');
            var map = { minw: 'min_w', maxw: 'max_w', minh: 'min_h', maxh: 'max_h', maxkb: 'max_kb', shape: 'shape', name_has: 'name_has', name_not: 'name_not' };
            Dvx.qsa('[data-auto-only]', editor).forEach(function (el) {
                var key = el.getAttribute('data-auto-only');
                var v = o[map[key] || key];
                el.value = v === undefined || v === null ? '' : v;
            });
            stopEl.checked = rule ? !!rule.stop : false;
            fromChanged();
        }
        function fromChanged() {
            var from = ticked(fromBox);
            fromTypesWrap.hidden = !from.some(function (s) { return CONTENT_SOURCES.indexOf(s) > -1; }) || !Object.keys((state.choices || {}).post_types || {}).length;
            visitNote.hidden = !(from.indexOf('frontend') > -1 && !(state.choices || {}).visitors);
        }
        fromBox.addEventListener('change', fromChanged);

        /** The recipes that fit the kind of file, and the one this rule uses. */
        function showRecipes(rule) {
            var kind = chosenKind();
            var list = state.recipes.filter(function (r) { return !kind || r.kind === kind; });
            recipeBox.hidden = !list.length || chosenTarget() === 'post';
            recipeSel.innerHTML = '<option value="">No recipe: set the work here</option>' + list.map(function (r) { return '<option value="' + esc(r.id) + '">' + esc(r.name) + '</option>'; }).join('');
            recipeSel.value = rule && rule.recipe && recipeById(rule.recipe) ? rule.recipe : '';
            applyRecipeLock();
        }
        function applyRecipeLock() {
            var rc = recipeSel.value ? recipeById(recipeSel.value) : null;
            recipeNote.hidden = !rc;
            recipeNote.textContent = rc ? 'These settings come from the recipe "' + rc.name + '". Change them in Library, Recipes, and every rule that uses it follows.' : '';
            saveRecipeBtn.hidden = !!rc;
            actionSel.disabled = !!rc || !!current;
            Dvx.qsa('input, select, textarea, button', formBox).forEach(function (el) { el.disabled = !!rc; });
            if (rc) { settingsBox.hidden = false; }
        }
        recipeSel.addEventListener('change', function () {
            var rc = recipeSel.value ? recipeById(recipeSel.value) : null;
            if (rc) {
                actionSel.value = rc.action;
                loadForm(rc.action, { params: rc.params, types: [], id: '' }).then(applyRecipeLock);
            } else {
                loadForm(actionSel.value, current).then(applyRecipeLock);
            }
        });
        saveRecipeBtn.addEventListener('click', function () {
            if (!actionSel.value) { Dvx.toast('Choose what to do first.', 'error'); return; }
            var name = window.prompt('Name this recipe (for example "Small and WebP"):');
            if (!name || !name.trim()) { return; }
            var rule;
            try { rule = gather(); } catch (e) { Dvx.toast(e.message, 'error'); return; }
            Dvx.api('recipes', { method: 'POST', body: { name: name.trim(), action: rule.action, params: rule.params, mode: rule.mode, kind: rule.kind } }).then(function (res) {
                state.recipes.push(res.recipe);
                showRecipes(current);
                Dvx.toast('Recipe saved. Find it in Library, Recipes.', 'success');
            }).catch(function (err) { Dvx.toast(err.message, 'error'); });
        });

        function edit(rule) {
            current = rule;
            titleEl.textContent = rule ? actionOf(rule).label : 'New rule: ' + ((triggerById(scopeId) || {}).short || '');
            triggerSel.value = scopeId;
            actionSel.disabled = !!rule;
            minEl.value = rule && rule.min_kb ? rule.min_kb : '';
            genEl.checked = rule ? !!rule.generated : false;
            modeEl.value = rule ? rule.mode : '';
            nameEl.value = rule && rule.name ? rule.name : '';
            enabledEl.checked = rule ? !!rule.enabled : true;
            delBtn.hidden = !rule;
            settingsBox.hidden = true;
            filtersBox.hidden = true;
            startChosen(rule);
            showConditions(rule);
            loadForm(rule ? rule.action : '', rule).then(function () { showRecipes(rule); });
            open();
        }

        function gather() {
            var t = chosenTrigger();
            var target = chosenTarget();
            var params = {};
            if (virtual && Dvx.qs('[data-auto-plain]', formBox)) {
                Dvx.qsa('[data-vp]', formBox).forEach(function (el) {
                    var k = el.getAttribute('data-vp');
                    params[k] = el.getAttribute('data-vp-type') === 'switch' ? el.checked : el.value;
                });
            } else if (virtual) {
                var d = Dvx.formData(formBox).auto || {};
                params = { chips: (d.chips || []).filter(Boolean), fields: d.fields || {} };
            } else {
                var f = Dvx.qs('[data-op-form]', formBox);
                if (f) { params = Dvx.collectParams(f); }
                if (Object.keys(extraSel).length) { params._extra = Object.assign({}, extraSel); }
            }
            var w = whenSel.value;
            var isFile = target === 'file';
            var recipe = recipeSel.value && !recipeBox.hidden ? recipeById(recipeSel.value) : null;
            if (recipe) { params = recipe.params || {}; }
            var only = {};
            var num = { minw: 'min_w', maxw: 'max_w', minh: 'min_h', maxh: 'max_h', maxkb: 'max_kb' };
            Dvx.qsa('[data-auto-only]', editor).forEach(function (el) {
                var key = el.getAttribute('data-auto-only');
                if (num[key]) { var n = Number(el.value); if (n > 0) { only[num[key]] = n; } } else if (el.value) { only[key] = el.value; }
            });
            var roles = ticked(rolesBox);
            if (roles.length) { only.roles = roles; }
            var withFile = target !== 'post';
            return {
                id: current ? current.id : '',
                name: nameEl.value.trim(),
                recipe: recipe ? recipe.id : '',
                from: withFile ? ticked(fromBox) : [],
                from_types: withFile ? ticked(fromTypesBox) : [],
                only: withFile ? only : {},
                stop: withFile ? stopEl.checked : false,
                action: recipe ? recipe.action : actionSel.value,
                enabled: enabledEl.checked,
                target: target,
                on: isFile ? ['upload'] : (w === 'both' ? ['publish', 'update'] : [w]),
                kind: chosenKind(),
                post_types: isFile ? [] : t.post_types,
                types: target === 'post' ? [] : Dvx.qsa('input[type=checkbox]', typesBox).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }),
                min_kb: target === 'post' ? 0 : (Number(minEl.value) || 0),
                generated: target === 'post' ? false : genEl.checked,
                mode: recipe ? recipe.mode : (modeWrap.hidden || target === 'post' ? '' : modeEl.value),
                params: params
            };
        }

        function persist(rules, message) {
            return Dvx.api('auto/rules', { method: 'POST', body: { rules: rules } }).then(function (res) {
                state.rules = res.rules || [];
                draw(); close();
                Dvx.toast(message, 'success');
            }).catch(function (err) { Dvx.toast(err.message, 'error'); });
        }

        targetSel.addEventListener('change', function () {
            targetNote.textContent = noteFor(targetSel.value, nounOf(chosenTrigger()));
            setActions('');
            loadForm('', null);
        });
        actionSel.addEventListener('change', function () { loadForm(actionSel.value, null); });

        saveBtn.addEventListener('click', function () {
            if (!triggerSel.value) { Dvx.toast('Choose what starts the rule first.', 'error'); return; }
            if (!actionSel.value) { Dvx.toast('Choose what to do first.', 'error'); return; }
            var rule;
            try { rule = gather(); } catch (e) { Dvx.toast(e.message, 'error'); return; }
            var rules = state.rules.slice();
            var at = -1;
            rules.forEach(function (r, i) { if (current && r.id === current.id) { at = i; } });
            if (at > -1) { rules[at] = rule; } else { rules.push(rule); }
            saveBtn.disabled = true;
            persist(rules, 'Saved.').then(function () { saveBtn.disabled = false; });
        });

        delBtn.addEventListener('click', function () {
            if (!current || !window.confirm('Delete this rule?')) { return; }
            persist(state.rules.filter(function (r) { return r.id !== current.id; }), 'Deleted.');
        });

        Dvx.on(body, 'click', '[data-id]', function (e, row) {
            if (e.target.closest('[data-grip]') || drag) { return; }
            var id = row.getAttribute('data-id');
            edit(state.rules.filter(function (r) { return r.id === id; })[0] || null);
        });
        body.addEventListener('keydown', function (e) {
            var row = e.target.closest ? e.target.closest('[data-id]') : null;
            if (row && e.target === row && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); row.click(); }
        });
        newBtn.addEventListener('click', function () { edit(null); });
        Dvx.qs('[data-auto-close]', editor).addEventListener('click', close);
        backdrop.addEventListener('click', close);
        if (window.dvxAutoEsc) { document.removeEventListener('keydown', window.dvxAutoEsc); }
        window.dvxAutoEsc = function (e) { if (e.key === 'Escape' && !editor.hidden) { close(); } };
        document.addEventListener('keydown', window.dvxAutoEsc);

        load();
    });
})();
