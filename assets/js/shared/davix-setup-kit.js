/**
 * DAVIX — setup wizard engine.
 *
 * The mechanism of the Davix H2I setup wizard (assets/js/modules/setup/wizard.js): a rail of steps, one step at a time, the answers saved at every
 * step so the person can leave and come back, a Review step that shows what will be made, and Finish, which makes it. Nothing on the site changes
 * until Finish. Each Davix plugin ships its own copy of this file and its own steps (window.DavixSetupSteps).
 *
 * A step is { id, label, icon, title, lead, render(ctx) -> html,
 *             load(ctx) -> Promise          (optional: data needed before the step is drawn),
 *             bind(scope, ctx)              (optional: after the step is drawn),
 *             valid(ctx) -> boolean         (optional: false keeps Next switched off),
 *             next(ctx) -> Promise<boolean> (optional: runs before leaving the step; false stays),
 *             actions: { name: function (ctx, element, event) } }
 * A control is tied to an answer by data-wz="group.name" (data-wz-type: bool, num or str); data-wz-if="group.name" shows a part only while that
 * answer is on (group.name=value: while it has that value); data-wz-choice="group.name" data-value="x" is one card of a choice;
 * data-wz-act="name" runs the step's action.
 *
 * Page data: window.DavixSetup = { ajax, nonce, action, state: {status, step, answers}, urls: {exit}, ctx: {...what the steps need} }.
 * Server: POST { action, nonce, op, data } -> wp_send_json_success( {...} ) / wp_send_json_error( { message } ).
 *   op "state"  {step, answers}  saves; op "review" {answers} -> { sections: [{title, items: [{label, text}]}], warnings: [{title, items}] };
 *   op "finish" {answers, mode}  makes it -> { title, text, items: [{label, text}], actions: [{label, url, primary}], hint };
 *   any other op belongs to the steps (they call ctx.call(op, data)).
 */
(function () {
  'use strict';

  var cfg = window.DavixSetup;
  var root = document.querySelector('[data-wz-root]');
  if (!cfg || !root || !window.DavixSetupSteps) { return; }

  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var qs = function (sel, scope) { return (scope || document).querySelector(sel); };
  var qsa = function (sel, scope) { return [].slice.call((scope || document).querySelectorAll(sel)); };

  /* ── talking to the server ───────────────────────────────────────── */
  function call(op, data) {
    var body = new FormData();
    body.append('action', cfg.action);
    body.append('nonce', cfg.nonce);
    body.append('op', op);
    body.append('data', JSON.stringify(data || {}));
    return fetch(cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.success) { return res.data || {}; }
      throw new Error(res && res.data && res.data.message ? res.data.message : 'Something went wrong. Please try again.');
    });
  }

  /* ── the small parts the steps are made of ───────────────────────── */
  function bindAttr(path, type) { return ' data-wz="' + path + '" data-wz-type="' + (type || 'str') + '"'; }

  function option(o) {
    return '<div class="dvx-wz-opt" data-wz-card="' + o.path + '"><label class="dvx-wz-opt__head">' +
      '<span class="dvx-wz-opt__icon dashicons ' + o.icon + '" aria-hidden="true"></span>' +
      '<span class="dvx-wz-opt__txt"><strong>' + esc(o.title) + '</strong><small>' + esc(o.text) + '</small></span>' +
      '<span class="dvs-switch"><input type="checkbox"' + bindAttr(o.path, 'bool') + ' aria-label="' + esc(o.title) + '" /><span class="dvs-switch-ui" aria-hidden="true"></span></span></label>' +
      (o.body ? '<div class="dvx-wz-opt__body" data-wz-if="' + o.path + '">' + o.body + '</div>' : '') + '</div>';
  }

  function choices(path, list) {
    return '<div class="dvx-wz-choices" role="radiogroup">' + list.map(function (c) {
      return '<button type="button" class="dvx-wz-choice" role="radio" data-wz-choice="' + path + '" data-value="' + esc(c.value) + '"' + (c.disabled ? ' disabled' : '') + '><span class="dvx-wz-choice__icon dashicons ' + c.icon + '" aria-hidden="true"></span>' +
        '<span class="dvx-wz-choice__txt"><strong>' + esc(c.title) + '</strong><small>' + esc(c.text) + '</small></span><span class="dvx-wz-choice__tick" aria-hidden="true"></span></button>';
    }).join('') + '</div>';
  }

  function field(label, hint, control) {
    return '<div class="dvx-wz-field"><label class="dvx-wz-field__label">' + esc(label) + '</label>' + control + (hint ? '<p class="dvx-wz-field__hint">' + esc(hint) + '</p>' : '') + '</div>';
  }
  function input(path, o) {
    o = o || {};
    return '<input type="' + (o.type || 'text') + '" class="dvx-input"' + bindAttr(path, o.num ? 'num' : 'str') + (o.placeholder ? ' placeholder="' + esc(o.placeholder) + '"' : '') + (o.maxlength ? ' maxlength="' + o.maxlength + '"' : '') + (o.min != null ? ' min="' + o.min + '"' : '') + (o.max != null ? ' max="' + o.max + '"' : '') + ' />';
  }
  function textarea(path, o) {
    o = o || {};
    return '<textarea class="dvx-textarea"' + bindAttr(path, 'str') + (o.rows ? ' rows="' + o.rows + '"' : '') + (o.placeholder ? ' placeholder="' + esc(o.placeholder) + '"' : '') + '></textarea>';
  }
  function range(path, min, max, step, unit) {
    return '<div class="dvx-wz-range"><input type="range" min="' + min + '" max="' + max + '" step="' + step + '"' + bindAttr(path, 'num') + ' aria-label="' + esc(path) + '" />' +
      '<input type="number" class="dvx-input" min="' + min + '" max="' + max + '" step="' + step + '"' + bindAttr(path, 'num') + ' />' + (unit ? '<span class="dvx-wz-unit">' + esc(unit) + '</span>' : '') + '</div>';
  }
  function select(path, map, first) {
    var keys = Array.isArray(map) ? map.map(function (m) { return m[0]; }) : Object.keys(map);
    var label = function (k) { return Array.isArray(map) ? map.filter(function (m) { return m[0] === k; })[0][1] : map[k]; };
    return '<select class="dvx-select"' + bindAttr(path, 'str') + '>' + (first !== undefined ? '<option value="">' + esc(first) + '</option>' : '') +
      keys.map(function (k) { return '<option value="' + esc(k) + '">' + esc(label(k)) + '</option>'; }).join('') + '</select>';
  }
  function check(path, label) {
    return '<label class="dvx-check"><input type="checkbox" class="dvx-checkbox"' + bindAttr(path, 'bool') + ' /> <span>' + esc(label) + '</span></label>';
  }
  function tip(text) { return '<p class="dvx-wz-tip"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><span>' + esc(text) + '</span></p>'; }
  function features(items) {
    return '<div class="dvx-wz-grid">' + items.map(function (i) {
      return '<div class="dvx-wz-feature"><span class="dvx-wz-feature__icon dashicons ' + i[0] + '" aria-hidden="true"></span><strong>' + esc(i[1]) + '</strong><small>' + esc(i[2]) + '</small></div>';
    }).join('') + '</div>';
  }
  function result(msg, ok, attr) { return '<p class="dvx-wz-result' + (msg ? (ok ? ' is-ok' : ' is-bad') : '') + '" role="status" aria-live="polite"' + (attr ? ' ' + attr : ' data-wz-result') + '>' + esc(msg || '') + '</p>'; }
  function status(title, text) { return '<div class="dvx-wz-status"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><div><strong>' + esc(title) + '</strong><small>' + esc(text) + '</small></div></div>'; }


  /* drop-downs with the Davix look (the browser's own list is never shown) */
  var openDd = null;
  function closeDd() {
    if (!openDd) { return; }
    openDd.menu.remove();
    openDd.trigger.setAttribute('aria-expanded', 'false');
    openDd = null;
  }
  function placeDd(d) {
    var r = d.trigger.getBoundingClientRect();
    var m = d.menu;
    m.style.minWidth = r.width + 'px';
    m.style.left = Math.round(r.left) + 'px';
    var h = m.offsetHeight, below = window.innerHeight - r.bottom - 8, above = r.top - 8;
    var down = h <= below || below >= above;
    m.style.maxHeight = Math.max(120, Math.min(280, down ? below : above)) + 'px';
    h = m.offsetHeight;
    m.style.top = Math.round(down ? r.bottom + 6 : r.top - 6 - h) + 'px';
  }
  function enhanceSelects(scope) {
    qsa('select.dvx-select', scope).forEach(function (sel) {
      if (sel.getAttribute('data-dd')) { return; }
      sel.setAttribute('data-dd', '1');
      sel.classList.add('dvx-dd-native');
      var wrap = document.createElement('div');
      wrap.className = 'dvx-dd';
      var trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'dvx-dd__trigger';
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');
      sel.parentNode.insertBefore(wrap, sel);
      wrap.appendChild(sel);
      wrap.appendChild(trigger);
      var label = function () {
        var o = sel.options[sel.selectedIndex];
        trigger.innerHTML = '<span class="dvx-dd__label">' + esc(o ? o.text : '') + '</span><span class="dvx-dd__arrow" aria-hidden="true"></span>';
      };
      label();
      sel.addEventListener('change', label);
      var open = function () {
        closeDd();
        var menu = document.createElement('ul');
        menu.className = 'dvx-dd__menu';
        menu.setAttribute('role', 'listbox');
        menu.tabIndex = -1;
        [].forEach.call(sel.options, function (o, i) {
          var li = document.createElement('li');
          li.className = 'dvx-dd__opt' + (i === sel.selectedIndex ? ' is-on' : '');
          li.setAttribute('role', 'option');
          li.setAttribute('aria-selected', String(i === sel.selectedIndex));
          li.setAttribute('data-i', String(i));
          li.textContent = o.text;
          menu.appendChild(li);
        });
        document.body.appendChild(menu);
        var d = { menu: menu, trigger: trigger, sel: sel };
        openDd = d;
        trigger.setAttribute('aria-expanded', 'true');
        placeDd(d);
        var cur = menu.querySelector('.is-on');
        if (cur) { cur.scrollIntoView({ block: 'nearest' }); }
        menu.addEventListener('mousedown', function (e) { e.preventDefault(); });
        menu.addEventListener('click', function (e) {
          var li = e.target.closest('.dvx-dd__opt');
          if (!li) { return; }
          sel.selectedIndex = Number(li.getAttribute('data-i'));
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          closeDd();
          trigger.focus();
        });
      };
      trigger.addEventListener('click', function () { if (openDd && openDd.trigger === trigger) { closeDd(); } else { open(); } });
      trigger.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          var n = sel.selectedIndex + (e.key === 'ArrowDown' ? 1 : -1);
          if (n >= 0 && n < sel.options.length) { sel.selectedIndex = n; sel.dispatchEvent(new Event('change', { bubbles: true })); }
        } else if (e.key === 'Escape') { closeDd(); }
      });
    });
  }
  document.addEventListener('mousedown', function (e) { if (openDd && !openDd.menu.contains(e.target) && !openDd.trigger.contains(e.target)) { closeDd(); } });
  window.addEventListener('resize', closeDd);
  window.addEventListener('scroll', function (e) { if (openDd && !openDd.menu.contains(e.target)) { closeDd(); } }, true);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDd(); } });

  var ui = { option: option, choices: choices, field: field, input: input, textarea: textarea, range: range, select: select, check: check, tip: tip, features: features, result: result, status: status, esc: esc, bind: bindAttr };

  /* ── state ───────────────────────────────────────────────────────── */
  var steps = window.DavixSetupSteps.steps.concat([reviewStep()]);
  var answers = cfg.state.answers || {};
  var step = Math.max(0, Math.min(steps.length - 1, Number(cfg.state.step) || 0));
  var reached = step;
  var finished = null;
  var reviewData = null;
  var saveTimer;

  var ctx = {
    answers: answers, cfg: cfg, ui: ui, call: call, esc: esc, data: cfg.ctx || {},
    get: get, set: set, root: root,
    redraw: function () { drawBody(); },
    rerender: function () { render(); },
    refresh: function () { refresh(qs('[data-wz-body]', root)); updateNext(); },
    result: function (msg, ok) {
      var el = qs('[data-wz-result]', root);
      if (el) { el.textContent = msg || ''; el.className = 'dvx-wz-result' + (msg ? (ok ? ' is-ok' : ' is-bad') : ''); }
    },
    busy: function (el, on) { if (el) { el.disabled = !!on; } },
    save: function (now) { return save(now); },
    updateNext: updateNext
  };

  function get(path) { var p = path.split('.'); return answers[p[0]] ? answers[p[0]][p[1]] : undefined; }
  function set(path, value) { var p = path.split('.'); answers[p[0]] = answers[p[0]] || {}; answers[p[0]][p[1]] = value; }

  function save(now) {
    clearTimeout(saveTimer);
    var run = function () { return call('state', { step: step, answers: answers }).catch(function () { /* saved at the next step */ }); };
    if (now) { return run(); }
    saveTimer = setTimeout(run, 700);
    return Promise.resolve();
  }

  /* ── controls ────────────────────────────────────────────────────── */
  function expr(e) {
    var p = e.split('=');
    var v = get(p[0]);
    return p.length > 1 ? String(v) === p[1] : !!v;
  }
  function refresh(scope) {
    qsa('[data-wz-if]', scope).forEach(function (el) { el.hidden = !expr(el.getAttribute('data-wz-if')); });
    qsa('[data-wz-card]', scope).forEach(function (el) { el.classList.toggle('is-on', !!get(el.getAttribute('data-wz-card'))); });
  }
  function paintRanges(scope) {
    qsa('.dvx-wz-range input[type=range]', scope).forEach(function (r) {
      var pct = (Number(r.value) - Number(r.min)) / (Number(r.max) - Number(r.min)) * 100;
      r.style.setProperty('--dvx-fill', Math.max(0, Math.min(100, pct)) + '%');
    });
  }
  function bindStep(scope) {
    qsa('[data-wz]', scope).forEach(function (el) {
      var path = el.getAttribute('data-wz');
      var type = el.getAttribute('data-wz-type');
      var v = get(path);
      if (type === 'bool') { el.checked = !!v; } else { el.value = v === undefined || v === null ? '' : String(v); }
      el.addEventListener(el.type === 'checkbox' || el.tagName === 'SELECT' ? 'change' : 'input', function () {
        var val = type === 'bool' ? el.checked : (type === 'num' ? (el.value === '' ? 0 : Number(el.value)) : el.value);
        set(path, val);
        qsa('[data-wz="' + path + '"]', scope).forEach(function (o) { if (o !== el && o.type !== 'checkbox') { o.value = String(val); } });
        paintRanges(scope);
        refresh(scope);
        updateNext();
        save(false);
        if (steps[step].onChange) { steps[step].onChange(path, ctx); }
      });
    });
    qsa('[data-wz-choice]', scope).forEach(function (btn) {
      var path = btn.getAttribute('data-wz-choice');
      var on = String(get(path)) === btn.getAttribute('data-value');
      btn.classList.toggle('is-on', on);
      btn.setAttribute('aria-checked', String(on));
      btn.addEventListener('click', function () {
        set(path, btn.getAttribute('data-value'));
        qsa('[data-wz-choice="' + path + '"]', scope).forEach(function (b) { var o = b === btn; b.classList.toggle('is-on', o); b.setAttribute('aria-checked', String(o)); });
        refresh(scope);
        updateNext();
        save(false);
        if (steps[step].onChange) { steps[step].onChange(path, ctx); }
      });
    });
    paintRanges(scope);
    refresh(scope);
    enhanceSelects(scope);
  }

  function updateNext() {
    var b = qs('[data-wz-next]', root);
    if (!b) { return; }
    var s = steps[step];
    b.disabled = !!(s.valid && !s.valid(ctx));
  }

  /* ── moving between steps ────────────────────────────────────────── */
  function go(n) {
    var dir = n >= step ? 1 : -1;
    n = Math.max(0, Math.min(steps.length - 1, n));
    // A step that has nothing to ask on this site (skipIf) is passed over, in both directions.
    while (n > 0 && n < steps.length - 1 && steps[n].skipIf && steps[n].skipIf(ctx)) { n += dir; }
    step = n;
    reached = Math.max(reached, step);
    save(true).then(function () { render(); window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }
  function next() {
    var s = steps[step];
    var b = qs('[data-wz-next]', root);
    if (b) { b.disabled = true; }
    Promise.resolve(s.next ? s.next(ctx) : true).then(function (ok) {
      if (!ok) { updateNext(); return; }
      if (step === steps.length - 1) { return; }
      go(step + 1);
    }).catch(function (err) { ctx.result(err.message, false); updateNext(); });
  }

  /* ── drawing ─────────────────────────────────────────────────────── */
  /* The number of a step among the steps that are shown (a step with nothing to ask is left out). */
  function shownNo(i) { var c = 0; for (var k = 0; k <= i; k++) { if (!(steps[k].skipIf && steps[k].skipIf(ctx) && k !== step)) { c++; } } return c; }
  function shownTotal() { return shownNo(steps.length - 1); }
  function railItem(s, i) {
    if (s.skipIf && s.skipIf(ctx) && i !== step) { return ''; }
    var state = i === step ? 'is-current' : (i < reached || (finished && i < steps.length) ? 'is-done' : '');
    var open = i <= reached && (!steps[i].gate || steps[i].gate(ctx));
    return '<li class="dvx-wz-step ' + state + '"><button type="button" ' + (open ? 'data-wz-goto="' + i + '"' : 'disabled') + ' aria-current="' + (i === step ? 'step' : 'false') + '">' +
      '<span class="dvx-wz-step__dot">' + (state === 'is-done' ? '<span class="dashicons dashicons-yes" aria-hidden="true"></span>' : shownNo(i)) + '</span><span class="dvx-wz-step__label">' + esc(s.label) + '</span></button></li>';
  }

  function drawBody() {
    var s = steps[step];
    var body = qs('[data-wz-body]', root);
    if (!body) { return; }
    var last = step === steps.length - 1;
    var draw = function () {
      body.innerHTML = s.render(ctx);
      bindStep(body);
      if (s.bind) { s.bind(body, ctx); }
      if (last) { bindReview(body); }
      updateNext();
    };
    if (s.load) {
      body.innerHTML = '<div class="dvx-wz-empty">' + esc(cfg.i18n && cfg.i18n.loading || 'Getting your setup ready…') + '</div>';
      s.load(ctx).then(draw, function (err) { body.innerHTML = '<p class="dvx-wz-help">' + esc(err.message) + '</p>'; });
    } else { draw(); }
  }

  function render() {
    if (finished) { root.innerHTML = successHtml(); return; }
    var s = steps[step];
    var t = cfg.i18n || {};
    var pct = Math.round(step / (steps.length - 1) * 100);
    var last = step === steps.length - 1;
    root.innerHTML = '<div class="dvx-wz__shell"><aside class="dvx-wz__rail" aria-label="' + esc(t.steps || 'Steps') + '"><div class="dvx-wz__brand"><span class="dashicons dashicons-superhero" aria-hidden="true"></span><strong>' + esc(t.setup || 'Setup') + '</strong></div>' +
      '<div class="dvx-wz__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '"><span style="width:' + pct + '%"></span></div>' +
      '<ol class="dvx-wz__steps">' + steps.map(railItem).join('') + '</ol></aside>' +
      '<section class="dvx-wz__main"><div class="dvx-wz__mobilebar"><span>' + esc((t.step || 'Step') + ' ' + shownNo(step) + ' ' + (t.of || 'of') + ' ' + shownTotal()) + '</span><span>' + esc(s.label) + '</span></div>' +
      '<header class="dvx-wz__head"><span class="dvx-wz__eyebrow"><span class="dashicons ' + s.icon + '" aria-hidden="true"></span> ' + esc((t.step || 'Step') + ' ' + shownNo(step) + ' ' + (t.of || 'of') + ' ' + shownTotal()) + '</span><h2>' + esc(s.title) + '</h2><p>' + esc(s.lead) + '</p></header>' +
      '<div class="dvx-wz__body" data-wz-body></div>' +
      '<footer class="dvx-wz__foot"><div class="dvx-wz__foot-left">' + (step > 0 ? '<button type="button" class="dvs-btn" data-wz-back>' + esc(t.back || 'Back') + '</button>' : '') + '</div>' +
      '<div class="dvx-wz__foot-right"><button type="button" class="dvx-wz__leave" data-wz-leave>' + esc(t.leave || 'Save and leave') + '</button>' +
      '<button type="button" class="dvs-save-button" data-wz-next>' + esc(last ? (t.finish || 'Finish setup') : (step === 0 ? (t.start || 'Let us start') : (s.nextLabel || t.next || 'Next'))) + '</button></div></footer></section></div>';
    drawBody();
  }

  root.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target : null;
    if (!t) { return; }
    var g = t.closest('[data-wz-goto]');
    if (g) { go(Number(g.getAttribute('data-wz-goto'))); return; }
    if (t.closest('[data-wz-back]')) { go(step - 1); return; }
    if (t.closest('[data-wz-leave]')) { save(true).then(function () { window.location.href = cfg.urls.exit; }); return; }
    var n = t.closest('[data-wz-next]');
    if (n) { if (step === steps.length - 1) { finish(n); } else { next(); } return; }
    var a = t.closest('[data-wz-act]');
    if (a) {
      var s = steps[step];
      var fn = s.actions && s.actions[a.getAttribute('data-wz-act')];
      if (fn) { e.preventDefault(); fn(ctx, a, e); }
    }
  });

  /* ── the last step ───────────────────────────────────────────────── */
  function reviewStep() {
    var t = cfg.i18n || {};
    return {
      id: 'review', label: t.reviewLabel || 'Review', icon: 'dashicons-yes-alt', title: t.reviewTitle || 'Review and finish',
      lead: t.reviewLead || 'This is what will be set up. Nothing has changed on your site yet: it happens when you press Finish.',
      load: function () { return call('review', { answers: answers }).then(function (res) { reviewData = res; }); },
      render: function () {
        var html = '';
        (reviewData.sections || []).forEach(function (sec) {
          html += '<div class="dvx-wz-sum"><h3>' + esc(sec.title) + '</h3><ul class="dvx-wz-list">' + (sec.items || []).map(function (i) {
            return '<li><span class="dashicons ' + esc(i.icon || 'dashicons-yes') + '" aria-hidden="true"></span><span><strong>' + esc(i.label) + '</strong>' + (i.text ? '<small>' + esc(i.text) + '</small>' : '') + '</span></li>';
          }).join('') + '</ul></div>';
        });
        (reviewData.warnings || []).forEach(function (w) {
          html += '<div class="dvx-wz-sum dvx-wz-sum--warn"><h3>' + esc(w.title) + '</h3><ul class="dvx-wz-list">' + (w.items || []).map(function (i) {
            return '<li><span class="dashicons dashicons-warning" aria-hidden="true"></span><span><strong>' + esc(i.label) + '</strong>' + (i.text ? '<small>' + esc(i.text) + '</small>' : '') + '</span></li>';
          }).join('') + '</ul></div>';
        });
        return html || '<p class="dvx-wz-help">' + esc(t.nothing || 'Nothing to set up.') + '</p>';
      }
    };
  }
  function bindReview(scope) { bindStep(scope); }

  function finish(btn) {
    var t = cfg.i18n || {};
    btn.disabled = true;
    btn.textContent = t.finishing || 'Setting up…';
    call('finish', { answers: answers }).then(function (res) {
      finished = res;
      render();
      window.scrollTo({ top: 0, behavior: 'smooth' });
      if (res.followup) { runFollowup(res.followup); }
    }).catch(function (err) { btn.disabled = false; btn.textContent = t.finish || 'Finish setup'; ctx.result(err.message, false); window.alert(err.message); });
  }

  // A job that goes on after Finish (for example building a search index): the server does a small part per call, this calls it until it says done.
  function runFollowup(job) {
    var box = qs('[data-wz-followup]', root);
    if (!box) { return; }
    var bar = qs('.dvx-wz-progress span', box), msg = qs('[data-wz-followup-msg]', box);
    var first = true;
    (function tick() {
      call(job.op, { first: first }).then(function (r) {
        first = false;
        var pct = r.total ? Math.round(r.indexed / r.total * 100) : (r.done ? 100 : 5);
        bar.style.width = Math.max(4, Math.min(100, pct)) + '%';
        msg.textContent = r.done ? (cfg.i18n && cfg.i18n.jobDone || 'Done.') : ((r.indexed || 0) + ' / ' + (r.total || '?'));
        if (!r.done) { setTimeout(tick, 150); }
      }).catch(function (err) { msg.textContent = err.message; msg.className = 'dvx-wz-result is-bad'; });
    })();
  }

  function successHtml() {
    var f = finished;
    return '<div class="dvx-wz-done"><span class="dvx-wz-done__tick dashicons dashicons-yes" aria-hidden="true"></span><h2>' + esc(f.title) + '</h2><p>' + esc(f.text) + '</p>' +
      (f.followup ? '<div class="dvx-wz-panel" data-wz-followup style="max-width:520px;margin:0 auto 22px;text-align:left"><strong>' + esc(f.followup.title) + '</strong><div class="dvx-wz-progress"><span></span></div><p class="dvx-wz-help" data-wz-followup-msg>…</p><p class="dvx-wz-help">' + esc(f.followup.text) + '</p></div>' : '') +
      ((f.items && f.items.length) ? '<ul class="dvx-wz-list">' + f.items.map(function (i) { return '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><span><strong>' + esc(i.label) + '</strong>' + (i.text ? '<small>' + esc(i.text) + '</small>' : '') + '</span></li>'; }).join('') + '</ul>' : '') +
      '<div class="dvx-wz-done__actions">' + (f.actions || []).map(function (a) { return '<a class="' + (a.primary ? 'dvs-save-button' : 'dvs-btn') + '" href="' + esc(a.url) + '">' + esc(a.label) + '</a>'; }).join('') + '</div>' +
      (f.hint ? '<p class="dvx-wz-done__hint">' + esc(f.hint) + '</p>' : '') + '</div>';
  }

  // leaving by the link at the top saves the answers first
  var exit = qs('[data-wz-exit]');
  if (exit) { exit.addEventListener('click', function (e) { e.preventDefault(); save(true).then(function () { window.location.href = exit.href; }); }); }

  render();
})();
