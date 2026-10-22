/* The Image tab of the Media Library drawer: runs the chosen chips on the chosen images. */
(function () {
    'use strict';
    if (!window.DvxDrawer) { return; }

    window.DvxDrawer.registerTab('image', {
        run: function (ctx) {
            var data = Dvx.formData(ctx.panel).drawer || {};
            var chips = (data.chips || []).filter(Boolean);
            if (!chips.length) { Dvx.toast('Add at least one chip first.', 'info'); return Promise.resolve(); }
            var nameInput = Dvx.qs('[data-dvx-copyname]:not([hidden]) [data-dvx-copyname-input]', ctx.panel);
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
