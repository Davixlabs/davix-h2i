/* Bulk tab: pick an action and scope, see the count and cost, start a run, and watch runs. Runs are kept moving by the server; this page only shows them
   (and nudges them forward while it is open). */
(function () {
    'use strict';
    var esc = Dvx.esc;

    Dvx.ready(function () {
        var root = Dvx.qs('[data-bk-root]');
        if (!root) { return; }
        var actions = {};
        try { actions = JSON.parse(root.getAttribute('data-actions') || '{}'); } catch (e) { actions = {}; }
        var elAction = Dvx.qs('[data-bk-action]', root);
        var elScope = Dvx.qs('[data-bk-scope]', root);
        var elResult = Dvx.qs('[data-bk-result]', root);
        var elPolicy = Dvx.qs('[data-bk-policy]', root);
        var elDesc = Dvx.qs('[data-bk-desc]', root);
        var elEst = Dvx.qs('[data-bk-estimate]', root);
        var elStart = Dvx.qs('[data-bk-start]', root);
        var elRuns = Dvx.qs('[data-bk-runs]', root);
        var previewTimer = 0;
        var pollTimer = 0;
        var myGen = Dvx.gen();
        var fits = false;
        var count = 0;

        function current() { return actions[elAction.value] || null; }

        function fillAction() {
            var a = current();
            if (!a) { return; }
            elDesc.textContent = a.description;
            elScope.innerHTML = Object.keys(a.scopes).map(function (k) { return '<option value="' + esc(k) + '">' + esc(a.scopes[k]) + '</option>'; }).join('');
            Dvx.qs('[data-bk-resultbox]', root).classList.toggle('dvx-hidden', !a.result);
            Dvx.qs('[data-bk-policybox]', root).classList.toggle('dvx-hidden', !a.policy);
            preview();
        }

        function preview() {
            clearTimeout(previewTimer);
            elStart.disabled = true;
            elEst.className = 'dvx-callout';
            elEst.innerHTML = '<p>Counting…</p>';
            previewTimer = setTimeout(function () {
                Dvx.api('bulk-plans/preview', { method: 'POST', body: { action: elAction.value, scope: elScope.value } }).then(function (r) {
                    count = r.count; fits = !!r.fits;
                    if (!r.count) {
                        elEst.innerHTML = '<p>Nothing to do: no file matches.</p>';
                        return;
                    }
                    var text = '<strong>' + Number(r.count).toLocaleString() + '</strong> files. About <strong>' + Number(r.units).toLocaleString() + '</strong> units of your plan' +
                        (r.left !== null ? ' (you have ' + Number(r.left).toLocaleString() + ' left this period).' : '.');
                    if (!r.fits) {
                        elEst.className = 'dvx-callout is-warning';
                        elEst.innerHTML = '<p>' + text + ' That is more than you have left. Pick fewer files, or upgrade your plan.</p>';
                    } else {
                        elEst.innerHTML = '<p>' + text + '</p>';
                    }
                    elStart.disabled = !r.fits;
                }).catch(function (err) { elEst.className = 'dvx-callout is-danger'; elEst.innerHTML = '<p>' + esc(err.message) + '</p>'; });
            }, 250);
        }

        function badge(plan) {
            var map = { running: ['Running', 'info'], queued_all: ['Running', 'info'], done: ['Done', 'success'], cancelled: ['Cancelled', 'warning'] };
            var m = map[plan.status] || [plan.status, 'info'];
            return '<span class="dvs-badge dvs-badge--' + m[1] + '">' + m[0] + '</span>';
        }

        function active(plans) { return plans.filter(function (p) { return p.status === 'running' || p.status === 'queued_all'; }); }

        function render(data) {
            var plans = data.plans || [];
            var html = '';
            if (data.paused) {
                var why = data.paused === 'quota' ? 'Paused: your plan\'s allowance is used up.' : (data.paused === 'manual' ? 'Paused by you.' : 'Paused: please check your API key.');
                html += '<div class="dvx-callout is-warning"><p>' + why + '</p><div class="dvx-callout__actions"><button type="button" class="dvs-btn" data-bk-resume>Resume</button></div></div>';
            } else if (active(plans).length) {
                html += '<div class="dvx-toolbar"><button type="button" class="dvs-btn" data-bk-pause>Pause everything</button></div>';
            }
            if (!plans.length) {
                html += '<p class="dvx-muted">No runs yet.</p>';
            }
            html += plans.map(function (p) {
                var c = p.counts || {};
                var line = Number(c.done || 0).toLocaleString() + ' of ' + Number(p.total).toLocaleString() + ' done' +
                    (c.failed ? ' · ' + c.failed + ' failed' : '') + (p.left ? ' · ' + Number(p.left).toLocaleString() + ' waiting' : '');
                var buttons = '';
                if (p.status === 'running' || p.status === 'queued_all') { buttons += '<button type="button" class="dvs-btn" data-bk-cancel="' + esc(p.id) + '">Cancel</button>'; }
                if (c.failed) { buttons += '<button type="button" class="dvs-btn" data-bk-retry="' + esc(p.id) + '">Retry failed</button>'; }
                return '<div class="dvx-bk-run"><div class="dvx-bk-run__head"><strong>' + esc(p.label) + '</strong> ' + badge(p) + '</div>' +
                    '<div class="dvx-bar" role="progressbar" aria-valuenow="' + p.percent + '" aria-valuemin="0" aria-valuemax="100"><span style="width:' + p.percent + '%"></span></div>' +
                    '<div class="dvx-muted">' + esc(line) + '</div>' + (buttons ? '<div class="dvx-toolbar">' + buttons + '</div>' : '') + '</div>';
            }).join('');
            elRuns.innerHTML = html;
        }

        function load() {
            return Dvx.api('bulk-plans').then(function (data) {
                render(data);
                schedule(data);
                return data;
            }).catch(function (err) { elRuns.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
        }

        // While something runs, nudge each active run forward and look again in a few seconds.
        function schedule(data) {
            clearTimeout(pollTimer);
            var list = active(data.plans || []);
            if (!list.length || myGen !== Dvx.gen()) { return; }
            pollTimer = setTimeout(function () {
                Promise.all(list.map(function (p) { return Dvx.api('bulk-plans/' + p.id + '/advance', { method: 'POST' }).catch(function () {}); })).then(load);
            }, 3000);
        }

        elAction.addEventListener('change', fillAction);
        elScope.addEventListener('change', preview);
        elStart.addEventListener('click', function () {
            var a = current();
            elStart.disabled = true;
            Dvx.api('bulk-plans', { method: 'POST', body: { action: elAction.value, scope: elScope.value, mode: a && a.result ? elResult.value : '', policy: a && a.policy ? elPolicy.value : '' } })
                .then(function () { Dvx.toast('Started. It runs in the background.', 'success'); return load(); })
                .catch(function (err) { Dvx.toast(err.message, 'error'); })
                .then(function () { elStart.disabled = !fits || !count; preview(); });
        });
        Dvx.on(elRuns, 'click', '[data-bk-cancel]', function (e, b) {
            Dvx.api('bulk-plans/' + b.getAttribute('data-bk-cancel') + '/cancel', { method: 'POST' }).then(function () { Dvx.toast('Cancelled. Files already done stay done.', 'success'); load(); });
        });
        Dvx.on(elRuns, 'click', '[data-bk-retry]', function (e, b) {
            Dvx.api('jobs/retry', { method: 'POST', body: { batch_id: b.getAttribute('data-bk-retry') } }).then(function (r) { Dvx.toast(r.retried + ' queued again.', 'success'); load(); });
        });
        Dvx.on(elRuns, 'click', '[data-bk-pause]', function () { Dvx.api('bulk-plans/pause', { method: 'POST' }).then(load); });
        Dvx.on(elRuns, 'click', '[data-bk-resume]', function () { Dvx.api('jobs/resume', { method: 'POST' }).then(load); });

        fillAction();
        load();
    });
})();
