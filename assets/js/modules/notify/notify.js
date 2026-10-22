/* Settings > Notifications: "Send a test" and "Make a new secret". */
(function () {
    'use strict';

    Dvx.ready(function () {
        Dvx.on(document, 'click', '[data-nt-test]', function (e, btn) {
            btn.disabled = true;
            Dvx.api('notify/test', { method: 'POST' }).then(function (r) {
                var parts = [r.email ? 'Test email sent.' : 'The test email could not be sent (check your site\'s mail setup).'];
                if (r.webhook === true) { parts.push('Webhook answered.'); } else if (r.webhook) { parts.push('Webhook: ' + r.webhook); }
                Dvx.toast(parts.join(' '), r.email && (r.webhook === null || r.webhook === true) ? 'success' : 'error');
            }).catch(function (err) { Dvx.toast(err.message, 'error'); }).then(function () { btn.disabled = false; });
        });
        Dvx.on(document, 'click', '[data-nt-rotate]', function (e, btn) {
            if (!window.confirm('Make a new secret? Your tool must be given the new one.')) { return; }
            btn.disabled = true;
            Dvx.api('notify/rotate', { method: 'POST' }).then(function (r) {
                var field = Dvx.qs('[data-nt-secret]');
                if (field) { field.value = r.secret; }
                Dvx.toast('A new secret was made.', 'success');
            }).catch(function (err) { Dvx.toast(err.message, 'error'); }).then(function () { btn.disabled = false; });
        });
    });
})();
