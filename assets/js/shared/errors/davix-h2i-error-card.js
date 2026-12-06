/*
 * DavixH2IErrors: shows an error so that anybody can understand it. One look for Studio, the customer portal and the admin portal:
 * what happened, the exact message, why, what to do, helpful buttons (upgrade, renew, usage, keys, support ...) and, folded away,
 * the technical details for developers and support. The words come from DavixH2IErrorHelp (davix-h2i-error-help*.js).
 *
 *   DavixH2IErrors.html(err, { lead: 'Resize failed.' })   the card, as HTML, for a banner or an empty list
 *   DavixH2IErrors.describe(err)                           the same facts as data
 *   DavixH2IErrors.remember(err) / recall(message)         lets a pop-up that is given only the message show the explanation too
 */
(function (global) {
  'use strict';

  var Help = global.DavixH2IErrorHelp || (typeof require === 'function' ? require('./davix-h2i-error-help.js') : null);
  var esc = function (v) { return String(v === undefined || v === null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  // the button of each action: its words, and where it goes when the server named no address of its own
  var BUTTONS = {
    upgrade: { label: 'See plans and upgrade' },
    renew: { label: 'Renew your plan' },
    usage: { label: 'See your usage', url: '/dashboard/#usage' },
    keys: { label: 'Manage API keys', url: '/dashboard/#keys' },
    jobs: { label: 'See your jobs', url: '/dashboard/#jobs' },
    signin: { label: 'Sign in', url: '/studio/' },
    docs: { label: 'Read the documentation' },
    support: { label: 'Get help' },
    reload: { label: 'Reload the page', reload: true },
  };
  // For these the server's own sentence (English, written for developers) says nothing the explanation does not already say in the
  // person's language, so it is kept with the technical details. For every other code it names the box, file or limit, and is shown.
  var REPEATS = ('invalid_api_key key_expired api_key_location_not_allowed subscription_expired monthly_quota_exceeded key_quota_exceeded ' +
    'subscription_paused subscription_refunded subscription_chargeback subscription_disabled ' +
    'rate_limit_unavailable rate_limit_store_unavailable plan_quota_not_configured plan_resolution_failed endpoint_not_allowed endpoint_disabled ' +
    'endpoint_api_disabled internal_error server_busy timeout request_aborted unauthorized invalid_signature expired csrf_invalid html_render_failed ' +
    'image_processing_failed pdf_tool_failed demo_disabled demo_unavailable demo_busy demo_rate_limited demo_forbidden demo_not_available ' +
    'demo_challenge_failed demo_limit_reached revoke_failed rotate_failed assistant_unavailable ai_not_configured').split(' ');

  var NETWORK = /failed to fetch|networkerror|network request failed|load failed|err_internet|err_network/i;

  function bodyOf(input) {
    if (!input || typeof input !== 'object') return null;
    if (input.body && typeof input.body === 'object') return input.body;
    return input.error && typeof input.error === 'object' ? input : null;
  }

  /** What an Error, an API answer, or { code, message } says. `known` is false when there is no code, status or network fault to explain. */
  function describe(input) {
    if (typeof input === 'string') input = { message: input };
    input = input || {};
    var body = bodyOf(input);
    var nested = (body && body.error && typeof body.error === 'object') ? body.error : {};
    var status = Number(input.status || (body && body.http_status) || 0) || 0;
    var code = (body && (typeof body.code === 'string' ? body.code : nested.code)) || (typeof input.code === 'string' ? input.code : '') || '';
    var message = (body && (body.message || nested.message)) || input.message || '';
    if (!code && !body && (NETWORK.test(message) || input.name === 'TypeError' && NETWORK.test(message))) {
      code = global.navigator && global.navigator.onLine === false ? 'network_offline' : 'network_failed';
      message = '';
    }
    if (!code && !body && status >= 502 && status <= 504) { code = 'server_unreachable'; message = ''; }
    if (/^Request failed: \d+$/.test(message)) message = '';
    var known = Boolean((code && Help.has(code)) || status >= 400);
    var reason = (nested.details && nested.details.reason) || (body && body.details && body.details.reason) || '';
    var key = known ? Help.keyFor(code, status, reason) : '';
    return {
      known: known, code: code, helpKey: key, status: status, message: message,
      help: known ? Help.get(key) : null,
      hint: (body && (nested.hint || body.hint)) || input.hint || '',
      requestId: (body && body.request_id) || '',
      links: (nested.help && nested.help.links) || [],
      support: nested.support || (nested.help && nested.help.support) || null,
    };
  }

  // the admin portal is English and its reader runs the service: there the server's sentence is always shown
  function repeated(d) { return !api.keepServerText && REPEATS.indexOf(d.code) >= 0; }

  function supportMail(d) {
    var email = d.support && d.support.email;
    if (!email) return '';
    var about = ['Davix H2I', d.code].filter(Boolean).join(': ');
    var details = [d.code ? 'Error code: ' + d.code : '', d.requestId ? 'Request ID: ' + d.requestId : ''].filter(Boolean).join('\n');
    return 'mailto:' + encodeURIComponent(email).replace(/%40/g, '@') + '?subject=' + encodeURIComponent(about) + '&body=' + encodeURIComponent(details + '\n\n');
  }

  // faults of ours: the service failed, whatever the person did. Busy, too slow and lost connections are not worth a report: trying again is the answer.
  var NOT_OURS = ['server_busy', 'timeout', 'request_aborted', 'server_unreachable', 'network_failed', 'network_offline'];
  var OURS = ['internal_error', 'dependency_unavailable', 'email_not_configured', 'html_render_failed', 'image_processing_failed', 'pdf_tool_failed', 'data_conversion_failed'];
  function ourFault(d) { if (NOT_OURS.indexOf(d.code) >= 0) return false; return OURS.indexOf(d.code) >= 0 || d.status >= 500; }

  /** The buttons of a described error: [{ label, url, reload, external }] */
  function buttons(d) {
    if (!d.help) return [];
    var byType = {};
    d.links.forEach(function (l) { if (l && l.type && l.url) byType[l.type] = l.url; });
    var out = [];
    d.help.actions.forEach(function (type) {
      var b = BUTTONS[type];
      if (!b) return;
      var url = byType[type] || b.url || '';
      if (type === 'support' && !url && d.support) url = d.support.url || '';
      if (url || b.reload) out.push({ type: type, label: b.label, url: url, reload: Boolean(b.reload), external: /^https?:/i.test(url) && !(global.location && url.indexOf(global.location.origin) === 0) });
    });
    var mail = d.help.actions.indexOf('support') >= 0 ? supportMail(d) : '';
    if (mail) out.push({ type: 'email', label: 'Email support', url: mail, address: d.support.email });
    // "Report this problem": only on a screen that can take a report (the Studio registers `reporter`), and only for a fault of OURS, never for something the person can fix
    if (api.reporter && ourFault(d)) out.push({ type: 'report', label: 'Report this problem', report: true, code: d.code, status: d.status, requestId: d.requestId, message: d.message });
    return out;
  }

  // only web and mail addresses become links, whatever the answer held
  var safeUrl = function (url) { return /^(https?:|mailto:|\/(?!\/)|#)/i.test(url) ? url : ''; };

  function buttonHtml(b) {
    if (b.report) return '<button type="button" class="h2ie-btn" data-h2ie-report data-code="' + esc(b.code) + '" data-status="' + esc(b.status || '') + '" data-rid="' + esc(b.requestId) + '" data-msg="' + esc(String(b.message || '').slice(0, 240)) + '">' + esc(b.label) + '</button>';
    if (b.reload) return '<button type="button" class="h2ie-btn" data-h2ie-reload>' + esc(b.label) + '</button>';
    var url = safeUrl(b.url);
    if (!url) return '';
    return '<a class="h2ie-btn" href="' + esc(url) + '"' + (b.external ? ' target="_blank" rel="noopener"' : '') + (b.address ? ' title="' + esc(b.address) + '"' : '') + '>' + esc(b.label) + '</a>';
  }

  /** The whole card. options: lead (one sentence first, "Resize failed."), plain (no box: inside a box that already has a look). */
  function html(input, options) {
    var o = options || {};
    var d = describe(input);
    var lead = o.lead ? '<div class="h2ie-lead">' + esc(o.lead) + '</div>' : '';
    if (!d.known) return '<div class="h2ie' + (o.plain ? ' plain' : '') + '" role="alert">' + lead + '<p class="h2ie-msg">' + esc(d.message || 'Something did not work. Please try again.') + '</p></div>';
    var help = d.help;
    var repeats = repeated(d);
    var message = !repeats && d.message && d.message !== help.title && d.message !== help.title + '.' ? '<p class="h2ie-msg">' + esc(d.message) + '</p>' : '';
    var hint = !repeats && d.hint && d.hint !== d.message ? '<p class="h2ie-hint">' + esc(d.hint) + '</p>' : '';
    var steps = help.steps.length ? '<div class="h2ie-sub">What you can do</div><ul class="h2ie-steps">' + help.steps.map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ul>' : '';
    var row = buttons(d).map(buttonHtml).join('');
    var tech = [
      d.code ? '<div><span>Error code</span> <code dir="ltr">' + esc(d.code) + '</code></div>' : '',
      d.status ? '<div><span>Status</span> <code dir="ltr">' + esc(d.status) + '</code></div>' : '',
      d.requestId ? '<div><span>Request ID</span> <code dir="ltr">' + esc(d.requestId) + '</code></div>' : '',
      repeats && d.message ? '<div dir="ltr">' + esc(d.message) + (d.hint && d.hint !== d.message ? ' ' + esc(d.hint) : '') + '</div>' : '',
    ].join('');
    return '<div class="h2ie' + (o.plain ? ' plain' : '') + '" role="alert">' + lead +
      '<div class="h2ie-title">' + esc(help.title) + '</div>' + message +
      '<p class="h2ie-why">' + esc(help.why) + '</p>' + hint + steps +
      (row ? '<div class="h2ie-actions">' + row + '</div>' : '') +
      (tech ? '<details class="h2ie-tech"><summary>Technical details</summary>' + tech + '</details>' : '') +
      '</div>';
  }

  // the last errors of this page, by their message: a pop-up that gets only the message finds the explanation here
  var recent = [];
  function remember(err) {
    var d = describe(err);
    if (d.known && err && err.message) { recent.unshift({ message: String(err.message), error: err, at: Date.now() }); if (recent.length > 25) recent.pop(); }
    return err;
  }
  function recall(message) {
    var text = String(message === undefined || message === null ? '' : message);
    if (!text) return null;
    for (var i = 0; i < recent.length; i++) if (recent[i].message === text && Date.now() - recent[i].at < 60000) return recent[i].error;
    return null;
  }

  if (global.document) {
    global.document.addEventListener('click', function (e) {
      if (e.target && e.target.closest && e.target.closest('[data-h2ie-reload]')) global.location.reload();
      var report = e.target && e.target.closest && e.target.closest('[data-h2ie-report]');
      if (report && api.reporter) api.reporter({ code: report.getAttribute('data-code'), status: Number(report.getAttribute('data-status')) || 0, requestId: report.getAttribute('data-rid'), message: report.getAttribute('data-msg') });
    });
  }

  /** One line, for a small spot: what the problem is and the first thing to do. */
  function line(input, fallback) {
    var d = describe(input);
    if (!d.known) return d.message || fallback || 'Something did not work. Please try again.';
    var first = String(d.message || d.help.title).replace(/[.\s]+$/, '');
    return first + '. ' + (d.help.steps[0] || '');
  }

  /** A screen with buttons of its own (the WordPress plugin: Account, Settings, the portal pages at the connected server) adds or replaces them: { type: { label, url } }. */
  function addButtons(map) {
    Object.keys(map || {}).forEach(function (type) { if (map[type] && map[type].label) BUTTONS[type] = map[type]; });
  }

  var api = { reporter: null, ourFault: ourFault, repeated: repeated, keepServerText: false, line: line, describe: describe, html: html, buttons: buttons, remember: remember, recall: recall, addButtons: addButtons };
  global.DavixH2IErrors = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis);
