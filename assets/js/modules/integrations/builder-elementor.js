/* The Davix H2I button in the top bar of the Elementor editor, just before "Preview Changes". */
(function () {
    'use strict';
    var host = window.DavixBuilderHost;
    if (!host) { return; }
    function postId() { return window.elementor && elementor.config && elementor.config.document ? parseInt(elementor.config.document.id, 10) || 0 : 0; }

    host.keep(function () {
        var preview = document.querySelector('#elementor-editor-wrapper-v2 button[aria-label="Preview Changes"]');
        if (!preview || document.querySelector('#elementor-editor-wrapper-v2 .davix-builder-btn')) { return; }
        var slot = preview.parentElement && preview.parentElement.tagName === 'SPAN' ? preview.parentElement : preview;
        var wrap = document.createElement('span');
        wrap.className = slot.className;
        wrap.appendChild(host.button('button', preview.className, postId));
        slot.parentElement.insertBefore(wrap, slot);
    });
})();
