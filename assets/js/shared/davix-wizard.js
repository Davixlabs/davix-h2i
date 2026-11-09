/**
 * Davix shared guided setup: the steps, drawn from the data a plugin gives (see includes/shared/wizard/class-davix-wizard-kit.php).
 * Plain words, a "why we ask" and an "in plain words" box on every step, what the plugin found on the site, and a step for the settings
 * the person chose themselves (keep mine / use ours). The page itself (rail, saving, review, finish) is davix-setup-kit.js.
 */
(function () {
  'use strict';

  var cfg = window.DavixSetup || {};
  var cx = cfg.ctx || {};
  var def = cx.def || { steps: [] };
  var det = cx.detect || {};
  var mine = [], mineAsked = false;

  function why(ctx, text) { return text ? '<p class="dvx-wz-why"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span><span><strong>Why we ask.</strong> ' + ctx.ui.esc(text) + '</span></p>' : ''; }
  function plain(ctx, title, text) { return text ? '<details class="dvx-wz-explain"><summary>' + ctx.ui.esc(title || 'In plain words') + '</summary><p>' + ctx.ui.esc(text) + '</p></details>' : ''; }
  function facts(ctx, list) {
    return '<ul class="dvx-wz-list" style="margin:0 0 4px">' + list.map(function (i) {
      return '<li><span class="dashicons ' + ctx.ui.esc(i[0] || 'dashicons-yes') + '" aria-hidden="true"></span><span><strong>' + ctx.ui.esc(i[1]) + '</strong>' + (i[2] ? '<small>' + ctx.ui.esc(i[2]) + '</small>' : '') + (i[3] && i[3].length ? '<small class="dvx-wz-getit-row">' + i[3].map(function (l) { return '<a href="' + ctx.ui.esc(l[1]) + '" target="_blank" rel="noopener noreferrer">' + ctx.ui.esc(l[0]) + ' &#8599;</a>'; }).join(' ') + '</small>' : '') + '</span></li>';
    }).join('') + '</ul>';
  }
  function wrapIf(f, html) { return f.show_if ? '<div data-wz-if="a.' + f.show_if.replace(/^([a-z0-9_]+)/i, '$1') + '">' + html + '</div>' : html; }

  function fieldHtml(ctx, f) {
    var ui = ctx.ui, path = 'a.' + f.key, html = '';
    switch (f.type) {
      case 'toggle': html = ui.option({ path: path, icon: f.icon || 'dashicons-admin-generic', title: f.label, text: f.text || '' }); break;
      case 'choice': html = '<p class="dvx-wz-field__label">' + ui.esc(f.label) + '</p>' + (f.text ? '<p class="dvx-wz-help" style="margin:-6px 0 10px">' + ui.esc(f.text) + '</p>' : '') + ui.choices(path, (f.options || []).map(function (o) { return { value: o[0], icon: o[3] || 'dashicons-marker', title: o[1], text: o[2] || '' }; })); break;
      case 'select': html = ui.field(f.label, f.text || '', ui.select(path, (f.options || []).map(function (o) { return [o[0], o[1]]; }))); break;
      case 'number': html = ui.field(f.label, f.text || '', ui.input(path, { type: 'number', num: true })); break;
      case 'color': html = ui.field(f.label, f.text || '', '<div class="dvx-wz-color">' + ui.input(path, { type: 'color' }) + '<code data-wz-hex></code></div>'); break;
      case 'email': html = ui.field(f.label, f.text || '', ui.input(path, { type: 'email', maxlength: 120, placeholder: f.placeholder || '' })); break;
      case 'url': html = ui.field(f.label, f.text || '', ui.input(path, { type: 'url', maxlength: 300, placeholder: f.placeholder || 'https://' })); break;
      case 'note': html = '<div class="dvx-wz-panel"><strong>' + ui.esc(f.label || '') + '</strong>' + (f.text ? '<p class="dvx-wz-help" style="margin:4px 0 0">' + ui.esc(f.text) + '</p>' : '') + (f.link ? '<p style="margin:10px 0 0"><a class="dvs-btn" href="' + ui.esc(f.link[1]) + '" target="_blank" rel="noopener">' + ui.esc(f.link[0]) + '</a></p>' : '') + '</div>'; break;
      default: html = ui.field(f.label, f.text || '', ui.input(path, { maxlength: f.maxlength || 200, placeholder: f.placeholder || '' }));
    }
    // Where to get what the field needs (a key, a token, an ID): one click, in a new tab. The note type draws its own.
    if (f.link && f.link[1] && f.type !== 'note') {
      html += '<p class="dvx-wz-getit"><a href="' + ui.esc(f.link[1]) + '" target="_blank" rel="noopener noreferrer">' + ui.esc(f.link[0]) + ' &#8599;</a></p>';
    }
    return f.show_if ? '<div data-wz-if="a.' + f.show_if + '">' + html + '</div>' : html;
  }

  function verdict(ctx) {
    var v = det.verdict || {};
    if (!v.title) { return ''; }
    var cls = v.level === 'high' ? 'is-high' : (v.level === 'medium' ? 'is-medium' : 'is-low');
    return '<div class="dvx-wz-verdict ' + cls + '"><strong>' + ctx.ui.esc(v.title) + '</strong>' + (v.text ? '<p>' + ctx.ui.esc(v.text) + '</p>' : '') +
      (v.reasons && v.reasons.length ? '<ul class="dvx-wz-reasons">' + v.reasons.map(function (r) { return '<li>' + ctx.ui.esc(r) + '</li>'; }).join('') + '</ul>' : '') + '</div>';
  }

  function setReplace(ctx, key, use) {
    var list = ctx.answers.replace || (ctx.answers.replace = []);
    var at = list.indexOf(key);
    if (use && at === -1) { list.push(key); }
    if (!use && at !== -1) { list.splice(at, 1); }
    ctx.save(false);
  }

  var src = def.steps || [];
  var steps = src.map(function (s, i) {
    var step = { id: s.id, label: s.label || s.title, icon: s.icon || 'dashicons-admin-generic', title: s.title, lead: s.lead || '' };
    if (s.type === 'welcome') {
      step.render = function (ctx) {
        // The "settings you chose yourself" step is known from the start, so the rail and "Step 2 of N" never change while you go through.
        if (!mineAsked && src.some(function (x) { return x.type === 'mine'; })) {
          mineAsked = true;
          ctx.call('mine', { answers: ctx.answers }).then(function (r) { mine = r.items || []; if (ctx.rerender) { ctx.rerender(); } }, function () { /* asked again when the step before it is left */ });
        }
        return plain(ctx, s.explainTitle || 'What does it do?', s.explain) + (s.features && s.features.length ? ctx.ui.features(s.features) : '') + (s.tip ? ctx.ui.tip(s.tip) : '');
      };
    } else if (s.type === 'found') {
      step.render = function (ctx) {
        return verdict(ctx) + (det.facts && det.facts.length ? '<div class="dvx-wz-panel"><strong>What we can see</strong>' + facts(ctx, det.facts) + '</div>' : '') + plain(ctx, s.explainTitle || 'Why does this matter?', s.explain);
      };
    } else if (s.type === 'mine') {
      step.skipIf = function () { return !mine.length; };
      step.render = function (ctx) {
        var ui = ctx.ui, rep = ctx.answers.replace || [];
        return why(ctx, 'You, or someone else, changed these before. They may be there for a good reason.') +
          '<ul class="dvx-wz-mine">' + mine.map(function (m) {
            var use = rep.indexOf(m.key) !== -1;
            return '<li data-key="' + ui.esc(m.key) + '"><div><strong>' + ui.esc(m.label) + '</strong><small>Yours: ' + ui.esc(m.current) + ' &nbsp;&middot;&nbsp; Ours: ' + ui.esc(m.suggested) + '</small></div>' +
              '<div class="dvx-wz-seg" role="group" aria-label="' + ui.esc(m.label) + '"><button type="button" class="' + (use ? '' : 'is-on') + '" data-wz-act="keep" data-key="' + ui.esc(m.key) + '" aria-pressed="' + (!use) + '">Keep mine</button>' +
              '<button type="button" class="' + (use ? 'is-on' : '') + '" data-wz-act="use" data-key="' + ui.esc(m.key) + '" aria-pressed="' + use + '">Use ours</button></div></li>';
          }).join('') + '</ul>' + plain(ctx, 'Which should I choose?', 'If you do not remember changing it, "Use ours" is the safer start. If you changed it on purpose, press "Keep mine". Nothing is lost either way.');
      };
      step.actions = {
        keep: function (ctx, el) { setReplace(ctx, el.getAttribute('data-key'), false); ctx.redraw(); },
        use: function (ctx, el) { setReplace(ctx, el.getAttribute('data-key'), true); ctx.redraw(); }
      };
      step.title = s.title || 'You already chose some settings yourself';
      step.lead = s.lead || 'We will not change them behind your back. For each one, choose to keep yours or to use what we advise.';
    } else {
      step.render = function (ctx) {
        return why(ctx, s.why) + (s.fields || []).map(function (f) { return fieldHtml(ctx, f); }).join('') + (s.info ? ctx.ui.tip(s.info) : '') + plain(ctx, s.explainTitle || 'In plain words', s.explain);
      };
    }
    // the step before "Your settings" finds out whether there is anything to ask there
    var nextIsMine = src[i + 1] && src[i + 1].type === 'mine';
    if (nextIsMine) {
      step.next = function (ctx) { return ctx.call('mine', { answers: ctx.answers }).then(function (r) { mine = r.items || []; return true; }, function () { mine = []; return true; }); };
    }
    return step;
  });

  window.DavixSetupSteps = { steps: steps };
})();

  // The colour field shows its code next to the swatch (a dark colour is hard to see on a dark page).
  (function () {
    function paint() { [].forEach.call(document.querySelectorAll('[data-wz-hex]'), function (c) { var i = c.parentNode.querySelector('input[type="color"]'); if (i && c.textContent !== i.value) { c.textContent = i.value; } }); }
    document.addEventListener('input', function (e) { if (e.target && e.target.type === 'color') { paint(); } });
    if (window.MutationObserver) { new MutationObserver(paint).observe(document.body, { childList: true, subtree: true }); }
    paint();
  })();
