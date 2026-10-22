/* A "Davix H2I" button on the toolbar of image blocks (Image, Cover, Media & Text): opens the Media Library sidebar for that picture, with every tool. */
(function (wp) {
    'use strict';
    if (!wp || !wp.hooks || !wp.compose || !wp.blockEditor) { return; }

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;
    var cfg = window.DavixH2I || {};

    // which attribute holds the attachment id of each block
    var ID_ATTR = { 'core/image': 'id', 'core/cover': 'id', 'core/media-text': 'mediaId' };

    var withToolbar = wp.compose.createHigherOrderComponent(function (BlockEdit) {
        return function (props) {
            var attr = ID_ATTR[props.name];
            var id = attr ? props.attributes[attr] : 0;
            if (!attr || !id || !props.isSelected) { return el(BlockEdit, props); }
            return el(Fragment, null,
                el(BlockEdit, props),
                el(wp.blockEditor.BlockControls, { group: 'other' },
                    el(wp.components.ToolbarButton, {
                        icon: (cfg.logoBlack || cfg.logo) ? el('img', { src: cfg.logoBlack || cfg.logo, alt: '', style: { width: 20, height: 20 } }) : 'images-alt2',
                        label: __('Edit with Davix H2I', 'davix-h2i'),
                        onClick: function () { if (window.DvxDrawer) { window.DvxDrawer.open([id]); } }
                    })));
        };
    }, 'withDavixToolbar');

    wp.hooks.addFilter('editor.BlockEdit', 'davix-h2i/toolbar', withToolbar);
})(window.wp);
