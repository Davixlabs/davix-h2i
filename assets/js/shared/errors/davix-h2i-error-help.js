/*
 * The plain-language explanation of every error, shared by the server (error.help in API answers) and by the screens.
 *
 * One entry per error code:  code: [what happened (a short title), why, [what to do, step by step], 'actions']
 * The words are written for somebody who has never used an API. The server's own sentence, which names the exact box or limit,
 * is shown next to them. Actions are the helpful buttons: upgrade renew usage keys jobs signin retry reload support docs.
 * The entries live in the davix-h2i-error-help-*.js files next to this one. Sentences here are translated like all screen text
 * (assets/i18n), so keep every sentence whole: no values are pasted into them.
 */
(function (global) {
  'use strict';

  var entries = {};
  function add(map) {
    Object.keys(map).forEach(function (code) {
      var e = map[code];
      entries[code] = { title: e[0], why: e[1], steps: e[2], actions: e[3] ? e[3].split(/[ ,]+/) : [] };
    });
  }

  // codes that are the same problem for the person: one explanation (the server's own sentence beside it names the exact cause)
  var SAME_AS = {
    invalid_signature: 'unauthorized',
    csrf_session_unavailable: 'internal_error',
    csrf_secret_unavailable: 'internal_error',
    db_unavailable: 'internal_error',
    diagnostics_failed: 'internal_error',
    demo_unavailable: 'demo_disabled',
    demo_rate_limited: 'demo_busy',
    rotate_failed: 'revoke_failed',
    rate_limit_store_unavailable: 'rate_limit_unavailable',
    ai_rate_limited: 'rate_limited',
    voice_cooldown: 'rate_limited',
    tokens_exhausted: 'runs_exhausted',
    voice_per_day: 'voice_allowance',
    plan_resolution_failed: 'plan_quota_not_configured',
    endpoint_api_disabled: 'endpoint_disabled',
    missing_parameter: 'missing_field',
    invalid_input: 'invalid_parameter',
    duplicate_template_name: 'duplicate_preset_name',
    duplicate_certificate_name: 'duplicate_preset_name',
    document_conversion_timeout: 'timeout',
    ocr_timeout: 'timeout',
    pdfa_timeout: 'timeout',
    ai_configuration_error: 'ai_not_configured',
    ai_feature_unavailable: 'ai_not_configured',
    ai_processing_failed: 'ai_generation_failed',
    ai_provider_unavailable: 'ai_generation_failed',
    ai_model_not_found: 'ai_model_incompatible',
    ai_parameter_unsupported: 'ai_model_incompatible',
    context_too_small: 'ai_input_too_large',
  };

  // an error nobody wrote an entry for still gets an explanation, chosen from its HTTP status
  var BY_STATUS = {
    400: 'invalid_parameter', 401: 'invalid_api_key', 403: 'forbidden', 404: 'not_found', 408: 'timeout', 409: 'conflict',
    413: 'payload_too_large', 415: 'unsupported_media_type', 422: 'invalid_parameter', 429: 'rate_limit_exceeded',
    501: 'dependency_unavailable', 502: 'server_unreachable', 503: 'server_busy', 504: 'timeout',
  };

  var own = function (map, key) { return Object.prototype.hasOwnProperty.call(map, key); };
  var resolve = function (code) { return own(entries, code) ? code : (own(SAME_AS, code) ? SAME_AS[code] : ''); };
  function has(code) { var key = resolve(code); return Boolean(key) && own(entries, key); }
  function codeFor(code, status) {
    if (code && has(code)) return resolve(code);
    var s = Number(status) || 0;
    return BY_STATUS[s] || (s >= 500 ? 'internal_error' : 'unknown_error');
  }
  // Some codes cover several different causes (the server says which in details.reason). A cause with its own entry, named "<code>__<reason>", is
  // explained in its own words; any other cause keeps the explanation of the code.
  function keyFor(code, status, reason) {
    var special = code && reason ? code + '__' + reason : '';
    return special && own(entries, special) ? special : codeFor(code, status);
  }
  function get(code, status, reason) { return entries[keyFor(code, status, reason)] || null; }

  var api = { add: add, get: get, has: has, codeFor: codeFor, keyFor: keyFor, codes: function () { return Object.keys(entries).concat(Object.keys(SAME_AS).filter(has)); } };
  global.DavixH2IErrorHelp = api;
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
    // on the server the entries are loaded here; on a page each file is its own script tag
    ['account', 'limits', 'files', 'requests', 'server', 'ai'].forEach(function (name) { add(require('./davix-h2i-error-help-' + name + '.js')); });
  }
})(typeof window !== 'undefined' ? window : globalThis);
