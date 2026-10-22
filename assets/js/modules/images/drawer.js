/* The Image tab of the Media Library drawer.
   Two ways to work: "One action" (one dropdown with every image action of the service and all its settings, presets and templates included) or
   "Several steps" (the chips: a pipeline of steps, or one of your saved pipelines as a preset). Both end in the same result review. */
(function () {
    'use strict';
    if (!window.DvxDrawer) { return; }
    var esc = Dvx.esc;
    var KEY = 'dvx-image-mode';
    var mode = 'pipeline';

    function remembered() { try { return window.localStorage.getItem(KEY) === 'single' ? 'single' : 'pipeline'; } catch (e) { return 'pipeline'; } }
    function remember(m) { try { window.localStorage.setItem(KEY, m); } catch (e) { /* only a convenience */ } }

    function labelOf(chip) { var o = Dvx.qs('[data-chip-select="drawer-image"] option[value="' + chip + '"]'); return o ? o.textContent : chip; }

    /** A saved pipeline becomes chips and settings. */
    function applyPipeline(root, preset) {
        var ops = preset && preset.parameters ? preset.parameters.operations : null;
        if (typeof ops === 'string') { try { ops = JSON.parse(ops); } catch (e) { ops = null; } }
        if (!Array.isArray(ops)) { Dvx.toast('This preset has no steps.', 'error'); return; }
        Dvx.api('images/chips-from-pipeline', { method: 'POST', body: { operations: ops } }).then(function (res) {
            Dvx.qsa('.davix-h2i-chip[data-chip]', Dvx.qs('[data-chip-row="drawer-image"]', root)).forEach(function (c) { c.remove(); });
            (res.chips || []).forEach(function (chip) { window.DvxChips.add('drawer-image', chip, labelOf(chip)); });
            window.DvxChips.sync('drawer-image');
            (res.chips || []).forEach(function (chip) {
                var vals = (res.fields || {})[chip] || {};
                Object.keys(vals).forEach(function (k) {
                    var el = Dvx.qs('[name="drawer[fields][' + chip + '][' + k + ']"]', root);
                    if (!el) { return; }
                    if (el.type === 'checkbox') { el.checked = vals[k] === true || vals[k] === 'true'; } else { el.value = vals[k]; }
                });
            });
            Dvx.toast('Preset "' + preset.name + '" applied.' + ((res.skipped || []).length ? ' Not shown as a chip: ' + res.skipped.join(', ') + '.' : ''), (res.skipped || []).length ? 'info' : 'success');
        }).catch(function (err) { Dvx.toast(err.message, 'error'); });
    }

    function setup(root) {
        if (root.__imgReady) { return; }
        root.__imgReady = true;
        var single = Dvx.qs('[data-img-single]', root);
        var pipeline = Dvx.qs('[data-img-pipeline]', root);
        var help = Dvx.qs('[data-img-help]', root);
        var ops = (root.getAttribute('data-single-ops') || '').split(',').filter(Boolean);
        var mounted = false;

        function show(m) {
            mode = m;
            remember(m);
            Dvx.qsa('[data-img-mode]', root).forEach(function (b) {
                var on = b.getAttribute('data-img-mode') === m;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            single.hidden = m !== 'single';
            pipeline.hidden = m !== 'pipeline';
            help.textContent = m === 'single' ? 'Choose one action. All of its settings are here, and your presets for it.' : 'Add several steps (chips) and they run together in one go, in the order that works best. Or start from a saved pipeline.';
            window.DvxDrawer.clearAction();
            window.DvxDrawer.setRun(m === 'pipeline');
            if (m === 'single') {
                if (!mounted) { mounted = true; window.DvxDrawer.mountOps(single, ops); }
                else { window.DvxDrawer.mountOps(single, ops); }
            }
            window.DvxDrawer.syncCopyName();
        }

        root.addEventListener('click', function (e) {
            var b = e.target.closest('[data-img-mode]');
            if (b) { show(b.getAttribute('data-img-mode')); }
        });

        // saved pipelines of the account
        Dvx.api('library/presets').then(function (res) {
            var list = res && res.ok && res.data ? (res.data.results || []).filter(function (p) { return p.endpoint === 'images.pipeline'; }) : [];
            if (!list.length) { return; }
            var box = Dvx.qs('[data-img-preset]', root);
            var sel = Dvx.qs('[data-img-preset-select]', root);
            list.forEach(function (p) { sel.insertAdjacentHTML('beforeend', '<option value="' + esc(p.id) + '">' + esc(p.name) + '</option>'); });
            box.hidden = false;
            sel.addEventListener('change', function () {
                var p = list.filter(function (x) { return x.id === sel.value; })[0];
                if (p) { applyPipeline(root, p); }
            });
        }).catch(function () { /* no presets: the picker simply is not shown */ });

        show(remembered());
    }

    document.addEventListener('dvx:drawer-tab', function (e) {
        if (!e.detail || e.detail.id !== 'image') { return; }
        var root = Dvx.qs('[data-img-root]', document.getElementById('davix-h2i-modal'));
        if (root) { root.__imgReady = false; setup(root); }
    });

    window.DvxDrawer.registerTab('image', {
        run: function (ctx) {
            if (mode === 'single') {
                if (!ctx.actionOp()) { Dvx.toast('Choose an action first.', 'info'); return Promise.resolve(); }
                return new Promise(function (resolve) { ctx.runAction(resolve); });
            }
            var data = Dvx.formData(ctx.panel).drawer || {};
            var chips = (data.chips || []).filter(Boolean);
            if (!chips.length) { Dvx.toast('Add at least one chip first.', 'info'); return Promise.resolve(); }
            var nameInput = Dvx.qsa('[data-dvx-copyname]:not([hidden]) [data-dvx-copyname-input]', ctx.panel).filter(function (i) { return i.offsetParent !== null; })[0];
            var copyName = data.mode === 'copy' && nameInput ? nameInput.value.trim() : '';
            return Dvx.api('images/run-chips', { method: 'POST', body: { ids: ctx.ids, chips: chips, fields: data.fields || {}, mode: data.mode || '', name: copyName, preview: ctx.ids.length <= 3, fresh: !!ctx.fresh } })
                .then(function (res) {
                    if (res.queued) {
                        Dvx.renderResult(ctx.box, res.queued + ' files', { ok: true, queued: true }, null);
                        if (window.DvxJobs) { window.DvxJobs.watch(ctx.box, res.batch_id, res.queued); }
                        return;
                    }
                    var items = (res.results || []).map(function (o) {
                        return { title: o.title || ('#' + o.object_id), op: res.operation, objectId: o.object_id, mode: data.mode || '', name: copyName, outcome: o };
                    });
                    if (items.some(function (i) { return i.outcome && i.outcome.ok && i.outcome.preview; })) { ctx.review(items); return; }
                    items.forEach(function (i) { Dvx.renderResult(ctx.box, i.title, i.outcome, null); });
                })
                .catch(function (err) { Dvx.renderResult(ctx.box, 'Error', err.data && err.data.ok === false ? err.data : null, err); });
        }
    });
})();
