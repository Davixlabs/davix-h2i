/* Ported from Davix H2I Studio (apps/studio/web/js/fields.js): the same beginner forms for the parameters that are JSON in the API, in the same words and
 * the same look. The plugin's changes: toasts go through Dvx.toast, a spreadsheet file is not converted here (CSV / TSV only) and the colour swatch opens the
 * browser's own colour picker.
 *
 * StudioFields -- draws the beginner-friendly forms for parameters that are JSON in the API (headers, labels, rows of options, filters ...).
 * The data side is field-specs.js. A form is mounted into a placeholder, edits its own state, and reports the value the API takes:
 *
 *   StudioFields.mount(el, spec, storedValue, { readOnly, label, onChange(value|undefined), onInvalid(bool), codeOpen, onCodeToggle(open) })
 *
 * Every form has a switch to edit the same value as code. A saved value that uses something the form cannot show (an extra option nobody listed)
 * opens as code, so nothing is ever dropped silently. Optional lists start empty with a "+ Add" button; a required list always shows one row.
 */
(function (global) {
  'use strict';

  const S = global.StudioSpecs;
  const esc = s => String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const I = {
    x: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    plus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
    up: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 15l6-6 6 6"/></svg>',
    down: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>',
    code: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 9l-3 3 3 3M16 9l3 3-3 3"/></svg>',
  };

  const getAt = (state, path) => path.reduce((o, k) => (o === undefined || o === null ? undefined : o[k]), state);
  function setAt(box, path, value) { const parent = getAt(box, path.slice(0, -1)); parent[path[path.length - 1]] = value; }
  const P = path => path.join('.');
  const parsePath = str => (str === '' ? [] : str.split('.').map(k => (/^\d+$/.test(k) ? Number(k) : k)));

  function mount(root, spec, stored, opts = {}) {
    const readOnly = Boolean(opts.readOnly);
    let parsed = S.parse(spec, stored);
    const box = { s: parsed.state };                // the state lives under `s` so even a single box has a path ([ 's' ])
    let code = Boolean(opts.codeOpen) || !parsed.ok;
    const forced = !parsed.ok;                 // opened as code only because the form cannot show the value
    let notice = forced ? 'This value uses options the form does not list, so it is open as code and nothing is lost.' : '';
    let codeText = null; let bad = false;
    let current = stored;                      // the last value this form reported (or was given)
    const specAt = new Map();

    // ------------------------------------------------------------------------------------------------ small pieces
    const dis = readOnly ? ' disabled' : '';
    const QMARK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg>';
    const label = (text, hint) => '<label class="pfw-l">' + esc(text) + (hint ? ' <button type="button" class="hint-btn davix-hint" aria-haspopup="dialog" aria-label="Help: ' + esc(text) + '" data-hint-body="' + esc(hint) + '">' + QMARK + '</button>' : '') + '</label>';
    const btn = (act, path, text, extra = '') => readOnly ? '' : '<button type="button" class="pfw-b ' + extra + '" data-act="' + act + '" data-p="' + esc(P(path)) + '">' + text + '</button>';
    const xBtn = (act, path, title) => readOnly ? '' : '<button type="button" class="pfw-x" data-act="' + act + '" data-p="' + esc(P(path)) + '" title="' + esc(title || 'Remove') + '" aria-label="' + esc(title || 'Remove') + '">' + I.x + '</button>';
    const addBtn = (act, path, text) => readOnly ? '' : '<button type="button" class="pfw-add" data-act="' + act + '" data-p="' + esc(P(path)) + '">' + I.plus + '<span>' + esc(text) + '</span></button>';

    function leaf(sp, val, path) {
      const p = esc(P(path));
      switch (sp.type) {
        case 'textarea': return '<textarea rows="2" data-p="' + p + '"' + dis + '>' + esc(val) + '</textarea>';
        case 'number': case 'integer': return '<input type="number" data-p="' + p + '" value="' + esc(val) + '"' + (sp.min !== undefined ? ' min="' + sp.min + '"' : '') + (sp.max !== undefined ? ' max="' + sp.max + '"' : '') + ' step="' + (sp.type === 'integer' ? 1 : 'any') + '"' + dis + '>';
        case 'select': return '<select data-p="' + p + '" data-sel="1"' + dis + '><option value="">Not set</option>' + sp.enum.map(o => '<option value="' + esc(o) + '"' + (String(val) === o ? ' selected' : '') + '>' + esc(o) + '</option>').join('') + '</select>';
        case 'bool': return '<select data-p="' + p + '" data-sel="1"' + dis + '><option value="">Default</option><option value="true"' + (val === 'true' ? ' selected' : '') + '>Yes</option><option value="false"' + (val === 'false' ? ' selected' : '') + '>No</option></select>';
        case 'color': return '<span class="pfw-color"><button type="button" class="pfw-sw" data-act="color" data-p="' + p + '" style="--sw:' + esc(val || 'transparent') + '" aria-label="Pick a colour"' + dis + '></button><input type="text" data-p="' + p + '" value="' + esc(val) + '" placeholder="#rrggbb"' + dis + '></span>';
        case 'choice': {
          const inList = sp.enum.includes(String(val));
          return '<span class="pfw-choice"><select data-p="' + p + '" data-choice="1"' + dis + '><option value="">Not set</option>' + sp.enum.map(o => '<option value="' + esc(o) + '"' + (String(val) === o ? ' selected' : '') + '>' + esc(o) + '</option>').join('') + '<option value="__other"' + (val && !inList ? ' selected' : '') + '>Other…</option></select>' +
            (val && !inList ? '<input type="text" data-p="' + p + '" value="' + esc(val) + '"' + dis + '>' : '') + '</span>';
        }
        case 'auto': return '<input type="text" data-p="' + p + '" value="' + esc(val) + '" spellcheck="false"' + dis + '>';
        default: return '<input type="text" data-p="' + p + '" value="' + esc(val) + '"' + dis + '>';
      }
    }

    function field(prop, val, path, wide) {
      const sp = prop; const composite = !S.LEAF.has(sp.type);
      return '<div class="pfw-f' + (composite || sp.type === 'textarea' || wide ? ' wide' : '') + '">' + label(prop.label || S.humanize(prop.name), prop.hint || prop.description || ('Fill in ' + String(prop.label || S.humanize(prop.name)).toLowerCase() + '. Leave it empty to keep the default.')) + node(sp, val, path) + '</div>';
    }

    // ------------------------------------------------------------------------------------------------ nodes
    function node(sp, val, path) {
      specAt.set(P(path), sp);
      if (S.LEAF.has(sp.type)) return leaf(sp, val, path);
      switch (sp.type) {
        case 'group': return '<div class="pfw-grid">' + sp.props.map(p => field(p, val[p.name], path.concat(p.name))).join('') + '</div>';
        case 'rows': return rowsNode(sp, val, path);
        case 'strings': return stringsNode(sp, val, path);
        case 'multi': return '<div class="pfw-chips">' + sp.options.map(o => '<button type="button" class="pfw-chip' + (val.includes(o) ? ' on' : '') + '" aria-pressed="' + val.includes(o) + '" data-act="toggle" data-p="' + esc(P(path)) + '" data-v="' + esc(o) + '"' + dis + '>' + esc(o) + '</button>').join('') + '</div>';
        case 'pairs': return pairsNode(sp, val, path);
        case 'table': return tableNode(sp, val, path);
        case 'ops': return opsNode(sp, val, path);
        case 'filter': return filterNode(sp, val, path);
        case 'size': return sizeNode(sp, val, path);
        case 'curves': return curvesNode(sp, val, path);
        case 'schema': return schemaNode(sp, val, path);
        default: return '';
      }
    }

    function rowsNode(sp, arr, path) {
      const required = sp.required; const name = sp.itemLabel || 'item';
      const cards = arr.map((row, i) => {
        const rp = path.concat(i);
        const extras = sp.extras ? '<div class="pfw-extras"><div class="pfw-sub">Other settings</div>' + (row.x || []).map((x, j) => kvLine(rp.concat('x', j), x, 'Name', 'Value', 'Remove this setting')).join('') + addBtn('addx', rp.concat('x'), 'Add a setting') + '</div>' : '';
        return '<div class="pfw-card"><div class="pfw-card-h"><span class="pfw-n">' + esc(S.humanize(name)) + ' ' + (i + 1) + '</span>' + (sp.ordered ? btn('up', rp, I.up, 'ico') + btn('down', rp, I.down, 'ico') : '') + (required && arr.length <= 1 ? '' : xBtn('rm', rp, 'Remove this ' + name)) + '</div>' + node(sp.item, row.v, rp.concat('v')) + extras + '</div>';
      }).join('');
      return '<div class="pfw-list">' + cards + (sp.maxItems && arr.length >= sp.maxItems ? '' : addBtn('add', path, 'Add ' + (arr.length ? 'another ' : 'a ') + name.toLowerCase())) + '</div>';
    }
    function stringsNode(sp, arr, path) {
      const lines = arr.map((v, i) => '<div class="pfw-line">' + leaf(sp.item, v, path.concat(i)) + (sp.required && arr.length <= 1 ? '' : xBtn('rm', path.concat(i), 'Remove')) + '</div>').join('');
      return '<div class="pfw-list">' + lines + (sp.maxItems && arr.length >= sp.maxItems ? '' : addBtn('add', path, 'Add ' + (arr.length ? 'another ' : 'a ') + (sp.itemLabel || 'value').toLowerCase())) + '</div>';
    }
    function kvLine(path, row, kl, vl, rmTitle, keySpec, valSpec) {
      const kp = path.concat('k'), vp = path.concat('v');
      return '<div class="pfw-line pfw-kv"><div class="pfw-cell">' + (keySpec ? leaf(keySpec, row.k, kp) : '<input type="text" data-p="' + esc(P(kp)) + '" value="' + esc(row.k) + '" placeholder="' + esc(kl) + '"' + dis + '>') + '</div><div class="pfw-cell">' + (valSpec ? leaf(valSpec, row.v, vp) : '<input type="text" data-p="' + esc(P(vp)) + '" value="' + esc(row.v) + '" placeholder="' + esc(vl) + '"' + dis + ' spellcheck="false">') + '</div>' + xBtn('rm', path, rmTitle || 'Remove') + '</div>';
    }
    function pairsNode(sp, arr, path) {
      const kl = sp.keyLabel || 'Name', vl = sp.valueLabel || 'Value';
      if (sp.grouped) {
        const groups = arr.map((g, i) => {
          const gp = path.concat(i);
          return '<div class="pfw-card"><div class="pfw-card-h"><span class="pfw-n">' + esc(kl) + '</span>' + xBtn('rm', gp, 'Remove this ' + kl.toLowerCase()) + '</div>' +
            '<input type="text" data-p="' + esc(P(gp.concat('k'))) + '" value="' + esc(g.k) + '" placeholder="e.g. example.com"' + dis + '>' +
            '<div class="pfw-sub">Headers sent to it</div>' + g.v.map((h, j) => kvLine(gp.concat('v', j), h, 'Header name', 'Header value', 'Remove this header')).join('') + addBtn('addi', gp.concat('v'), 'Add a header') + '</div>';
        }).join('');
        return '<div class="pfw-list">' + groups + addBtn('add', path, sp.addLabel || 'Add') + '</div>';
      }
      const lines = arr.map((row, i) => kvLine(path.concat(i), row, kl, vl, 'Remove', sp.key && sp.key.type === 'select' ? sp.key : null, null)).join('');
      return '<div class="pfw-list">' + (arr.length ? '<div class="pfw-heads"><span>' + esc(kl) + '</span><span>' + esc(vl) + '</span></div>' : '') + lines + addBtn('add', path, sp.addLabel || 'Add') + '</div>';
    }
    function tableNode(sp, st, path) {
      const cols = st.cols;
      const head = cols.length ? '<tr>' + cols.map((c, i) => '<th><span class="pfw-colh"><input type="text" data-p="' + esc(P(path.concat('cols', i))) + '" value="' + esc(c) + '" placeholder="Column name"' + dis + '>' + xBtn('rmcol', path.concat('cols', i), 'Remove this column') + '</span></th>').join('') + '<th class="pfw-x-c"></th></tr>' : '';
      const body = st.rows.map((r, ri) => '<tr>' + cols.map((c, ci) => '<td><input type="text" data-p="' + esc(P(path.concat('rows', ri, ci))) + '" value="' + esc(r[ci]) + '" spellcheck="false"' + dis + '></td>').join('') + '<td class="pfw-x-c">' + xBtn('rmrow', path.concat('rows', ri), 'Remove this ' + (sp.rowLabel || 'row')) + '</td></tr>').join('');
      const paste = readOnly || sp.fileImport ? '' : '<div class="pfw-paste" data-paste-for="' + esc(P(path)) + '" hidden><textarea rows="4" placeholder="Paste rows from a spreadsheet or a CSV. The first line is the column names."></textarea><button type="button" class="pfw-b" data-act="import" data-p="' + esc(P(path)) + '">Use these rows</button></div>';
      return '<div class="pfw-list">' + (cols.length ? '<div class="pfw-tw"><table class="pfw-table" style="--cols:' + cols.length + '">' + head + body + '</table></div>' : '<div class="pfw-hint">Add a column, then fill in the ' + esc(sp.rowLabel || 'row') + 's.</div>') +
        '<div class="pfw-row-actions">' + addBtn('addcol', path, 'Add a column') + (cols.length ? addBtn('addrow', path, sp.addLabel || 'Add a row') : '') + (readOnly ? '' : (sp.fileImport ? '' : '<button type="button" class="pfw-b" data-act="pastebox" data-p="' + esc(P(path)) + '">Paste from a spreadsheet</button>') + (sp.fileImport ? '<button type="button" class="pfw-b" data-act="importfile" data-p="' + esc(P(path)) + '">Import a file</button><input type="file" class="pfw-file" hidden data-file-for="' + esc(P(path)) + '" accept=".csv,.tsv,.txt,.json">' : '')) + '</div>' + paste + '</div>';
    }
    function opsNode(sp, arr, path) {
      const names = Object.keys(sp.catalog);
      const cards = arr.map((s, i) => {
        const ip = path.concat(i); const props = sp.catalog[s.op];
        const fields = props ? '<div class="pfw-grid">' + props.map(p => field(p, s.f[p.name], ip.concat('f', p.name))).join('') + '</div>' : (s.op ? '<div class="pfw-hint">This step is not in the list; its settings are under “Other settings”.</div>' : '');
        const extras = s.op ? '<div class="pfw-extras"><div class="pfw-sub">Other settings</div>' + (s.x || []).map((x, j) => kvLine(ip.concat('x', j), x, 'Name', 'Value', 'Remove this setting')).join('') + addBtn('addx', ip.concat('x'), 'Add a setting') + '</div>' : '';
        return '<div class="pfw-card"><div class="pfw-card-h"><span class="pfw-n">Step ' + (i + 1) + '</span><select class="pfw-op" data-p="' + esc(P(ip.concat('op'))) + '" data-opsel="1"' + dis + '><option value="">Choose a step…</option>' + names.concat(s.op && !names.includes(s.op) ? [s.op] : []).map(n => '<option value="' + esc(n) + '"' + (s.op === n ? ' selected' : '') + '>' + esc(S.humanize(n)) + '</option>').join('') + '</select>' +
          btn('up', ip, I.up, 'ico') + btn('down', ip, I.down, 'ico') + (sp.required && arr.length <= 1 ? '' : xBtn('rm', ip, 'Remove this step')) + '</div>' + fields + extras + '</div>';
      }).join('');
      return '<div class="pfw-list">' + cards + (sp.maxItems && arr.length >= sp.maxItems ? '' : addBtn('add', path, arr.length ? 'Add another step' : 'Add a step')) + '</div>';
    }
    function filterNode(sp, st, path) {
      const opts = S.FILTER_OPS.map(o => [o, S.FILTER_LABELS[o]]);
      const rows = st.rows.map((r, i) => {
        const rp = path.concat('rows', i); const noValue = r.op === 'empty' || r.op === 'notempty';
        return '<div class="pfw-line pfw-cond"><input type="text" data-p="' + esc(P(rp.concat('column'))) + '" value="' + esc(r.column) + '" placeholder="Column"' + dis + '><select data-p="' + esc(P(rp.concat('op'))) + '" data-sel="1"' + dis + '>' + opts.map(([o, l]) => '<option value="' + o + '"' + (r.op === o ? ' selected' : '') + '>' + esc(l) + '</option>').join('') + '</select>' +
          (noValue ? '' : '<input type="text" data-p="' + esc(P(rp.concat('value'))) + '" value="' + esc(r.value) + '" placeholder="' + (r.op === 'in' || r.op === 'nin' ? 'a, b, c' : 'Value') + '"' + dis + ' spellcheck="false">') + xBtn('rm', rp, 'Remove this condition') + '</div>';
      }).join('');
      const mode = st.rows.length > 1 ? '<div class="pfw-mode">Keep rows that match <select data-p="' + esc(P(path.concat('mode'))) + '" data-sel="1"' + dis + '><option value="all"' + (st.mode === 'all' ? ' selected' : '') + '>all</option><option value="any"' + (st.mode === 'any' ? ' selected' : '') + '>any</option></select> of these:</div>' : '';
      return '<div class="pfw-list">' + mode + rows + addBtn('addcond', path, st.rows.length ? 'Add another condition' : 'Add a condition') + '</div>';
    }
    function sizeNode(sp, st, path) {
      const inList = (sp.presets || []).includes(st.name);
      const sel = st.mode === 'custom' ? '__custom' : (st.name ? (inList ? st.name : '__other') : '');
      return '<div class="pfw-size"><select data-p="' + esc(P(path)) + '" data-size="1"' + dis + '><option value="">Not set</option>' + (sp.presets || []).map(o => '<option value="' + o + '"' + (sel === o ? ' selected' : '') + '>' + o + '</option>').join('') + '<option value="__custom"' + (sel === '__custom' ? ' selected' : '') + '>Custom size…</option>' + (sel === '__other' ? '<option value="__other" selected>' + esc(st.name) + '</option>' : '') + '</select>' +
        (st.mode === 'custom' ? '<input type="number" min="1" data-p="' + esc(P(path.concat('w'))) + '" value="' + esc(st.w) + '" placeholder="Width (points)"' + dis + '><span class="pfw-by">×</span><input type="number" min="1" data-p="' + esc(P(path.concat('h'))) + '" value="' + esc(st.h) + '" placeholder="Height (points)"' + dis + '>' : '') + '</div>';
    }
    function curvesNode(sp, st, path) {
      const names = { master: 'All channels', r: 'Red', g: 'Green', b: 'Blue' };
      return '<div class="pfw-list">' + ['master', 'r', 'g', 'b'].map(ch => '<div class="pfw-card"><div class="pfw-card-h"><span class="pfw-n">' + names[ch] + '</span></div>' +
        (st[ch].length ? '<div class="pfw-heads"><span>In (0-255)</span><span>Out (0-255)</span></div>' : '') +
        st[ch].map((pt, i) => '<div class="pfw-line pfw-kv"><div class="pfw-cell"><input type="number" min="0" max="255" data-p="' + esc(P(path.concat(ch, i, 0))) + '" value="' + esc(pt[0]) + '"' + dis + '></div><div class="pfw-cell"><input type="number" min="0" max="255" data-p="' + esc(P(path.concat(ch, i, 1))) + '" value="' + esc(pt[1]) + '"' + dis + '></div>' + xBtn('rm', path.concat(ch, i), 'Remove this point') + '</div>').join('') +
        addBtn('addpoint', path.concat(ch), 'Add a point') + '</div>').join('') + '</div>';
    }
    function schemaNode(sp, st, path) {
      const rows = st.rows.map((r, i) => {
        const rp = path.concat('rows', i);
        return '<div class="pfw-line pfw-schema"><input type="text" data-p="' + esc(P(rp.concat('name'))) + '" value="' + esc(r.name) + '" placeholder="Property name"' + dis + '><select data-p="' + esc(P(rp.concat('type'))) + '" data-sel="1"' + dis + '>' + S.SCHEMA_TYPES.map(t => '<option value="' + t + '"' + (r.type === t ? ' selected' : '') + '>' + t + '</option>').join('') + '</select>' +
          (r.type === 'string' ? '<select data-p="' + esc(P(rp.concat('format'))) + '" data-sel="1"' + dis + '>' + S.SCHEMA_FORMATS.map(f => '<option value="' + f + '"' + (r.format === f ? ' selected' : '') + '>' + (f || 'Any text') + '</option>').join('') + '</select>' : '') +
          '<label class="pfw-check"><input type="checkbox" data-p="' + esc(P(rp.concat('required'))) + '" data-bool="1"' + (r.required === 'true' ? ' checked' : '') + dis + '> Required</label>' + xBtn('rm', rp, 'Remove this property') + '</div>';
      }).join('');
      return '<div class="pfw-list">' + rows + addBtn('addprop', path, st.rows.length ? 'Add another property' : 'Add a property') +
        '<label class="pfw-check"><input type="checkbox" data-p="' + esc(P(path.concat('allowExtra'))) + '" data-bool="2"' + (st.allowExtra !== false ? ' checked' : '') + dis + '> Allow other properties too</label></div>';
    }

    // ------------------------------------------------------------------------------------------------ code view
    function valueNow() { return S.build(spec, box.s); }
    function codeBody() {
      const text = codeText !== null ? codeText : (current === undefined || current === null ? '' : JSON.stringify(typeof current === 'string' ? S.tryJson(current) : current, null, 2));
      return '<textarea class="pfw-code" rows="8" spellcheck="false" data-code="1"' + (readOnly ? ' readonly' : '') + '>' + esc(text) + '</textarea>' + (bad ? '<div class="pfw-err">This is not valid JSON yet.</div>' : '');
    }
    function toolbar() {
      const toggle = '<button type="button" class="pfw-code-t" data-act="code" title="' + (code ? 'Back to the form' : 'Edit the same value as code') + '">' + I.code + '<span>' + (code ? 'Back to the form' : 'Edit as code') + '</span></button>';
      return '<div class="pfw-bar">' + (notice ? '<span class="pfw-note">' + esc(notice) + '</span>' : '<span></span>') + toggle + '</div>';
    }

    function render() {
      specAt.clear();
      root.innerHTML = '<div class="pfw">' + toolbar() + (code ? codeBody() : node(spec, box.s, ['s'])) + '</div>';
    }

    // ------------------------------------------------------------------------------------------------ changes
    function emit() {
      const v = valueNow();
      current = v;
      if (opts.onInvalid) opts.onInvalid(false);
      if (opts.onChange) opts.onChange(v);
    }
    function leafSet(el) {
      const path = parsePath(el.getAttribute('data-p'));
      let value = el.value;
      if (el.getAttribute('data-bool') === '1') value = el.checked ? 'true' : '';
      if (el.getAttribute('data-bool') === '2') value = el.checked;
      setAt(box, path, value);
    }

    root.addEventListener('input', e => {
      const el = e.target;
      if (el.matches('[data-code]')) {
        codeText = el.value; const t = el.value.trim();
        if (readOnly) return;
        if (!t) { bad = false; current = undefined; if (opts.onInvalid) opts.onInvalid(false); if (opts.onChange) opts.onChange(undefined); const err = root.querySelector('.pfw-err'); if (err) err.remove(); return; }
        try { const v = JSON.parse(t); bad = false; current = v; if (opts.onInvalid) opts.onInvalid(false); if (opts.onChange) opts.onChange(v); const err = root.querySelector('.pfw-err'); if (err) err.remove(); }
        catch (err) { bad = true; if (opts.onInvalid) opts.onInvalid(true); if (!root.querySelector('.pfw-err')) root.querySelector('.pfw').insertAdjacentHTML('beforeend', '<div class="pfw-err">This is not valid JSON yet.</div>'); }
        return;
      }
      if (!el.hasAttribute('data-p') || readOnly) return;
      if (el.tagName === 'SELECT' || el.getAttribute('data-bool')) return;   // those act on "change"
      leafSet(el);
      const sw = el.closest('.pfw-color') && el.closest('.pfw-color').querySelector('.pfw-sw'); if (sw) sw.style.setProperty('--sw', el.value || 'transparent');
      emit();
    });
    // "Import a file": a CSV / TSV / text file is read here; a spreadsheet (XLSX, XLS, ODS) or JSON file is converted to rows by the server.
    const MAX_IMPORT_ROWS = 2000;
    function fillTable(path, cols, rows, name) {
      if (!cols.length) { Dvx.toast('No columns were found in that file.', 'error'); return; }
      const cut = rows.length > MAX_IMPORT_ROWS;
      setAt(box, path, { cols, rows: rows.slice(0, MAX_IMPORT_ROWS) });
      render(); emit();
      Dvx.toast(cut ? 'Used the first ' + MAX_IMPORT_ROWS + ' rows of ' + name + '. For bigger files, use the data_url field.' : 'Loaded ' + rows.length + ' rows from ' + name + '.', cut ? 'info' : 'success');
    }
    async function importFile(path, file) {
      const name = file.name; const ext = (name.split('.').pop() || '').toLowerCase();
      try {
        if (['csv', 'tsv', 'txt'].includes(ext)) {
          const lines = (await file.text()).split(/\r?\n/).filter(l => l.trim() !== '');
          if (!lines.length) return;
          const delim = ext === 'tsv' || (lines[0].includes('\t') && !lines[0].includes(',')) ? '\t' : ',';
          const split = l => { const out = []; let cur = ''; let q = false; for (let i = 0; i < l.length; i++) { const ch = l[i]; if (q) { if (ch === '"' && l[i + 1] === '"') { cur += '"'; i++; } else if (ch === '"') q = false; else cur += ch; } else if (ch === '"') q = true; else if (ch === delim) { out.push(cur); cur = ''; } else cur += ch; } out.push(cur); return out.map(c => c.trim()); };
          const head = split(lines[0]);
          fillTable(path, head, lines.slice(1).map(l => { const c = split(l); return head.map((_, i) => c[i] === undefined ? '' : c[i]); }), name);
          return;
        }
        if (ext === 'json') {
          let data = JSON.parse(await file.text());
          if (data && !Array.isArray(data)) { const first = Object.values(data).find(Array.isArray); data = first || [data]; }
          if (!Array.isArray(data) || !data.length) throw new Error('No rows were found in that file.');
          const cols = []; data.forEach(r => Object.keys(r || {}).forEach(k => { if (!cols.includes(k)) cols.push(k); }));
          fillTable(path, cols, data.map(r => cols.map(c => (r[c] === null || r[c] === undefined ? '' : String(r[c])))), name);
          return;
        }
        throw new Error('Use a CSV, TSV, text or JSON file here. For a spreadsheet, save it as CSV first.');
      } catch (err) { Dvx.toast(err.message || 'That file could not be read.', 'error'); }
    }
    root.addEventListener('change', e => {
      const el = e.target;
      if (el.hasAttribute && el.hasAttribute('data-file-for')) { if (!readOnly && el.files && el.files[0]) importFile(parsePath(el.getAttribute('data-file-for')), el.files[0]); return; }
      if (readOnly || !el.hasAttribute('data-p')) return;
      const path = parsePath(el.getAttribute('data-p'));
      if (el.hasAttribute('data-opsel')) { const item = getAt(box, path.slice(0, -1)); item.op = el.value; item.f = el.value ? S.parse({ type: 'group', props: spec.catalog[el.value] || [] }, {}).state : {}; item.x = []; render(); emit(); return; }
      if (el.hasAttribute('data-choice')) { const cur = getAt(box, path); setAt(box, path, el.value === '__other' ? (cur && !(specAt.get(P(path)) || {}).enum.includes(cur) ? cur : '') : el.value); render(); emit(); return; }
      if (el.hasAttribute('data-size')) {
        const st = getAt(box, path);
        if (el.value === '__custom') { st.mode = 'custom'; st.name = ''; } else if (el.value === '__other') { /* keep the text */ } else { st.mode = 'preset'; st.name = el.value; }
        render(); emit(); return;
      }
      leafSet(el);
      if (el.hasAttribute('data-sel') || el.getAttribute('data-bool')) render();
      emit();
    });
    root.addEventListener('click', e => {
      const t = e.target.closest('[data-act], [data-code]');
      if (!t) return;
      const act = t.getAttribute('data-act');
      if (act === 'code') {
        if (code) {
          // back to the form: only when the form can show the value without dropping anything
          let v = current;
          if (codeText !== null && codeText.trim()) { try { v = JSON.parse(codeText); } catch (err) { notice = 'Fix the JSON first (it is not valid yet), then go back to the form.'; render(); return; } }
          const r = S.parse(spec, v);
          if (!r.ok) { notice = 'The form cannot show everything in this value (it has options the form does not list). Keep editing as code; nothing is lost.'; render(); return; }
          box.s = r.state; code = false; codeText = null; notice = ''; bad = false;
        } else { code = true; codeText = null; notice = ''; }
        if (opts.onCodeToggle) opts.onCodeToggle(code);
        render(); return;
      }
      if (readOnly) return;
      const path = parsePath(t.getAttribute('data-p') || '');
      const sp = specAt.get(P(path));
      const arr = () => getAt(box, path);
      switch (act) {
        case 'add': {
          if (sp.type === 'rows') arr().push(S.blankRow(sp.item, sp.extras));
          else if (sp.type === 'strings') arr().push('');
          else if (sp.type === 'pairs') arr().push(sp.grouped ? { k: '', v: [{ k: '', v: '' }] } : { k: '', v: '' });
          else if (sp.type === 'ops') arr().push({ op: '', f: {}, x: [] });
          break;
        }
        case 'addi': arr().push({ k: '', v: '' }); break;
        case 'addx': arr().push({ k: '', v: '' }); break;
        case 'addcond': arr().rows.push({ column: '', op: 'eq', value: '' }); break;
        case 'addpoint': arr().push(['', '']); break;
        case 'addprop': arr().rows.push({ name: '', type: 'string', format: '', required: '' }); break;
        case 'addcol': { const tb = arr(); tb.cols.push(''); tb.rows.forEach(r => r.push('')); if (!tb.rows.length) tb.rows.push(tb.cols.map(() => '')); break; }
        case 'addrow': { const tb = arr(); tb.rows.push(tb.cols.map(() => '')); break; }
        case 'rmcol': { const tb = getAt(box, path.slice(0, -2)); const i = path[path.length - 1]; tb.cols.splice(i, 1); tb.rows.forEach(r => r.splice(i, 1)); if (!tb.cols.length) tb.rows = []; break; }
        case 'rmrow': { const rows = getAt(box, path.slice(0, -1)); rows.splice(path[path.length - 1], 1); break; }
        case 'rm': {
          const list = getAt(box, path.slice(0, -1)); const i = path[path.length - 1];
          if (Array.isArray(list)) list.splice(i, 1);
          break;
        }
        case 'up': case 'down': {
          const list = getAt(box, path.slice(0, -1)); const i = path[path.length - 1]; const j = act === 'up' ? i - 1 : i + 1;
          if (list[j] !== undefined) { const tmp = list[i]; list[i] = list[j]; list[j] = tmp; }
          break;
        }
        case 'toggle': { const list = arr(); const v = t.getAttribute('data-v'); const i = list.indexOf(v); if (i >= 0) list.splice(i, 1); else list.push(v); break; }
        case 'pastebox': { const pasteBox = root.querySelector('[data-paste-for="' + P(path) + '"]'); if (pasteBox) { pasteBox.hidden = !pasteBox.hidden; const ta = pasteBox.querySelector('textarea'); if (ta && !pasteBox.hidden) ta.focus(); } return; }
        case 'importfile': { const pick = root.querySelector('[data-file-for="' + P(path) + '"]'); if (pick) { pick.value = ''; pick.click(); } return; }
        case 'import': {
          const pasteArea = root.querySelector('[data-paste-for="' + P(path) + '"] textarea'); if (!pasteArea) return;
          const lines = pasteArea.value.split(/\r?\n/).filter(l => l.trim() !== '');
          if (!lines.length) return;
          const split = l => (l.includes('\t') ? l.split('\t') : l.split(',')).map(c => c.trim().replace(/^"|"$/g, ''));
          const head = split(lines[0]);
          setAt(box, path, { cols: head, rows: lines.slice(1).map(l => { const c = split(l); return head.map((_, i) => c[i] === undefined ? '' : c[i]); }) });
          break;
        }
        case 'color': {
          const input = t.parentElement.querySelector('input[type=text]');
          const pick = document.createElement('input'); pick.type = 'color'; pick.style.cssText = 'position:fixed;opacity:0;pointer-events:none;';
          pick.value = /^#[0-9a-f]{6}$/i.test(input.value) ? input.value : '#ff64b4';
          document.body.appendChild(pick);
          pick.addEventListener('input', () => { input.value = pick.value; input.dispatchEvent(new Event('input', { bubbles: true })); });
          pick.addEventListener('change', () => pick.remove());
          pick.click();
          return;
        }
        default: return;
      }
      render(); emit();
    });

    render();
    return {
      /** The value this form shows now (undefined when nothing is filled in). */
      value: () => current,
      destroy: () => { root.innerHTML = ''; },
    };
  }

  global.DvxFields = global.StudioFields = { mount, specFor: (op, def, parent) => (S ? S.specFor(op, def, parent) : null) };
})(window);
