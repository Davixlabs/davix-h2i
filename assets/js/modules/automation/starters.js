/* Starter automations: cards with an Add / Remove button. Each one becomes ordinary rules on the Automatic tab. */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var GROUPS = { images: 'Pictures', shop: 'Shop', content: 'Posts and pages', privacy: 'Privacy', files: 'PDFs and files' };

    Dvx.ready(function () {
        var root = Dvx.qs('[data-dvx-starters]');
        if (!root) { return; }

        function draw(list) {
            root.innerHTML = list.map(function (s) {
                return '<article class="dvx-starter' + (s.installed ? ' is-on' : '') + '" data-id="' + esc(s.id) + '">' +
                    '<span class="dvx-starter__group">' + esc(GROUPS[s.group] || s.group) + '</span>' +
                    '<h3>' + esc(s.title) + '</h3><p>' + esc(s.description) + '</p>' +
                    '<div class="dvx-starter__foot"><span class="dvx-muted">' + s.rules + (s.rules === 1 ? ' rule' : ' rules') + '</span>' +
                    (s.installed ? '<button type="button" class="dvs-btn" data-remove>Remove</button> <span class="dvs-badge dvs-badge--success">Added</span>' : '<button type="button" class="dvs-save-button" data-add>Add</button>') + '</div></article>';
            }).join('');
        }
        function load() {
            return Dvx.api('auto/starters').then(function (res) { draw(res.starters || []); })
                .catch(function (err) { root.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
        }
        root.addEventListener('click', function (e) {
            var card = e.target.closest('[data-id]');
            var add = e.target.closest('[data-add]'), rem = e.target.closest('[data-remove]');
            if (!card || (!add && !rem)) { return; }
            var btn = add || rem;
            btn.disabled = true;
            Dvx.api('auto/starters', { method: 'POST', body: { id: card.getAttribute('data-id'), remove: !!rem } }).then(function () {
                Dvx.toast(add ? 'Added. Find its rules in the Images, PDFs or Posts tabs.' : 'Removed.', 'success');
                return load();
            }).catch(function (err) { btn.disabled = false; Dvx.toast(err.message, 'error'); });
        });
        load();
    });
})();
