/* Ported from the Davix H2I app (assets/js/davix-h2i-hints.js), so the "?" and its popover are the same here as in Studio. The plugin's change: a hint button
 * may carry data-hint-def (the contract's description of a parameter); its text is then written by the same StudioHelp that Studio uses.
/*
 * Davix H2I hints -- the small "?" next to a label that opens a short explanation.
 *
 *   DavixH2IUI.hint({ title, body, example, tip })  -> HTML string for the button (drop it next to any label)
 *   <button class="hint-btn" data-hint-title="..." data-hint-body="..."></button>   (the same, written by hand)
 *
 * One popover for the whole page: hover (mouse) or tap/click/keyboard-focus opens it; moving the mouse away, clicking
 * outside, Esc or scrolling closes it (no close button). It is positioned inside the viewport (above or below the button), never clipped by a scrolling panel,
 * and everything is inserted as TEXT (escaped) -- hint content never becomes markup.
 *
 * Body text: blank line = new paragraph; `code` becomes inline code; lines starting with "- " become a list.
 */
(function (global) {
  'use strict';

  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const QUESTION = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg>';

  /** HTML for the hint button. `label` names what it explains (for screen readers). */
  function hint(o) {
    if (!o) return '';
    const spec = typeof o === 'string' ? { body: o } : o;
    if (!spec.body && !spec.title && !spec.example && !spec.tip) return '';
    const attrs = ['title', 'body', 'example', 'tip', 'def', 'label'].filter(k => spec[k]).map(k => ' data-hint-' + k + '="' + esc(spec[k]) + '"').join('');
    const label = spec.label || spec.title || 'More information';
    return '<button type="button" class="hint-btn davix-hint" aria-label="Help: ' + esc(label) + '" aria-haspopup="dialog"' + attrs + '>' + QUESTION + '</button>';
  }

  // "text with `code` and\n\n- list" -> safe HTML
  function formatBody(text) {
    return String(text || '').split(/\n{2,}/).map(block => {
      const lines = block.split('\n').map(l => l.trim()).filter(Boolean);
      if (!lines.length) return '';
      const inline = t => esc(t).replace(/`([^`]+)`/g, '<code>$1</code>');
      if (lines.every(l => /^[-*] /.test(l))) return '<ul>' + lines.map(l => '<li>' + inline(l.slice(2)) + '</li>').join('') + '</ul>';
      return '<p>' + lines.map(inline).join('<br>') + '</p>';
    }).join('');
  }

  let pop = null, owner = null, openTimer = null, closeTimer = null, pinned = false;

  function build(btn) {
    const d = Object.assign({}, btn.dataset);
    if (d.hintDef && global.StudioHelp) {
      try {
        const def = JSON.parse(d.hintDef);
        const h = global.StudioHelp.paramHint(def, d.hintLabel || '');
        d.hintTitle = h.title; d.hintBody = h.body; d.hintExample = h.example || '';
      } catch (e) { /* the plain text stays */ }
    }
    const el = document.createElement('div');
    el.className = 'hint-pop';
    el.setAttribute('role', 'dialog');
    el.id = 'pl-hint-pop';
    el.innerHTML =
      '<span class="hint-arrow" aria-hidden="true"></span><div class="hint-scroll">' +
      (d.hintTitle ? '<div class="hint-title">' + esc(d.hintTitle) + '</div>' : '') +
      (d.hintBody ? '<div class="hint-body">' + formatBody(d.hintBody) + '</div>' : '') +
      (d.hintExample ? '<div class="hint-example"><span>Example</span><code>' + esc(d.hintExample) + '</code></div>' : '') +
      (d.hintTip ? '<div class="hint-tip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.6 10.8c.6.5 1.1 1.2 1.1 2V16h5v-.2c0-.8.5-1.5 1.1-2A6 6 0 0 0 12 3z"/></svg><span>' + esc(d.hintTip) + '</span></div>' : '') + '</div>';
    return el;
  }

  function place() {
    if (!pop || !owner) return;
    const gap = 10, margin = 10;
    const vw = document.documentElement.clientWidth, vh = window.innerHeight;
    const b = owner.getBoundingClientRect();
    pop.style.maxWidth = Math.min(340, vw - margin * 2) + 'px';
    pop.style.left = '0px'; pop.style.top = '0px';
    const r = pop.getBoundingClientRect();
    const bar = document.getElementById('wpadminbar');
    const band = window.DvxBand ? window.DvxBand(owner) : { top: bar ? Math.round(bar.getBoundingClientRect().bottom) : 0, bottom: vh };
    const below = band.bottom - b.bottom - gap, above = b.top - band.top - gap;
    const placeBelow = r.height <= below || below >= above;
    const maxH = Math.max(120, (placeBelow ? below : above) - margin);
    pop.style.maxHeight = maxH + 'px';
    const scroller = pop.querySelector('.hint-scroll');
    if (scroller) scroller.style.maxHeight = (maxH - 30) + 'px';
    const h = Math.min(r.height, maxH);
    let left = b.left + b.width / 2 - r.width / 2;
    left = Math.max(margin, Math.min(left, vw - r.width - margin));
    const top = placeBelow ? b.bottom + gap : b.top - gap - h;
    pop.style.left = Math.round(left) + 'px';
    pop.style.top = Math.round(Math.max(band.top + margin / 2, top)) + 'px';
    pop.dataset.side = placeBelow ? 'below' : 'above';
    const arrow = pop.querySelector('.hint-arrow');
    if (arrow) arrow.style.left = Math.round(Math.max(14, Math.min(r.width - 14, b.left + b.width / 2 - left))) + 'px';
  }

  let openedAt = 0;
  function open(btn) {
    // a mark that is scrolled out of view, or under the admin bar, does not open anything
    const rect = btn.getBoundingClientRect(), bar = document.getElementById('wpadminbar');
    if (rect.bottom <= (bar ? bar.getBoundingClientRect().bottom : 0) || rect.top >= window.innerHeight || !rect.width) return;
    openedAt = Date.now();
    clearTimeout(closeTimer); clearTimeout(openTimer);
    if (owner === btn && pop) return;
    close(true);
    owner = btn;
    pop = build(btn);
    document.body.appendChild(pop);
    btn.setAttribute('aria-expanded', 'true');
    btn.setAttribute('aria-describedby', 'pl-hint-pop');
    place();
    requestAnimationFrame(() => pop && pop.classList.add('show'));
    pop.addEventListener('mouseenter', () => clearTimeout(closeTimer));
    pop.addEventListener('mouseleave', () => { if (!pinned) scheduleClose(250); });
  }

  function close(immediate) {
    clearTimeout(openTimer); clearTimeout(closeTimer);
    if (owner) { owner.removeAttribute('aria-expanded'); owner.removeAttribute('aria-describedby'); }
    if (pop) { const p = pop; if (immediate) p.remove(); else { p.classList.remove('show'); setTimeout(() => p.remove(), 120); } }
    pop = null; owner = null; pinned = false;
  }
  function scheduleClose(ms) { clearTimeout(closeTimer); closeTimer = setTimeout(() => close(), ms); }

  const canHover = () => window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const btnOf = t => (t && t.closest ? t.closest('.hint-btn') : null);

  document.addEventListener('mouseover', e => {
    const btn = btnOf(e.target);
    if (!btn || !canHover()) return;
    clearTimeout(closeTimer);
    clearTimeout(openTimer);
    openTimer = setTimeout(() => open(btn), 140);
  });
  document.addEventListener('mouseout', e => {
    const btn = btnOf(e.target);
    if (!btn || !canHover()) return;
    clearTimeout(openTimer);
    if (!pinned) scheduleClose(250);
  });
  document.addEventListener('click', e => {
    const btn = btnOf(e.target);
    if (btn) {
      e.preventDefault(); e.stopPropagation();
      // a click keeps it open (also when the mouse had opened it) until the next click outside or on this mark
      if (owner === btn && pop && pinned) close();
      else { open(btn); pinned = true; clearTimeout(closeTimer); }
      return;
    }
    if (pop && !pop.contains(e.target)) close();
  }, true);
  document.addEventListener('focusin', e => { const btn = btnOf(e.target); if (btn && !canHover() && !pop) open(btn); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && pop) { const o = owner; close(); if (o) o.focus(); } });
  window.addEventListener('resize', () => { if (pop) place(); });
  // the pop-up never follows the page: any scroll of the page (not of the pop-up itself) hides it
  window.addEventListener('scroll', e => { if (!pop || pop.contains(e.target)) return; if (Date.now() - openedAt > 150) close(true); }, true);

  // A hint mark always stays on the same row as its label: the last word of the label and the mark are kept together, so a label that wraps never leaves the mark alone on a line.
  function keepOnRow() {
    document.querySelectorAll('.hint-btn:not([data-kept])').forEach(btn => {
      btn.setAttribute('data-kept', '1');
      const parent = btn.parentElement;
      if (!parent || parent.classList.contains('hint-keep')) return;
      const disp = getComputedStyle(parent).display;
      if (disp.indexOf('flex') >= 0 || disp.indexOf('grid') >= 0) return;   // the items of a flex row never wrap apart, and a text item would lose its trailing space
      const prev = btn.previousSibling;
      if (!prev || prev.nodeType !== 3) return;
      const m = /^([\s\S]*?)(\S+)\s*$/.exec(prev.textContent);
      if (!m) return;
      const wrap = document.createElement('span');
      wrap.className = 'hint-keep';
      wrap.style.whiteSpace = 'nowrap';
      prev.textContent = m[1];
      parent.insertBefore(wrap, btn);
      wrap.appendChild(document.createTextNode(m[2] + ' '));
      wrap.appendChild(btn);
    });
  }
  let keepQueued = false;
  const queueKeep = () => { if (!keepQueued) { keepQueued = true; requestAnimationFrame(() => { keepQueued = false; keepOnRow(); }); } };
  if (window.MutationObserver) {
    const start = () => { keepOnRow(); new MutationObserver(queueKeep).observe(document.body, { childList: true, subtree: true }); };
    if (document.body) start(); else document.addEventListener('DOMContentLoaded', start);
  }

  global.DavixH2IUI = global.DavixH2IUI || {};
  global.Dvx && (global.Dvx.hint = hint);
  global.DavixH2IUI.hint = hint;
  global.DavixH2IUI.closeHint = () => close(true);
})(window);
