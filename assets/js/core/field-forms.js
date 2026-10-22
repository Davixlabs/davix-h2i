/* Puts Studio's beginner forms on the parameters that are JSON in the API (chart data, a list of steps, name and value pairs ...).

   The server marks such a field with data-spec (the contract's own description of it). Here the form is drawn in its place; the original box stays as the
   field the request is read from, so nothing else has to know. "Edit as code" in the form shows the same value as JSON, exactly as in Studio. */
(function () {
    'use strict';
    if (!window.DvxSpecs || !window.DvxFields) { return; }

    function mountOne(box) {
        if (box.__pfw) { return; }
        var meta;
        try { meta = JSON.parse(box.getAttribute('data-spec')); } catch (e) { return; }
        var spec = window.DvxSpecs.specFor(meta.op, meta.def, null);
        box.__pfw = true;
        if (!spec) { return; }   // nothing a form says better than the code: it stays a box
        var host = document.createElement('div');
        host.className = 'dvx-pfw';
        box.parentNode.insertBefore(host, box);
        box.hidden = true;
        box.style.display = 'none';
        var row = box.closest('td, .davix-h2i-field-group');
        if (row) { Dvx.qsa('[data-dvx-expand]', row).forEach(function (b) { b.style.display = 'none'; }); }

        function stored() {
            var t = box.value.trim();
            if (!t) { return undefined; }
            try { return JSON.parse(t); } catch (e) { return t; }
        }
        var form;
        function draw() {
            if (form) { form.destroy(); }
            form = window.DvxFields.mount(host, spec, stored(), {
                label: meta.def.name,
                onChange: function (v) {
                    box.value = v === undefined ? '' : JSON.stringify(v);
                    box.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        }
        draw();
        // a preset or a template put a new value in the box
        box.addEventListener('dvx:set', draw);
    }

    function scan() { Dvx.qsa('textarea[data-spec], input[data-spec]').forEach(mountOne); }

    Dvx.ready(function () {
        scan();
        new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
    });
})();
