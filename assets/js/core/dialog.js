/* A small dialog in the plugin's own design: a title, a few lines, and a list of choices (each a button with a short explanation). It answers with the id of
   the choice, or null when it is closed. Dvx.dialog({ title, text, list, choices: [{ id, label, hint, tone }], note }).then(function (id) { ... }) */
(function () {
    'use strict';
    var esc = Dvx.esc;

    function dialog(opts) {
        return new Promise(function (resolve) {
            var last = document.activeElement;
            var el = document.createElement('div');
            el.className = 'dvx-dialog davix-admin davix-h2i-theme';
            el.setAttribute('role', 'dialog');
            el.setAttribute('aria-modal', 'true');
            el.setAttribute('aria-label', opts.title || '');
            el.innerHTML = '<div class="dvx-dialog__box">' +
                '<button type="button" class="dvx-dialog__close" data-dlg="" aria-label="Close"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' +
                '<h2 class="dvx-dialog__title">' + esc(opts.title || '') + '</h2>' +
                (opts.text ? '<p class="dvx-dialog__text">' + esc(opts.text) + '</p>' : '') +
                (opts.list && opts.list.length ? '<ul class="dvx-dialog__list">' + opts.list.map(function (i) { return '<li><strong>' + esc(i.label) + '</strong>' + (i.when ? ' <span class="dvx-muted">' + esc(i.when) + '</span>' : '') + '</li>'; }).join('') + '</ul>' : '') +
                '<div class="dvx-dialog__choices">' + (opts.choices || []).map(function (c) {
                    return '<button type="button" class="dvx-dialog__choice' + (c.tone ? ' is-' + esc(c.tone) : '') + '" data-dlg="' + esc(c.id) + '"><span class="dvx-dialog__label">' + esc(c.label) + '</span>' + (c.hint ? '<span class="dvx-dialog__hint">' + esc(c.hint) + '</span>' : '') + '</button>';
                }).join('') + '</div>' +
                (opts.note ? '<p class="dvx-dialog__note">' + esc(opts.note) + '</p>' : '') +
                '<div class="dvx-dialog__foot"><button type="button" class="dvs-btn" data-dlg="">' + esc(opts.cancel || 'Cancel') + '</button></div></div>';
            document.body.appendChild(el);
            document.body.classList.add('dvx-modal-open');

            function done(id) {
                document.removeEventListener('keydown', onKey, true);
                el.remove();
                if (!document.querySelector('.dvx-dialog')) { document.body.classList.remove('dvx-modal-open'); }
                if (last && last.focus) { try { last.focus(); } catch (e) { /* the opener is gone */ } }
                resolve(id === '' || id === undefined ? null : id);
            }
            function onKey(e) { if (e.key === 'Escape') { e.stopPropagation(); done(null); } }
            document.addEventListener('keydown', onKey, true);
            el.addEventListener('click', function (e) {
                if (e.target === el) { done(null); return; }
                var b = e.target.closest('[data-dlg]');
                if (b) { done(b.getAttribute('data-dlg')); }
            });
            var first = el.querySelector('.dvx-dialog__choice') || el.querySelector('.dvs-btn');
            if (first) { first.focus({ preventScroll: true }); }
        });
    }

    Dvx.dialog = dialog;
})();
