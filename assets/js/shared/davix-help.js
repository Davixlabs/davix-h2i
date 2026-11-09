/**
 * Davix shared Help tab: live search over the documentation index, the "copy system report" button.
 * Kept identical in every Davix plugin by tools/sync_shared.py. Markup comes from class-davix-help-kit.php.
 */
(function () {
  'use strict';

  var root = document.querySelector('.dvx-help');
  if (!root) { return; }
  var cfg = window.DavixHelpKit || { i18n: {} };
  var t = cfg.i18n || {};
  var q = root.querySelector('#dvx-help-q');
  var box = root.querySelector('#dvx-help-results');
  var toast = root.querySelector('#dvx-help-toast');
  var index = [];
  try { index = JSON.parse(root.querySelector('#dvx-help-index').textContent) || []; } catch (e) { index = []; }
  var docsUrl = root.getAttribute('data-docs-url') || '';
  var current = -1, timer;

  function say(msg) {
    if (!toast) { return; }
    toast.textContent = msg; toast.classList.add('is-on');
    clearTimeout(timer); timer = setTimeout(function () { toast.classList.remove('is-on'); }, 2600);
  }

  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function mark(text, words) {
    var out = esc(text);
    words.forEach(function (w) {
      if (w.length < 2) { return; }
      out = out.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig'), '<mark>$1</mark>');
    });
    return out;
  }

  function search(term) {
    var words = term.toLowerCase().split(/\s+/).filter(Boolean);
    var res = [];
    index.forEach(function (d) {
      var title = d.t.toLowerCase(), body = (d.x + ' ' + d.s).toLowerCase(), score = 0, ok = true;
      words.forEach(function (w) {
        var inT = title.indexOf(w) !== -1, inB = body.indexOf(w) !== -1;
        if (!inT && !inB) { ok = false; return; }
        score += inT ? (title.indexOf(w) === 0 ? 6 : 4) : 1;
      });
      if (ok) { res.push({ d: d, score: score }); }
    });
    res.sort(function (a, b) { return b.score - a.score; });
    return { words: words, hits: res.slice(0, 9), total: res.length };
  }

  function snippet(d, words) {
    var x = d.x || '';
    if (!x) { return d.s; }
    var at = -1;
    words.some(function (w) { at = x.toLowerCase().indexOf(w); return at !== -1; });
    var from = Math.max(0, at - 40);
    if (from > 0) { var sp = x.indexOf(' ', from); if (sp !== -1 && sp < at) { from = sp + 1; } }
    var end = from + 150;
    if (end < x.length) { var sp2 = x.lastIndexOf(' ', end); if (sp2 > from + 60) { end = sp2; } }
    return (from > 0 ? '… ' : '') + x.substring(from, end) + (end < x.length ? ' …' : '');
  }

  function render(term) {
    var words = term.toLowerCase().split(/\s+/).filter(Boolean);
    if (term.replace(/\s+/g, '').length < 2) { box.hidden = true; box.innerHTML = ''; current = -1; return; }
    var r = search(term);
    var html = '';
    if (!r.hits.length) {
      html = '<div class="dvx-none"><span>' + esc(t.none || 'Nothing matches that.') + '</span><a class="dvx-btn dvx-primary" href="' + esc(docsUrl) + '" target="_blank" rel="noopener noreferrer">' + esc(t.contact || 'Open the documentation') + '</a></div>';
    } else {
      r.hits.forEach(function (h, i) {
        html += '<div class="dvx-hitrow"><button type="button" class="dvx-hit" role="option" data-i="' + i + '"><b><i>' + esc(h.d.s) + '</i>' + mark(h.d.t, r.words) + '</b><span>' + mark(snippet(h.d, r.words), r.words) + '</span></button>' +
          (h.d.o && h.d.u ? '<a class="dvx-more" href="' + esc(h.d.u) + '" target="_blank" rel="noopener noreferrer">' + esc(t.more || 'Read more') + '</a>' : '') + '</div>';
      });
      if (r.total > r.hits.length) { html += '<div class="dvx-count">' + r.total + ' results</div>'; }
    }
    box.innerHTML = html;
    box.hidden = false;
    box._hits = r.hits;
    current = -1;
  }

  function open(hit) {
    var d = hit.d;
    box.hidden = true;
    if (d.f) {
      var el = document.getElementById(d.f);
      if (el) { el.open = true; el.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    }
    // A setting opens where it is in this WordPress; "Read more" next to it opens the page online.
    if (d.o) { location.href = d.o; return; }
    if (d.u) {
      if (/^https?:/i.test(d.u) && d.u.indexOf(location.origin) !== 0) { window.open(d.u, '_blank', 'noopener'); } else { location.href = d.u; }
    }
  }

  function focusHit(n) {
    var items = box.querySelectorAll('.dvx-hit');
    if (!items.length) { return; }
    current = (n + items.length) % items.length;
    items.forEach(function (el, i) { el.classList.toggle('is-on', i === current); });
    items[current].scrollIntoView({ block: 'nearest' });
  }

  // The clear button sits where the "/" hint used to be: it shows only while there is something to clear.
  var clear = root.querySelector('#dvx-help-clear');
  function syncClear() { if (clear) { clear.hidden = !q.value; } }
  if (clear) { clear.addEventListener('click', function () { q.value = ''; syncClear(); render(''); q.focus(); }); }
  q.addEventListener('input', function () { syncClear(); render(q.value); });
  q.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault(); // the Help tab can sit inside a settings form.
      if (current >= 0 && box._hits && box._hits[current]) { open(box._hits[current]); }
      else if (box._hits && box._hits.length === 1) { open(box._hits[0]); }
    } else if (e.key === 'ArrowDown') { e.preventDefault(); focusHit(current + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); focusHit(current - 1); }
    else if (e.key === 'Escape') { box.hidden = true; }
  });
  box.addEventListener('click', function (e) {
    var b = e.target.closest('.dvx-hit');
    if (b && box._hits) { open(box._hits[parseInt(b.getAttribute('data-i'), 10)]); }
  });
  document.addEventListener('click', function (e) { if (!root.querySelector('.dvx-search').contains(e.target)) { box.hidden = true; } });
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName) && !document.activeElement.isContentEditable && root.offsetParent) {
      e.preventDefault(); q.focus();
    }
  });
  q.addEventListener('focus', function () { if (q.value.replace(/\s+/g, '').length >= 2) { render(q.value); } });

  // Copy the system report: clipboard where allowed, selection as the fallback.
  var copy = root.querySelector('#dvx-help-copy');
  var report = root.querySelector('#dvx-help-report');
  if (copy && report) {
    copy.addEventListener('click', function () {
      var text = report.value;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () { say(t.copied || 'Copied.'); }, fallback);
      } else { fallback(); }
      function fallback() {
        try {
          report.classList.remove('dvx-sr'); report.removeAttribute('aria-hidden'); report.tabIndex = 0;
          report.select(); document.execCommand('copy');
          say(t.copied || 'Copied.');
        } catch (e) { say(t.blocked || 'Your browser blocked copying.'); }
        report.classList.add('dvx-sr'); report.setAttribute('aria-hidden', 'true'); report.tabIndex = -1;
      }
    });
  }

  // The tours list: a tour that ends (finished or skipped) shows as seen at once, and "Show every tour again" shows them all as not seen. No refresh.
  (function () {
    function mark(row, seen) {
      row.setAttribute('data-seen', seen ? '1' : '0');
      var small = row.querySelector('small');
      if (small) { small.textContent = seen ? (t.seen || 'Seen. Replay it') : (t.unseen || 'Not seen yet'); }
    }
    document.addEventListener('davix:tour-ended', function (e) {
      var id = e.detail && e.detail.id;
      if (!id) { return; }
      [].forEach.call(root.querySelectorAll('[data-tour]'), function (row) { if (row.getAttribute('data-tour') === id) { mark(row, true); } });
    });
    document.addEventListener('davix:tour-reset', function () {
      [].forEach.call(root.querySelectorAll('[data-tour]'), function (row) { mark(row, false); });
    });
  })();
})();
