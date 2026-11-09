/**
 * Davix shared guided tour (see includes/shared/tour/class-davix-tour-kit.php).
 * One script for every Davix plugin: window.DavixTourConfigs holds one entry per plugin that is active on the screen.
 * Public: DavixTour.start(slug, tourId), DavixTour.ids(slug).
 */
(function () {
  'use strict';

  var kit = window.DavixTourKit || { i18n: {} };
  var t = kit.i18n || {};
  var configs = window.DavixTourConfigs || [];
  // A tour that was just finished is also kept in this browser for a short while, so a quick reload never shows it again while the server is still saving.
  function localKey(slug) { return 'davix_tour_seen_' + slug; }
  function localSeen(slug) { try { return JSON.parse(window.localStorage.getItem(localKey(slug)) || '[]').filter(function (r) { return r && r.t > Date.now() - 600000; }); } catch (e) { return []; } }
  function rememberSeen(slug, id) { try { var l = localSeen(slug).filter(function (r) { return r.id !== id; }); l.push({ id: id, t: Date.now() }); window.localStorage.setItem(localKey(slug), JSON.stringify(l)); } catch (e) { /* no storage: the server copy is enough */ } }
  configs.forEach(function (c) { localSeen(c.slug).forEach(function (r) { if (c.seen.indexOf(r.id) === -1) { c.seen.push(r.id); } }); });
  if (!configs.length) { return; }

  var layer = null, hole, bubble, current = null, step = 0, steps = [], raf = 0, running = false, retry = 0, ro = null;

  function cfgOf(slug) { for (var i = 0; i < configs.length; i++) { if (configs[i].slug === slug) { return configs[i]; } } return null; }

  function save(slug, op, id, value) {
    var body = new URLSearchParams();
    body.set('action', 'davix_tour_save'); body.set('nonce', kit.nonce); body.set('slug', slug); body.set('op', op);
    if (id) { body.set('id', id); }
    if (typeof value !== 'undefined') { body.set('value', value); }
    try { fetch(kit.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body, keepalive: true }); } catch (e) { /* the tour still works without saving */ }
  }

  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text) { n.textContent = text; } return n; }

  function visible(n) { return !!(n && (n.offsetWidth || n.offsetHeight || n.getClientRects().length)); }

  /** The part of the screen a step talks about: a field's row, a card, or any selector. */
  function target(s) {
    var n = null;
    try {
      if (s.el) { n = s.el; } else if (s.f) {
        var inp = document.querySelector('[name="' + s.f + '"]:not([type="hidden"])') || document.querySelector('[name="' + s.f + '"]') || document.getElementById(s.f);
        n = inp && (inp.closest('tr, .dvs-settings-checkrow, .dsp-field') || inp.parentElement);
      } else if (s.c) {
        var hs = document.querySelectorAll('.dvs-settings-card h3, .davix-card h3, section h3');
        for (var i = 0; i < hs.length; i++) { if (hs[i].textContent.trim().toLowerCase() === s.c.toLowerCase() && visible(hs[i])) { n = hs[i].closest('section, .dvs-settings-card, .davix-card') || hs[i].parentElement; break; } }
      } else if (s.s) {
        var all = document.querySelectorAll(s.s);
        for (var j = 0; j < all.length; j++) { if (visible(all[j])) { n = all[j]; break; } }
      }
    } catch (e) { n = null; }
    return n && visible(n) ? n : null;
  }

  /** The whole part, label and control: the box of the element and of everything inside it. */
  function rectOf(n) {
    var r = n.getBoundingClientRect(), l = r.left, tp = r.top, rt = r.right, b = r.bottom, kids = n.querySelectorAll('*');
    for (var i = 0; i < Math.min(kids.length, 250); i++) {
      var k = kids[i]; if (!k.offsetWidth && !k.offsetHeight) { continue; }
      var c = k.getBoundingClientRect(); if (c.width < 1 || c.height < 1 || c.height > 1200 || c.bottom > r.bottom + 700 || c.top < r.top - 300) { continue; }
      if (c.left < l) { l = c.left; } if (c.top < tp) { tp = c.top; } if (c.right > rt) { rt = c.right; } if (c.bottom > b) { b = c.bottom; }
    }
    return { left: l, top: tp, right: rt, bottom: b, width: rt - l, height: b - tp };
  }
  var block, docLayer, shields = [], advanceTimer = 0, savedPad = '', spacer = null;
  function noScroll(e) { if (running && !(e.target.closest && e.target.closest('.dvt-bubble, textarea, select'))) { e.preventDefault(); } }
  function lock() { /* the page stays free: it can be scrolled while a tour runs */ }
  function unlock() { }

  function build() {
    layer = el('div', 'dvt');
    layer.setAttribute('role', 'dialog'); layer.setAttribute('aria-modal', 'true'); layer.setAttribute('aria-label', t.label || 'Guided tour');
    hole = el('div', 'dvt-hole');
    block = el('div', 'dvt-block');
    docLayer = el('div', 'dvt-doc');
    var skip = el('button', 'dvt-skip', t.skip || 'Skip tour'); skip.type = 'button';
    skip.addEventListener('click', function () { end(false); });
    bubble = el('div', 'dvt-bubble');
    (function () {
      var y0 = null;
      bubble.addEventListener('touchstart', function (e) { y0 = e.touches[0].clientY; }, { passive: true });
      bubble.addEventListener('touchend', function (e) {
        if (y0 === null) { return; }
        var dy = (e.changedTouches[0].clientY) - y0; y0 = null;
        if (dy > 45) { bubble.classList.add('is-collapsed'); } else if (dy < -45) { bubble.classList.remove('is-collapsed'); }
        queue();
      }, { passive: true });
      bubble.addEventListener('wheel', function (e) { if (window.innerWidth <= 600) { if (e.deltaY > 8) { bubble.classList.add('is-collapsed'); } else if (e.deltaY < -8) { bubble.classList.remove('is-collapsed'); } } }, { passive: true });
    })();
    docLayer.appendChild(hole);
    shields = []; for (var q = 0; q < 4; q++) { var sh = el('div', 'dvt-shield'); shields.push(sh); docLayer.appendChild(sh); }
    layer.appendChild(block); layer.appendChild(bubble);
    document.body.appendChild(docLayer); document.body.appendChild(layer);
  }

  function fill() {
    var s = steps[step], cfg = current.cfg;
    bubble.innerHTML = '';
    var grab = el('button', 'dvt-grab'); grab.type = 'button'; grab.setAttribute('aria-label', t.toggle || 'Show or hide the tour');
    grab.addEventListener('click', function () { bubble.classList.toggle('is-collapsed'); queue(); });
    bubble.appendChild(grab);
    var skipBtn = el('button', 'dvt-skip'); skipBtn.type = 'button'; skipBtn.setAttribute('aria-label', t.skip || 'Skip tour');
    skipBtn.appendChild(el('span', 'dvt-skip-t', t.skip || 'Skip tour')); skipBtn.appendChild(el('span', 'dvt-skip-x', '✕'));
    skipBtn.addEventListener('click', function () { end(false); });
    bubble.appendChild(skipBtn);
    var kick = el('p', 'dvt-kick', (t.step || 'Step %1$s of %2$s').replace('%1$s', step + 1).replace('%2$s', steps.length));
    var h = el('h4', 'dvt-title', s.title || '');
    var p = el('p', 'dvt-body', s.body || '');
    var nav = el('div', 'dvt-nav');
    var pips = el('div', 'dvt-pips');
    for (var i = 0; i < steps.length; i++) { pips.appendChild(el('i', i === step ? 'is-on' : '')); }
    var grp = el('div', 'dvt-grp');
    var back = el('button', 'dvt-btn', t.back || 'Back'); back.type = 'button'; back.style.visibility = step ? 'visible' : 'hidden';
    var next = el('button', 'dvt-btn dvt-primary', step === steps.length - 1 ? (t.done || 'Done') : (t.next || 'Next')); next.type = 'button';
    back.addEventListener('click', function () { go(-1); });
    next.addEventListener('click', function () { if (step === steps.length - 1) { end(true); } else { go(1); } });
    grp.appendChild(back); grp.appendChild(next);
    nav.appendChild(pips); nav.appendChild(grp);
    var lab = el('label', 'dvt-auto'); var cb = el('input'); cb.type = 'checkbox'; cb.checked = !cfg.auto;
    cb.addEventListener('change', function () { cfg.auto = !cb.checked; save(cfg.slug, 'auto', '', cfg.auto ? '1' : '0'); });
    lab.appendChild(cb); lab.appendChild(document.createTextNode(' ' + (t.auto || 'Do not start tours by themselves')));
    bubble.appendChild(kick); bubble.appendChild(h); if (s.body) { bubble.appendChild(p); }
    // A step can point to the place where the person gets what the field needs (a key, a token, an ID): one click, in a new tab.
    if (s.link && s.link[1]) {
      var lk = el('a', 'dvt-link', s.link[0] + ' ↗'); lk.href = s.link[1]; lk.target = '_blank'; lk.rel = 'noopener noreferrer';
      bubble.appendChild(lk);
    }
    if (!s.notry && s._node && s._node.querySelector('input:not([type="hidden"]), select, textarea')) { bubble.appendChild(el('p', 'dvt-try', t.tryit || 'Try it if you like. Nothing is saved until you press Save.')); } bubble.appendChild(nav); bubble.appendChild(lab);
    setTimeout(function () { next.focus({ preventScroll: true }); }, 0);
  }

  /** A part taller than the free area (a whole card) is lit only from its top, so it always fits beside or above the panel and never under it. */
  function cap(r) {
    var vw = document.documentElement.clientWidth, vh = window.innerHeight, bw = bubble ? bubble.offsetWidth : 360, bh = bubble ? bubble.offsetHeight : 300, max = vh * 0.6;
    if (vw <= 600 && bubble && bubble.classList.contains('is-collapsed')) { bh = 58; }
    if (vw <= 600 || r.width > vw - bw - 60) { max = Math.min(max, vh - bh - 120); }
    max = Math.max(max, 120);
    if (r.height > max) { r.height = max; r.bottom = r.top + max; }
    return r;
  }

  function place() {
    raf = 0;
    if (!layer || !current) { return; }
    var s = steps[step], n = s._node, vw = document.documentElement.clientWidth, vh = window.innerHeight, pad = 8, gap = 14, bw = bubble.offsetWidth, bh = bubble.offsetHeight, x, y, side = 'bottom';
    layer.classList.toggle('is-center', !n);
    if (!n) {
      hole.style.display = 'none'; block.style.display = 'block'; shields.forEach(function (sh) { sh.style.display = 'none'; });
      bubble.style.bottom = 'auto'; bubble.style.left = Math.max(12, (vw - bw) / 2) + 'px'; bubble.style.top = Math.max(12, (vh - bh) / 2) + 'px';
      bubble.removeAttribute('data-side');
      return;
    }
    var r = rectOf(n);
    // A part taller than most of the screen (a whole sidebar) is lit only from its top, so the ring never swallows the page around it.
    r = cap(r);
    hole.style.display = 'block';
    block.style.display = 'none';
    // Room under the page for the panel, so a part at the very end of the page can still be scrolled above it.
    if (!spacer) { spacer = el('div', 'dvt-spacer'); spacer.setAttribute('aria-hidden', 'true'); spacer.style.cssText = 'width:1px;pointer-events:none;'; document.body.appendChild(spacer); }
    spacer.style.height = (bh + 90) + 'px';
    var sx = window.pageXOffset, sy = window.pageYOffset, de = document.documentElement;
    var dw = Math.max(de.scrollWidth, vw), dh = Math.max(de.scrollHeight, vh);
    docLayer.style.width = dw + 'px'; docLayer.style.height = dh + 'px';
    var hl = r.left + sx - pad, ht = r.top + sy - pad, hw = r.width + pad * 2, hh = r.height + pad * 2;
    var rects = [[0, 0, dw, Math.max(0, ht)], [0, ht + hh, dw, Math.max(0, dh - ht - hh)], [0, ht, Math.max(0, hl), hh], [hl + hw, ht, Math.max(0, dw - hl - hw), hh]];
    shields.forEach(function (sh, i) { sh.style.display = 'block'; sh.style.left = rects[i][0] + 'px'; sh.style.top = rects[i][1] + 'px'; sh.style.width = rects[i][2] + 'px'; sh.style.height = rects[i][3] + 'px'; });
    hole.style.left = hl + 'px'; hole.style.top = ht + 'px'; hole.style.width = hw + 'px'; hole.style.height = hh + 'px';
    dock(r);
  }

  /**
   * The panel sits in a corner of the screen and never on top of the part it explains: bottom-left first, then bottom-right, top-left and
   * top-right (on a phone: the bottom sheet, or the top when the part is down there). The corner with the least overlap wins.
   */
  function dock(r) {
    var vw = document.documentElement.clientWidth, vh = window.innerHeight, bw = bubble.offsetWidth, bh = bubble.offsetHeight, m = 20, k = 14;
    bubble.removeAttribute('data-side');
    var top = false;
    if (vw <= 600) {
      bubble.style.top = 'auto';
      if (r && r.bottom > vh - bh - 8 && r.top > bh + 8) { top = true; }
      bubble.classList.toggle('dvt-at-top', top);
      return;
    }
    bubble.classList.remove('dvt-at-top');
    var spots = [[m, vh - m - bh], [vw - m - bw, vh - m - bh], [m, m], [vw - m - bw, m]], best = 0, bestA = Infinity;
    for (var i = 0; i < spots.length; i++) {
      var ox = Math.min(spots[i][0] + bw, r ? r.right + k : 0) - Math.max(spots[i][0], r ? r.left - k : 0);
      var oy = Math.min(spots[i][1] + bh, r ? r.bottom + k : 0) - Math.max(spots[i][1], r ? r.top - k : 0);
      var a = ox > 0 && oy > 0 ? ox * oy : 0;
      if (a < bestA) { bestA = a; best = i; }
      if (!a) { break; }
    }
    bubble.style.left = spots[best][0] + 'px'; bubble.style.top = spots[best][1] + 'px'; bubble.style.bottom = 'auto';
  }

  function queue() { if (!raf) { raf = requestAnimationFrame(place); } }

  /** Scroll so the part sits in the free area above the panel that is docked in the bottom-left corner. */
  function reveal(n, smooth) {
    // A part inside a scrolling area of its own (the block editor's sidebar): that area scrolls it into view.
    for (var sp = n.parentElement; sp && sp !== document.body && sp !== document.documentElement; sp = sp.parentElement) {
      if (sp.scrollHeight > sp.clientHeight + 4 && /(auto|scroll)/.test(getComputedStyle(sp).overflowY)) {
        var pr = sp.getBoundingClientRect(), nr = n.getBoundingClientRect();
        if (nr.top < pr.top + 10 || nr.bottom > pr.bottom - 10) { n.scrollIntoView({ block: 'center', behavior: smooth ? 'smooth' : 'instant' }); }
        break;
      }
    }
    // A part fixed to the screen (a floating button) does not move when the page scrolls: the panel moves aside instead (see dock).
    for (var fx = n; fx && fx !== document.body; fx = fx.parentElement) { if (getComputedStyle(fx).position === 'fixed') { return; } }
    var r = cap(rectOf(n)), vh = window.innerHeight, bh = bubble ? bubble.offsetHeight : 300, bw = bubble ? bubble.offsetWidth : 360;
    var narrow = window.innerWidth <= 600; if (narrow && bubble && bubble.classList.contains('is-collapsed')) { bh = 52; }
    var overlapsX = narrow || r.left < 20 + bw + 16;
    var top = 70, bottom = overlapsX ? vh - bh - 44 : vh - 70;
    if (bottom - top < r.height) { bottom = vh - 70; }
    var inView = r.top >= top && r.bottom <= bottom;
    if (inView) { return; }
    var want = Math.max(top, top + (bottom - top - r.height) / 2);
    var delta = r.top - want;
    if (Math.abs(delta) > 4) { window.scrollBy({ top: delta, behavior: smooth ? 'smooth' : 'instant' }); }
  }

  function show() {
    var s = steps[step];
    s._node = (s.f || s.c || s.s || s.el) ? target(s) : null;
    // A step can name a button that opens its part first (a side panel of a page builder): press it once, then look again.
    if ((s.f || s.c || s.s || s.el) && !s._node && s.open && !s._opened) {
      var opener = document.querySelector(s.open);
      if (opener) { s._opened = true; try { opener.click(); } catch (e) { /* the part is looked for anyway */ } setTimeout(function () { if (running && steps[step] === s) { show(); } }, 700); return; }
    }
    // A step whose part is not on the screen (a hidden option, a missing plugin) is skipped.
    if ((s.f || s.c || s.s || s.el) && !s._node) {
      if (step < steps.length - 1) { step++; show(); } else { end(true); }
      return;
    }
    fill();
    var touched = 0;
    if (s._node) { ['pointerdown', 'keydown', 'input'].forEach(function (ev) { s._node.addEventListener(ev, function (e) { if (e.isTrusted) { touched = Date.now(); } }, true); }); }
    if (s._node) { s._node.addEventListener('change', function adv(e) { if (Date.now() - touched < 1500 && running && steps[step] === s && step < steps.length - 1 && /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName)) { clearTimeout(advanceTimer); advanceTimer = setTimeout(function () { if (running && steps[step] === s) { go(1); } }, 700); } }); }
    if (s._node) {
      reveal(s._node, true);
    }
    place();
    // The screen may still be moving (hints being placed, images loading): follow the part for a moment.
    [60, 200, 450, 900, 1600].forEach(function (ms) { setTimeout(function () { if (running && steps[step] === s) { if (s._node) { reveal(s._node, false); } place(); } }, ms); });
  }

  function go(d) {
    var n = step + d;
    while (n >= 0 && n < steps.length && (steps[n].f || steps[n].c || steps[n].s || steps[n].el) && !target(steps[n]) && !(steps[n].open && document.querySelector(steps[n].open))) { n += d; }
    if (n < 0) { return; }
    if (n >= steps.length) { end(true); return; }
    step = n; show();
  }

  function start(slug, id, opts) {
    var cfg = cfgOf(slug); opts = opts || {};
    if (!cfg || !cfg.tours[id] || running) { return false; }
    var tour = cfg.tours[id];
    steps = (tour.steps || []).map(function (s) { return Object.assign({}, s); });
    if (!steps.length) { return false; }
    // A step can ask the block editor to open its sidebar first (the side boxes of a post live there).
    steps.forEach(function (st) { if (st.act === 'wp-editor-sidebar' && window.wp && window.wp.data) { try { window.wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/document'); } catch (e) { /* the box is found anyway when it is already visible */ } } });
    // The tour needs something to point at: wait a little when the screen is still drawing (editors load late).
    var needs = steps.some(function (s) { return s.f || s.c || s.s || s.el; });
    var floating = steps.some(function (s) { return !(s.f || s.c || s.s || s.el); }); // a step with nothing to point at needs no waiting
    if (needs && !floating && !steps.some(function (s) { return (s.f || s.c || s.s || s.el) && target(s); })) {
      if (retry++ < 12) { setTimeout(function () { start(slug, id, opts); }, 500); }
      return false;
    }
    retry = 0;
    running = true; current = { cfg: cfg, id: id }; step = 0;
    lock();
    build();
    document.addEventListener('keydown', keys, true);
    window.addEventListener('resize', queue); window.addEventListener('scroll', queue, true);
    if (window.ResizeObserver) { ro = new ResizeObserver(queue); ro.observe(document.body); }
    show();
    return true;
  }

  function end(finished) {
    if (!running) { return; }
    var cfg = current.cfg, id = current.id;
    running = false;
    document.removeEventListener('keydown', keys, true);
    window.removeEventListener('resize', queue); window.removeEventListener('scroll', queue, true);
    if (ro) { ro.disconnect(); ro = null; }
    if (layer && layer.parentNode) { layer.parentNode.removeChild(layer); }
    if (docLayer && docLayer.parentNode) { docLayer.parentNode.removeChild(docLayer); }
    if (spacer && spacer.parentNode) { spacer.parentNode.removeChild(spacer); } spacer = null;
    docLayer = null;
    layer = null; current = null; clearTimeout(advanceTimer); unlock();
    if (cfg.seen.indexOf(id) === -1) { cfg.seen.push(id); }
    rememberSeen(cfg.slug, id);
    save(cfg.slug, 'seen', id);
    var twin = cfg.alsoSeen && cfg.alsoSeen[id];
    if (twin && finished && cfg.seen.indexOf(twin) === -1) { cfg.seen.push(twin); save(cfg.slug, 'seen', twin); }
    document.dispatchEvent(new CustomEvent('davix:tour-ended', { detail: { slug: cfg.slug, id: id, finished: !!finished } }));
    // A finished tour hands over to the next plugin's tour of the same screen, if it has one that was not seen yet.
    if (finished) { setTimeout(maybeAuto, 1500); }
  }

  function keys(e) {
    if (!running) { return; }
    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); end(false); }
    else if (e.key === 'ArrowRight' || e.key === 'Enter') { if (e.target && /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) && !(bubble && bubble.contains(e.target))) { return; } e.preventDefault(); e.stopPropagation(); if (step === steps.length - 1) { end(true); } else { go(1); } }
    else if (e.key === 'ArrowLeft') { e.preventDefault(); e.stopPropagation(); go(-1); }
    else if (e.key === 'Tab' && bubble) {
      var f = bubble.querySelectorAll('button, input'); if (!f.length) { return; }
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  /** One tour step from a "?" mark: the row it sits in, its title and the first lines of its text (and its link, if it has one). */
  function stepFromMark(h, seen) {
    if (!visible(h)) { return null; }
    var row = h.closest('tr, .dvs-settings-checkrow, .dvs-switch, .dvs-settings-card, .davix-card') || h.parentElement;
    if (row && row.offsetHeight > 700) { row = h.closest('label, th, h2, h3, .dvs-panel-title-wrap, header') || h.parentElement; }
    if (!row || seen[row.__dvt] || !visible(row)) { return null; }
    var title = (h.getAttribute('data-hint-title') || (h.getAttribute('aria-label') || '').replace(/^Help:\s*/i, '')).trim();
    var rawBody = h.getAttribute('data-hint-body') || '';
    var lm = /\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/.exec(rawBody);
    var gm = /\[([^\]]+)\]\(getit:([^)]+)\)/.exec(rawBody);
    if (gm && window.DavixResolveGetIt) { var hitG = window.DavixResolveGetIt(gm[2], h); if (hitG) { lm = [gm[0], gm[1] + ': ' + hitG.label, hitG.url]; } }
    var body = rawBody.split(/\n{2,}/)[0].replace(/\[([^\]]+)\]\([^)]*\)/g, '$1').replace(/`/g, '').replace(/^(Example|Tip):.*/i, '').trim();
    if (!title || !body) { return null; }
    if (body.length > 260) { body = body.slice(0, 257).replace(/\s+\S*$/, '') + '…'; }
    row.__dvt = row.__dvt || Math.random(); seen[row.__dvt] = 1;
    return { el: row, title: title, body: body, link: lm ? [lm[1], lm[2]] : null };
  }

  /** A tour made from the "?" hint marks of the open screen: each option explained by the text the plugin already has for it. */
  function hintTour(cfg, id) {
    var scope = null, cands = [].slice.call(document.querySelectorAll('.davix-tab-panel.is-active, [role="tabpanel"].is-active'));
    cands.forEach(function (c) { var n = [].slice.call(c.querySelectorAll('.davix-hint')).filter(visible).length; if (n && (!scope || n > scope.n)) { scope = { el: c, n: n }; } });
    scope = scope ? scope.el : (cands[0] || document.querySelector('.davix-admin main, .davix-admin') || document.body);
    var out = [], seen = {};
    [].slice.call(scope.querySelectorAll('.davix-hint')).forEach(function (h) {
      if (out.length >= 8) { return; }
      var st = stepFromMark(h, seen);
      if (st) { out.push(st); }
    });
    if (!out.length) {
      // A screen without "?" marks (an overview): the screen itself and its cards, each with the first sentence under its heading.
      var ttl = scope.querySelector('.dvs-panel-title, h2');
      var desc = (window.DavixPanelDesc && window.DavixPanelDesc.map && window.DavixPanelDesc.map[id]) || '';
      var headTitle = ttl ? ttl.textContent.trim() : '';
      if (ttl && visible(ttl) && desc) { out.push({ el: ttl.closest('.dvs-panel-header, header') || ttl, title: headTitle, body: desc }); }
      [].slice.call(scope.querySelectorAll('.dvs-settings-card, .davix-card, section')).forEach(function (card) {
        if (out.length >= 6 || !visible(card) || card.offsetHeight > 900) { return; }
        var hd = card.querySelector('h3, h2, h4'); var para = card.querySelector('p, small');
        var txt = para ? para.textContent.trim().replace(/\s+/g, ' ') : '';
        if (!hd || !txt || txt.length < 25) { return; }
        if (!desc && !out.length && hd.textContent.trim() === headTitle) { /* the screen's own heading with its first sentence: the first step */ }
        out.push({ el: card, title: hd.textContent.trim(), body: txt.length > 240 ? txt.slice(0, 237).replace(/\s+\S*$/, '') + '...' : txt });
      });
    }
    return out.length ? { title: id, steps: out } : null;
  }

  function pageKey() { return (new URLSearchParams(location.search).get('page') || 'page').replace(/[^a-z0-9_-]/gi, ''); }

  /** The tour of the screen that is open: a tab panel that is active, or the tour the plugin names for this page. */
  function screenId(cfg) {
    if (cfg.autoTour) { return cfg.autoTour; }
    var prefixes = [].concat(cfg.panelPrefix || []);
    var panels = document.querySelectorAll('.davix-tab-panel.is-active, [role="tabpanel"].is-active');
    for (var i = 0; i < panels.length; i++) {
      var pid = panels[i].id || '';
      for (var k = 0; k < prefixes.length; k++) { if (pid.indexOf(prefixes[k]) === 0) { var rest = pid.slice(prefixes[k].length); return withState(cfg.hintTours ? pageKey() + '-' + rest : rest, panels[i]); } }
    }
    if (cfg.hintTours) {
      var q = new URLSearchParams(location.search);
      return withState(pageKey() + '-' + (q.get('subtab') || q.get('tab') || q.get('view') || 'main'), document);
    }
    return '';
  }

  /** A screen that looks different once the person is signed in (data-davix-state, see Davix_Tour_Kit::state_mark) has a tour for that look too. */
  function withState(id, root) {
    var marks = root && root.querySelectorAll ? root.querySelectorAll('[data-davix-state]') : [], st = '';
    for (var i = 0; i < marks.length && !st; i++) {
      var only = marks[i].getAttribute('data-davix-state-screen');
      if (only && id !== only && id.slice(-only.length - 1) !== '-' + only) { continue; }
      st = String(marks[i].getAttribute('data-davix-state') || '');
    }
    return st ? id + '--' + st : id;
  }

  function maybeAuto() {
    if (running || window.top !== window) { return; }
    if (document.querySelector('.dvx-wz, .dvx-wiz, #davix-setup-wizard')) { return; }
    configs.forEach(function (cfg) {
      if (running || !cfg.auto) { return; }
      var id = screenId(cfg);
      // The tour a screen always had comes first; the one for its signed-in look follows (see withState).
      var cut = id ? id.indexOf('--') : -1;
      if (cut > 0 && cfg.seen.indexOf(id.slice(0, cut)) === -1) {
        // A tour made from the hints of the screen as it is now already covers its signed-in look when that is how it was first seen.
        if (!cfg.tours[id]) { cfg.alsoSeen = cfg.alsoSeen || {}; cfg.alsoSeen[id.slice(0, cut)] = id; }
        id = id.slice(0, cut);
      }
      if (!id || cfg.seen.indexOf(id) !== -1) { return; }
      if (!cfg.tours[id] && cfg.hintTours) { var ht = hintTour(cfg, id); if (ht) { cfg.tours[id] = ht; } }
      if (cfg.tours[id]) { start(cfg.slug, id); }
    });
    // A feature that is off at first (a picker, a button next to the code fields) gets its tour when it is on and its part is on the screen.
    configs.forEach(function (cfg) {
      if (running || !cfg.auto) { return; }
      (cfg.featureTours || []).some(function (fid) {
        if (cfg.seen.indexOf(fid) !== -1 || !cfg.tours[fid]) { return false; }
        return start(cfg.slug, fid);
      });
    });
  }

  /**
   * The first time a person turns a switch on, the part it adds is explained: the switch itself (with the text of its "?" mark) and
   * the options that appeared because of it. Once per switch, never when the person turned tours off.
   */
  function slugOf(v) { return String(v || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60); }
  var beforeMarks = null;
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!e.isTrusted || !t || t.type !== 'checkbox' || !t.checked || running) { return; }
    if (t.closest('.dvt, .dvt-doc, .dvx-wz, .dvx-wiz, #davix-setup-wizard, .davix-nc-panel')) { return; }
    beforeMarks = [].slice.call(document.querySelectorAll('.davix-hint')).filter(visible);
    var before = beforeMarks;
    setTimeout(function () {
      var cfg = configs.filter(function (c) { return c.auto; })[0];
      if (!cfg || running || !t.checked) { return; }
      var key = slugOf(t.getAttribute('name') || t.id);
      if (!key) { return; }
      var id = 'on-' + key;
      if (cfg.seen.indexOf(id) !== -1) { return; }
      var seen = {}, steps = [];
      var row = t.closest('tr, .dvs-settings-checkrow, .dvs-field, .davix-field') || t.closest('.dvs-switch, label') || t.parentElement;
      var own = row && row.querySelector('.davix-hint');
      var ownStep = own ? stepFromMark(own, seen) : null;
      var fresh = [].slice.call(document.querySelectorAll('.davix-hint')).filter(function (h) { return visible(h) && before.indexOf(h) === -1 && !(row && row.contains(h)); });
      fresh.forEach(function (h) { if (steps.length < 5) { var s = stepFromMark(h, seen); if (s) { steps.push(s); } } });
      if (ownStep) { steps.unshift(ownStep); }
      if (!steps.length) { return; }
      steps.push({ title: (cfg.i18nSave && cfg.i18nSave.title) || 'Press Save', body: (cfg.i18nSave && cfg.i18nSave.body) || 'This option is kept when you press Save.' });
      cfg.tours[id] = { title: id, steps: steps };
      start(cfg.slug, id);
    }, 450);
  }, true);

  // A plugin that changes screens without loading a page (Davix H2I) says so, and the new screen gets its tour.
  document.addEventListener('davix:screen', function () { setTimeout(maybeAuto, 500); });

  // Replay link: ...&davix_tour=<id>
  function fromUrl() {
    var m = /[?&]davix_tour=([a-z0-9_-]+)/i.exec(location.search);
    if (!m) { return false; }
    var id = m[1], hit = false;
    configs.forEach(function (cfg) { if (!hit && cfg.tours[id]) { hit = start(cfg.slug, id, { force: true }); } });
    try { var u = new URL(location.href); u.searchParams.delete('davix_tour'); history.replaceState(null, '', u.toString()); } catch (e) { /* the address stays as it is */ }
    return true;
  }

  function init() {
    if (!fromUrl()) { setTimeout(maybeAuto, 900); }
    // A tab that opens without a reload starts its own tour the first time.
    var timer;
    new MutationObserver(function () { clearTimeout(timer); timer = setTimeout(maybeAuto, 500); }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class'] });
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-davix-tour-start]');
      if (!b) { return; }
      e.preventDefault();
      var parts = b.getAttribute('data-davix-tour-start').split(':');
      start(parts[0], parts[1], { force: true });
    });
    // Help tab controls: reset and the automatic switch.
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-davix-tour-reset]');
      if (!b) { return; }
      e.preventDefault();
      var cfg = cfgOf(b.getAttribute('data-davix-tour-reset')); if (!cfg) { return; }
      cfg.seen = []; cfg.auto = true; try { window.localStorage.removeItem(localKey(cfg.slug)); } catch (er) { /* nothing kept */ } save(cfg.slug, 'reset');
      document.dispatchEvent(new CustomEvent('davix:tour-reset', { detail: { slug: cfg.slug } }));
      b.textContent = b.getAttribute('data-done') || b.textContent;
    });
    document.addEventListener('change', function (e) {
      var c = e.target.closest && e.target.closest('[data-davix-tour-auto]');
      if (!c) { return; }
      var cfg = cfgOf(c.getAttribute('data-davix-tour-auto')); if (!cfg) { return; }
      cfg.auto = c.checked; save(cfg.slug, 'auto', '', cfg.auto ? '1' : '0');
    });
  }

  window.DavixTour = {
    start: function (slug, id) { return start(slug, id, { force: true }); },
    ids: function (slug) { var c = cfgOf(slug); return c ? Object.keys(c.tours) : []; },
    // For the automatic test: for each step, 'ok' (found and visible), 'hidden' (on the page but not shown, e.g. its switch is off) or 'missing'.
    check: function (slug, id) {
      var c = cfgOf(slug); if (!c || !c.tours[id]) { return null; }
      return c.tours[id].steps.map(function (s) {
        if (!(s.f || s.c || s.s || s.el)) { return 'ok'; }
        if (target(s)) { return 'ok'; }
        var any = null;
        try { any = s.f ? (document.querySelector('[name="' + s.f + '"]') || document.getElementById(s.f)) : (s.s ? document.querySelector(s.s) : null); } catch (e) { any = null; }
        if (s.c) { var hs = document.querySelectorAll('h3'); for (var i = 0; i < hs.length; i++) { if (hs[i].textContent.trim().toLowerCase() === s.c.toLowerCase()) { any = hs[i]; } } }
        return any ? 'hidden' : 'missing';
      });
    }
  };

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
