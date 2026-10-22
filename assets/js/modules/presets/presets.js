/* Quick setup: "Set it up" puts a few automatic rules in place, "Turn off" switches them off again. The page is shown again so every card tells the truth. */
(function () {
    'use strict';

    function call(btn, path, done) {
        btn.disabled = true;
        Dvx.api(path, { method: 'POST' }).then(function () {
            Dvx.toast(done, 'success');
            window.setTimeout(function () { window.location.reload(); }, 700);
        }).catch(function (err) {
            Dvx.toast(err.message, 'error');
            btn.disabled = false;
        });
    }

    Dvx.ready(function () {
        Dvx.on(document, 'click', '[data-ps-apply]', function (e, btn) {
            call(btn, 'presets/' + btn.getAttribute('data-ps-apply') + '/apply', 'Done. It is on for every new upload.');
        });
        Dvx.on(document, 'click', '[data-ps-remove]', function (e, btn) {
            call(btn, 'presets/' + btn.getAttribute('data-ps-remove') + '/remove', 'Turned off. Nothing is deleted: the rules are still on the Automatic screen.');
        });
    });
})();
