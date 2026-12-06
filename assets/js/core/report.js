/* "Report a problem": a quick note to the team from the small flag button in the header of every screen, in the sidebars, and from the Report button of an error
   that is ours to fix. One box, one button. It sends the place (screen, tab, sub-tab, sidebar tab and action), the kind and size of the chosen files (never the
   files and never their names), and the versions the plugin adds on the server. Typed text is never copied: only what is written in the box. */
(function () {
    'use strict';
    var esc = Dvx.esc, MAX = 2000, busy = false;
    var doc = document;

    function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim().slice(0, 60) : ''; }
    function extOf(name) { var m = /\.([A-Za-z0-9]{1,8})$/.exec(String(name || '')); return m ? m[1].toLowerCase() : ''; }

    /** The place: the screen, the main tab, the sub-tab; in a sidebar, its tab and action as well. */
    function place() {
        var tabs = [];
        var main = doc.querySelector('.davix-admin-nav .is-active, .davix-admin-nav [aria-selected="true"], .davix-admin-nav .current');
        if (main) { tabs.push(text(main)); }
        var sub = doc.querySelector('.davix-page-subtabs:not(.dvs-drawer-tabs) .nav-tab-active, .davix-page-subtabs:not(.dvs-drawer-tabs) [aria-selected="true"], .davix-page-subtabs:not(.dvs-drawer-tabs) .is-active');
        if (sub) { tabs.push(text(sub)); }
        var drawer = doc.getElementById('davix-h2i-modal');
        var open = drawer && !drawer.hidden;
        var ctx = open && window.DvxDrawer && window.DvxDrawer.reportContext ? window.DvxDrawer.reportContext() : {};
        if (open) {
            tabs.push('Sidebar');
            var t = drawer.querySelector('.dvs-drawer-tab.is-active');
            if (t) { tabs.push(text(t)); }
            var op = drawer.querySelector('#dvx-drawer-op');
            if (op && op.selectedOptions && op.selectedOptions[0] && op.value) { tabs.push(text(op.selectedOptions[0])); }
        }
        var title = (document.title || '').split('‹')[0].replace(/\s+/g, ' ').trim().slice(0, 60) || 'Davix H2I';
        return { where: { title: title, tabs: tabs.filter(Boolean).slice(0, 5) }, tool: ctx.op || (/[?&]page=([a-z0-9-]+)/i.exec(location.search) || [])[1] || '', files: ctx.files || [] };
    }

    function context() {
        var p = place();
        return {
            where: p.where, tool: p.tool, files: p.files,
            view: { language: doc.documentElement.lang || '', viewport: window.innerWidth + 'x' + window.innerHeight, touch: !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches), page: (/[?&]page=([a-z0-9-]+)(?:&tab=([a-z0-9-]+))?/i.exec(location.search) || []).slice(1, 3).filter(Boolean).join('/') }
        };
    }

    var TIP = '<button type="button" class="hint-btn davix-hint" aria-haspopup="dialog" aria-label="Help: What went wrong?" data-hint-body="Describe what you did and what you expected. A few words are enough, for example: the sidebar stays empty after I choose a PDF. Do not type passwords or personal details."><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg></button>';

    function body(error) {
        var files = context().files.length;
        return '<p class="dvx-rp-lead">' + esc(error ? 'Tell us what you were doing when this went wrong. A few words are enough.' : 'Something not working as it should? Tell us in a few words and we will look into it.') + '</p>' +
            (error && error.code ? '<div class="dvx-rp-err"><span>About this error</span> <code>' + esc(error.code) + '</code></div>' : '') +
            '<label class="davix-h2i-label" for="dvx-rp-text">What went wrong? ' + TIP + '</label>' +
            '<textarea id="dvx-rp-text" class="davix-h2i-input dvx-rp-text" maxlength="' + MAX + '" rows="5" placeholder="For example: the result has an empty page at the end."></textarea>' +
            '<div class="dvx-rp-count"><span data-dvx-rp-count>0</span>/' + MAX + '</div>' +
            '<div class="dvx-rp-bot" aria-hidden="true"><input type="text" name="hp_field" tabindex="-1" autocomplete="off" data-dvx-rp-hp></div>' +
            '<details class="dvx-rp-what"><summary>What we send with your note</summary><ul>' +
            '<li>Your account and plan, so we know who to thank when it is fixed.</li>' +
            '<li>The screen, tab and action you are on, and the versions of this plugin, WordPress and PHP, with the names of page builders and other plugins that work on the same files.</li>' +
            (files ? '<li>The kind and size of the chosen files. Never the files and never their names.</li>' : '') +
            '<li>The error, if there was one. Never your site address or content.</li></ul></details>' +
            '<div class="dvx-rp-msg" data-dvx-rp-msg role="status" aria-live="polite"></div>' +
            '<div class="dvx-rp-actions"><button type="button" class="dvs-btn" data-dvx-rp-cancel>Cancel</button><button type="button" class="dvs-btn dvs-btn--primary" data-dvx-rp-send>Send report</button></div>';
    }

    function open(error) {
        if (doc.querySelector('.dvx-report-modal')) { return; }
        var err = error && (error.code || error.status) ? error : null;
        var m = doc.createElement('div');
        m.className = 'dvx-error-modal dvx-report-modal';
        m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-label', 'Report a problem');
        m.innerHTML = '<div class="dvx-error-modal__box"><div class="dvx-error-modal__head"><strong>Report a problem</strong><button type="button" class="dvx-error-modal__close" data-dvx-rp-cancel aria-label="Close">×</button></div><div class="dvx-error-modal__body">' + body(err) + '</div></div>';
        doc.body.appendChild(m);
        var box = m.querySelector('#dvx-rp-text'), count = m.querySelector('[data-dvx-rp-count]'), msg = m.querySelector('[data-dvx-rp-msg]'), send = m.querySelector('[data-dvx-rp-send]');
        var close = function () { m.remove(); doc.removeEventListener('keydown', onKey); };
        var onKey = function (e) { if (e.key === 'Escape') { close(); } };
        doc.addEventListener('keydown', onKey);
        box.focus();
        box.addEventListener('input', function () { count.textContent = String(box.value.length); });
        m.addEventListener('click', function (e) {
            if (e.target === m || e.target.closest('[data-dvx-rp-cancel]')) { close(); return; }
            if (!e.target.closest('[data-dvx-rp-send]') || busy) { return; }
            var note = box.value.trim();
            if (note.length < 5) { msg.className = 'dvx-rp-msg is-error'; msg.textContent = 'Please write a few words about what went wrong.'; box.focus(); return; }
            busy = true; send.disabled = true; msg.className = 'dvx-rp-msg'; msg.textContent = 'Sending…';
            var payload = Object.assign(context(), { message: note, kind: err ? 'error' : 'manual', hp: (m.querySelector('[data-dvx-rp-hp]') || {}).value || '',
                error: err ? { code: err.code, status: err.status, message: err.message, request_id: err.requestId } : null, request_id: err ? err.requestId : null });
            Dvx.api('report', { method: 'POST', body: payload }).then(function (res) {
                msg.className = 'dvx-rp-msg is-ok'; msg.textContent = (res && res.message) || 'Thank you. Your report was sent to the team.';
                m.querySelector('.dvx-rp-actions').innerHTML = '<button type="button" class="dvs-btn dvs-btn--primary" data-dvx-rp-cancel>Close</button>';
                box.disabled = true;
            }).catch(function (e) {
                msg.className = 'dvx-rp-msg is-error';
                msg.innerHTML = (window.DvxErrors && window.DvxErrors.known && window.DvxErrors.known(e)) ? window.DvxErrors.html(e, { plain: true }) : esc((e && e.message) || 'The report could not be sent. Try again in a minute.');
                send.disabled = false;
            }).then(function () { busy = false; });
        });
    }

    doc.addEventListener('click', function (e) {
        var b = e.target.closest('[data-dvx-report]');
        if (b) { e.preventDefault(); open(null); }
    });
    // the Report button of an error card (only for an error that is ours to fix)
    if (window.DavixH2IErrors) { window.DavixH2IErrors.reporter = function (e) { open(e); }; }
    window.DvxReport = { open: open, context: context };
})();
