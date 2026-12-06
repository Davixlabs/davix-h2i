/* "Test your rules" on the Automatic screen: choose a file and a place, and see which rules would run for it, in order, and why the others would not.
   Nothing is queued and nothing is sent: the answer comes from the same code that decides on a real upload. */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var CONTENT = ['editor', 'product', 'elementor', 'bricks', 'builder'];

    Dvx.ready(function () {
        var box = Dvx.qs('[data-auto-test]');
        if (!box) { return; }
        var fileSel = Dvx.qs('[data-test-file]', box);
        var search = Dvx.qs('[data-test-search]', box);
        var placeSel = Dvx.qs('[data-test-place]', box);
        var typeSel = Dvx.qs('[data-test-type]', box);
        var typeBox = Dvx.qs('[data-test-typebox]', box);
        var roleSel = Dvx.qs('[data-test-role]', box);
        var runBtn = Dvx.qs('[data-test-run]', box);
        var out = Dvx.qs('[data-test-out]', box);
        var ready = false;
        var timer = null;

        function options(map, first) {
            return '<option value="">' + esc(first) + '</option>' + Object.keys(map || {}).map(function (k) { return '<option value="' + esc(k) + '">' + esc(map[k]) + '</option>'; }).join('');
        }

        function loadFiles(q) {
            return Dvx.api('auto/files', { query: { s: q || '', kind: box.getAttribute('data-kind') || '' } }).then(function (res) {
                var files = res.files || [];
                fileSel.innerHTML = files.length ? files.map(function (f) {
                    return '<option value="' + f.id + '">' + esc((f.title || 'File #' + f.id) + ' (' + f.mime + ')') + '</option>';
                }).join('') : '<option value="">No file found</option>';
            }).catch(function (err) { fileSel.innerHTML = '<option value="">' + esc(err.message) + '</option>'; });
        }

        function prepare() {
            if (ready) { return; }
            ready = true;
            Dvx.api('auto/rules').then(function (res) {
                var c = res.choices || {};
                placeSel.innerHTML = '<option value="real">The place it really came from</option>' + Object.keys(c.sources || {}).map(function (k) { return '<option value="' + esc(k) + '">' + esc(c.sources[k]) + '</option>'; }).join('');
                typeSel.innerHTML = options(c.post_types, 'Any content');
                roleSel.innerHTML = options(c.roles, 'No role (not signed in)');
                roleSel.value = '';
            });
            loadFiles('');
        }
        box.addEventListener('toggle', function () { if (box.open) { prepare(); } });

        search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { loadFiles(search.value); }, 250); });
        placeSel.addEventListener('change', function () { typeBox.hidden = CONTENT.indexOf(placeSel.value) < 0; });

        function badge(status) {
            if (status === 'runs') { return '<span class="dvs-badge dvs-badge--success">Runs</span>'; }
            if (status === 'not_reached') { return '<span class="dvs-badge dvs-badge--info">Not reached</span>'; }
            return '<span class="dvs-badge dvs-badge--warning">Skipped</span>';
        }

        function draw(res) {
            var f = res.file || {}, o = res.origin || {};
            var src = (placeSel.querySelector('option[value="' + o.source + '"]') || {}).textContent || o.source;
            var rows = res.rules || [];
            var head = '<p class="dvx-auto-test__file"><strong>' + esc(f.title || 'File #' + f.id) + '</strong> · ' + esc(f.mime) + (f.width ? ' · ' + f.width + '×' + f.height + ' px' : '') + (f.kb ? ' · ' + f.kb + ' KB' : '') + '<br>Treated as coming from: ' + esc(src) + (o.post_type ? ' (' + esc(o.post_type) + ')' : '') + (o.role ? ' · uploaded by ' + esc(o.role) : '') + '</p>';
            if (!rows.length) { out.innerHTML = head + '<p class="dvx-muted">There are no rules that start from an upload yet.</p>'; return; }
            var runs = rows.filter(function (r) { return r.status === 'runs'; }).length;
            out.innerHTML = head +
                '<p class="dvx-auto-test__sum">' + (runs ? runs + (runs === 1 ? ' rule' : ' rules') + ' would run, one after the other.' : 'No rule would run for this file.') + '</p>' +
                '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>#</th><th>Rule</th><th>Result</th><th>Why</th></tr></thead><tbody>' +
                rows.map(function (r) {
                    return '<tr><td>' + r.position + '</td><td><strong>' + esc(r.label) + '</strong>' + (r.from ? '<div class="dvx-muted">' + esc(r.from) + '</div>' : '') + '</td><td>' + badge(r.status) + '</td><td class="dvx-muted">' + esc(r.reason || (r.stop ? 'It runs, and it stops the rules after it.' : 'It would run.')) + '</td></tr>';
                }).join('') + '</tbody></table></div>';
        }

        runBtn.addEventListener('click', function () {
            if (!fileSel.value) { Dvx.toast('Choose a file first.', 'error'); return; }
            runBtn.disabled = true;
            out.innerHTML = '<p class="dvx-muted">Testing…</p>';
            Dvx.api('auto/test', { method: 'POST', body: { attachment_id: Number(fileSel.value), source: placeSel.value, post_type: typeSel.value, role: roleSel.value } })
                .then(draw)
                .catch(function (err) { out.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; })
                .then(function () { runBtn.disabled = false; });
        });
    });
})();
