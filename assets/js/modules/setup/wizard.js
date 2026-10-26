/* The setup wizard: draws the steps of steps.js one at a time, ties the controls to the answers, saves the answers at every step (so the person can leave and
   come back), tests and saves the API key, shows what will be made on the last step, and makes it when the person presses Finish. */
(function () {
    'use strict';
    var esc = Dvx.esc;

    // ------------------------------------------------------------------ the notice on Overview: "I do not need it"
    Dvx.ready(function () {
        Dvx.on(document, 'click', '[data-setup-skip]', function (e, btn) {
            if (!window.confirm('Skip the setup? You can open it again any time from the menu.')) { return; }
            btn.disabled = true;
            Dvx.api('setup/skip', { method: 'POST', body: {} }).then(function () { window.location.reload(); }).catch(function (err) { Dvx.toast(err.message, 'error'); btn.disabled = false; });
        });
        var root = Dvx.qs('[data-wz-root]');
        if (root && window.DvxSetupSteps) { start(root); }
    });

    function start(root) {
        var cfg = JSON.parse(root.getAttribute('data-config') || '{}');
        var answers = cfg.state.answers;
        var steps = window.DvxSetupSteps.steps.concat([review()]);
        var step = Math.max(0, Math.min(steps.length - 1, Number(cfg.state.step) || 0));
        var reached = step;
        var key = cfg.key;
        var pending = '';           // a key that was typed and tested, not saved yet
        var replacing = false;
        var reviewData = null;
        var finished = null;        // what Finish made
        var saveTimer;

        var ctx = {
            answers: answers, languages: cfg.languages, tones: cfg.tones, urls: cfg.urls, woo: cfg.site.woo, adminEmail: cfg.site.adminEmail,
            get key() { return key; },
            get replacingKey() { return replacing; },
            saveKeyIfNew: saveKeyIfNew
        };

        // ---------------------------------------------------------------- the answers
        function get(path) { var p = path.split('.'); return answers[p[0]] ? answers[p[0]][p[1]] : undefined; }
        function set(path, value) { var p = path.split('.'); answers[p[0]] = answers[p[0]] || {}; answers[p[0]][p[1]] = value; }

        function save(now) {
            clearTimeout(saveTimer);
            var run = function () { return Dvx.api('setup/state', { method: 'POST', body: { step: step, answers: answers } }).catch(function () { /* saved at the next step */ }); };
            return now ? run() : (saveTimer = setTimeout(run, 700), Promise.resolve());
        }

        // ---------------------------------------------------------------- the controls
        function expr(e) {
            var p = e.split('=');
            var v = get(p[0]);
            return p.length > 1 ? String(v) === p[1] : !!v;
        }

        function refresh(scope) {
            Dvx.qsa('[data-wz-if]', scope).forEach(function (el) { el.hidden = !expr(el.getAttribute('data-wz-if')); });
            Dvx.qsa('[data-wz-card]', scope).forEach(function (el) { el.classList.toggle('is-on', !!get(el.getAttribute('data-wz-card'))); });
        }

        function bindStep(scope) {
            Dvx.qsa('[data-wz]', scope).forEach(function (el) {
                var path = el.getAttribute('data-wz');
                var type = el.getAttribute('data-wz-type');
                var v = get(path);
                if (type === 'bool') { el.checked = !!v; } else { el.value = v === undefined || v === null ? '' : String(v); }
                el.addEventListener(el.type === 'checkbox' || el.tagName === 'SELECT' ? 'change' : 'input', function () {
                    var val = type === 'bool' ? el.checked : (type === 'num' ? (el.value === '' ? 0 : Number(el.value)) : el.value);
                    set(path, val);
                    // a slider and its number box show the same answer
                    Dvx.qsa('[data-wz="' + path + '"]', scope).forEach(function (o) { if (o !== el && o.type !== 'checkbox') { o.value = String(val); } });
                    paintRanges(scope);
                    refresh(scope);
                    save(false);
                });
            });
            Dvx.qsa('[data-wz-choice]', scope).forEach(function (btn) {
                var path = btn.getAttribute('data-wz-choice');
                var on = String(get(path)) === btn.getAttribute('data-value');
                btn.classList.toggle('is-on', on);
                btn.setAttribute('aria-checked', String(on));
                btn.addEventListener('click', function () {
                    set(path, btn.getAttribute('data-value'));
                    Dvx.qsa('[data-wz-choice="' + path + '"]', scope).forEach(function (b) { var o = b === btn; b.classList.toggle('is-on', o); b.setAttribute('aria-checked', String(o)); });
                    refresh(scope);
                    save(false);
                });
            });
            paintRanges(scope);
            refresh(scope);
        }

        function paintRanges(scope) {
            Dvx.qsa('.dvx-wz-range input[type=range]', scope).forEach(function (r) {
                var pct = (Number(r.value) - Number(r.min)) / (Number(r.max) - Number(r.min)) * 100;
                r.style.setProperty('--dvx-fill', Math.max(0, Math.min(100, pct)) + '%');
            });
        }

        // ---------------------------------------------------------------- the key
        function result(msg, ok) {
            var el = Dvx.qs('[data-wz-result]', root);
            if (!el) { return; }
            el.textContent = msg || '';
            el.className = 'dvx-wz-result' + (msg ? (ok ? ' is-ok' : ' is-bad') : '');
        }

        function nextAllowed() {
            if (steps[step].id !== 'connect') { return true; }
            return (key.has && !replacing) || !!pending;
        }

        function updateNext() {
            var b = Dvx.qs('[data-wz-next]', root);
            if (b) { b.disabled = !nextAllowed(); }
        }

        function saveKeyIfNew() {
            if (key.has && !replacing) { return Promise.resolve(true); }
            if (!pending) { Dvx.toast('Test the key first.', 'info'); return Promise.resolve(false); }
            return Dvx.api('connection/save', { method: 'POST', body: { key: pending } }).then(function (res) {
                if (!res.ok) { result(res.message, false); return false; }
                key = { has: true, source: 'option', masked: res.masked || '', plan: res.plan || '', email: res.email || '' };
                pending = '';
                replacing = false;
                return true;
            }).catch(function (err) { result(err.message, false); return false; });
        }

        root.addEventListener('click', function (e) {
            var t = e.target.closest ? e.target.closest('[data-wz-test-new],[data-wz-test-saved],[data-wz-replace-key],[data-wz-keep-key],[data-wz-show-key]') : null;
            if (!t) { return; }
            if (t.hasAttribute('data-wz-show-key')) {
                var input = Dvx.qs('[data-wz-key]', root);
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                t.setAttribute('aria-pressed', String(show));
                return;
            }
            if (t.hasAttribute('data-wz-replace-key')) { replacing = true; render(); return; }
            if (t.hasAttribute('data-wz-keep-key')) { replacing = false; pending = ''; render(); return; }
            var typed = '';
            if (t.hasAttribute('data-wz-test-new')) {
                typed = (Dvx.qs('[data-wz-key]', root).value || '').trim();
                if (!typed) { result('Paste your API key first.', false); return; }
            }
            t.disabled = true;
            result('Testing…', true);
            Dvx.api('connection/test', { method: 'POST', body: typed ? { raw_key: typed } : {} }).then(function (res) {
                if (res.ok) {
                    if (typed) { pending = typed; }
                    result(res.message || 'Connected.', true);
                } else {
                    if (typed) { pending = ''; }
                    result(res.message || 'This key did not work.', false);
                }
                updateNext();
            }).catch(function (err) { result(err.message, false); }).then(function () { t.disabled = false; });
        });
        root.addEventListener('input', function (e) {
            if (e.target.hasAttribute && e.target.hasAttribute('data-wz-key')) { pending = ''; result('', true); updateNext(); }
        });

        // ---------------------------------------------------------------- moving between steps
        function go(n) {
            var target = Math.max(0, Math.min(steps.length - 1, n));
            step = target;
            reached = Math.max(reached, step);
            // the step that is saved is the one the person is going to: that is where they come back to
            save(true).then(function () { render(); window.scrollTo({ top: 0, behavior: 'smooth' }); });
        }

        function next() {
            var s = steps[step];
            var b = Dvx.qs('[data-wz-next]', root);
            if (b) { b.disabled = true; }
            Promise.resolve(s.next ? s.next(ctx) : true).then(function (ok) {
                if (!ok) { updateNext(); return; }
                if (step === steps.length - 1) { return; }
                go(step + 1);
            });
        }

        // ---------------------------------------------------------------- drawing
        function railItem(s, i) {
            var state = i === step ? 'is-current' : (i < reached || (finished && i < steps.length) ? 'is-done' : '');
            var open = i <= reached && (i <= 1 || (key.has && !replacing));
            return '<li class="dvx-wz-step ' + state + '"><button type="button" ' + (open ? 'data-wz-goto="' + i + '"' : 'disabled') + ' aria-current="' + (i === step ? 'step' : 'false') + '">' +
                '<span class="dvx-wz-step__dot">' + (state === 'is-done' ? '<span class="dashicons dashicons-yes" aria-hidden="true"></span>' : (i + 1)) + '</span><span class="dvx-wz-step__label">' + esc(s.label) + '</span></button></li>';
        }

        function render() {
            var s = steps[step];
            var pct = Math.round((step + (finished ? 1 : 0)) / (steps.length - 1) * 100);
            if (finished) { root.innerHTML = successHtml(); return; }
            var last = step === steps.length - 1;
            root.innerHTML = '<div class="dvx-wz__shell"><aside class="dvx-wz__rail" aria-label="Steps"><div class="dvx-wz__brand"><span class="dashicons dashicons-superhero" aria-hidden="true"></span><strong>Setup</strong></div>' +
                '<div class="dvx-wz__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '"><span style="width:' + pct + '%"></span></div>' +
                '<ol class="dvx-wz__steps">' + steps.map(railItem).join('') + '</ol></aside>' +
                '<section class="dvx-wz__main"><div class="dvx-wz__mobilebar"><span>Step ' + (step + 1) + ' of ' + steps.length + '</span><span>' + esc(s.label) + '</span></div>' +
                '<header class="dvx-wz__head"><span class="dvx-wz__eyebrow"><span class="dashicons ' + s.icon + '" aria-hidden="true"></span> Step ' + (step + 1) + ' of ' + steps.length + '</span><h2>' + esc(s.title) + '</h2><p>' + esc(s.lead) + '</p></header>' +
                '<div class="dvx-wz__body" data-wz-body></div>' +
                '<footer class="dvx-wz__foot"><div class="dvx-wz__foot-left">' + (step > 0 ? '<button type="button" class="dvs-btn" data-wz-back>Back</button>' : '') + '</div>' +
                '<div class="dvx-wz__foot-right"><button type="button" class="dvx-wz__leave" data-wz-leave>Save and leave</button>' +
                '<button type="button" class="dvs-save-button" data-wz-next>' + (last ? 'Finish setup' : (step === 0 ? 'Let us start' : 'Next')) + '</button></div></footer></section></div>';
            var body = Dvx.qs('[data-wz-body]', root);
            var draw = function () { body.innerHTML = s.render(ctx); bindStep(body); updateNext(); if (last) { bindReview(body); } };
            if (s.load) {
                body.innerHTML = '<div class="dvs-empty-state"><p>Getting your setup ready…</p></div>';
                s.load(ctx).then(draw, function (err) { body.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
            } else { draw(); }
        }

        root.addEventListener('click', function (e) {
            var g = e.target.closest ? e.target.closest('[data-wz-goto]') : null;
            if (g) { go(Number(g.getAttribute('data-wz-goto'))); return; }
            if (e.target.closest('[data-wz-back]')) { go(step - 1); return; }
            if (e.target.closest('[data-wz-leave]')) { save(true).then(function () { window.location.href = cfg.urls.overview; }); return; }
            var n = e.target.closest('[data-wz-next]');
            if (n) { if (step === steps.length - 1) { finish(n); } else { next(); } }
        });

        // ---------------------------------------------------------------- the last step
        function review() {
            return {
                id: 'review', label: 'Review', icon: 'dashicons-yes-alt', title: 'Review and finish',
                lead: 'This is what will be made. Nothing has changed on your site yet: it happens when you press Finish.',
                load: function () {
                    return Dvx.api('setup/review', { method: 'POST', body: { answers: answers } }).then(function (res) { reviewData = res; });
                },
                render: function () {
                    var rules = reviewData.rules;
                    var html = '';
                    html += '<div class="dvx-wz-sum"><h3>Automatic rules</h3>';
                    html += rules.length ? '<ul class="dvx-wz-list">' + rules.map(function (r) { return '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><span><strong>' + esc(r.label) + '</strong><small>' + esc(r.when) + '</small></span></li>'; }).join('') + '</ul>'
                        : '<p class="dvx-muted">No automatic rules: you chose not to use any. You can add them on the Automatic page.</p>';
                    html += '</div><div class="dvx-wz-sum"><h3>Settings</h3><ul class="dvx-wz-list">' + settingsLines().map(function (l) { return '<li><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><span>' + esc(l) + '</span></li>'; }).join('') + '</ul></div>';
                    if (reviewData.others.length) {
                        html += '<div class="dvx-wz-sum dvx-wz-sum--warn"><h3>You already have ' + reviewData.others.length + (reviewData.others.length === 1 ? ' other rule' : ' other rules') + ' on</h3>' +
                            '<ul class="dvx-wz-list dvx-wz-list--plain">' + reviewData.others.map(function (o) { return '<li><strong>' + esc(o.label) + '</strong><small>' + esc(o.when) + '</small></li>'; }).join('') + '</ul>' +
                            '<p>What should happen to ' + (reviewData.others.length === 1 ? 'it' : 'them') + '?</p>' +
                            window.DvxSetupSteps.ui.choices('others.mode', [
                                { value: 'disable', icon: 'dashicons-hidden', title: 'Switch them off', text: 'They are kept, only switched off. The new rules are the only ones that run. You can switch any back on.' },
                                { value: 'replace', icon: 'dashicons-trash', title: 'Delete them', text: 'They are deleted for good. Choose this to start clean.' },
                                { value: 'add', icon: 'dashicons-plus-alt', title: 'Keep them and add the new rules', text: 'Everything stays on. Some rules may not work well together (two that resize the same picture, for example): check the Automatic page afterwards.' }
                            ]) + '</div>';
                    }
                    return html;
                }
            };
        }

        function settingsLines() {
            var a = answers;
            var lines = [];
            lines.push(a.output.mode === 'copy' ? 'Files are not changed: better versions are added as new copies.' : 'Files are replaced by the better version' + (a.output.backup ? ', and the original is kept as a backup for ' + keepText(a.output.keep) + '.' : ' (no backup).'));
            if (a.images.modern) { lines.push('WebP' + (a.images.avif ? ' and AVIF' : '') + ' copies are served to browsers (quality ' + a.images.quality + ').'); }
            if (a.alt.enabled) { lines.push('Alt text is written ' + (a.alt.language && cfg.languages[a.alt.language] ? 'in ' + cfg.languages[a.alt.language] : 'in the language of the page') + (a.alt.tone && cfg.tones[a.alt.tone] ? ', tone: ' + cfg.tones[a.alt.tone].toLowerCase() : '') + '.'); }
            lines.push(a.alerts.email ? 'You get an email at ' + (a.alerts.to || cfg.site.adminEmail) + ' when something needs you, and when ' + a.alerts.threshold + '% of your plan is used.' : 'No emails: you will only see notices here.');
            return lines;
        }

        function keepText(h) { h = Number(h); return h >= 24 ? (h / 24) + (h === 24 ? ' day' : ' days') : h + ' hours'; }

        function bindReview(scope) {
            if (reviewData && reviewData.others.length && !get('others.mode')) { answers.others = { mode: 'disable' }; }
            bindStep(scope);
        }

        function finish(btn) {
            btn.disabled = true;
            btn.textContent = 'Setting up…';
            var mode = (answers.others && answers.others.mode) || 'add';
            Dvx.api('setup/finish', { method: 'POST', body: { answers: answers, mode: mode } }).then(function (res) {
                finished = res;
                // it is finished: the button in the header and the notice on Overview are no longer needed
                Dvx.qsa('.davix-admin-header-setup, .dvx-setup-callout').forEach(function (n) { n.remove(); });
                render();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }).catch(function (err) { Dvx.toast(err.message, 'error'); btn.disabled = false; btn.textContent = 'Finish setup'; });
        }

        function successHtml() {
            var f = finished;
            var bits = [f.added + (f.added === 1 ? ' automatic rule is on' : ' automatic rules are on')];
            if (f.disabled) { bits.push(f.disabled + ' of your other rules ' + (f.disabled === 1 ? 'was' : 'were') + ' switched off'); }
            if (f.removed) { bits.push(f.removed + ' of your other rules ' + (f.removed === 1 ? 'was' : 'were') + ' deleted'); }
            return '<div class="dvx-wz-done"><span class="dvx-wz-done__tick dashicons dashicons-yes" aria-hidden="true"></span><h2>You are all set</h2><p>' + esc(bits.join('. ') + '.') + ' From now on, new pictures and posts are taken care of by themselves.</p>' +
                '<div class="dvx-wz-done__actions"><a class="dvs-save-button" href="' + esc(cfg.urls.overview) + '">Go to Overview</a><a class="dvs-btn" href="' + esc(cfg.urls.automatic) + '">See the rules</a><a class="dvs-btn" href="' + esc(cfg.urls.media) + '">Open the Media Library</a></div>' +
                '<p class="dvx-wz-done__hint">Pictures you already have are not changed. Tick them in the Media Library and choose Davix H2I to work on them.</p></div>';
        }

        // leaving by the link at the top saves the answers first
        var exit = Dvx.qs('[data-wz-exit]');
        if (exit) { exit.addEventListener('click', function (e) { e.preventDefault(); save(true).then(function () { window.location.href = exit.href; }); }); }

        render();
    }
})();
