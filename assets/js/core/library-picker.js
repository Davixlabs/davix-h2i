/* Presets, templates and variables on every action's form.

   - Preset: the options saved in the account for this action. Choosing one fills the options in, and they can still be changed.
   - Template (HTML to image / PDF): the saved HTML and CSS are loaded into the fields.
   - Variables: every {{name}} found in the HTML or CSS - typed by hand or coming from a template - gets one field. Fields appear and disappear as the text changes.
   - Site variables: {site_name}, {post_title} ... are filled in by the plugin; a small menu beside the HTML field inserts them where the cursor is. */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var VAR = /\{\{\s*([A-Za-z_][A-Za-z0-9_.\-]*)\s*\}\}/g;
    var cache = {};

    function cached(key, loader) {
        var hit = cache[key];
        if (hit && Date.now() - hit.at < 60000) { return hit.promise; }
        var p = loader().catch(function (err) { return { ok: false, message: err && err.message ? err.message : 'It could not be loaded.' }; });
        cache[key] = { at: Date.now(), promise: p };
        return p;
    }

    function listOf(res) {
        if (!res || !res.ok || !res.data) { return { results: [], endpoints: null, error: (res && res.message) || 'It could not be loaded.' }; }
        return { results: res.data.results || [], endpoints: res.data.endpoints === undefined ? null : res.data.endpoints, error: '' };
    }

    function presets() { return cached('presets', function () { return Dvx.api('library/presets'); }).then(listOf); }
    function templates() { return cached('templates', function () { return Dvx.api('library/templates'); }).then(listOf); }
    function template(id) { return Dvx.api('library/templates/' + encodeURIComponent(id)); }

    // ------------------------------------------------------------------ putting values into the form
    function setEl(el, v) {
        var t = el.getAttribute('data-ptype');
        if (el.type === 'hidden') { return; }
        if (el.type === 'checkbox') { el.checked = v === true || v === 'true' || v === 1; }
        else if (t === 'json') { el.value = typeof v === 'string' ? v : JSON.stringify(v, null, 2); el.dispatchEvent(new CustomEvent('dvx:set')); }
        else { el.value = v === null || v === undefined ? '' : String(v); }
        var more = el.closest('details');
        if (more && el.hasAttribute('data-padv')) { more.open = true; }
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function setField(form, name, value) {
        var els = Dvx.qsa('[data-p="' + name + '"]', form);
        if (!els.length) { return false; }
        if (value !== null && typeof value === 'object' && !Array.isArray(value) && els.some(function (e) { return e.hasAttribute('data-pkey'); })) {
            Object.keys(value).forEach(function (k) {
                var el = Dvx.qs('[data-p="' + name + '"][data-pkey="' + k + '"]', form);
                if (el) { setEl(el, value[k]); }
            });
            return true;
        }
        els.forEach(function (el) { if (!el.hasAttribute('data-pkey')) { setEl(el, value); } });
        return true;
    }

    function applyPreset(form, preset) {
        var p = preset && preset.parameters ? preset.parameters : {};
        Object.keys(p).forEach(function (k) { setField(form, k, p[k]); });
        Dvx.toast('Preset "' + preset.name + '" applied.', 'success');
    }

    // ------------------------------------------------------------------ variables
    function found(form) {
        var names = [];
        ['html', 'css'].forEach(function (k) {
            var el = Dvx.qs('[data-p="' + k + '"]', form);
            if (!el) { return; }
            var m;
            VAR.lastIndex = 0;
            while ((m = VAR.exec(el.value))) { if (names.indexOf(m[1]) < 0) { names.push(m[1]); } }
        });
        return names;
    }

    function drawVars(form) {
        var box = form.__vars && form.__vars.box;
        if (!box) { return; }
        var names = found(form);
        var meta = form.__vars.meta || {};
        var values = form.__vars.values;
        var list = Dvx.qs('[data-dvx-vars-list]', box);
        // keep what was typed for the names that are still there; drop the rest
        Dvx.qsa('[data-var]', list).forEach(function (row) {
            var n = row.getAttribute('data-var');
            if (names.indexOf(n) < 0) { row.remove(); } else { values[n] = Dvx.qs('input', row).value; }
        });
        names.forEach(function (n) {
            if (Dvx.qs('[data-var="' + n.replace(/"/g, '') + '"]', list)) { return; }
            var m = meta[n] || {};
            var row = document.createElement('div');
            row.className = 'davix-h2i-field-group dvx-var';
            row.setAttribute('data-var', n);
            var initial = values[n] !== undefined ? values[n] : (m.default !== undefined && m.default !== null ? m.default : '');
            row.innerHTML = '<label class="davix-h2i-label"><code>' + esc(n) + '</code>' + (m.required ? ' <span class="dvx-req" title="Required">*</span>' : '') + '</label>' +
                '<input type="text" class="davix-h2i-input" value="' + esc(initial) + '" data-var-input />' +
                (m.description ? '<p class="description davix-h2i-helptext">' + esc(m.description) + '</p>' : '');
            list.appendChild(row);
        });
        // order follows the text
        names.forEach(function (n) {
            var row = Dvx.qs('[data-var="' + n.replace(/"/g, '') + '"]', list);
            if (row) { list.appendChild(row); }
        });
        box.hidden = names.length === 0;
        var holder = box.closest('.dvx-vars-row');
        if (holder) { holder.hidden = box.hidden; } // the row of an empty box is not shown either
    }

    /** The values the person filled in, for the request. Throws when a required one is empty. */
    function collectVars(form) {
        if (!form.__vars) { return null; }
        var out = {};
        var names = found(form);
        var meta = form.__vars.meta || {};
        Dvx.qsa('[data-var]', form.__vars.box).forEach(function (row) {
            var n = row.getAttribute('data-var');
            var v = Dvx.qs('input', row).value;
            if (v !== '') { out[n] = v; }
            else if ((meta[n] || {}).required && names.indexOf(n) > -1) { throw new Error('Fill in the variable "' + n + '" first.'); }
        });
        return out;
    }

    // ------------------------------------------------------------------ your chosen picture, inside the HTML
    /** Above the HTML box of a template run from the sidebar: one click puts the chosen picture (or file) into the HTML, so nobody has to know the variable names. */
    function pictureChips(textarea, header) {
        var scope = Dvx.getVarScope && Dvx.getVarScope();
        if (!scope || scope.kind !== 'media' || !/html/i.test(String(textarea.getAttribute('data-p') || textarea.name || textarea.id || ''))) { return; }
        var holder = header.parentNode;
        if (!holder || Dvx.qs('.dvx-picture-chips', holder)) { return; }
        var image = scope.has.indexOf('image') > -1, pdf = scope.has.indexOf('pdf') > -1;
        var chips = [];
        if (image) {
            chips.push(['Insert the picture', '<img src="{selected_image_url}" alt="{attachment_title}" width="{selected_image_width}" height="{selected_image_height}">']);
            chips.push(['Picture as background', 'style="background-image:url({selected_image_url});background-size:cover"']);
        }
        if (pdf || image) { chips.push(['Link to the file', '<a href="{selected_file_url}">{attachment_title}</a>']); }
        if (!chips.length) { return; }
        var row = document.createElement('div');
        row.className = 'dvx-picture-chips';
        row.innerHTML = '<span class="dvx-picture-chips__label">Use your ' + (image ? 'picture' : 'file') + ' here:</span>' + chips.map(function (c, i) { return '<button type="button" class="dvx-picture-chip" data-chip="' + i + '" title="' + esc(c[1]) + '">' + esc(c[0]) + '</button>'; }).join('');
        row.addEventListener('click', function (e) {
            var b = e.target.closest('[data-chip]');
            if (!b) { return; }
            var text = chips[Number(b.getAttribute('data-chip'))][1];
            var s = textarea.selectionStart || 0, en = textarea.selectionEnd || 0;
            textarea.value = textarea.value.slice(0, s) + text + textarea.value.slice(en);
            textarea.selectionStart = textarea.selectionEnd = s + text.length;
            textarea.focus();
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        });
        holder.insertBefore(row, header.nextSibling);
    }

    // ------------------------------------------------------------------ site variables (the plugin fills these in)
    function wpMenu(textarea, header, before) {
        var vars = Dvx.varList((window.DavixH2I && DavixH2I.wpVars) || []);
        if (!vars.length || Dvx.qs('.dvx-wpvars', header)) { return; }
        var wrap = document.createElement('span');
        wrap.className = 'dvx-wpvars';
        var groups = {};
        vars.forEach(function (v) { (groups[v.group] = groups[v.group] || []).push(v); });
        var items = Object.keys(groups).map(function (g) {
            return '<div class="dvx-wpvars__group">' + esc(g) + '</div>' + groups[g].map(function (v) {
                return '<button type="button" class="dvx-wpvars__item" data-token="' + esc(v.token) + '"><code>' + esc(v.token) + '</code><span>' + esc(v.label) + '</span></button>';
            }).join('');
        }).join('');
        wrap.innerHTML = '<button type="button" class="dvs-icon-btn dvs-icon-btn--ghost dvx-wpvars__btn" aria-haspopup="true" aria-expanded="false" title="Insert a site variable (filled in by the plugin)"><span aria-hidden="true">{ }</span></button>' +
            '<div class="dvx-wpvars__menu" role="menu" hidden><p class="dvx-wpvars__hint">Filled in by the plugin. You type nothing for these.</p>' + items + '</div>';
        var expand = before || Dvx.qs('[data-dvx-expand]', header);
        if (expand) { header.insertBefore(wrap, expand); } else { header.appendChild(wrap); }
        var btn = Dvx.qs('.dvx-wpvars__btn', wrap);
        var menu = Dvx.qs('.dvx-wpvars__menu', wrap);
        wrap.__textarea = textarea;
        pictureChips(textarea, header);
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = menu.hidden;
            Dvx.qsa('.dvx-wpvars__menu').forEach(function (m) { m.hidden = true; });
            menu.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { placeMenu(btn, menu); }
        });
        menu.addEventListener('click', function (e) {
            var item = e.target.closest('[data-token]');
            if (!item) { return; }
            insertAtCursor(textarea, item.getAttribute('data-token'));
            menu.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
        });
        return wrap;
    }

    /** A menu opens below its button when it fits, above when there is more room there, and is never under a bar or off the screen. */
    function placeMenu(btn, menu) {
        var band = window.DvxBand ? window.DvxBand(btn) : { top: 0, bottom: window.innerHeight };
        var r = btn.getBoundingClientRect(), m = 8;
        var w = Math.min(240, window.innerWidth * 0.8);
        var below = band.bottom - r.bottom - m * 2, above = r.top - band.top - m * 2;
        menu.style.position = 'fixed';
        menu.style.width = w + 'px';
        menu.style.right = 'auto';
        menu.style.left = Math.max(8, Math.min(Math.round(r.right - w), window.innerWidth - w - 8)) + 'px';
        menu.style.maxHeight = '320px';
        var h = Math.min(menu.scrollHeight + 14, 320);
        var up = h > below && above > below;
        menu.style.maxHeight = Math.max(80, Math.min(320, Math.floor(up ? above : below))) + 'px';
        if (up) { menu.style.top = 'auto'; menu.style.bottom = Math.round(window.innerHeight - r.top + m) + 'px'; }
        else { menu.style.bottom = 'auto'; menu.style.top = Math.round(r.bottom + m) + 'px'; }
    }

    function insertAtCursor(el, text) {
        var start = el.selectionStart === undefined ? el.value.length : el.selectionStart;
        var end = el.selectionEnd === undefined ? start : el.selectionEnd;
        el.value = el.value.slice(0, start) + text + el.value.slice(end);
        el.selectionStart = el.selectionEnd = start + text.length;
        el.focus();
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }
    window.addEventListener('scroll', function (e) { if (!e.target.closest || !e.target.closest('.dvx-wpvars__menu')) { Dvx.qsa('.dvx-wpvars__menu').forEach(function (m) { m.hidden = true; }); } }, true);
    document.addEventListener('click', function () { Dvx.qsa('.dvx-wpvars__menu').forEach(function (m) { m.hidden = true; }); });

    // ------------------------------------------------------------------ the form
    /**
     * The "Preset" list that sits first on every action's form (and on the metadata screen). It is always shown: with the presets saved for this action, or
     * saying why there are none (none saved yet, not in the plan, could not be loaded).
     *
     * @param {string}   endpoint the service endpoint the action calls
     * @param {Function} apply    called with the chosen preset
     * @return {Element}
     */
    function presetField(endpoint, apply) {
        var g = document.createElement('div');
        g.className = 'davix-h2i-field-group dvx-lib__field dvx-lib__preset';
        g.innerHTML = '<label class="davix-h2i-label">Preset <button type="button" class="hint-btn davix-hint" aria-haspopup="dialog" aria-label="Help: Preset" data-hint-body="A preset is a saved set of settings for this action. Pick one to fill the fields below with its values; you can still change them before you run."><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg></button></label><select class="davix-h2i-select" data-lib-preset disabled><option value="">Loading your presets…</option></select><p class="description davix-h2i-helptext" data-lib-hint></p>';
        var select = Dvx.qs('select', g);
        var hint = Dvx.qs('[data-lib-hint]', g);
        var link = (window.DavixH2I && DavixH2I.adminUrl) ? ' <a href="' + esc(DavixH2I.adminUrl + '&tab=library') + '">Library</a>' : '';
        presets().then(function (res) {
            var mine = res.results.filter(function (p) { return p.endpoint === endpoint; });
            if (res.error) {
                select.innerHTML = '<option value="">Presets could not be loaded</option>';
                hint.textContent = res.error;
                return;
            }
            if (res.endpoints && res.endpoints.indexOf(endpoint) < 0) {
                select.innerHTML = '<option value="">Not in your plan</option>';
                hint.textContent = 'Your plan does not include presets for this action.';
                return;
            }
            if (!mine.length) {
                select.innerHTML = '<option value="">No presets saved for this action yet</option>';
                hint.innerHTML = 'Save the options you use often as a preset in the' + (link || ' Library') + ', and choose it here.';
                return;
            }
            select.innerHTML = '<option value="">None</option>' + mine.map(function (r) { return '<option value="' + esc(r.id) + '">' + esc(r.name) + '</option>'; }).join('');
            select.disabled = false;
            hint.textContent = 'Fills the options below with the values saved in your account. You can still change them.';
            select.addEventListener('change', function () {
                var p = mine.filter(function (x) { return x.id === select.value; })[0];
                if (p) { apply(p); }
            });
        });
        return g;
    }

    function selectBox(label, hint, attr, rows) {
        var g = document.createElement('div');
        g.className = 'davix-h2i-field-group dvx-lib__field';
        g.innerHTML = '<label class="davix-h2i-label">' + esc(label) + '</label><select class="davix-h2i-select" ' + attr + '><option value="">None</option>' +
            rows.map(function (r) { return '<option value="' + esc(r.id) + '">' + esc(r.name) + '</option>'; }).join('') + '</select><p class="description davix-h2i-helptext">' + esc(hint) + '</p>';
        return g;
    }

    function enhance(form) {
        if (form.__libReady) { return; }
        form.__libReady = true;
        var endpoint = form.getAttribute('data-endpoint') || '';
        var wantsTemplates = form.getAttribute('data-templates') === '1';
        var holder = document.createElement('div');
        holder.className = 'dvx-lib';
        form.insertBefore(holder, form.firstChild);

        if (wantsTemplates) {
            var htmlEl = Dvx.qs('[data-p="html"]', form);
            var cssEl = Dvx.qs('[data-p="css"]', form);
            var box = document.createElement('div');
            box.className = 'davix-h2i-field-group dvx-vars';
            box.hidden = true;
            box.setAttribute('data-dvx-vars', '');
            box.innerHTML = '<label class="davix-h2i-label">Your variables</label><p class="description davix-h2i-helptext">Each {{name}} in the HTML or CSS is replaced with what you type here. Add or remove one in the text and its field appears or goes away.</p><div data-dvx-vars-list></div>';
            form.__vars = { box: box, meta: {}, values: {} };
            var anchor = (cssEl || htmlEl);
            var row = anchor ? (anchor.closest('tr') || anchor.parentNode) : null;
            if (row && row.tagName === 'TR') {
                // right under the HTML / CSS fields: a row of its own in the same table
                var tr = document.createElement('tr');
                tr.className = 'dvx-vars-row';
                var td = document.createElement('td');
                td.colSpan = 2;
                td.appendChild(box);
                tr.appendChild(td);
                row.parentNode.insertBefore(tr, row.nextSibling);
            } else { form.appendChild(box); }
            var timer;
            var schedule = function () { clearTimeout(timer); timer = setTimeout(function () { drawVars(form); }, 120); };
            [htmlEl, cssEl].forEach(function (el) {
                if (!el) { return; }
                el.addEventListener('input', schedule);
                var header = el.closest('td') ? Dvx.qs('.davix-h2i-field-header', el.closest('td')) : null;
                if (header) { wpMenu(el, header); }
            });
            box.addEventListener('input', function (e) { var r = e.target.closest('[data-var]'); if (r) { form.__vars.values[r.getAttribute('data-var')] = e.target.value; } });
            drawVars(form);
        }

        if (endpoint) { holder.insertBefore(presetField(endpoint, function (p) { applyPreset(form, p); }), holder.firstChild); }

        if (wantsTemplates) {
            templates().then(function (res) {
                if (res.error || !res.results.length) {
                    var none = document.createElement('div');
                    none.className = 'davix-h2i-field-group dvx-lib__field';
                    none.innerHTML = '<label class="davix-h2i-label">Template</label><select class="davix-h2i-select" disabled><option value="">' + esc(res.error ? 'Templates could not be loaded' : 'No templates saved yet') + '</option></select><p class="description davix-h2i-helptext">' +
                        esc(res.error || 'Save an HTML template with {{variables}} in your Library, and choose it here.') + '</p>';
                    holder.appendChild(none);
                    return;
                }
                var g = selectBox('Template', 'Loads the saved HTML and CSS. Every {{variable}} in it becomes a field below.', 'data-lib-template', res.results);
                holder.appendChild(g);
                Dvx.qs('select', g).addEventListener('change', function (e) {
                    var id = e.target.value;
                    if (!id) { return; }
                    template(id).then(function (r) {
                        if (!r || !r.ok || !r.data) { Dvx.toast((r && r.message) || 'The template could not be loaded.', 'error'); return; }
                        var t = r.data;
                        form.__vars.meta = {};
                        (t.variables || []).forEach(function (v) { form.__vars.meta[v.name] = v; });
                        form.__vars.values = {};
                        setField(form, 'html', t.html || '');
                        setField(form, 'css', t.css || '');
                        drawVars(form);
                        Dvx.toast('Template "' + t.name + '" loaded.', 'success');
                    }).catch(function (err) { Dvx.toast(err.message, 'error'); });
                });
            });
        }
    }

    /** The Automatic rules' HTML and CSS fields (they are not part of an action's form) get the menu of site variables too. */
    function scanRuleFields() {
        Dvx.qsa('textarea[data-vp="html"], textarea[data-vp="css"]').forEach(function (el) {
            if (el.__wpMenu) { return; }
            el.__wpMenu = true;
            var td = el.closest('td');
            var header = td ? Dvx.qs('.davix-h2i-field-header', td) : null;
            if (header) { wpMenu(el, header); }
        });
    }

    function scan() { Dvx.qsa('[data-op-form]').forEach(enhance); scanRuleFields(); }

    Dvx.ready(function () {
        scan();
        new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
    });

    Dvx.library = { collectVars: collectVars, applyPreset: applyPreset, setField: setField, wpMenu: wpMenu, presetField: presetField };
})();
