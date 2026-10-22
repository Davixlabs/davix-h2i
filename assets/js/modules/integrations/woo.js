/* The product screen: the AI writes the descriptions from the product photos; "Use" puts the text in the product's fields (nothing is saved until you update the product). */
(function () {
    'use strict';
    var box = document.querySelector('[data-dvw-woo]');
    if (!box || !window.Dvx) { return; }

    var q = function (s) { return box.querySelector(s); };
    var note = q('[data-dvw-woo-note]');
    var spin = q('[data-dvw-woo-spin]');
    var result = q('[data-dvw-woo-result]');

    function field(id) { return document.getElementById(id); }

    function gallery() {
        var g = field('product_image_gallery');
        return g && g.value ? g.value.split(',').map(Number).filter(Boolean) : [];
    }

    function setEditor(id, html) {
        var ed = window.tinyMCE && window.tinyMCE.get(id);
        if (ed && !ed.isHidden()) { ed.setContent(html); ed.save(); return; }
        var ta = field(id);
        if (ta) { ta.value = html; ta.dispatchEvent(new Event('input', { bubbles: true })); }
    }

    function paragraphs(text) {
        return String(text || '').split(/\n{2,}|\r\n{2,}/).map(function (p) { return p.trim(); }).filter(Boolean).map(function (p) { return '<p>' + Dvx.esc(p) + '</p>'; }).join('\n');
    }

    q('[data-dvw-woo-write]').addEventListener('click', function () {
        var thumb = field('_thumbnail_id');
        var short = field('excerpt');
        note.textContent = '';
        spin.classList.add('is-active');
        Dvx.api('integrations/woo/describe', { method: 'POST', body: { name: (field('title') || {}).value || '', image: thumb ? Number(thumb.value) || 0 : 0, gallery: gallery(), text: short ? short.value : '' } })
            .then(function (res) {
                q('[data-dvw-woo-short]').value = res.short_description || '';
                q('[data-dvw-woo-long]').value = res.long_description || '';
                result.hidden = false;
            })
            .catch(function (err) { note.textContent = err.message; })
            .then(function () { spin.classList.remove('is-active'); });
    });

    box.addEventListener('click', function (e) {
        var b = e.target.closest('[data-dvw-woo-use]');
        if (!b) { return; }
        if (b.getAttribute('data-dvw-woo-use') === 'short') { setEditor('excerpt', paragraphs(q('[data-dvw-woo-short]').value)); } else { setEditor('content', paragraphs(q('[data-dvw-woo-long]').value)); }
        note.textContent = Dvx.i18n.done + '. ' + (box.getAttribute('data-saved-hint') || 'Update the product to save it.');
    });
})();
