/* Quick setup: "Set it up" puts a few automatic rules in place, "Turn off" switches them off again. When other rules are already on, the person says what happens
   to them first: delete them, switch them off, or keep them and add the setup beside them. The page is shown again so every card tells the truth. */
(function () {
    'use strict';

    function reload(message) {
        Dvx.toast(message, 'success');
        window.setTimeout(function () { window.location.reload(); }, 900);
    }

    function post(btn, path, body, done) {
        btn.disabled = true;
        return Dvx.api(path, { method: 'POST', body: body || {} }).then(function (res) { done(res); }).catch(function (err) {
            Dvx.toast(err.message, 'error');
            btn.disabled = false;
        });
    }

    function summary(res) {
        var bits = [];
        if (res.added) { bits.push(res.added + (res.added === 1 ? ' rule added' : ' rules added')); }
        if (res.disabled) { bits.push(res.disabled + (res.disabled === 1 ? ' other rule switched off' : ' other rules switched off')); }
        if (res.removed) { bits.push(res.removed + (res.removed === 1 ? ' other rule deleted' : ' other rules deleted')); }
        return (bits.length ? bits.join(', ') : 'Nothing to change: it was already set up') + '.';
    }

    Dvx.ready(function () {
        Dvx.on(document, 'click', '[data-ps-apply]', function (e, btn) {
            var id = btn.getAttribute('data-ps-apply');
            var title = (btn.closest('[data-ps-card]') || document).getAttribute('data-ps-title') || 'this setup';
            btn.disabled = true;
            Dvx.api('presets/' + id + '/check').then(function (res) {
                if (!res.count) { return 'add'; }
                return Dvx.dialog({
                    title: 'Other rules are already on',
                    text: 'You have ' + res.count + (res.count === 1 ? ' other automatic rule' : ' other automatic rules') + ' that ' + (res.count === 1 ? 'is' : 'are') + ' not part of "' + title + '". What should happen to ' + (res.count === 1 ? 'it' : 'them') + '?',
                    list: res.others,
                    choices: [
                        { id: 'disable', tone: 'primary', label: 'Switch them off, then set this up', hint: 'Your rules are kept, only switched off. This setup is the only thing that runs. You can switch any of them back on on the Automatic page.' },
                        { id: 'replace', tone: 'danger', label: 'Delete them and set this up', hint: 'Your other rules are deleted for good. Use this when you want to start clean.' },
                        { id: 'add', label: 'Keep them and add this beside them', hint: 'Everything stays on, and the new rules are added.' }
                    ],
                    note: 'If you keep them, some rules may not work well together (for example two rules that both resize or replace the same picture). Check the Automatic page afterwards.'
                });
            }).then(function (mode) {
                if (!mode) { btn.disabled = false; return; }
                post(btn, 'presets/' + id + '/apply', { mode: mode }, function (res) {
                    reload(summary(res) + (mode === 'add' && res.added ? ' Check that your other rules still work well with it.' : ''));
                });
            }).catch(function (err) { Dvx.toast(err.message, 'error'); btn.disabled = false; });
        });
        Dvx.on(document, 'click', '[data-ps-remove]', function (e, btn) {
            post(btn, 'presets/' + btn.getAttribute('data-ps-remove') + '/remove', {}, function () {
                reload('Turned off. Nothing is deleted: the rules are on the Automatic page, where you can switch each one on again.');
            });
        });
    });
})();
