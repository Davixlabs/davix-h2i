/* Errors in the words of Davix H2I Studio. The card (what happened, why, what to do, buttons, technical details) and the explanation of every error code are
   Studio's own files (assets/js/shared/errors, installed by bin/update-errors.js). This file gives them to the plugin's screens:
     - the buttons that lead to this site's own screens (Account, Settings, Activity, Help) and to the customer portal of the connected server,
     - the explanation of what only a WordPress site can run into (no API key, a file that is gone, a folder that cannot be written ...),
     - DvxErrors.html / toast / line, used by the REST client (dvx.js), the toasts, the results of an action, History and the jobs.
   An error that reaches a screen as a message only is found again by its message (DavixH2IErrors.remember / recall), so every place that still
   says Dvx.toast( err.message, 'error' ) shows the full explanation. */
(function () {
    'use strict';
    var Err = window.DavixH2IErrors;
    var Help = window.DavixH2IErrorHelp;
    if (!Err || !Help) { return; }
    var esc = function (v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; };
    var cfg = (window.DavixH2I && window.DavixH2I.errors) || {};
    var links = cfg.links || {};

    // ---- what only a WordPress site runs into --------------------------------------------------------------------------------------------
    Help.add({
        missing_key: ['No API key is saved', 'This site is not connected to your Davix H2I account yet, so nothing can be sent for processing.',
            ['Open Account and paste the API key from your Dashboard.', 'Choose Test Connection, then Save connection.', 'Or put the key in wp-config.php as DAVIX_H2I_API_KEY.'], 'account,keys'],
        wrong_key_type: ['This key cannot be used by a website', 'The key you saved is an owner key. A website needs a customer key, which is the one that has your plan, your presets and your history.',
            ['Create a customer API key in your Dashboard.', 'Paste it in Account and test the connection again.'], 'keys,account'],
        network_error: ['This site could not reach Davix H2I', 'The server this website runs on could not open a connection to your Davix H2I service. Your own computer’s connection is not the cause.',
            ['Try again in a minute: it is often a short interruption.', 'Ask your host whether outgoing connections (cURL, HTTPS) are allowed from this server.', 'Check that the server address of the service is right. It is in the technical details.'], 'account,support'],
        unknown_operation: ['This action is not available', 'The action you chose is not known to this version of the plugin.',
            ['Reload the page and choose the action again.', 'If you updated the plugin a moment ago, clear your browser cache.'], 'reload,help'],
        feature_unavailable: ['This feature is not available right now', 'The service has not made this feature ready for your account yet.',
            ['Try again later.', 'Choose another action for the same job.', 'If you need it, contact support.'], 'usage,support'],
        file_missing: ['The file is not on the server any more', 'The plugin could not find the file in the uploads folder. It may have been moved, deleted or kept in cloud storage only.',
            ['Open the Media Library and check that the file still opens.', 'If a cloud storage plugin keeps your files away from the server, keep a copy of the files on the server, or choose “Save as a new copy”.', 'Upload the file again if it is gone.'], 'help'],
        write_failed: ['The result could not be saved', 'Davix H2I made the new file, but this website could not write it to the uploads folder.',
            ['Check that the uploads folder (wp-content/uploads) is writable and that the disk is not full. Your host can tell you.', 'Try again. Nothing was changed on your original file.'], 'help,support'],
        upload_dir: ['The uploads folder cannot be used', 'WordPress reported a problem with the uploads folder, so the plugin did not write anything to it.',
            ['Open Settings, Media in WordPress and check the uploads folder, or ask your host.', 'Try again when it is fixed.'], 'help,support'],
        queue_paused: ['Background work is paused', 'The plugin stopped the queue so nothing is sent while the cause is not fixed. Nothing is lost: the files wait.',
            ['Open Activity to see why it was paused.', 'Fix the cause (for example a used-up allowance or a wrong key), then resume the queue.'], 'activity,usage'],
        no_seo_plugin: ['No search engine plugin to write to', 'The suggestion was made, but there is no supported SEO plugin (Yoast SEO, Rank Math or Davix SEO) to put it in.',
            ['Install and activate one of them, or copy the text by hand.'], 'help'],
        webhook_missing: ['No webhook address is set', 'A test message needs an address to be sent to.',
            ['Open Settings, Notifications and type the address of your webhook.'], 'settings'],
        bulk_unavailable: ['This bulk action cannot start', 'Either your plan does not include the action, or no file matches the part of the library you chose.',
            ['Choose another action or another set of files.', 'Open Account to see what your plan includes.'], 'account,usage'],
        missing_file: ['There is no file to work on', 'This action needs a file, and none was chosen, or the one that was chosen is not on this site any more.',
            ['Choose a file from the Media Library and run the action again.', 'If the file was kept in cloud storage only, keep a copy of it on the server.'], 'help'],
        rest_forbidden: ['You are not allowed to do this', 'Your WordPress user does not have the right to use this part of the plugin.',
            ['Sign in as an administrator, or ask one to change “Who can use the plugin” in Settings, Privacy & data.'], 'settings']
    });
    // the same problem for the person
    var same = { unsupported_file: 'unsupported_media_type', davix_h2i_missing_file: 'file_missing', davix_h2i_write_failed: 'write_failed', davix_h2i_upload_dir: 'upload_dir', davix_h2i_seo: 'no_seo_plugin', davix_h2i_webhook: 'webhook_missing', davix_h2i_bulk: 'bulk_unavailable' };

    // ---- the buttons ---------------------------------------------------------------------------------------------------------------------
    var buttons = {};
    function btn(type, label, url) { if (url) { buttons[type] = { label: label, url: url }; } }
    btn('upgrade', 'See plans and upgrade', links.upgrade);
    btn('renew', 'Renew your plan', links.upgrade);
    btn('usage', 'See your usage', links.usage);
    btn('keys', 'Manage API keys', links.keys);
    btn('signin', 'Sign in to your account', links.signin);
    btn('docs', 'Read the documentation', links.docs);
    btn('support', 'Get help', links.support);
    btn('jobs', 'See your jobs', links.activity);
    btn('account', 'Open Account', links.account);
    btn('settings', 'Open Settings', links.settings);
    btn('activity', 'Open Activity', links.activity);
    btn('help', 'Open Help', links.help);
    Err.addButtons(buttons);
    Err.keepServerText = false;

    // ---- an error of any shape, as Studio's card takes it ----------------------------------------------------------------------------------
    /** An Error from Dvx.api, the error of an outcome ({ code, message, hint, request_id, status, details, help, support }), or a row of History or the queue. */
    function normalize(x) {
        if (x && x.__h2ie) { return x; }
        var src = x || {};
        var data = src.data && typeof src.data === 'object' ? src.data : null;       // a WP_Error answered by the REST API
        var mapped = (data && data.data && data.data.h2i) || src.h2i || (src.error && typeof src.error === 'object' && src.error.code ? src.error : null) || null;
        var s = mapped || src;
        var code = String(s.code || s.error_code || (data && data.code) || '');
        if (same[code]) { code = same[code]; }
        // from the service (a mapped answer, an outcome, a row of History): its status is the service's. A message of the plugin itself ("Give the recipe a name") has no
        // explanation of its own and must not be given the one of an HTTP status.
        var fromService = Boolean(mapped) || (src && (src.kind !== undefined || src.request_id !== undefined || src.error_code !== undefined));
        var status = fromService ? Number(s.status || src.status || 0) || 0 : (Help.has(code) ? Number(src.status || 0) || 0 : 0);
        var out = {
            __h2ie: true,
            name: src.name,
            message: String(s.message || s.error_message || src.message || (data && data.message) || ''),
            status: status,
            code: code,
            hint: s.hint || '',
            body: {
                request_id: s.request_id || '',
                code: code,
                error: { code: code, message: String(s.message || s.error_message || src.message || ''), hint: s.hint || '', details: s.details || {}, help: s.help || { links: [] }, support: s.support || null }
            }
        };
        if (!code && src instanceof Error && /failed to fetch|networkerror|load failed/i.test(out.message)) { out.name = 'TypeError'; }
        return out;
    }
    function known(x) { return Err.describe(x).known; }

    var recentBox = [];
    /** The card, as HTML. */
    function html(x, opts) { return Err.html(normalize(x), opts || { plain: true }); }
    /** One line for a small spot: the problem, and the first thing to do. */
    function line(x, fallback) { return Err.line(normalize(x), fallback); }
    /** Remembers an error so a toast that is given only its message shows the whole explanation. */
    function remember(x) { var n = normalize(x); if (n.message || n.code) { Err.remember(n); recentBox.unshift(n); recentBox.length = Math.min(recentBox.length, 25); } return n; }

    // ---- the pop-up with the whole explanation (what Studio's "What can I do?" opens) ---------------------------------------------------------
    function modal(x) {
        var old = document.querySelector('.dvx-error-modal');
        if (old) { old.remove(); }
        var wrap = document.createElement('div');
        wrap.className = 'dvx-error-modal';
        wrap.setAttribute('role', 'dialog');
        wrap.setAttribute('aria-modal', 'true');
        wrap.innerHTML = '<div class="dvx-error-modal__box"><div class="dvx-error-modal__head"><strong>About this problem</strong><button type="button" class="dvx-error-modal__close" aria-label="Close">×</button></div>' +
            '<div class="dvx-error-modal__body">' + html(x, { plain: true }) + '</div></div>';
        document.body.appendChild(wrap);
        var close = function () { wrap.remove(); document.removeEventListener('keydown', onKey); };
        var onKey = function (e) { if (e.key === 'Escape') { close(); } };
        wrap.addEventListener('click', function (e) { if (e.target === wrap || e.target.closest('.dvx-error-modal__close')) { close(); } });
        document.addEventListener('keydown', onKey);
        var first = wrap.querySelector('a, button');
        if (first) { first.focus(); }
    }

    /** A toast that explains: what happened, the first thing to do, and a button for the rest. Returns false when the error is not one it can explain. */
    function toast(x) {
        var n = normalize(x);
        var d = Err.describe(n);
        if (!d.known) { return false; }
        var root = document.getElementById('davix-h2i-toast-root');
        if (!root) { root = document.createElement('div'); root.id = 'davix-h2i-toast-root'; document.body.appendChild(root); }
        var el = document.createElement('div');
        el.className = 'davix-h2i-toast is-error h2ie-toast';
        el.setAttribute('role', 'alert');
        var message = !Err.repeated(d) && d.message && d.message !== d.help.title ? '<span>' + esc(d.message) + '</span>' : '';
        el.innerHTML = '<span class="h2ie-toast-body"><b>' + esc(d.help.title) + '</b>' + message + '<span class="h2ie-toast-step">' + esc(d.help.steps[0] || '') + '</span>' +
            '<button type="button" class="h2ie-toast-more">What can I do?</button></span>' +
            '<button type="button" class="davix-h2i-toast-close" aria-label="Close"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
        root.appendChild(el);
        var gone = function () { if (el.parentNode) { el.parentNode.removeChild(el); } };
        var timer = setTimeout(gone, 14000);
        el.querySelector('.davix-h2i-toast-close').addEventListener('click', function () { clearTimeout(timer); gone(); });
        el.querySelector('.h2ie-toast-more').addEventListener('click', function () { clearTimeout(timer); gone(); modal(n); });
        el.addEventListener('mouseenter', function () { clearTimeout(timer); });
        return true;
    }

    /** What dvx.js asks for a message-only error: the toast of the error that was last seen with that message. */
    function toastByMessage(message) {
        var hit = Err.recall(message);
        return hit ? toast(hit) : false;
    }

    /** A history or queue row: { error_code, error_message, request_id } as a short explained line (title and first step) or '' when there is no error. */
    function rowLine(row) {
        if (!row || (!row.error_code && !row.error_message)) { return ''; }
        var n = normalize(row);
        var d = Err.describe(n);
        if (!d.known || !d.help) { return esc(row.error_message || ''); }
        return '<strong>' + esc(d.help.title) + '</strong><div class="dvx-muted">' + esc(d.help.steps[0] || '') + '</div>';
    }

    /** Anything the server prints with data-dvx-explain="<error code>" gets Studio's explanation under its own sentence (what it means, what to do, the buttons). */
    function explainMarked() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-dvx-explain]'), function (el) {
            var code = el.getAttribute('data-dvx-explain');
            if (!code || el.querySelector('.h2ie')) { return; }
            var first = el.querySelector('p');
            var text = first ? first.textContent : '';
            if (!Err.describe({ code: code }).known) { return; }
            var card = document.createElement('div');
            card.className = 'dvx-explain';
            card.innerHTML = Err.html({ code: code, message: '', status: 0, body: { code: code, error: { code: code, help: { links: [] } } } }, { plain: true });
            el.insertBefore(card, first ? first.nextSibling : null);
            void text;
        });
    }
    if (window.Dvx && window.Dvx.ready) { window.Dvx.ready(explainMarked); }

    window.DvxErrors = { normalize: normalize, known: known, html: html, line: line, remember: remember, toast: toast, toastByMessage: toastByMessage, modal: modal, rowLine: rowLine };
})();
