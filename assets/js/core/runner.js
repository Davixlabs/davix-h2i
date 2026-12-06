/* What the sidebar needs to run an action and to tell the result: the options of a form as the service wants them (Dvx.collectParams), one call to
   the server (Dvx.runOperation) and a line for each result (Dvx.renderResult). */
(function () {
    'use strict';

    var esc = Dvx.esc;

    function typed(el) {
        var type = el.getAttribute('data-ptype');
        var v;
        if (type === 'switch') { v = el.checked; }
        else { v = el.value; }
        if (v === '' || v === null) { return undefined; }
        if (type === 'number') { var n = Number(v); return isNaN(n) ? undefined : n; }
        if (type === 'json') { try { return JSON.parse(v); } catch (e) { throw new Error('"' + el.getAttribute('data-p') + '" is not valid JSON.'); } }
        return v;
    }

    /** An option in "More options" is only sent when the person changed it from the service's default. */
    function isDefault(el, v) {
        var d = el.getAttribute('data-pdefault');
        var type = el.getAttribute('data-ptype');
        if (type === 'switch') { return String(v) === (d === 'true' ? 'true' : 'false'); }
        if (d === null || d === '') { return false; }
        if (type === 'number') { return Number(d) === v; }
        if (type === 'json') { try { return JSON.stringify(JSON.parse(d)) === JSON.stringify(v); } catch (e) { return false; } }
        return String(v) === d;
    }

    function collectParams(form) {
        var params = {};
        Dvx.qsa('[data-p]', form).forEach(function (el) {
            var type = el.getAttribute('data-ptype');
            if (type === 'switch' && el.type === 'hidden') { return; }
            if (el.type === 'hidden') { return; }
            if (el.closest('[data-dep-hidden]')) { return; }   // a field that does not apply right now is not sent
            var v = typed(el);
            if (v === undefined) { return; }
            if (el.hasAttribute('data-pdefault') && isDefault(el, v)) { return; }
            var name = el.getAttribute('data-p');
            var key = el.getAttribute('data-pkey');
            if (key !== null) {
                // A property of a group (the watermark's text, position, opacity ...): put the group back together.
                if (!params[name] || typeof params[name] !== 'object') { params[name] = {}; }
                params[name][key] = v;
            } else {
                params[name] = v;
            }
        });
        // the values of the {{variables}} found in the HTML or CSS (they throw when a required one is empty)
        var vars = window.Dvx && Dvx.library ? Dvx.library.collectVars(form) : null;
        if (vars && Object.keys(vars).length) { params.variables = vars; }
        return params;
    }

    /** Runs one operation on the server and resolves with the outcome. */
    function runOperation(req) {
        return Dvx.api('run', { method: 'POST', body: req });
    }

    /** After a save: each field with what it was, what it is now (read back from the site), and whether it holds. */
    function changesTable(changes) {
        var rows = changes.map(function (c) {
            return '<tr><th>' + esc(String(c.field).replace(/_/g, ' ')) + '</th><td>' + (c.before ? esc(c.before) : '<em>empty</em>') + '</td><td>' + (c.after ? esc(c.after) : '<em>empty</em>') + '</td><td class="' + (c.ok ? 'is-good' : 'is-bad') + '">' + (c.ok ? 'Saved' : 'Not saved') + '</td></tr>';
        }).join('');
        return '<table class="dvx-changes"><thead><tr><th>Field</th><th>Before</th><th>After</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
    }

    function renderResult(box, title, outcome, err) {
        var row = document.createElement('div');
        var failed = err || !outcome || !outcome.ok;
        row.className = 'dvx-result' + (failed ? ' is-error' : '');
        var html = '';
        if (!failed && outcome.outputs && outcome.outputs[0] && outcome.outputs[0].thumb) {
            html += '<img src="' + esc(outcome.outputs[0].thumb) + '" alt="" />';
        }
        html += '<div class="dvx-result__body"><strong>' + esc(title) + '</strong><div>';
        if (failed) {
            var shown = (outcome && outcome.error) || err;
            if (window.DvxErrors && shown && window.DvxErrors.known(shown)) {
                html += window.DvxErrors.html(shown, { plain: true });
            } else {
                html += esc((err && err.message) || (outcome && outcome.message) || Dvx.i18n.failed);
                if (outcome && outcome.error && outcome.error.hint) { html += '<br><span class="dvx-muted">' + esc(outcome.error.hint) + '</span>'; }
            }
        } else if (outcome.queued) {
            html += esc('Queued. It will run in the background.');
        } else {
            html += esc(outcome.message || Dvx.i18n.done);
            if (outcome.status === 'pending_review') { html += ' <span class="dvs-badge dvs-badge--warning">Needs review</span>'; }
            if (outcome.bytes_before && outcome.bytes_after && outcome.bytes_after < outcome.bytes_before) {
                html += ' <span class="dvs-badge dvs-badge--success">-' + Math.round(100 - 100 * outcome.bytes_after / outcome.bytes_before) + '%</span>';
            }
        }
        html += '</div>';
        if (!failed && outcome.text) {
            var lines = [];
            Object.keys(outcome.text).forEach(function (k) {
                var v = outcome.text[k];
                if (v === '' || v === null || (Array.isArray(v) && !v.length)) { return; }
                if (typeof v === 'object' && !Array.isArray(v)) { v = JSON.stringify(v); }
                lines.push(k.replace(/_/g, ' ') + ': ' + (Array.isArray(v) ? v.join(', ') : v));
            });
            if (lines.length) { html += '<div class="dvx-result__text">' + esc(lines.join('\n')) + '</div>'; }
        }
        if (outcome && outcome.changes && outcome.changes.length) { html += changesTable(outcome.changes); }
        if (!failed && outcome.data && Object.keys(outcome.data).length) {
            html += '<details><summary>Details</summary><pre class="dvx-result__text">' + esc(JSON.stringify(outcome.data, null, 2)) + '</pre></details>';
        }
        if (!failed && outcome.outputs && outcome.outputs.length) {
            html += '<div class="dvx-muted">';
            outcome.outputs.forEach(function (o, i) {
                if (o.edit_url) { html += '<a class="dvx-openfile" href="' + esc(o.edit_url) + '" target="_blank" rel="noopener" title="' + esc(o.filename || ('#' + o.attachment_id)) + '"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/></svg><span>' + (outcome.outputs.length > 1 ? 'Open ' + (i + 1) + ' of ' + outcome.outputs.length + ' in the Media Library' : 'Open in the Media Library') + '</span></a>'; }
            });
            html += '</div>';
        }
        html += '</div>';
        row.innerHTML = html;
        box.insertBefore(row, box.firstChild);
    }

    Dvx.runOperation = runOperation;
    Dvx.renderResult = renderResult;
    Dvx.collectParams = collectParams;
})();
