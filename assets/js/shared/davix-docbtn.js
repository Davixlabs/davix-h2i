/*
 * Documentation buttons, shared by every Davix plugin.
 *
 *  1. The book icon in the top right of each admin screen opens the page of the tab or sub-tab you are on. It changes at once when you
 *     switch tabs (no reload).
 *  2. The same icon is added next to the close (X) button of side panels, pop-ups and edit boxes that carry data-davix-doc="<key>".
 *
 * Which page a key opens comes from assets/links.json ("screens" group), printed by Davix_Links as window.DavixDocs:
 *     { screens: { "davix-forms/entries": "https://...", ... }, homes: { "davix-forms": "https://..." }, label: "Documentation" }
 * A key that is not listed uses its parent ("davix-forms/integration/slack" -> "davix-forms/integration" -> "davix-forms"), and when none
 * is listed the plugin's documentation home. Never added to the visitor chatbot on the public site.
 */
(function () {
  'use strict';
  if (window.DavixDocBtn) { return; } // another Davix plugin already loaded this file

  var TAB_ATTRS = ['data-dvs-tab', 'data-davix-tab', 'data-davix-main-tab', 'data-tab'];
  var SUB_ATTRS = ['data-subtab', 'data-astab', 'data-gstab', 'data-davix-subtab', 'data-email-subtab', 'data-stab', 'data-dvx-subtab', 'data-section'];
  var ACTIVE = '.davix-admin-nav-item.is-active, .davix-admin-nav-item.active, .nav-tab.nav-tab-active, .nav-tab.is-active, .davix-admin-subtab-strip a.is-active';
  var CLOSE = '.davix-webhook-modal__close, .dvs-modal-close, .dvs-drawer-close, .davix-forms-modal-x, .davix-seo-modal-close, .dvs-library-modal-close, .davix-offcanvas-close, #dseo-oc-close, .davix-clean-modal__close, [data-davix-doc-close], [aria-label*="lose" i]';
  var BOXES = {
    'dvs-content-snippets': 'davix-snippets/box',
    'davix-speed-box': 'davix-speed/box',
    'davix_site_hide': 'davix-ai-engine/box/site-search',
    'davix-seo-product-launcher': 'davix-seo/box',
    'davix-reply-mode': 'davix-reply/box',
    'davix-h2i-post': 'davix-h2i/box',
    'davix-pwa-slot': 'davix-pwa/box'
  };

  /* The maps printed by Davix_Links (window.DavixDocs) plus any a plugin adds to window.DavixDocsParts (Davix H2I and Davix Vault). */
  function data() {
    var d = window.DavixDocs || {};
    var out = { screens: {}, homes: {}, label: d.label || 'Documentation' };
    [d].concat(window.DavixDocsParts || []).forEach(function (part) {
      ['screens', 'homes'].forEach(function (k) {
        var o = (part && part[k]) || {};
        Object.keys(o).forEach(function (n) { if (!out[k][n]) { out[k][n] = o[n]; } });
      });
    });
    return out;
  }

  function seen(el) {
    return !!(el && (el.offsetWidth || el.offsetHeight || (el.getClientRects && el.getClientRects().length)));
  }

  /* The address for a key: the key itself, then its parents, then the plugin home. */
  function lookup(key, fallback) {
    var d = data();
    var parts = String(key || '').split('/').filter(Boolean);
    var first = parts[0] || '';
    while (parts.length) {
      var k = parts.join('/');
      if (d.screens[k]) { return d.screens[k]; }
      parts.pop();
    }
    if (d.homes[first]) { return d.homes[first]; }
    if (fallback) { return fallback; }
    var any = Object.keys(d.homes)[0];
    return any ? d.homes[any] : '';
  }

  function fromElement(el, attrs) {
    var i, v;
    for (i = 0; i < attrs.length; i++) {
      v = el.getAttribute(attrs[i]);
      if (v) { return v; }
    }
    return '';
  }

  /* A tab link without a data attribute still names its tab in its address (?tab=meta or #meta). */
  function fromHref(el) {
    var href = el.getAttribute('href') || '';
    var m = /[?&](?:tab|subtab|section|view|sub)=([a-z0-9_-]+)/i.exec(href);
    if (m) { return m[1]; }
    m = /#(?:davix-)?(?:tab-)?([a-z0-9_-]+)/i.exec(href);
    return m ? m[1] : '';
  }

  /* The key of the screen on view: page / tab / sub-tab / sub-sub-tab, read from the tabs that are active and visible. */
  function screenKey() {
    var page = '';
    try { page = new URLSearchParams(window.location.search).get('page') || ''; } catch (e) { page = ''; }
    if (!page) { return ''; }
    var parts = [page];
    var root = document.getElementById('wpbody-content') || document;
    var nodes = root.querySelectorAll(ACTIVE);
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      if (!seen(el)) { continue; }
      var v = fromElement(el, TAB_ATTRS) || fromElement(el, SUB_ATTRS) || fromHref(el);
      v = String(v).toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');
      if (v && parts[parts.length - 1] !== v) { parts.push(v); }
    }
    return parts.join('/');
  }

  function bookIcon() {
    var s = document.createElement('span');
    s.className = 'dashicons dashicons-book';
    s.setAttribute('aria-hidden', 'true');
    return s;
  }

  function makeButton(label) {
    var a = document.createElement('a');
    a.className = 'davix-doc-btn';
    a.target = '_blank';
    a.rel = 'noopener noreferrer';
    a.title = label;
    a.setAttribute('aria-label', label);
    a.appendChild(bookIcon());
    return a;
  }

  /* 1. The header icon of the admin screens. */
  function updateHeader() {
    var links = document.querySelectorAll('a.davix-admin-header-link:not(.davix-admin-header-cta)');
    if (!links.length) { return; }
    var key = screenKey();
    for (var i = 0; i < links.length; i++) {
      var a = links[i];
      if (!a.querySelector('.dashicons-book')) { continue; }
      if (!a.hasAttribute('data-davix-home')) { a.setAttribute('data-davix-home', a.getAttribute('href') || ''); }
      var home = a.getAttribute('data-davix-home');
      var url = lookup(key, home);
      // The screen's own home (set by the page) wins over another plugin's home when nothing is listed for the screen.
      var d = data();
      var listed = false;
      var parts = key.split('/');
      while (parts.length) { if (d.screens[parts.join('/')]) { listed = true; break; } parts.pop(); }
      if (!listed && home) { url = home; }
      if (url && a.getAttribute('href') !== url) { a.setAttribute('href', url); }
      a.setAttribute('data-davix-doc-key', key);
    }
  }

  /* 2. Panels, pop-ups and edit boxes. */
  function homeOfPage() {
    var a = document.querySelector('a.davix-admin-header-link[data-davix-home]');
    return a ? a.getAttribute('data-davix-home') : '';
  }

  /* A panel can bring its own documentation home (data-davix-doc-home); otherwise the home of the screen on view. */
  function homeOf(root) {
    return root.getAttribute('data-davix-doc-home') || homeOfPage();
  }

  function place(root, btn) {
    var named = root.getAttribute('data-davix-doc-after');
    var close = (named && root.querySelector(named)) || root.querySelector(CLOSE);
    if (close && close.parentNode) {
      close.parentNode.insertBefore(btn, close);
      return true;
    }
    var into = root.querySelector('[data-davix-doc-into]');
    if (into) {
      into.appendChild(btn);
      return true;
    }
    return false;
  }

  function slug(v) {
    return String(v || '').toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');
  }

  /* A panel with tabs (Image, Write, Analyze ... / Overview, Meta ...) has one page per tab: key + "/" + the tab on view. */
  function rootKey(root) {
    var key = root.getAttribute('data-davix-doc') || '';
    var tabs = root.querySelectorAll('[role="tab"][aria-selected="true"], .dvs-drawer-tabs .is-active, .dvs-drawer-tabs .active');
    for (var i = 0; i < tabs.length; i++) {
      var el = tabs[i];
      if (!seen(el)) { continue; }
      var id = fromElement(el, TAB_ATTRS.concat(['data-dvx-tab', 'data-davix-h2i-tab', 'data-module'])) ||
        ((/-tab-([a-z0-9_-]+)$/i.exec(el.id || '') || [])[1]) || el.textContent;
      id = slug(id);
      if (id) { return key + '/' + id; }
    }
    return key;
  }

  function addTo(root) {
    if (root.__davixDoc) {
      var cur = rootKey(root);
      if (root.__davixDoc.key !== cur) {
        root.__davixDoc.key = cur;
        root.__davixDoc.btn.setAttribute('href', lookup(cur, homeOf(root)));
        root.__davixDoc.btn.setAttribute('data-davix-doc-key', cur);
      }
      return;
    }
    var key = rootKey(root);
    if (!key || root.closest('.davix-chat-widget, .davix-chatbot-root, #davix-chatbot-root')) { return; }
    var url = lookup(key, homeOf(root));
    if (!url) { return; }
    var btn = makeButton(data().label);
    btn.setAttribute('href', url);
    btn.setAttribute('data-davix-doc-key', key);
    if (place(root, btn)) {
      root.__davixDoc = { key: key, btn: btn };
    }
  }

  function addToBox(box, key) {
    if (box.__davixDoc) { return; }
    var actions = box.querySelector('.postbox-header .handle-actions');
    if (!actions) { return; }
    var url = lookup(key, '');
    if (!url) { return; }
    var btn = makeButton(data().label);
    btn.setAttribute('href', url);
    actions.insertBefore(btn, actions.firstChild);
    box.__davixDoc = { key: key, btn: btn };
  }

  /* Block-editor sidebar panels (React): selector -> key and where the button goes. */
  var PANELS = [
    { sel: '.components-panel__body.davix-reply-panel', key: 'davix-reply/box', into: '.components-panel__body-title' }
  ];

  function addToPanel(panel, def) {
    if (panel.__davixDoc) { return; }
    var into = panel.querySelector(def.into);
    var url = lookup(def.key, '');
    if (!into || !url) { return; }
    var btn = makeButton(data().label);
    btn.setAttribute('href', url);
    btn.classList.add('davix-doc-btn--panel');
    into.appendChild(btn);
    panel.__davixDoc = { key: def.key, btn: btn };
  }

  function scan() {
    updateHeader();
    PANELS.forEach(function (def) {
      var list = document.querySelectorAll(def.sel);
      for (var j = 0; j < list.length; j++) { addToPanel(list[j], def); }
    });
    var roots = document.querySelectorAll('[data-davix-doc]');
    for (var i = 0; i < roots.length; i++) { addTo(roots[i]); }
    Object.keys(BOXES).forEach(function (id) {
      var box = document.getElementById(id);
      if (box && box.classList.contains('postbox')) { addToBox(box, BOXES[id]); }
    });
  }

  var queued = false;
  function soon() {
    if (queued) { return; }
    queued = true;
    var run = window.requestAnimationFrame || function (f) { return window.setTimeout(f, 30); };
    run(function () { queued = false; scan(); });
  }

  function start() {
    scan();
    if (window.MutationObserver) {
      new MutationObserver(soon).observe(document.documentElement, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['class', 'aria-selected', 'hidden', 'data-davix-doc']
      });
    }
    window.addEventListener('hashchange', soon);
    window.addEventListener('popstate', soon);
    document.addEventListener('click', function () { window.setTimeout(soon, 0); }, true);
  }

  window.DavixDocBtn = { scan: scan, lookup: lookup, screenKey: screenKey };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
