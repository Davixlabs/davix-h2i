/* The "Automatic" screen of one scope: the rules that start when a kind of file is uploaded (images, PDFs, other files), or when a kind of post is
   published or updated (posts, pages, products, templates). The rules are a pipeline: they run from the first card to the last, each one on the result
   of the one before. "New rule" opens a side panel: what starts it, what to work on (for a post), what to do (only what fits), and its settings. */
(function () {
    'use strict';
    var esc = Dvx.esc;

    var KIND_WORD = { image: 'image', pdf: 'PDF', other: 'file' };
    var KIND_MIME = function (mime) { return mime.indexOf('image/') === 0 ? 'image' : (mime === 'application/pdf' ? 'pdf' : 'other'); };

    Dvx.ready(function () {
        var root = Dvx.qs('[data-auto-root]');
        if (!root) { return; }
        var scope = JSON.parse(root.getAttribute('data-scope') || '{}');
        var isFile = !!scope.kind;
        var noun = scope.noun || 'post';
        var list = Dvx.qs('[data-auto-list]', root);
        var editor = Dvx.qs('[data-auto-editor]', root);
        var backdrop = Dvx.qs('[data-auto-backdrop]', root);
        // On <body>, so no sticky panel or header can sit above the side panel (the ones of the screen that was left are removed).
        Dvx.qsa('body > [data-auto-editor], body > [data-auto-backdrop]').forEach(function (old) { old.remove(); });
        document.body.appendChild(backdrop);
        document.body.appendChild(editor);
        var newBtn = Dvx.qs('[data-auto-new]');
        var titleEl = Dvx.qs('[data-auto-title]', editor);
        var whenSel = Dvx.qs('[data-auto-when]', editor);
        var targetBox = Dvx.qs('[data-auto-targetbox]', editor);
        var targetSel = Dvx.qs('[data-auto-target]', editor);
        var targetNote = Dvx.qs('[data-auto-targetnote]', editor);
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
        var saveBtn = Dvx.qs('[data-auto-save]', editor);
        var delBtn = Dvx.qs('[data-auto-delete]', editor);
        var state = { rules: [], actions: {} };
        var current = null;      // the rule being edited, or null for a new one
        var virtual = false;     // the open form belongs to a made-up action (the image chips)
        var extraSel = {};       // files chosen from the Media Library for the action (a logo, a mask ...): field => attachment id

        var TARGETS = [
            ['post', 'The ' + noun + ' itself'],
            ['files:image', 'Its pictures'],
            ['files:pdf', 'Its PDFs'],
            ['files:other', 'Its other files']
        ];
        var GROUPS = { images: 'Images', ai: 'AI', pdf: 'PDF', documents: 'Documents', render: 'Render: HTML to image or PDF' };

        function actionOf(rule) { return state.actions[rule.action] || { label: rule.action, types: {}, kinds: [] }; }
        function inScope(rule) {
            if (isFile) { return rule.target === 'file' && rule.kind === scope.kind; }
            return rule.target !== 'file' && (rule.post_types || []).some(function (t) { return scope.post_types.indexOf(t) > -1; });
        }
        function targetOf() { return isFile ? 'file' : targetSel.value; }
        function kindOf(target) { return target === 'file' ? scope.kind : (target.indexOf('files:') === 0 ? target.slice(6) : ''); }

        /** The actions that fit what the rule works on: a file of one kind, or the post itself. */
        function actionsFor(target) {
            return Object.keys(state.actions).map(function (id) { return state.actions[id]; }).filter(function (a) {
                if (a.legacy) { return false; }
                if (target === 'post') {
                    if (a.trigger !== 'publish') { return false; }
                    var keys = Object.keys(a.types || {});
                    return !keys.length || keys.some(function (t) { return scope.post_types.indexOf(t) > -1; });
                }
                return a.trigger === 'upload' && (a.kinds || []).indexOf(kindOf(target)) > -1;
            });
        }

        // ------------------------------------------------------------ the pipeline
        function whenText(rule) {
            var on = rule.on || [];
            if (isFile) { return ''; }
            return on.length > 1 ? 'Published or updated' : (on[0] === 'update' ? 'Updated' : 'Published');
        }

        function summary(rule) {
            var a = actionOf(rule);
            var bits = [];
            var w = whenText(rule);
            if (w) { bits.push(w); }
            if (rule.types && rule.types.length) { bits.push('Only ' + rule.types.map(function (t) { return (a.types && a.types[t]) || t; }).join(', ')); }
            if (rule.min_kb) { bits.push('Files of ' + rule.min_kb + ' KB or more'); }
            if (a.choose_mode) { bits.push(rule.mode === 'copy' ? 'Saves a new copy' : 'Replaces the original'); }
            if (rule.generated) { bits.push('Also files this plugin made'); }
            if (a.cost) { bits.push('Costs ' + Dvx.units(a.cost) + ' for each ' + (rule.target === 'post' ? noun : 'file')); }
            return bits.join(' · ');
        }

        function cards(rules) {
            return rules.map(function (r, n) {
                var a = actionOf(r);
                var first = n === 0, last = n === rules.length - 1;
                return (first ? '' : '<div class="dvx-auto-link" aria-hidden="true"><span>then</span></div>') +
                    '<div class="dvx-auto-card' + (r.enabled ? '' : ' is-off') + '" tabindex="0" role="button" data-id="' + esc(r.id) + '">' +
                    '<span class="dvx-auto-card__n">' + (n + 1) + '</span>' +
                    '<div class="dvx-auto-card__main"><strong>' + esc(a.label) + '</strong>' + (a.description ? '<div class="dvx-muted">' + esc(a.description) + '</div>' : '') + '<div class="dvx-auto-card__meta">' + esc(summary(r)) + '</div></div>' +
                    (r.enabled ? '' : '<span class="dvs-badge dvs-badge--info">Off</span>') +
                    '<span class="dvx-auto-move"><button type="button" class="dvs-icon-btn dvs-icon-btn--ghost" data-move="-1" aria-label="Run earlier" title="Run earlier"' + (first ? ' disabled' : '') + '>&uarr;</button><button type="button" class="dvs-icon-btn dvs-icon-btn--ghost" data-move="1" aria-label="Run later" title="Run later"' + (last ? ' disabled' : '') + '>&darr;</button></span></div>';
            }).join('');
        }

        function draw() {
            var mine = state.rules.filter(inScope);
            if (!mine.length) {
                list.innerHTML = '<div class="dvs-empty-state"><span class="dashicons dashicons-update"></span><p>No rules yet. Press "New rule" to add one.</p></div>';
                return;
            }
            if (isFile) { list.innerHTML = '<div class="dvx-auto-pipe">' + cards(mine) + '</div>'; return; }
            list.innerHTML = TARGETS.map(function (t) {
                var rules = mine.filter(function (r) { return r.target === t[0]; });
                return rules.length ? '<section class="dvx-auto-group"><h3 class="dvx-auto-group__title">' + esc(t[1]) + '</h3><div class="dvx-auto-pipe">' + cards(rules) + '</div></section>' : '';
            }).join('');
        }

        function load() {
            return Dvx.api('auto/rules').then(function (res) {
                state.rules = res.rules || [];
                state.actions = res.actions || {};
                draw();
            }).catch(function (err) { list.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
        }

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

        function showTypes(action, chosen, kind) {
            var types = (action && action.types) || {};
            var keys = Object.keys(types).filter(function (t) { return !kind || KIND_MIME(t) === kind; });
            typesWrap.hidden = !keys.length;
            typesBox.innerHTML = keys.map(function (t) {
                return '<label class="davix-h2i-checkbox-item"><input type="checkbox" value="' + esc(t) + '"' + (chosen && chosen.indexOf(t) > -1 ? ' checked' : '') + ' /> ' + esc(types[t]) + '</label>';
            }).join('');
        }

        function setActions(target, chosen) {
            var ids = actionsFor(target);
            var groups = [];
            ids.forEach(function (a) { if (groups.indexOf(a.group || '') < 0) { groups.push(a.group || ''); } });
            var order = Object.keys(GROUPS);
            groups.sort(function (a, b) { var x = order.indexOf(a), y = order.indexOf(b); return (x < 0 ? 99 : x) - (y < 0 ? 99 : y); });
            var option = function (a) { return '<option value="' + esc(a.id) + '"' + (a.locked ? ' disabled' : '') + '>' + esc(a.label) + (a.locked ? ' (not in your plan)' : '') + '</option>'; };
            actionSel.innerHTML = '<option value="">' + (ids.length ? 'Choose what to do…' : 'Nothing can be done here yet') + '</option>' + (groups.length < 2 ? ids.map(option).join('') : groups.map(function (g) {
                return '<optgroup label="' + esc(GROUPS[g] || g || 'Other') + '">' + ids.filter(function (a) { return (a.group || '') === g; }).map(option).join('') + '</optgroup>';
            }).join(''));
            actionSel.value = chosen || '';
        }

        function loadForm(actionId, rule) {
            formBox.innerHTML = '';
            extraSel = rule && rule.params && rule.params._extra && typeof rule.params._extra === 'object' ? Object.assign({}, rule.params._extra) : {};
            descEl.textContent = '';
            costEl.textContent = '';
            var action = state.actions[actionId];
            var target = targetOf();
            settingsBox.hidden = !action;
            filtersBox.hidden = !action || target === 'post';
            if (!action) { return Promise.resolve(); }
            showTypes(action, rule ? rule.types : [], kindOf(target));
            modeWrap.hidden = !action.choose_mode;
            descEl.textContent = action.description || '';
            costEl.textContent = action.cost ? 'Costs ' + Dvx.units(action.cost) + ' for each ' + (target === 'post' ? noun : 'file') + ' on your plan.' : '';
            formBox.innerHTML = '<div class="dvs-empty-state"><p>Loading…</p></div>';
            return Dvx.api('auto/form', { query: { action: actionId, rule: rule ? rule.id : '' } }).then(function (res) {
                virtual = !!res.virtual;
                formBox.innerHTML = res.html;
                Dvx.qsa('.dvx-hidden', formBox).forEach(function (n) { n.classList.remove('dvx-hidden'); });
                if (window.DvxChips) { Dvx.qsa('[data-chip-row]', formBox).forEach(function (r) { window.DvxChips.sync(r.getAttribute('data-chip-row')); }); }
                if (!virtual) { fillParams(rule ? rule.params : null); }
                Object.keys(extraSel).forEach(function (field) { showExtra(field, extraSel[field]); });
            }).catch(function (err) { formBox.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
        }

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

        function setupWhen(rule) {
            if (isFile) {
                whenSel.innerHTML = '<option value="upload">A new ' + KIND_WORD[scope.kind] + ' is uploaded</option>';
                whenSel.disabled = true;
                targetBox.hidden = true;
                return;
            }
            whenSel.disabled = false;
            whenSel.innerHTML = '<option value="publish">A ' + noun + ' is published</option><option value="update">A ' + noun + ' is updated</option><option value="both">A ' + noun + ' is published or updated</option>';
            var on = rule ? rule.on || [] : ['publish'];
            whenSel.value = on.length > 1 ? 'both' : (on[0] === 'update' ? 'update' : 'publish');
            targetBox.hidden = false;
            targetSel.innerHTML = TARGETS.map(function (t) { return '<option value="' + t[0] + '">' + esc(t[1]) + '</option>'; }).join('');
            targetSel.value = rule ? rule.target : 'post';
            targetSel.disabled = !!rule;
            targetNote.textContent = noteFor(targetSel.value);
        }

        function noteFor(target) {
            if (target === 'post') { return 'What is made from the ' + noun + ' itself, such as a social card or a PDF copy.'; }
            return 'Each ' + (target === 'files:image' ? 'picture' : (target === 'files:pdf' ? 'PDF' : 'other file')) + ' the ' + noun + ' uses goes through these rules, one after the other. Files that were already done are left alone.';
        }

        function edit(rule) {
            current = rule;
            titleEl.textContent = rule ? actionOf(rule).label : 'New rule';
            setupWhen(rule);
            actionSel.disabled = !!rule;
            setActions(targetOf(), rule ? rule.action : '');
            minEl.value = rule && rule.min_kb ? rule.min_kb : '';
            genEl.checked = rule ? !!rule.generated : false;
            modeEl.value = rule ? rule.mode : '';
            delBtn.hidden = !rule;
            loadForm(rule ? rule.action : '', rule);
            open();
        }

        function gather() {
            var target = targetOf();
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
            return {
                id: current ? current.id : '',
                action: actionSel.value,
                enabled: true,
                target: target,
                on: isFile ? ['upload'] : (w === 'both' ? ['publish', 'update'] : [w]),
                kind: kindOf(target),
                post_types: isFile ? [] : scope.post_types,
                types: target === 'post' ? [] : Dvx.qsa('input[type=checkbox]', typesBox).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }),
                min_kb: target === 'post' ? 0 : (Number(minEl.value) || 0),
                generated: target === 'post' ? false : genEl.checked,
                mode: modeWrap.hidden || target === 'post' ? '' : modeEl.value,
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

        actionSel.addEventListener('change', function () { loadForm(actionSel.value, null); });
        targetSel.addEventListener('change', function () {
            targetNote.textContent = noteFor(targetSel.value);
            setActions(targetSel.value, '');
            loadForm('', null);
        });

        saveBtn.addEventListener('click', function () {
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

        // The rules run in the order of the cards. An arrow swaps a rule with the one next to it in the same pipeline.
        Dvx.on(list, 'click', '[data-move]', function (e, btn) {
            e.stopPropagation();
            var id = btn.closest('[data-id]').getAttribute('data-id');
            var step = Number(btn.getAttribute('data-move'));
            var rule = state.rules.filter(function (r) { return r.id === id; })[0];
            var pipe = state.rules.filter(function (r) { return inScope(r) && r.target === rule.target; });
            var at = pipe.indexOf(rule);
            var other = pipe[at + step];
            if (!other) { return; }
            var rules = state.rules.slice();
            var a = rules.indexOf(rule), b = rules.indexOf(other);
            rules[a] = other; rules[b] = rule;
            persist(rules, 'Order saved.');
        });
        Dvx.on(list, 'click', '[data-id]', function (e, card) {
            if (e.target.closest('[data-move]')) { return; }
            var id = card.getAttribute('data-id');
            edit(state.rules.filter(function (r) { return r.id === id; })[0] || null);
        });
        list.addEventListener('keydown', function (e) {
            var card = e.target.closest ? e.target.closest('[data-id]') : null;
            if (card && e.target === card && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); card.click(); }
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
