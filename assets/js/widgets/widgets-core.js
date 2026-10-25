/* Davix H2I widgets, the part every builder shares (the block editor, Bricks, Elementor).

   A widget is made once, when the editor presses Generate, and the picture is kept in the Media Library. This file holds the one controller that talks to the
   site (it asks how the widget stands, and generates) and one small panel that shows it: "no image yet", "up to date" or "settings changed, out of date",
   what a Generate costs, and the Generate / Regenerate button. Each builder only supplies where the settings come from and where the result goes.
   Nothing here runs on the site for visitors. */
(function (root) {
    'use strict';

    var D = root.DavixWidgetsData || {};
    var T = D.i18n || {};

    function api(path, body) {
        return root.fetch((D.rest || '') + path, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': D.nonce || '' },
            body: JSON.stringify(body)
        }).then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok) { var e = new Error((data && data.message) || res.statusText); e.data = data; throw e; }
                return data;
            });
        });
    }

    /** The settings of a widget that count: one value per field, the way the server wants them. */
    function plain(settings) {
        var out = {};
        Object.keys(settings || {}).forEach(function (k) { var v = settings[k]; if (v !== undefined && v !== null) { out[k] = v; } });
        return out;
    }

    function Controller(opts) {
        this.type = opts.type;
        this.getSettings = opts.getSettings;       // () => object of settings
        this.getStored = opts.getStored;           // () => { image, hash }
        this.onStored = opts.onStored;             // ({ image, hash }) => saves them in the widget
        this.postId = opts.postId || 0;
        this.state = null;
        this.variants = [];
        this.pending = null;                       // a picture made and kept aside: { token, files, hash }
        this.busy = false;
        this.error = '';
        this.listeners = [];
        this.timer = 0;
    }

    Controller.prototype.on = function (fn) { this.listeners.push(fn); return this; };
    Controller.prototype.emit = function () { var self = this; this.listeners.forEach(function (fn) { fn(self); }); };

    /** Asks how the widget stands (never calls the service to make anything). Waits a moment, so typing does not send a request per letter. */
    Controller.prototype.refresh = function (now) {
        var self = this;
        clearTimeout(this.timer);
        var run = function () {
            var stored = self.getStored() || {};
            api('widgets/state', { type: self.type, settings: plain(self.getSettings()), post_id: self.postId, hash: stored.hash || '', image: stored.image || 0 }).then(function (s) {
                self.state = s;
                self.error = '';
                self.emit();
            }).catch(function (e) { self.error = e.message; self.emit(); });
        };
        if (now) { run(); } else { this.timer = setTimeout(run, 450); }
    };

    /** Makes the picture and keeps it aside to look at (nothing is saved or replaced yet). Only ever called by pressing the button. */
    Controller.prototype.generate = function (replace) {
        var self = this;
        if (this.busy) { return Promise.resolve(); }
        var stored = this.getStored() || {};
        this.busy = true;
        this.error = '';
        this.emit();
        return api('widgets/generate', { type: this.type, settings: plain(this.getSettings()), post_id: this.postId, image: stored.image || 0, replace: !!replace }).then(function (res) {
            self.pending = { token: res.preview.token, files: res.preview.files || [], hash: res.hash };
        }).catch(function (e) { self.error = e.message; }).then(function () { self.busy = false; self.emit(); });
    };

    /** The editor looked at the new picture and chose it: it is stored, and the widget points to it. */
    Controller.prototype.use = function () {
        var self = this;
        var pending = this.pending;
        if (this.busy || !pending) { return Promise.resolve(); }
        this.busy = true;
        this.error = '';
        this.emit();
        return api('widgets/commit', { type: this.type, settings: plain(this.getSettings()), post_id: this.postId, token: pending.token, hash: pending.hash }).then(function (res) {
            self.pending = null;
            self.variants = res.variants || [];
            self.state = res.state;
            self.onStored({ image: res.image.id, hash: res.hash });
        }).catch(function (e) { self.error = e.message; }).then(function () { self.busy = false; self.emit(); });
    };

    /** The editor does not want it: it is thrown away and the widget stays as it was. */
    Controller.prototype.discard = function () {
        var pending = this.pending;
        this.pending = null;
        this.error = '';
        this.emit();
        return pending ? api('run/discard', { token: pending.token }).catch(function () {}) : Promise.resolve();
    };

    /** Of several pictures made at once, the one the page uses. */
    Controller.prototype.choose = function (id) {
        var stored = this.getStored() || {};
        this.onStored({ image: id, hash: (this.state && this.state.hash) || stored.hash || '' });
        this.refresh(true);
    };

    // ---------------------------------------------------------------- the panel
    function el(tag, cls, text) {
        var e = root.document.createElement(tag);
        if (cls) { e.className = cls; }
        if (text !== undefined) { e.textContent = text; }
        return e;
    }

    function mountPanel(host, ctrl) {
        host.innerHTML = '';
        host.classList.add('dvw-panel');
        var status = el('div', 'dvw-status');
        var preview = el('div', 'dvw-preview');
        var cost = el('div', 'dvw-cost');
        var replaceWrap = el('label', 'dvw-replace');
        var replace = el('input');
        replace.type = 'checkbox';
        replaceWrap.appendChild(replace);
        replaceWrap.appendChild(el('span', '', T.replace || 'Replace the earlier picture (it keeps its place everywhere it is used)'));
        var button = el('button', 'dvw-button');
        button.type = 'button';
        var review = el('div', 'dvw-review');
        var note = el('div', 'dvw-note');
        var variants = el('div', 'dvw-variants');
        [status, preview, cost, replaceWrap, button, review, note, variants].forEach(function (n) { host.appendChild(n); });

        var render = function () {
            var s = ctrl.state;
            var stored = ctrl.getStored() || {};
            var has = !!(s && s.image);
            var stateName = s ? s.state : 'none';
            status.className = 'dvw-status is-' + stateName;
            status.textContent = { none: T.none || 'No picture yet', current: T.current || 'Up to date', stale: T.stale || 'The settings changed: the picture is out of date', incomplete: s ? s.message : '' }[stateName] || '';
            preview.innerHTML = '';
            if (has) {
                var img = el('img');
                img.src = s.image.thumb || s.image.url;
                img.alt = '';
                preview.appendChild(img);
            }
            // a new picture waits here: look at it, then use it or throw it away
            var waiting = !!ctrl.pending;
            review.innerHTML = '';
            if (waiting) {
                var shot = el('img');
                shot.src = (ctrl.pending.files[0] || {}).url || '';
                shot.alt = '';
                review.appendChild(shot);
                review.appendChild(el('div', 'dvw-note', T.lookfirst || 'This is the new picture. Nothing is saved until you use it.'));
                var use = el('button', 'dvw-button');
                use.type = 'button';
                use.textContent = T.usenew || 'Use this picture';
                use.disabled = ctrl.busy;
                use.addEventListener('click', function () { ctrl.use(); });
                var again = el('button', 'dvw-button dvw-button--ghost');
                again.type = 'button';
                again.textContent = T.tryagain || 'Try again';
                again.disabled = ctrl.busy;
                again.addEventListener('click', function () { ctrl.discard(); });
                review.appendChild(use);
                review.appendChild(again);
            }
            button.style.display = waiting ? 'none' : '';
            replaceWrap.style.display = has && !waiting ? '' : 'none';
            button.textContent = ctrl.busy ? (T.making || 'Making…') : (has ? (T.regenerate || 'Regenerate') : (T.generate || 'Generate'));
            button.disabled = ctrl.busy || !s || stateName === 'incomplete' || s.allowed === false;
            button.classList.toggle('is-stale', stateName === 'stale');
            cost.textContent = '';
            if (s && s.cost) {
                var t = (T.cost || 'This uses %1$s of your plan.').replace('%1$s', s.cost + (Number(s.cost) === 1 ? ' unit' : ' units'));
                if (s.left !== null && s.left !== undefined) { t += ' ' + (T.left || 'You have %1$s left.').replace('%1$s', s.left + (Number(s.left) === 1 ? ' unit' : ' units')); }
                cost.textContent = t;
                cost.classList.toggle('is-warning', s.fits === false);
                if (s.fits === false) { cost.textContent += ' ' + (T.toomuch || 'That is more than you have left.'); }
            }
            if (s && s.allowed === false) { note.textContent = T.notallowed || 'Your plan does not include this.'; } else if (ctrl.error) { note.textContent = ctrl.error; note.classList.add('is-error'); } else { note.textContent = ''; note.classList.remove('is-error'); }
            variants.innerHTML = '';
            if (ctrl.variants.length > 1) {
                variants.appendChild(el('div', 'dvw-variants__title', T.choose || 'Choose the one to use'));
                ctrl.variants.forEach(function (v) {
                    var b = el('button', 'dvw-variant' + (v.id === stored.image ? ' is-chosen' : ''));
                    b.type = 'button';
                    var i = el('img');
                    i.src = v.thumb || v.url;
                    i.alt = '';
                    b.appendChild(i);
                    b.addEventListener('click', function () { ctrl.choose(v.id); });
                    variants.appendChild(b);
                });
            }
        };
        button.addEventListener('click', function () { ctrl.generate(replace.checked); });
        ctrl.on(render);
        render();
        ctrl.refresh(true);
    }

    root.DavixWidgets = { api: api, Controller: Controller, mountPanel: mountPanel, data: D };
})(window);
