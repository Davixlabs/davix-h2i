/* The grey example inside an empty box, for every box of the plugin. A box that already has one keeps it (the contract gives one for many settings, and the forms
   write their own). For the others it is found here, in this order: the example the setting has (its hint carries the contract's definition), the example
   Studio uses for a setting of that name (x, width, opacity, page ...: assets/js/shared/field-placeholders.js), an example written inside its own hint text
   ("for example #FF8800"), one made from its name, and last one made from its label and its limits. It runs on every screen once, and again whenever a screen
   draws a box (a sidebar, a rule, a form of rows). Nothing is ever put in a box: a placeholder is only shown while the box is empty and is never sent. */
(function () {
    'use strict';
    var Studio = window.StudioPlaceholders || {};
    var BY_NAME = Studio.BY_NAME || {};

    function first(t) { return String(t == null ? '' : t).split('\n')[0].replace(/^e\.g\.\s*/i, '').trim(); }

    /** An example written in a text: for example "#FF8800", e.g. 1200, Example: 10. */
    function inText(text) {
        text = String(text || '');
        var q = /(?:e\.g\.|for example|examples?:?)\s*[“"]([^”"\n]{1,40})[”"]/i.exec(text);
        if (q) { return q[1].trim(); }
        var b = /(?:e\.g\.|for example|examples?:?)\s+([#\w@./:+-]{1,40})(?=[,.;)\s]|$)/i.exec(text);
        if (b && !/^(a|an|the|one|your|this|these|that|many|when|if)$/i.test(b[1])) { return b[1].replace(/[.,;]+$/, ''); }
        return '';
    }

    var KIND = [
        [/(^|_)(url|uri|link|href)s?$|website|address$/i, 'https://example.com'],
        [/e-?mail/i, 'ada@example.com'],
        [/phone|^tel$/i, '+44 20 7946 0958'],
        [/colou?r|^fill$|^stroke$/i, '#ff6600'],
        [/password|passphrase/i, 'Type the password'],
        [/secret|token/i, 'Type the secret'],
        [/^(lang|language|locale)$/i, 'en'],
        [/(^|_)(tz|timezone)$/i, 'Europe/London'],
        [/date$|^(from|to|since|until|before|after)$/i, '2026-12-24'],
        [/prefix|suffix/i, 'my-'],
        [/file_?name|^name$/i, 'report-2026'],
        [/title|heading|caption|label/i, 'Annual report'],
        [/author|owner|creator/i, 'Ada Lovelace'],
        [/(^|_)(text|message|body|content|prompt|description|notes?)$/i, 'Type your text here'],
        [/(^|_)(id|ids)$/i, 'abc123'],
        [/(^|_)(key|field|column|property|attribute|param)s?$/i, 'name'],
        [/path|selector/i, 'body h1'],
        [/query|search|term|keyword/i, 'invoice'],
        [/endpoint|operation$/i, 'images.resize']
    ];

    /** One example for one box: { name, label, type, def, min, max, value } */
    function sample(i) {
        var def = i.def || {};
        var leaf = String(i.name || '').split(/[.\[\]_]{2,}|\./).pop();
        var low = String(i.name || '').split('.').pop();
        if (def.placeholder) { return first(def.placeholder); }
        if (def.example !== undefined && def.example !== null && typeof def.example !== 'object') { return first(def.example); }
        var known = BY_NAME[leaf] !== undefined ? BY_NAME[leaf] : BY_NAME[low];
        if (known !== undefined && first(known)) { return first(known); }
        var text = inText(def.description || i.hint || '');
        if (i.type === 'number') {
            if (text && isFinite(Number(text))) { return text; }
            if (typeof def.default === 'number') { return String(def.default); }
            var min = i.min !== undefined && i.min !== '' ? Number(i.min) : def.minimum, max = i.max !== undefined && i.max !== '' ? Number(i.max) : def.maximum;
            if (min !== undefined && max !== undefined && isFinite(min) && isFinite(max)) { return String(max - min <= 100 ? Math.round((min + max) / 2) : Math.max(min, 1)); }
            if (min !== undefined && isFinite(min)) { return String(Math.max(min, 1)); }
            if (max !== undefined && isFinite(max)) { return String(Math.min(max, 10)); }
            return '10';
        }
        if (text) { return text; }
        for (var k = 0; k < KIND.length; k++) { if (KIND[k][0].test(leaf) || KIND[k][0].test(low)) { return KIND[k][1]; } }
        if (def.type === 'array' || i.ptype === 'json' && /list|rows|items|steps|layers|columns|regions|points|events|words|fields|blocks|variants|entries|operations|rules/i.test(leaf)) { return '[ ]'; }
        if (def.type === 'object' || i.ptype === 'json') { return '{ }'; }
        var label = String(i.label || leaf || '').replace(/\s*\*\s*$/, '').trim().toLowerCase();
        if (i.tag === 'textarea') { return label ? 'Type or paste the ' + label : 'Type or paste the text here'; }
        return label ? 'Type the ' + label : 'Type here';
    }

    function labelOf(el) {
        var wrap = el.closest('tr, .davix-h2i-field-group, .pfw-f, .dvx-frow, .dvx-field') || el.parentElement;
        var l = wrap && wrap.querySelector('label');
        if (!l) { return ''; }
        var own = Array.prototype.filter.call(l.childNodes, function (n) { return n.nodeType === 3; }).map(function (n) { return n.textContent; }).join(' ').replace(/\s+/g, ' ').trim();
        return own || l.textContent.replace(/\s+/g, ' ').trim();
    }
    function defOf(el) {
        var wrap = el.closest('tr, .davix-h2i-field-group, .pfw-f, .dvx-frow, .dvx-field') || el.parentElement;
        var b = wrap && wrap.querySelector('[data-hint-def]');
        if (!b) { return { def: null, hint: (wrap && wrap.querySelector('[data-hint-body]') || { getAttribute: function () { return ''; } }).getAttribute('data-hint-body') || '' }; }
        try { return { def: JSON.parse(b.getAttribute('data-hint-def')), hint: b.getAttribute('data-hint-body') || '' }; } catch (e) { return { def: null, hint: '' }; }
    }

    var SKIP = 'input[type=hidden],input[type=checkbox],input[type=radio],input[type=file],input[type=range],input[type=color],input[type=date],input[type=button],input[type=submit],input[type=search]';
    function fill(root) {
        Array.prototype.forEach.call((root || document).querySelectorAll('input, textarea'), function (el) {
            if (el.matches(SKIP) || el.hidden || el.disabled || el.readOnly || (el.getAttribute('placeholder') || '').trim() !== '' || el.closest('[data-dvx-no-placeholder], template, #wpadminbar, .wp-editor-wrap, .block-editor-block-list__layout')) { return; }
            if (!el.closest('.davix-admin, .davix-h2i-modal, .dvs-drawer, [id^=dvx], .dvx-error-modal, [class*=dvx-], [class*=davix-h2i], [data-p]')) { return; }
            var d = defOf(el);
            var path = el.getAttribute('data-p') || el.getAttribute('name') || el.id || '';
            var name = (d.def && d.def.name) || String(path).replace(/\]/g, '').split(/[.\[]/).filter(Boolean).pop() || '';
            if (name === 's') { name = ''; }
            var type = el.tagName === 'TEXTAREA' ? 'text' : (el.type === 'number' ? 'number' : 'text');
            var ph = sample({
                name: name, label: labelOf(el), type: type, tag: el.tagName.toLowerCase(), def: d.def, hint: d.hint,
                min: el.getAttribute('min') || '', max: el.getAttribute('max') || '', ptype: el.getAttribute('data-ptype') || ''
            });
            if (ph) { el.setAttribute('placeholder', ph); }
        });
    }

    var pending = false;
    function soon() {
        if (pending) { return; }
        pending = true;
        (window.requestAnimationFrame || setTimeout)(function () { pending = false; try { fill(document); } catch (e) { /* a box without an example is no reason to stop anything */ } });
    }

    window.DvxPlaceholders = { sample: sample, inText: inText, fill: fill };
    if (window.Dvx && window.Dvx.ready) { window.Dvx.ready(soon); }
    if (window.MutationObserver && document.body) { new MutationObserver(soon).observe(document.body, { childList: true, subtree: true }); }
    document.addEventListener('DOMContentLoaded', soon);
    soon();
})();
