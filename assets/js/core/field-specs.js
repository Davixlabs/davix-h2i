/* StudioSpecs -- the data side of Studio's beginner-friendly fields: which parameter gets which form, how a saved value is read into a form, and how a
 * form is turned back into the value the API takes. No DOM here (it is tested in Node); fields.js draws it.
 *
 * A "spec" describes one control:
 *   leaf    { type: 'text' | 'textarea' | 'number' | 'integer' | 'select' | 'bool' | 'color' | 'auto' | 'choice', enum?, min?, max?, label?, hint?, required? }
 *   group   { type: 'group', props: [{ name, label?, ...spec }] }                   one object with named boxes
 *   rows    { type: 'rows', item: group, extras?, min? , required?, itemLabel? }    a list of objects (the item may carry extras: free name/value pairs)
 *   strings { type: 'strings', item: leaf, required?, itemLabel? }                  a list of single values
 *   multi   { type: 'multi', options: [...] }                                       pick several of a fixed list
 *   pairs   { type: 'pairs', key: leaf, value: leaf, nest?, grouped? }              a free name -> value map (grouped: host -> name -> value)
 *   table   { type: 'table', required? }                                            rows with columns the person names (chart data, mail merge records)
 *   ops     { type: 'ops', catalog: { opName: [{ name, ...leaf/spec }] } }          a list of steps: pick the step, fill its boxes
 *   filter  { type: 'filter' }   size { type: 'size' }   curves { type: 'curves' }   schema { type: 'schema' }
 *
 * parse(spec, stored)  -> { ok, state }   `ok` false = the saved value uses something the form cannot show (the code view keeps it exactly)
 * build(spec, state)   -> the API value, or undefined when nothing is filled in
 * Every state is plain data (strings, arrays, objects) so the form can edit it by path.
 */
(function (global) {
  'use strict';

  const isObj = v => v !== null && typeof v === 'object' && !Array.isArray(v);
  const humanize = s => { const t = String(s).replace(/[_-]+/g, ' ').replace(/([a-z0-9])([A-Z])/g, '$1 $2').trim().toLowerCase(); return t.charAt(0).toUpperCase() + t.slice(1); };
  const tryJson = v => { if (typeof v !== 'string') return v; const t = v.trim(); if (!t || !/^[[{]/.test(t)) return v; try { return JSON.parse(t); } catch (e) { return v; } };
  const blankText = s => s === undefined || s === null || String(s).trim() === '';

  // ------------------------------------------------------------------------------------------------ leaf values
  /** "12" -> 12, "true" -> true, "[1,2]" -> [1,2], anything else stays text: the value types the API accepts, without the person naming a type. */
  function autoType(raw) {
    if (typeof raw !== 'string') return raw;
    const t = raw.trim();
    if (t === 'true') return true;
    if (t === 'false') return false;
    if (t === 'null') return null;
    if (/^-?\d+(\.\d+)?$/.test(t) && String(Number(t)) === t.replace(/^(-?)0+(\d)/, '$1$2') && t.length < 16) return Number(t);
    if (/^[[{]/.test(t)) { try { return JSON.parse(t); } catch (e) { return raw; } }
    return raw;
  }
  const showAuto = v => (typeof v === 'string' ? v : (v === null || v === undefined ? '' : JSON.stringify(v)));

  function leafParse(spec, v) {
    if (v === undefined || v === null) return '';
    switch (spec.type) {
      case 'bool': return v === true ? 'true' : (v === false ? 'false' : String(v));
      case 'auto': return showAuto(v);
      case 'number': case 'integer': return String(v);
      default: return typeof v === 'string' ? v : (typeof v === 'object' ? JSON.stringify(v) : String(v));
    }
  }
  function leafBuild(spec, s) {
    if (blankText(s)) return undefined;
    switch (spec.type) {
      case 'number': case 'integer': { const n = Number(s); return Number.isFinite(n) ? n : undefined; }
      case 'bool': return s === 'true' ? true : (s === 'false' ? false : undefined);
      case 'auto': return autoType(s);
      case 'select': case 'choice': case 'text': case 'textarea': case 'color': default: return String(s);
    }
  }
  const LEAF = new Set(['text', 'textarea', 'number', 'integer', 'select', 'bool', 'color', 'auto', 'choice']);

  // ------------------------------------------------------------------------------------------------ blank / parse / build
  function blank(spec) {
    if (LEAF.has(spec.type)) return '';
    switch (spec.type) {
      case 'group': return Object.fromEntries(spec.props.map(p => [p.name, blank(p)]));
      case 'rows': case 'strings': case 'ops': case 'multi': return spec.required ? (spec.type === 'multi' ? [] : [blankItem(spec)]) : [];
      case 'pairs': return spec.required ? [{ k: '', v: spec.grouped ? [{ k: '', v: '' }] : '' }] : [];
      case 'table': return { cols: spec.required ? ['name', 'value'] : [], rows: spec.required ? [['', '']] : [] };
      case 'filter': return { mode: 'all', rows: [] };
      case 'size': return { mode: 'preset', name: '', w: '', h: '' };
      case 'curves': return { master: [], r: [], g: [], b: [] };
      case 'schema': return { allowExtra: true, rows: [] };
      default: return '';
    }
  }
  function blankItem(spec) {
    if (spec.type === 'rows') return blankRow(spec.item, spec.extras);
    if (spec.type === 'strings') return '';
    if (spec.type === 'ops') return { op: '', f: {}, x: [] };
    return '';
  }
  function blankRow(item, extras) { return { v: blank(item), x: extras ? [] : undefined }; }

  /** Reads a stored value (as the API takes it, or the JSON text of it) into a form state. ok=false: the form cannot show it faithfully. */
  function parse(spec, stored) {
    let v = stored;
    if (LEAF.has(spec.type)) return { ok: !isObj(v) && !Array.isArray(v) || spec.type === 'auto' || spec.type === 'textarea', state: leafParse(spec, v) };
    if (v === undefined || v === null || v === '') return { ok: true, state: blank(spec) };
    switch (spec.type) {
      case 'group': {
        v = tryJson(v);
        if (!isObj(v)) return { ok: false, state: blank(spec) };
        const state = {}; let ok = true;
        const known = new Set(spec.props.map(p => p.name));
        for (const p of spec.props) { const r = parse(p, v[p.name]); state[p.name] = r.state; if (!r.ok) ok = false; }
        if (Object.keys(v).some(k => !known.has(k))) ok = false;
        return { ok, state };
      }
      case 'rows': {
        v = tryJson(v);
        if (!Array.isArray(v)) return { ok: false, state: blank(spec) };
        let ok = true;
        const state = v.map(item => {
          if (!isObj(item)) { ok = false; return blankRow(spec.item, spec.extras); }
          const known = new Set(spec.item.props.map(p => p.name));
          const g = parse(spec.item, Object.fromEntries(Object.entries(item).filter(([k]) => known.has(k))));
          if (!g.ok) ok = false;
          let x;
          if (spec.extras) { x = Object.entries(item).filter(([k]) => !known.has(k)).map(([k, val]) => ({ k, v: showAuto(val) })); }
          else if (Object.keys(item).some(k => !known.has(k))) ok = false;
          return { v: g.state, x };
        });
        return { ok, state };
      }
      case 'strings': {
        v = tryJson(v);
        if (typeof v === 'string') v = v.split(',').map(s => s.trim()).filter(Boolean);
        if (!Array.isArray(v) || v.some(i => isObj(i) || Array.isArray(i))) return { ok: false, state: blank(spec) };
        return { ok: true, state: v.map(i => leafParse(spec.item, i)) };
      }
      case 'multi': {
        v = tryJson(v);
        if (typeof v === 'string') v = v.split(',').map(s => s.trim()).filter(Boolean);
        if (!Array.isArray(v)) return { ok: false, state: blank(spec) };
        return { ok: v.every(i => spec.options.includes(i)), state: v.map(String) };
      }
      case 'pairs': {
        v = tryJson(v);
        if (!isObj(v)) return { ok: false, state: blank(spec) };
        if (spec.grouped) {
          let ok = true;
          const state = Object.entries(v).map(([host, headers]) => { if (!isObj(headers)) { ok = false; return { k: host, v: [] }; } return { k: host, v: Object.entries(headers).map(([k, val]) => ({ k, v: showAuto(val) })) }; });
          return { ok, state };
        }
        const rows = []; let ok = true;
        const walk = (obj, prefix) => Object.entries(obj).forEach(([k, val]) => {
          if (isObj(val)) { if (spec.nest) walk(val, prefix + k + '.'); else { ok = false; rows.push({ k: prefix + k, v: JSON.stringify(val) }); } }
          else rows.push({ k: prefix + k, v: showAuto(val) });
        });
        walk(v, '');
        return { ok, state: rows };
      }
      case 'table': {
        v = tryJson(v);
        if (!Array.isArray(v) || v.some(r => !isObj(r))) return { ok: false, state: blank(spec) };
        const cols = []; v.forEach(r => Object.keys(r).forEach(k => { if (!cols.includes(k)) cols.push(k); }));
        let ok = true;
        const rows = v.map(r => cols.map(c => { const x = r[c]; if (isObj(x) || Array.isArray(x)) { ok = false; return JSON.stringify(x); } return showAuto(x); }));
        return { ok, state: { cols, rows } };
      }
      case 'ops': {
        v = tryJson(v);
        if (!Array.isArray(v)) return { ok: false, state: blank(spec) };
        let ok = true;
        const state = v.map(item => {
          if (!isObj(item) || typeof item.op !== 'string') { ok = false; return { op: '', f: {}, x: [] }; }
          const props = spec.catalog[item.op];
          if (!props) { ok = false; return { op: item.op, f: {}, x: Object.entries(item).filter(([k]) => k !== 'op').map(([k, val]) => ({ k, v: showAuto(val) })) }; }
          const group = { type: 'group', props };
          const known = new Set(props.map(p => p.name));
          const g = parse(group, Object.fromEntries(Object.entries(item).filter(([k]) => known.has(k))));
          return { op: item.op, f: g.state, x: Object.entries(item).filter(([k]) => k !== 'op' && !known.has(k)).map(([k, val]) => ({ k, v: showAuto(val) })), fok: g.ok };
        });
        return { ok: ok && state.every(s => s.fok !== false), state };
      }
      case 'filter': return parseFilter(tryJson(v));
      case 'size': {
        v = tryJson(v);
        if (typeof v === 'string') return { ok: true, state: { mode: 'preset', name: v, w: '', h: '' } };
        if (isObj(v) && Object.keys(v).every(k => k === 'width' || k === 'height')) return { ok: true, state: { mode: 'custom', name: '', w: showAuto(v.width), h: showAuto(v.height) } };
        return { ok: false, state: blank(spec) };
      }
      case 'curves': {
        v = tryJson(v);
        if (!isObj(v)) return { ok: false, state: blank(spec) };
        const state = { master: [], r: [], g: [], b: [] }; let ok = true;
        for (const [ch, pts] of Object.entries(v)) {
          if (!(ch in state) || !Array.isArray(pts) || pts.some(p => !Array.isArray(p) || p.length !== 2)) { ok = false; continue; }
          state[ch] = pts.map(p => [String(p[0]), String(p[1])]);
        }
        return { ok, state };
      }
      case 'schema': return parseSchema(tryJson(v));
      default: return { ok: false, state: blank(spec) };
    }
  }

  function build(spec, state) {
    if (LEAF.has(spec.type)) return leafBuild(spec, state);
    switch (spec.type) {
      case 'group': {
        const out = {};
        for (const p of spec.props) { const val = build(p, state ? state[p.name] : undefined); if (val !== undefined) out[p.name] = val; }
        return Object.keys(out).length ? out : undefined;
      }
      case 'rows': {
        const list = (state || []).map(r => {
          const o = build(spec.item, r.v) || {};
          (r.x || []).forEach(p => { if (!blankText(p.k) && !blankText(p.v)) o[p.k.trim()] = autoType(p.v); });
          return Object.keys(o).length ? o : null;
        }).filter(Boolean);
        return list.length ? list : undefined;
      }
      case 'strings': { const list = (state || []).map(s => leafBuild(spec.item, s)).filter(x => x !== undefined); return list.length ? list : undefined; }
      case 'multi': return (state && state.length) ? spec.options.filter(o => state.includes(o)).concat(state.filter(o => !spec.options.includes(o))) : undefined;
      case 'pairs': {
        if (spec.grouped) {
          const out = {};
          (state || []).forEach(g => { if (blankText(g.k)) return; const inner = {}; (g.v || []).forEach(p => { if (!blankText(p.k) && !blankText(p.v)) inner[p.k.trim()] = String(p.v); }); if (Object.keys(inner).length) out[g.k.trim()] = inner; });
          return Object.keys(out).length ? out : undefined;
        }
        const out = {};
        (state || []).forEach(p => {
          if (blankText(p.k)) return;
          if (blankText(p.v) && !spec.keepEmpty) return;
          const val = spec.value && spec.value.type === 'auto' ? autoType(p.v) : String(p.v);
          if (spec.nest && p.k.includes('.')) {
            const parts = p.k.trim().split('.'); let cur = out;
            parts.forEach((part, i) => { if (i === parts.length - 1) cur[part] = val; else { if (!isObj(cur[part])) cur[part] = {}; cur = cur[part]; } });
          } else out[p.k.trim()] = val;
        });
        return Object.keys(out).length ? out : undefined;
      }
      case 'table': {
        const { cols = [], rows = [] } = state || {};
        const list = rows.map(r => { const o = {}; cols.forEach((c, i) => { if (!blankText(c) && !blankText(r[i])) o[c.trim()] = autoType(r[i]); }); return Object.keys(o).length ? o : null; }).filter(Boolean);
        return list.length ? list : undefined;
      }
      case 'ops': {
        const list = (state || []).filter(s => s.op).map(s => {
          const props = spec.catalog[s.op] || [];
          const o = { op: s.op, ...(build({ type: 'group', props }, s.f) || {}) };
          (s.x || []).forEach(p => { if (!blankText(p.k) && !blankText(p.v)) o[p.k.trim()] = autoType(p.v); });
          return o;
        });
        return list.length ? list : undefined;
      }
      case 'filter': return buildFilter(state);
      case 'size': {
        if (!state) return undefined;
        if (state.mode === 'custom') { const w = Number(state.w), h = Number(state.h); return Number.isFinite(w) && Number.isFinite(h) && state.w !== '' && state.h !== '' ? { width: w, height: h } : undefined; }
        return blankText(state.name) ? undefined : String(state.name);
      }
      case 'curves': {
        if (!state) return undefined;
        const out = {};
        for (const ch of ['master', 'r', 'g', 'b']) {
          const pts = (state[ch] || []).filter(p => !blankText(p[0]) && !blankText(p[1])).map(p => [Number(p[0]), Number(p[1])]).filter(p => p.every(Number.isFinite));
          if (pts.length) out[ch] = pts;
        }
        return Object.keys(out).length ? out : undefined;
      }
      case 'schema': return buildSchema(state);
      default: return undefined;
    }
  }

  // ------------------------------------------------------------------------------------------------ filter builder
  const FILTER_OPS = ['eq', 'ne', 'gt', 'gte', 'lt', 'lte', 'in', 'nin', 'contains', 'startswith', 'endswith', 'like', 'empty', 'notempty'];
  const FILTER_LABELS = { eq: 'is', ne: 'is not', gt: 'is greater than', gte: 'is at least', lt: 'is less than', lte: 'is at most', in: 'is one of', nin: 'is none of', contains: 'contains', startswith: 'starts with', endswith: 'ends with', like: 'matches (use % and _)', empty: 'is empty', notempty: 'is not empty' };
  function simpleCond(c) { return isObj(c) && typeof c.column === 'string' && !c.and && !c.or && !c.not && Object.keys(c).every(k => ['column', 'op', 'value'].includes(k)) && (c.op === undefined || FILTER_OPS.includes(String(c.op).toLowerCase())); }
  const condRow = c => ({ column: c.column, op: String(c.op || 'eq').toLowerCase(), value: Array.isArray(c.value) ? c.value.map(showAuto).join(', ') : showAuto(c.value) });
  function parseFilter(v) {
    if (v === undefined || v === null || v === '') return { ok: true, state: { mode: 'all', rows: [] } };
    if (simpleCond(v)) return { ok: true, state: { mode: 'all', rows: [condRow(v)] } };
    if (Array.isArray(v) && v.every(simpleCond)) return { ok: true, state: { mode: 'all', rows: v.map(condRow) } };
    if (isObj(v) && Array.isArray(v.and) && Object.keys(v).length === 1 && v.and.every(simpleCond)) return { ok: true, state: { mode: 'all', rows: v.and.map(condRow) } };
    if (isObj(v) && Array.isArray(v.or) && Object.keys(v).length === 1 && v.or.every(simpleCond)) return { ok: true, state: { mode: 'any', rows: v.or.map(condRow) } };
    return { ok: false, state: { mode: 'all', rows: [] } };
  }
  function buildFilter(state) {
    const rows = ((state && state.rows) || []).filter(r => !blankText(r.column));
    if (!rows.length) return undefined;
    const cond = r => {
      const out = { column: r.column.trim(), op: r.op || 'eq' };
      if (r.op === 'empty' || r.op === 'notempty') return out;
      if (r.op === 'in' || r.op === 'nin') { out.value = String(r.value || '').split(',').map(s => autoType(s.trim())).filter(x => x !== ''); return out; }
      out.value = autoType(r.value === undefined ? '' : r.value);
      return out;
    };
    const list = rows.map(cond);
    if (list.length === 1) return list[0];
    return state.mode === 'any' ? { or: list } : { and: list };
  }

  // ------------------------------------------------------------------------------------------------ JSON Schema builder (the common part)
  const SCHEMA_TYPES = ['string', 'number', 'integer', 'boolean', 'array', 'object'];
  const SCHEMA_FORMATS = ['', 'email', 'uri', 'date', 'date-time', 'uuid'];
  function parseSchema(v) {
    if (v === undefined || v === null || v === '') return { ok: true, state: { allowExtra: true, rows: [] } };
    if (!isObj(v) || v.type !== 'object') return { ok: false, state: { allowExtra: true, rows: [] } };
    const allowed = new Set(['type', 'properties', 'required', 'additionalProperties', '$schema', 'title']);
    let ok = Object.keys(v).every(k => allowed.has(k)) && (v.additionalProperties === undefined || typeof v.additionalProperties === 'boolean');
    const req = Array.isArray(v.required) ? v.required : [];
    const rows = Object.entries(v.properties || {}).map(([name, p]) => {
      if (!isObj(p) || !SCHEMA_TYPES.includes(p.type) || Object.keys(p).some(k => !['type', 'format', 'title', 'description'].includes(k))) ok = false;
      return { name, type: isObj(p) && SCHEMA_TYPES.includes(p.type) ? p.type : 'string', format: isObj(p) && p.format ? String(p.format) : '', required: req.includes(name) ? 'true' : '' };
    });
    if (req.some(r => !(v.properties || {})[r])) ok = false;
    return { ok, state: { allowExtra: v.additionalProperties !== false, rows } };
  }
  function buildSchema(state) {
    const rows = ((state && state.rows) || []).filter(r => !blankText(r.name));
    if (!rows.length && (!state || state.allowExtra !== false)) return undefined;
    const out = { type: 'object', properties: {} };
    rows.forEach(r => { out.properties[r.name.trim()] = { type: r.type || 'string', ...(r.format ? { format: r.format } : {}) }; });
    const required = rows.filter(r => r.required === 'true').map(r => r.name.trim());
    if (required.length) out.required = required;
    if (state && state.allowExtra === false) out.additionalProperties = false;
    return out;
  }

  // ------------------------------------------------------------------------------------------------ building specs
  const T = (type, extra = {}) => ({ type, ...extra });
  const P = (name, spec, label) => ({ name, label: label || humanize(name), ...spec });
  const NUMBER_NAMES = new Set(['x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'angle', 'atPage', 'page', 'opacity', 'margin', 'scale', 'fontSize', 'tileSpacing', 'quality', 'targetSizeKB', 'effort', 'top', 'right', 'bottom', 'left', 'all', 'radius', 'trimThreshold', 'blur', 'sharpen', 'brightness', 'saturation', 'contrast', 'hue', 'gamma', 'threshold', 'median', 'exposure', 'amount', 'intensity', 'pixelSize', 'levels', 'cols', 'rows', 'imageIndex', 'pagesPerSheet', 'openToPage', 'count', 'digits', 'start', 'offsetX', 'offsetY', 'rotate', 'maxSlope', 'strokeWidth', 'radiusX', 'radiusY']);
  const BOOL_NAMES = new Set(['enlarge', 'grayscale', 'sepia', 'negate', 'tile', 'keepMetadata', 'progressive', 'lossless', 'hideToolbar', 'trim', 'readOnly', 'required', 'secure', 'httpOnly', 'italic']);
  const COLOR_RE = /colou?r$|^(background|tint)$/i;
  function leafFromName(name, def) {
    if (def && def.enum && def.enum.length) return T('select', { enum: def.enum.map(String) });
    if (def && def.type === 'boolean') return T('bool');
    if (def && (def.type === 'integer' || def.type === 'number')) return T(def.type === 'integer' ? 'integer' : 'number', { min: def.minimum, max: def.maximum, hint: def.description });
    if (def && def.type === 'string') return T(def.maxLength && def.maxLength > 200 ? 'textarea' : (COLOR_RE.test(name) ? 'color' : 'text'), { hint: def.description });
    if (BOOL_NAMES.has(name)) return T('bool');
    if (NUMBER_NAMES.has(name)) return T('number');
    if (COLOR_RE.test(name)) return T('color');
    return T('auto');
  }

  /** A spec from the schema the registry gives for a parameter (items / properties), or null when the form cannot say more than JSON. */
  function fromSchema(def, depth = 0) {
    if (!def || depth > 4) return null;
    if (def.type === 'array') {
      const it = def.items || {};
      const required = Boolean(def.required) || (def.minItems || 0) > 0;
      if (it.type === 'object' && it.properties && it.properties.length) {
        const props = it.properties.map(p => P(p.name, fromSchema(p, depth + 1) || leafFromName(p.name, p), p.label)).map((p, i) => ({ ...p, required: Boolean(it.properties[i].required) }));
        return { type: 'rows', item: { type: 'group', props }, extras: Boolean(it.additionalProperties), required, itemLabel: humanize(it.name || 'item') };
      }
      if (it.enum && it.enum.length) return { type: 'multi', options: it.enum.map(String), required };
      if (['string', 'integer', 'number'].includes(it.type)) return { type: 'strings', item: leafFromName(def.name, it), required, itemLabel: humanize(it.name && it.name !== 'item' ? it.name : 'value') };
      return null;
    }
    if (def.type === 'object' && def.properties && def.properties.length) {
      return { type: 'group', props: def.properties.map(p => P(p.name, fromSchema(p, depth + 1) || leafFromName(p.name, p), p.label)) };
    }
    return null;
  }

  // ------------------------------------------------------------------------------------------------ hand-made specs (where the schema only says "object" or "JSON text")
  const EXIF_TAGS = ['Make', 'Model', 'Software', 'Artist', 'Copyright', 'ImageDescription', 'DateTime', 'DateTimeOriginal', 'DateTimeDigitized', 'UserComment', 'LensModel', 'LensMake'];
  const exifSpec = () => ({ type: 'pairs', key: T('select', { enum: EXIF_TAGS }), value: T('text'), keyLabel: 'Tag', valueLabel: 'Value', addLabel: 'Add a tag' });
  const generationSpec = () => ({ type: 'group', props: [
    P('temperature', T('number', { min: 0, max: 2, hint: 'Higher is more creative, lower is more predictable.' })),
    P('top_p', T('number', { min: 0, max: 1 })), P('top_k', T('integer', { min: 0 })), P('max_tokens', T('integer', { min: 1 }), 'Max tokens'),
    P('seed', T('integer')), P('frequency_penalty', T('number', { min: -2, max: 2 })), P('presence_penalty', T('number', { min: -2, max: 2 })),
    P('stop', { type: 'strings', item: T('text'), itemLabel: 'Stop text' }, 'Stop texts'),
  ] });
  const choice = (list) => T('choice', { enum: list });
  const pairs = (extra) => ({ type: 'pairs', key: T('text'), value: T('auto'), ...extra });
  const NAMES = (hint) => ({ type: 'strings', item: T('text'), itemLabel: hint || 'Name' });

  const OVERRIDES = {
    // render
    '*.headers': { type: 'pairs', grouped: true, key: T('text'), value: T('text'), keyLabel: 'Website', valueLabel: 'Header', addLabel: 'Add a website' },
    '*.variables': { type: 'pairs', nest: true, key: T('text'), value: T('text'), keyLabel: 'Name', valueLabel: 'Value', addLabel: 'Add a variable' },
    'render.chart.data': { type: 'table', required: false, rowLabel: 'row', addLabel: 'Add a row', fileImport: true },
    '*.records': { type: 'table', rowLabel: 'record', addLabel: 'Add a record' },
    'render.chart.spec': null,
    // documents / pdfs / images maps
    'documents.mail-merge.data': pairs({ keyLabel: 'Name', valueLabel: 'Value', addLabel: 'Add a value' }),
    'pdfs.forms.fields': pairs({ keyLabel: 'Form field', valueLabel: 'Value', addLabel: 'Add a field' }),
    '*.exif': exifSpec(),
    '*.set': pairs({ keyLabel: 'Tag', valueLabel: 'Value', addLabel: 'Add a tag', value: T('text') }),
    '*.remove': NAMES('Tag'), '*.remove_groups': NAMES('Group'),
    'images.compare.region': { type: 'group', props: [P('x', T('number')), P('y', T('number')), P('width', T('number')), P('height', T('number'))] },
    'images.transform.curves': { type: 'curves' },
    'images.transform.lut': null,
    // lists of simple things
    // choices that are text in the API
    'documents.text.format': choice(['txt', 'md', 'json']),
    'pdfs.forms.format': choice(['json', 'fdf', 'xfdf']),
    'pdfs.tables.format': choice(['json', 'csv', 'xlsx']),
    'images.ocr.output': choice(['text', 'pdf', 'json', 'tsv', 'hocr', 'alto', 'csv', 'xlsx']),
    'pdfs.ocr.output': choice(['text', 'pdf', 'pdfa', 'docx', 'json', 'tsv', 'hocr', 'alto']),
    // sizes and headers
    'pdfs.cover.size': { type: 'size', presets: ['A0', 'A1', 'A2', 'A3', 'A4', 'A5', 'A6', 'B4', 'B5', 'Letter', 'Legal', 'Tabloid'] },
    'pdfs.layout.size': { type: 'size', presets: ['A0', 'A1', 'A2', 'A3', 'A4', 'A5', 'A6', 'B4', 'B5', 'Letter', 'Legal', 'Tabloid', 'Ledger', 'Executive'] },
    // data
    'data.convert.columns': NAMES('Column'), 'data.transform.columns': NAMES('Column'),
    'data.diff.key': NAMES('Column'), 'data.merge.on': NAMES('Column'),
    'data.convert.filter': { type: 'filter' }, 'data.transform.filter': { type: 'filter' },
    'data.validate.schema': { type: 'schema' },
  };
  // text that is a header/footer: one text, or left / centre / right
  const HF = () => ({ type: 'group', props: [P('left', T('text')), P('center', T('text')), P('right', T('text'))] });
  OVERRIDES['pdfs.headers-footers.header'] = HF();
  OVERRIDES['pdfs.headers-footers.footer'] = HF();

  const DATA_OPS = (() => {
    const col = P('column', T('text')); const cols = (n = 'columns') => P(n, NAMES('Column'));
    return {
      select: [cols()], drop: [cols()], dedupe: [P('columns', NAMES('Column'), 'Columns (empty: whole row)')],
      rename: [P('map', { type: 'pairs', key: T('text'), value: T('text'), keyLabel: 'Old name', valueLabel: 'New name', addLabel: 'Add a rename', required: true }, 'Renames')],
      filter: [P('where', { type: 'filter' }, 'Keep rows where')],
      sort: [P('by', { type: 'rows', required: true, item: { type: 'group', props: [P('column', T('text')), P('order', T('select', { enum: ['asc', 'desc'] }))] }, itemLabel: 'sort column' }, 'Sort by')],
      limit: [P('count', T('integer', { min: 0 }))], offset: [P('count', T('integer', { min: 0 }))],
      cast: [col, P('to', T('select', { enum: ['string', 'number', 'boolean', 'date'] }))],
      set: [col, P('value', T('auto'), 'Fixed value'), P('template', T('text'), 'Template, e.g. {first} {last}'), P('concat', NAMES('Column'), 'Join columns'), P('separator', T('text'), 'Separator'),
        P('from', T('text'), 'Copy from column'), P('fn', T('select', { enum: ['upper', 'lower', 'trim', 'string', 'number', 'boolean', 'length', 'abs', 'round', 'floor', 'ceil', 'date'] }), 'Function'), P('digits', T('integer', { min: 0, max: 10 })),
        P('add', { type: 'strings', item: T('auto'), itemLabel: 'Column or number' }, 'Add up'), P('multiply', { type: 'strings', item: T('auto'), itemLabel: 'Column or number' }, 'Multiply')],
    };
  })();

  /** The steps of an "operations" list: from the contract's `actions` (names, required fields, allowed values) or, for data, the table above. */
  function opsCatalog(op, def) {
    if (op && op.id === 'data.transform') return DATA_OPS;
    const actions = op && op.actions && op.actions.items;
    if (!actions) return null;
    const catalog = {};
    const OBJ = {
      clahe: { type: 'group', props: [P('width', T('integer')), P('height', T('integer')), P('maxSlope', T('number'))] },
      convolve: { type: 'group', props: [P('width', T('integer')), P('height', T('integer')), P('kernel', { type: 'strings', item: T('number'), itemLabel: 'Kernel value' }), P('scale', T('number')), P('offset', T('number'))] },
      affine: { type: 'group', props: [P('matrix', { type: 'strings', item: T('number'), itemLabel: 'Matrix value' }), P('background', T('color')), P('interpolator', T('text'))] },
    };
    for (const a of actions) {
      catalog[a.name] = (a.fields || []).map(f => {
        const allowed = a.allowedValues && a.allowedValues[f];
        const s = OBJ[f] ? OBJ[f] : (allowed ? T('select', { enum: allowed.map(String) }) : (f === 'order' ? { type: 'strings', item: T('integer'), itemLabel: 'Page' } : leafFromName(f)));
        return { ...P(f, s), required: (a.requiredFields || []).includes(f), hint: a.description };
      });
    }
    return catalog;
  }

  /** The control for one parameter (or one child of an object parameter), or null (it stays a plain box / the code box). */
  /** pdfs.bookmarks: title + page, and any bookmark can hold more bookmarks (up to 3 levels shown; deeper trees open as code). */
  function bookmarksSpec(def) {
    const base = fromSchema(def);
    if (!base) return null;
    const level = depth => {
      const item = { type: 'group', props: [...base.item.props] };
      if (depth < 3) item.props = item.props.concat([{ name: 'children', label: 'Bookmarks inside this one', type: 'rows', item: level(depth + 1).item, extras: false, required: false, itemLabel: 'bookmark' }]);
      return { type: 'rows', item, extras: base.extras, required: base.required, itemLabel: 'bookmark' };
    };
    return level(1);
  }
  function specFor(op, def, parent) {
    if (!def || def.studioKind || def.studioTextarea || def.studioZip) return null;
    const opId = op && op.id ? op.id : '';
    const keys = [opId + '.' + (parent ? parent + '.' : '') + def.name, '*.' + (parent ? parent + '.' : '') + def.name];
    for (const k of keys) if (Object.prototype.hasOwnProperty.call(OVERRIDES, k)) return OVERRIDES[k] ? clone(OVERRIDES[k]) : null;
    if (opId === 'pdfs.bookmarks' && def.name === 'bookmarks') return bookmarksSpec(def);
    if (/^ai\./.test(opId) && def.name === 'generation') return generationSpec();
    if (/^ai\./.test(opId) && def.name === 'labels' && def.type === 'array') return clone(NAMES('Label'));
    if (def.name === 'operations' && def.type === 'array') { const catalog = opsCatalog(op, def); return catalog ? { type: 'ops', catalog, required: Boolean(def.required), maxItems: def.maxItems } : null; }
    if (def.type === 'array' || (def.type === 'object' && parent)) { const s = fromSchema(def); if (s) { if (def.maxItems) s.maxItems = def.maxItems; return s; } }
    if (def.type === 'object' && !parent && !(def.properties && def.properties.length)) return null;
    return null;
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }

  // ------------------------------------------------------------------------------------------------ what has no form on purpose
  /** Parameters that stay a code box: nothing a form could say better than the code itself. */
  const CODE_ONLY = {
    'render.chart.spec': 'A Vega-Lite chart specification is a full programming-style document.',
    'images.transform.lut': 'A look-up table is 256 numbers per channel.',
  };

  const api = { specFor, parse, build, blank, blankItem, blankRow, autoType, humanize, tryJson, fromSchema, opsCatalog, OVERRIDES, CODE_ONLY, FILTER_OPS, FILTER_LABELS, SCHEMA_TYPES, SCHEMA_FORMATS, LEAF, DATA_OPS };
  global.DvxSpecs = global.StudioSpecs = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis);
