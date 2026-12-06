/* Davix H2I: shared helpers (REST client with nonce, DOM helpers, toasts, formatting). Loaded first on every plugin screen. */
(function () {
    'use strict';

    var C = window.DavixH2I || {};

    function esc(value) {
        var d = document.createElement('div');
        d.textContent = value == null ? '' : String(value);
        return d.innerHTML;
    }

    function api(path, options) {
        options = options || {};
        var method = (options.method || 'GET').toUpperCase();
        var url = C.rest + String(path).replace(/^\//, '');
        if (options.query) {
            var q = [];
            Object.keys(options.query).forEach(function (k) {
                var v = options.query[k];
                if (v !== undefined && v !== null && v !== '') { q.push(encodeURIComponent(k) + '=' + encodeURIComponent(v)); }
            });
            if (q.length) { url += (url.indexOf('?') > -1 ? '&' : '?') + q.join('&'); }
        }
        if (method !== 'GET') { document.dispatchEvent(new Event('dvx:mutated')); }
        var init = { method: method, credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce, 'Accept': 'application/json' } };
        if (options.body !== undefined) {
            init.headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(options.body);
        }
        return fetch(url, init).then(function (res) {
            return res.text().then(function (text) {
                var data = null;
                try { data = text ? JSON.parse(text) : null; } catch (e) { data = null; }
                if (!res.ok) {
                    var err = new Error((data && data.message) || res.statusText || 'Request failed');
                    err.status = res.status;
                    err.data = data;
                    // the same explanation as in Studio: kept with the message, so a toast that is given only the message can show all of it
                    if (window.DvxErrors) { window.DvxErrors.remember(err); }
                    throw err;
                }
                return data;
            });
        }, function (netErr) {
            if (window.DvxErrors && netErr && !(netErr.name === 'AbortError')) { window.DvxErrors.remember(netErr); }
            throw netErr;
        });
    }

    function toast(message, type) {
        // an error that has an explanation shows it (what happened, what to do, a button for the rest), exactly as Studio does
        if (type === 'error' && window.DvxErrors && (message && message.__h2ie ? window.DvxErrors.toast(message) : window.DvxErrors.toastByMessage(message))) { return; }
        if (window.DavixNC && document.querySelector('#davix-h2i-admin')) {
            window.DavixNC.push(message, type);
            return;
        }
        var root = document.getElementById('davix-h2i-toast-root');
        if (!root) {
            root = document.createElement('div');
            root.id = 'davix-h2i-toast-root';
            document.body.appendChild(root);
        }
        var el = document.createElement('div');
        el.className = 'davix-h2i-toast is-' + (type || 'info');
        el.setAttribute('role', 'status');
        el.innerHTML = '<span class="davix-h2i-toast-message">' + esc(message) + '</span><button type="button" class="davix-h2i-toast-close" aria-label="Close"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
        root.appendChild(el);
        var remove = function () { if (el.parentNode) { el.parentNode.removeChild(el); } };
        el.querySelector('button').addEventListener('click', remove);
        setTimeout(remove, type === 'error' ? 8000 : 4000);
    }

    function bytes(n) {
        n = Number(n) || 0;
        if (n < 1024) { return n + ' B'; }
        if (n < 1048576) { return (n / 1024).toFixed(1) + ' KB'; }
        return (n / 1048576).toFixed(2) + ' MB';
    }

    function on(root, event, selector, handler) {
        root.addEventListener(event, function (e) {
            var t = e.target.closest ? e.target.closest(selector) : null;
            if (t && root.contains(t)) { handler.call(t, e, t); }
        });
    }

    /* ---- Screens that change without a page load -------------------------------------------------------------------
       The plugin's tabs are swapped in place (core/spa.js). Every function given to Dvx.ready is kept and run again after each swap, on the new
       content, so a script never has to know about it. What such a function attaches outside the swapped content (to the document, the window, the
       shell) is remembered and removed before the next run, so nothing is ever attached twice. A script that must run only once uses Dvx.boot.
       Dvx.gen() is a number that grows with every swap: a polling loop stops when it is no longer the one it started with. */
    var readyFns = [];
    var generation = 0;
    var recording = false;
    var attached = [];
    var nativeAdd = EventTarget.prototype.addEventListener;
    var nativeRemove = EventTarget.prototype.removeEventListener;

    EventTarget.prototype.addEventListener = function (type, handler, options) {
        if (recording && handler) {
            var holder = document.querySelector('.davix-admin-content');
            if (!(this.nodeType === 1 && holder && holder.contains(this))) { attached.push([this, type, handler, options]); }
        }
        return nativeAdd.call(this, type, handler, options);
    };

    function whenDomReady(fn) {
        if (document.readyState !== 'loading') { fn(); } else { nativeAdd.call(document, 'DOMContentLoaded', fn); }
    }

    function runOne(fn) {
        recording = true;
        try { fn(); } catch (e) { if (window.console) { window.console.error(e); } } finally { recording = false; }
    }

    function ready(fn) {
        readyFns.push(fn);
        whenDomReady(function () { runOne(fn); });
    }

    function boot(fn) {
        whenDomReady(fn);
    }

    /** After the content was replaced: undo what the last run attached outside it, then run every ready function again. */
    function rerun(skip) {
        attached.splice(0).forEach(function (a) { nativeRemove.call(a[0], a[1], a[2], a[3]); });
        generation++;
        readyFns.slice().forEach(function (fn) { if (!skip || skip.indexOf(fn) < 0) { runOne(fn); } });
    }

    function gen() { return generation; }

    /** A Media Library window opened by the plugin (to choose a logo, a mask ...) sits in front of the sidebar while it is open; any other one stays behind it. */
    function frontFrame(frame) {
        frame.on('open', function () { document.body.classList.add('dvx-media-front'); });
        frame.on('close', function () { document.body.classList.remove('dvx-media-front'); });
        return frame;
    }

    function qs(sel, root) { return (root || document).querySelector(sel); }
    function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    /** Builds a nested object from a form's field names: a[b][c]=1, list[]=x. */
    function formData(form) {
        var out = {};
        qsa('input, select, textarea', form).forEach(function (field) {
            if (!field.name || field.disabled) { return; }
            if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
                if (field.type === 'checkbox' && /\[\]$/.test(field.name)) { return; }
                return;
            }
            if (field.type === 'file') { return; }
            var parts = field.name.replace(/\]/g, '').split('[');
            var cur = out;
            for (var i = 0; i < parts.length; i++) {
                var key = parts[i];
                var last = i === parts.length - 1;
                if (key === '') {
                    // list: parent is an array
                    return;
                }
                if (last) {
                    cur[key] = field.value;
                } else {
                    var next = parts[i + 1];
                    if (next === '') {
                        if (!Array.isArray(cur[key])) { cur[key] = []; }
                        cur[key].push(field.value);
                        return;
                    }
                    cur[key] = cur[key] || {};
                    cur = cur[key];
                }
            }
        });
        return out;
    }

    // A "choose from the Media Library" field ([data-dvx-media]): the hidden input holds the file's id.
    document.addEventListener('click', function (e) {
        var pick = e.target.closest ? e.target.closest('[data-dvx-media-pick]') : null;
        var clear = e.target.closest ? e.target.closest('[data-dvx-media-clear]') : null;
        var box = (pick || clear) ? (pick || clear).closest('[data-dvx-media]') : null;
        if (!box) { return; }
        var input = box.querySelector('input[type="hidden"]');
        var label = box.querySelector('[data-dvx-media-label]');
        var clearBtn = box.querySelector('[data-dvx-media-clear]');
        if (clear) {
            input.value = ''; label.textContent = ''; clearBtn.hidden = true;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }
        if (!window.wp || !window.wp.media) { toast('The Media Library is not available here.', 'error'); return; }
        var frame = frontFrame(window.wp.media({ title: (C.i18n && C.i18n.chooseFiles) || 'Choose a file', multiple: false, library: { type: 'image' } }));
        frame.on('select', function () {
            var a = frame.state().get('selection').first().toJSON();
            input.value = a.id; label.textContent = a.title || a.filename; clearBtn.hidden = false;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        frame.open();
    });

    // A table of image sizes ([data-dvx-sizes]): rows are edited here, a hidden textarea holds them as JSON for the form.
    (function () {
        var FIT = { fit: 'Fit inside', cover: 'Fill and crop', pad: 'Pad', force: 'Force exact size' };
        var FORMAT = ['jpeg', 'png', 'webp', 'avif', 'gif', 'tiff'];
        function opts(map, current) {
            var keys = Array.isArray(map) ? map : Object.keys(map);
            return keys.map(function (k) { return '<option value="' + esc(k) + '"' + (k === current ? ' selected' : '') + '>' + esc(Array.isArray(map) ? k.toUpperCase() : map[k]) + '</option>'; }).join('');
        }
        var TRASH = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/></svg>';
        function field(label, control, wide) { return '<label class="dvx-size__field' + (wide ? ' is-wide' : '') + '"><span>' + label + '</span>' + control + '</label>'; }
        function rowHtml(r) {
            r = r || { name: '', width: '', height: '', fit: 'fit', format: 'webp', quality: 80 };
            return '<div class="dvx-size"><div class="dvx-size__head"><b class="dvx-size__no"></b>' +
                '<button type="button" class="dvx-iconbtn" data-dvx-sizes-del title="Remove this size" aria-label="Remove this size">' + TRASH + '</button></div><div class="dvx-size__grid">' +
                field('Name', '<input class="davix-h2i-input" data-s="name" value="' + esc(r.name || '') + '" placeholder="small" />', true) +
                field('Width', '<input class="davix-h2i-input" type="number" min="1" data-s="width" value="' + esc(r.width || '') + '" />') +
                field('Height', '<input class="davix-h2i-input" type="number" min="0" data-s="height" value="' + esc(r.height || '') + '" placeholder="auto" />') +
                field('Fit', '<select class="davix-h2i-select" data-s="fit">' + opts(FIT, r.fit || 'fit') + '</select>') +
                field('Format', '<select class="davix-h2i-select" data-s="format">' + opts(FORMAT, r.format || 'webp') + '</select>') +
                field('Quality', '<input class="davix-h2i-input" type="number" min="1" max="100" data-s="quality" value="' + esc(r.quality || 80) + '" />') +
                '</div></div>';
        }
        function sync(box) {
            var out = [];
            qsa('.dvx-size', box).forEach(function (tr, i) {
                qs('.dvx-size__no', tr).textContent = 'Size ' + (i + 1);
                var get = function (k) { return qs('[data-s="' + k + '"]', tr).value; };
                var name = get('name').trim().replace(/[^A-Za-z0-9_-]/g, '');
                if (!name || !Number(get('width'))) { return; }
                var row = { name: name, width: Number(get('width')), fit: get('fit'), format: get('format'), quality: Number(get('quality')) || 80 };
                if (Number(get('height')) > 0) { row.height = Number(get('height')); }
                out.push(row);
            });
            qs('textarea', box).value = JSON.stringify(out);
        }
        function build(box) {
            if (box.getAttribute('data-built')) { return; }
            box.setAttribute('data-built', '1');
            var rows = [];
            try { rows = JSON.parse(qs('textarea', box).value || '[]'); } catch (e) { rows = []; }
            qs('[data-dvx-sizes-body]', box).innerHTML = rows.map(rowHtml).join('');
            sync(box);
        }
        function scan() { qsa('[data-dvx-sizes]').forEach(build); }
        document.addEventListener('input', function (e) { var b = e.target.closest ? e.target.closest('[data-dvx-sizes]') : null; if (b) { sync(b); } });
        document.addEventListener('change', function (e) { var b = e.target.closest ? e.target.closest('[data-dvx-sizes]') : null; if (b) { sync(b); } });
        document.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-dvx-sizes]') : null;
            if (!b) { return; }
            if (e.target.closest('[data-dvx-sizes-add]')) { qs('[data-dvx-sizes-body]', b).insertAdjacentHTML('beforeend', rowHtml()); sync(b); }
            var del = e.target.closest('[data-dvx-sizes-del]');
            if (del) { del.closest('.dvx-size').remove(); sync(b); }
        });
        // Forms are loaded on demand (the sidebar, side panels), so look again whenever the page changes.
        new MutationObserver(scan).observe(document.documentElement, { childList: true, subtree: true });
        ready(scan);
    })();

    /**
     * The "Recover the original" button of a row of History (r.recovery says if the original is still kept), or the same button saying it is gone.
     * Rows with nothing to put back have none.
     */
    function recoverButton(r) {
        var rec = r && r.recovery;
        if (!rec || rec.state === 'none') { return ''; }
        var icon = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 109-9 9.7 9.7 0 00-6.7 2.8L3 8"/><path d="M3 3v5h5"/></svg>';
        if (rec.state === 'expired') { return '<button type="button" class="dvx-iconbtn is-gone" data-recover-gone title="Not recoverable: the original is not kept any more" aria-label="Not recoverable">' + icon + '</button>'; }
        return '<button type="button" class="dvx-iconbtn dvx-iconbtn--brand" data-recover="' + r.id + '" title="Recover the original' + (rec.until ? ' (kept until ' + rec.until + ')' : '') + '" aria-label="Recover the original">' + icon + '</button>';
    }

    /** What a click on a Recover button does: asks, puts the original back, then calls done. Returns true when the click was for such a button. */
    function recoverClick(e, done) {
        var gone = e.target.closest('[data-recover-gone]');
        if (gone) { toast(((C.i18n && C.i18n.notRecoverable) || 'The original is not kept any more, so it cannot be recovered.'), 'info'); return true; }
        var b = e.target.closest('[data-recover]');
        if (!b) { return false; }
        if (!window.confirm('Put the original back? What Davix H2I changed will be undone.')) { return true; }
        api('history/' + b.getAttribute('data-recover') + '/restore', { method: 'POST' }).then(function (r) { toast(r.message || 'Done', 'success'); done(); }).catch(function (err) { toast(err.message, 'error'); done(); });
        return true;
    }

    /**
     * What the template being written will be run for, so the menu of variables lists only what exists for it: { kind: 'post' | 'media' | 'none', product: bool,
     * has: string[], extra: [{ group, token, label }] (variables that exist only for this item, such as one for each gallery image of a product) }.
     * Null (a settings screen, where a template runs for any post) lists everything.
     */
    var varScope = null;
    function setVarScope(scope) { varScope = scope; }
    function getVarScope() { return varScope; }
    function varVisible(v) {
        if (!varScope || !v.scope || v.scope === 'site') { return true; }
        if (v.needs && varScope.has.indexOf(v.needs) < 0) { return false; }
        if (v.scope === 'post') { return varScope.kind === 'post'; }
        if (v.scope === 'product') { return !!varScope.product; }
        return varScope.kind === 'media';
    }

    /** The variables of the menu for what is open: the ones that exist for it, then the ones only it has (a variable for each gallery image). */
    function varList(all) {
        var list = all.filter(varVisible);
        var have = {};
        list.forEach(function (v) { have[v.token] = true; });
        ((varScope && varScope.extra) || []).forEach(function (v) { if (!have[v.token]) { have[v.token] = true; list.push(v); } });
        return list;
    }

    /** "1 unit", "2 units", "0.5 units": what an action costs on the person's plan. */
    function units(n) {
        n = Number(n) || 0;
        var t = String(Math.round(n * 100) / 100);
        return t + ' ' + (n === 1 ? ((C.i18n && C.i18n.unit) || 'unit') : ((C.i18n && C.i18n.units) || 'units'));
    }

    window.Dvx = {
        config: C,
        units: units,
        setVarScope: setVarScope,
        getVarScope: getVarScope,
        varList: varList,
        recoverButton: recoverButton,
        recoverClick: recoverClick,
        i18n: C.i18n || {},
        esc: esc,
        api: api,
        toast: toast,
        bytes: bytes,
        on: on,
        ready: ready,
        frontFrame: frontFrame,
        boot: boot,
        rerun: rerun,
        gen: gen,
        fns: function () { return readyFns.slice(); },
        qs: qs,
        qsa: qsa,
        formData: formData
    };
})();
