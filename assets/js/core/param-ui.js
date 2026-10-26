/* Studio's behaviour for the parameters of an action form (ported from Davix H2I Studio's form.js):
   - a number with a range of at most 1000 gets a slider beside its box,
   - a colour gets a swatch that opens the colour picker,
   - a field that only applies when another one has a value (dependsOn) is shown only then, and is not sent while hidden,
   - a field that is required when another one has a value (requiredWhen), or always, gets the red star,
   - "reset" appears beside the label of a field that was changed, and puts the default back.
   The server marks each such control with data-pmeta (the contract's own description of the parameter). */
(function () {
    'use strict';
    var qsa = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    function isSet(v) { return !(v === undefined || v === null || v === '' || (Array.isArray(v) && !v.length)); }
    function metaOf(el) { if (el.__pm === undefined) { try { el.__pm = JSON.parse(el.getAttribute('data-pmeta')); } catch (e) { el.__pm = null; } } return el.__pm; }
    function rowOf(el) { return el.closest('tr, .davix-h2i-field-group') || el.parentNode; }
    function scopeOf(el) { return el.closest('[data-op-form], form, .davix-h2i-form') || document; }

    function raw(el) { return el.type === 'checkbox' ? (el.checked ? 'true' : 'false') : el.value; }

    /** The value another field holds, as a condition sees it: what is typed, or the default of that field. */
    function valueOf(el, field) {
        var scope = scopeOf(el), key = el.getAttribute('data-pkey'), p = el.getAttribute('data-p'), c = null;
        if (key !== null) { c = scope.querySelector('[data-p="' + p + '"][data-pkey="' + field + '"]'); }
        if (!c) { c = scope.querySelector('[data-p="' + field + '"]:not([type=hidden])'); }
        if (!c) { return undefined; }
        var v = raw(c);
        if (!isSet(v)) { var m = metaOf(c); if (m && m.default !== undefined && m.default !== null) { v = String(m.default); } }
        return v;
    }

    function holds(el, cond) {
        var v = valueOf(el, cond.field);
        // "present" (the crop box: all four or none) is not a reason to hide a field; Studio shows them, so does this form
        if (cond.empty !== undefined) { return cond.empty === !isSet(v); }
        if (cond.equals !== undefined) { return String(v) === String(cond.equals); }
        if (Array.isArray(cond.in)) { return cond.in.map(String).indexOf(String(v)) !== -1; }
        if (cond.notEquals !== undefined) { return String(v) !== String(cond.notEquals); }
        return true;
    }

    function star(el, on) {
        var label = rowOf(el).querySelector('label.davix-h2i-label');
        if (!label) { return; }
        var s = label.querySelector('.dvx-req');
        if (on && !s) { s = document.createElement('span'); s.className = 'dvx-req'; s.setAttribute('aria-hidden', 'true'); s.textContent = '*'; label.insertBefore(s, label.querySelector('.hint-btn')); }
        if (!on && s) { s.remove(); }
    }

    function refreshRules(el) {
        var m = metaOf(el);
        if (!m) { return; }
        if (m.dependsOn && m.dependsOn.length) {
            var show = m.dependsOn.every(function (c) { return holds(el, c); });
            var row = rowOf(el);
            row.classList.toggle('dvx-dep-hidden', !show);
            if (show) { row.removeAttribute('data-dep-hidden'); } else { row.setAttribute('data-dep-hidden', '1'); }
        }
        var req = m.required === true || (m.requiredWhen && m.requiredWhen.length && m.requiredWhen.every(function (c) { return holds(el, c); }));
        star(el, !!req);
    }

    function isDefault(el) {
        var m = metaOf(el) || {}, v = raw(el);
        if (el.type === 'checkbox') { return v === String(m.default === true); }
        return m.default !== undefined && m.default !== null ? v === String(m.default) : v === '';
    }

    function setValue(el, v) {
        if (el.type === 'checkbox') { el.checked = v === 'true'; } else { el.value = v; }
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function refreshReset(el) {
        var head = rowOf(el), label = head.querySelector('label.davix-h2i-label');
        if (!label || el.type === 'hidden') { return; }
        var btn = head.querySelector('.dvx-reset');
        var changed = !isDefault(el);
        if (changed && !btn) {
            btn = document.createElement('button');
            btn.type = 'button'; btn.className = 'dvs-icon-btn dvs-icon-btn--ghost dvx-reset'; btn.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>'; btn.title = 'Back to default'; btn.setAttribute('aria-label', 'Back to default');
            btn.addEventListener('click', function () {
                var m = metaOf(el) || {};
                setValue(el, el.type === 'checkbox' ? String(m.default === true) : (m.default !== undefined && m.default !== null ? String(m.default) : ''));
            });
            label.parentNode.insertBefore(btn, label.nextSibling);
        }
        if (btn) { btn.hidden = !changed; }
    }

    // ---------------------------------------------------------------- slider
    function sliderBounds(m) {
        if (m.minimum === undefined || m.maximum === undefined) { return null; }
        var span = m.maximum - m.minimum;
        return span > 0 && span <= 1000 ? { min: m.minimum, max: m.maximum, step: m.type === 'integer' ? 1 : (span <= 2 ? 0.05 : 'any') } : null;
    }
    function mountSlider(el, m) {
        var sb = sliderBounds(m);
        if (!sb || el.type !== 'number') { return; }
        var wrap = document.createElement('div');
        wrap.className = 'dvx-range';
        var rng = document.createElement('input');
        rng.type = 'range'; rng.min = sb.min; rng.max = sb.max; rng.step = sb.step === 'any' ? (m.maximum - m.minimum) / 100 : sb.step;
        rng.setAttribute('aria-label', m.name || 'value');
        el.parentNode.insertBefore(wrap, el);
        wrap.appendChild(rng); wrap.appendChild(el);
        el.step = sb.step;
        function paint() { var pct = (rng.value - sb.min) / (sb.max - sb.min) * 100; rng.style.setProperty('--dvx-fill', Math.max(0, Math.min(100, pct)) + '%'); }
        function fromBox() { rng.value = isSet(el.value) ? el.value : (m.default !== undefined && m.default !== null ? m.default : sb.min); paint(); }
        rng.addEventListener('input', function () { el.value = rng.value; paint(); el.dispatchEvent(new Event('input', { bubbles: true })); });
        el.addEventListener('input', fromBox);
        el.addEventListener('change', fromBox);
        fromBox();
    }

    // ---------------------------------------------------------------- colour
    function isColor(el, m) {
        if (el.type !== 'text' || (m.type && m.type !== 'string')) { return false; }
        return m.format === 'hex-color' || /colou?r$/i.test(m.name || '') || /^(background|bg|fill|stroke|tint)$/i.test(m.name || '') ||
            /^#[0-9a-f]{3,8}$/i.test(String(m.default || '')) || (m.pattern && /\[0-9a-fA-F\]/.test(m.pattern));
    }
    function mountColor(el, m) {
        if (!isColor(el, m)) { return; }
        var wrap = document.createElement('div');
        wrap.className = 'dvx-color';
        var sw = document.createElement('button');
        sw.type = 'button'; sw.className = 'dvx-swatch'; sw.setAttribute('aria-label', 'Pick a colour'); sw.title = 'Pick a colour';
        var pick = document.createElement('input');
        pick.type = 'color'; pick.tabIndex = -1; pick.className = 'dvx-swatch-native'; pick.setAttribute('aria-hidden', 'true');
        el.parentNode.insertBefore(wrap, el);
        wrap.appendChild(sw); wrap.appendChild(pick); wrap.appendChild(el);
        function colour() { var v = el.value.trim() || (m.default || ''); return v && window.CSS && CSS.supports('color', v) ? v : ''; }
        function paint() {
            var c = colour();
            sw.style.setProperty('--sw', c || 'transparent');
            sw.classList.toggle('is-empty', !c);
            var hex = /^#[0-9a-f]{6}/i.test(c) ? c.slice(0, 7) : (/^#[0-9a-f]{3}$/i.test(c) ? '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3] : '#000000');
            pick.value = hex;
        }
        sw.addEventListener('click', function () { if (pick.showPicker) { try { pick.showPicker(); return; } catch (e) { /* older browsers */ } } pick.click(); });
        pick.addEventListener('input', function () { el.value = pick.value; paint(); el.dispatchEvent(new Event('input', { bubbles: true })); });
        el.addEventListener('input', paint);
        el.addEventListener('change', paint);
        if (!el.placeholder) { el.placeholder = '#rrggbb'; }
        el.spellcheck = false;
        paint();
    }

    // ---------------------------------------------------------------- variables ({ } menu), as in Studio
    var FILE_TOKENS = [['{name}', 'The input file name, without its extension'], ['{index}', '1, 2, 3 ... for each result'], ['{date}', 'Today, as YYYY-MM-DD'], ['{time}', 'The time (UTC), as HH-MM-SS'], ['{format}', 'The result file type'], ['{operation}', 'The operation that made it']];
    var HF_TOKENS = [['{n}', 'The page number'], ['{total}', 'How many pages there are'], ['{date}', 'Today, as YYYY-MM-DD'], ['{title}', 'The document title']];
    var CHROMIUM_TOKENS = [['<span class="pageNumber"></span>', 'The page number'], ['<span class="totalPages"></span>', 'How many pages there are'], ['<span class="date"></span>', "Today's date"], ['<span class="title"></span>', 'The document title'], ['<span class="url"></span>', 'The page address']];
    var TOKEN_MAP = {
        'pdfs.headers-footers/header': HF_TOKENS, 'pdfs.headers-footers/footer': HF_TOKENS,
        'pdfs.headers-footers/page_numbers': [['{n}', 'The page number'], ['{total}', 'How many pages there are']],
        'pdfs.watermark/pageNumberTemplate': [['{page}', 'The page number'], ['{totalPages}', 'How many pages there are']],
        'render.html-to-pdf/headerTemplate': CHROMIUM_TOKENS, 'render.html-to-pdf/footerTemplate': CHROMIUM_TOKENS
    };
    function tokensFor(el) {
        var form = el.closest('[data-op-form]'), id = form ? form.getAttribute('data-endpoint') : '';
        var name = el.getAttribute('data-pkey') || el.getAttribute('data-p');
        if (name === 'filename_template') { return FILE_TOKENS; }
        return TOKEN_MAP[id + '/' + name] || null;
    }
    var menu = null, menuBtn = null;
    function closeMenu() { if (menu) { menu.remove(); } if (menuBtn) { menuBtn.setAttribute('aria-expanded', 'false'); } menu = menuBtn = null; }
    function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function openMenu(btn, el, list) {
        if (menu && menuBtn === btn) { closeMenu(); return; }
        closeMenu();
        menuBtn = btn; btn.setAttribute('aria-expanded', 'true');
        menu = document.createElement('div');
        menu.className = 'dvx-tokmenu'; menu.setAttribute('role', 'menu');
        menu.innerHTML = '<div class="dvx-tokmenu__head">Click one to add it where you are typing</div><div class="dvx-tokmenu__list">' + list.map(function (t, i) {
            return '<button type="button" role="menuitem" class="dvx-tokmenu__item" data-tok="' + i + '"><code>' + esc(t[0].replace(/</g, '‹').replace(/>/g, '›')) + '</code><span>' + esc(t[1]) + '</span></button>';
        }).join('') + '</div>';
        document.body.appendChild(menu);
        var band = window.DvxBand ? window.DvxBand(btn) : { top: 0, bottom: window.innerHeight };
        var r = btn.getBoundingClientRect(), vw = document.documentElement.clientWidth, m = 8, width = Math.min(300, vw - 16);
        var below = band.bottom - r.bottom - m * 2, above = r.top - band.top - m * 2;
        menu.style.width = width + 'px';
        menu.style.left = Math.round(Math.max(8, Math.min(r.right - width, vw - width - 8))) + 'px';
        var h = Math.min(menu.scrollHeight, 360), up = h > below && above > below;
        menu.style.maxHeight = Math.max(120, Math.min(360, Math.floor(up ? above : below))) + 'px';
        if (up) { menu.style.bottom = Math.round(window.innerHeight - r.top + m) + 'px'; } else { menu.style.top = Math.round(r.bottom + m) + 'px'; }
        menu.addEventListener('mousedown', function (e) { e.preventDefault(); });   // the field keeps its caret
        menu.addEventListener('click', function (e) {
            var b = e.target.closest('[data-tok]');
            if (!b) { return; }
            var text = list[Number(b.getAttribute('data-tok'))][0];
            var start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
            var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : start;
            el.value = el.value.slice(0, start) + text + el.value.slice(end);
            closeMenu(); el.focus();
            try { el.setSelectionRange(start + text.length, start + text.length); } catch (x) { /* not a text control */ }
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }
    document.addEventListener('mousedown', function (e) { if (menu && !menu.contains(e.target) && !(menuBtn && menuBtn.contains(e.target))) { closeMenu(); } }, true);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenu(); } }, true);
    window.addEventListener('resize', closeMenu);
    window.addEventListener('scroll', function (e) { if (menu && !menu.contains(e.target)) { closeMenu(); } }, true);

    function mountTokens(el) {
        var list = tokensFor(el);
        var label = rowOf(el).querySelector('label.davix-h2i-label');
        if (!list || !label || rowOf(el).querySelector('.dvx-tokbtn')) { return; }
        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'dvx-tokbtn'; btn.setAttribute('aria-haspopup', 'menu'); btn.setAttribute('aria-expanded', 'false'); btn.title = 'Variables you can use here';
        btn.innerHTML = '<span>{ }</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
        btn.addEventListener('click', function () { openMenu(btn, el, list); });
        var head = label.parentNode;
        head.insertBefore(btn, head.querySelector('[data-dvx-expand]'));
    }

    function mount(el) {
        if (el.__pui) { return; }
        el.__pui = true;
        var m = metaOf(el);
        if (!m) { return; }
        mountSlider(el, m);
        mountColor(el, m);
        mountTokens(el);
        refreshRules(el);
        refreshReset(el);
    }

    function scan() { qsa('[data-pmeta]').forEach(mount); }
    function refreshAll(root) {
        qsa('[data-pmeta]', root).forEach(function (el) { refreshRules(el); refreshReset(el); });
    }

    var queued = false;
    function later() { if (queued) { return; } queued = true; window.requestAnimationFrame(function () { queued = false; scan(); }); }
    function onChange(e) {
        var t = e.target;
        if (!t || !t.closest) { return; }
        var scope = scopeOf(t);
        refreshAll(scope === document ? document.body : scope);
    }

    document.addEventListener('input', onChange, true);
    document.addEventListener('change', onChange, true);
    document.addEventListener('dvx:set', onChange, true);
    function start() { scan(); new MutationObserver(later).observe(document.body, { childList: true, subtree: true }); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
