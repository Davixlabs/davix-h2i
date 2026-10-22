/* Quick setup: "Set it up" applies a preset and shows it as On. */
(function () {
    'use strict';

    Dvx.ready(function () {
        Dvx.on(document, 'click', '[data-ps-apply]', function (e, btn) {
            btn.disabled = true;
            Dvx.api('presets/' + btn.getAttribute('data-ps-apply') + '/apply', { method: 'POST' }).then(function () {
                Dvx.toast('Done. It is on for every new upload.', 'success');
                var tag = document.createElement('span');
                tag.className = 'dvs-badge dvs-badge--success';
                tag.textContent = 'On';
                btn.parentNode.replaceChild(tag, btn);
            }).catch(function (err) {
                Dvx.toast(err.message, 'error');
                btn.disabled = false;
            });
        });
    });
})();
