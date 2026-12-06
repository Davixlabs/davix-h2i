/* Recipes: the list in Library > Recipes (rename, delete, run on files you choose) and the Recipes tab of the Media Library sidebar (run on the files picked). */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var KINDS = { image: 'Pictures', pdf: 'PDFs', other: 'Other files' };
    var actionLabels = null;

    function labels() {
        if (actionLabels) { return Promise.resolve(actionLabels); }
        return Dvx.api('auto/rules').then(function (res) {
            actionLabels = {};
            Object.keys(res.actions || {}).forEach(function (k) { actionLabels[k] = res.actions[k].label; });
            return actionLabels;
        }).catch(function () { actionLabels = {}; return actionLabels; });
    }
    function recipes() { return Dvx.api('recipes').then(function (r) { return r.recipes || []; }); }
    function queued(n) { Dvx.toast(n ? (n + (n === 1 ? ' file is' : ' files are') + ' queued. Follow it in Activity.') : 'Nothing was queued: the files do not fit.', n ? 'success' : 'error'); }

    // ---------------------------------------------------------------- Library > Recipes
    function page(root) {
        function draw() {
            Promise.all([recipes(), labels()]).then(function (all) {
                var list = all[0], names = all[1];
                if (!list.length) {
                    root.innerHTML = '<div class="dvs-empty-state"><span class="dashicons dashicons-portfolio"></span><p>No recipes yet. Make one in Automatic: set the work in a new rule and choose "Save these settings as a recipe".</p></div>';
                    return;
                }
                root.innerHTML = '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>Name</th><th>For</th><th>What it does</th><th>Result</th><th></th></tr></thead><tbody>' +
                    list.map(function (r) {
                        return '<tr data-id="' + esc(r.id) + '"><td><strong>' + esc(r.name) + '</strong></td><td>' + esc(KINDS[r.kind] || r.kind) + '</td><td>' + esc(names[r.action] || r.action) + '</td><td>' + (r.mode === 'copy' ? 'New copy' : (r.mode === 'replace' ? 'Replaces the original' : 'As the action says')) + '</td>' +
                            '<td class="dvx-recipes-actions"><button type="button" class="dvs-btn" data-run>Run on files</button> <button type="button" class="dvs-btn" data-rename>Rename</button> <button type="button" class="dvs-btn dvs-btn--danger" data-delete>Delete</button></td></tr>';
                    }).join('') + '</tbody></table></div>';
            });
        }
        root.addEventListener('click', function (e) {
            var row = e.target.closest('tr[data-id]');
            if (!row) { return; }
            var id = row.getAttribute('data-id');
            if (e.target.closest('[data-delete]')) {
                if (!window.confirm('Delete this recipe? Rules that use it keep working with what it said last.')) { return; }
                Dvx.api('recipes/' + id, { method: 'DELETE' }).then(function () { Dvx.toast('Deleted.', 'success'); draw(); }).catch(function (err) { Dvx.toast(err.message, 'error'); });
            } else if (e.target.closest('[data-rename]')) {
                recipes().then(function (list) {
                    var r = list.filter(function (x) { return x.id === id; })[0];
                    var name = r && window.prompt('New name:', r.name);
                    if (!name || !name.trim()) { return; }
                    r.name = name.trim();
                    return Dvx.api('recipes', { method: 'POST', body: r }).then(function () { Dvx.toast('Saved.', 'success'); draw(); });
                }).catch(function (err) { Dvx.toast(err.message, 'error'); });
            } else if (e.target.closest('[data-run]')) {
                if (!window.wp || !wp.media) { Dvx.toast('The Media Library is not available here.', 'error'); return; }
                var frame = Dvx.frontFrame(wp.media({ title: 'Choose the files to run it on', multiple: true, library: {} }));
                frame.on('select', function () {
                    var ids = frame.state().get('selection').map(function (m) { return m.id; });
                    Dvx.api('recipes/run', { method: 'POST', body: { recipes: [id], ids: ids } }).then(function (res) { queued(res.queued); }).catch(function (err) { Dvx.toast(err.message, 'error'); });
                });
                frame.open();
            }
        });
        draw();
    }

    // ---------------------------------------------------------------- the sidebar
    function drawer(root, ids) {
        var list = Dvx.qs('[data-dvx-recipes-list]', root);
        var run = Dvx.qs('[data-dvx-recipes-run]', root);
        Promise.all([recipes(), labels()]).then(function (all) {
            var items = all[0], names = all[1];
            if (!items.length) { list.innerHTML = '<p class="dvx-muted">No recipes yet. Make one in Automatic ("Save these settings as a recipe").</p>'; return; }
            list.innerHTML = items.map(function (r) {
                return '<label class="davix-h2i-checkbox-item dvx-recipes-item"><input type="checkbox" value="' + esc(r.id) + '" /> <span><strong>' + esc(r.name) + '</strong><small>' + esc(KINDS[r.kind] || r.kind) + ' · ' + esc(names[r.action] || r.action) + '</small></span></label>';
            }).join('');
            run.hidden = false;
        });
        run.onclick = function () {
            var chosen = Dvx.qsa('input[type=checkbox]', list).filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
            if (!chosen.length) { Dvx.toast('Tick a recipe first.', 'error'); return; }
            run.disabled = true;
            Dvx.api('recipes/run', { method: 'POST', body: { recipes: chosen, ids: ids } }).then(function (res) { queued(res.queued); }).catch(function (err) { Dvx.toast(err.message, 'error'); }).then(function () { run.disabled = false; });
        };
    }

    Dvx.ready(function () {
        var root = Dvx.qs('[data-dvx-recipes-page]');
        if (root) { page(root); }
    });
    document.addEventListener('dvx:drawer-tab', function (e) {
        if (!e.detail || e.detail.id !== 'recipes') { return; }
        var root = Dvx.qs('[data-dvx-recipes-drawer]');
        if (root) { drawer(root, e.detail.ids || []); }
    });
})();
