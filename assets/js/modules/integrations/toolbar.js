/* A "Davix H2I" button on the toolbar of image blocks (Image, Cover, Media & Text): opens the Media Library sidebar for that picture, with every tool.
   On a paragraph or a heading it opens the sidebar for that text: only the actions that suit it, and the result goes back into the block. */
(function (wp) {
    'use strict';
    if (!wp || !wp.hooks || !wp.compose || !wp.blockEditor) { return; }

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;
    var cfg = window.DavixH2I || {};

    // which attribute holds the attachment id of each block
    var IMAGE_ATTRS = { 'core/image': { id: 'id', url: 'url' }, 'core/cover': { id: 'id', url: 'url' }, 'core/media-text': { id: 'mediaId', url: 'mediaUrl', more: { mediaType: 'image' } } };

    // the blocks that hold a text of their own, and what kind of element each one is for the sidebar
    var TEXT_KIND = { 'core/paragraph': 'text', 'core/heading': 'heading' };

    function plain(html) { var d = document.createElement('div'); d.innerHTML = String(html == null ? '' : html); return (d.textContent || '').trim(); }
    function html(value) { var d = document.createElement('div'); d.textContent = String(value); return d.innerHTML.split('\n').join('<br>'); }

    /** Changes the block, or adds a paragraph under it, and reads it back so the sidebar can say what really happened. */
    function applyToBlock(clientId, target, value) {
        var edit = wp.data.dispatch('core/block-editor');
        var read = wp.data.select('core/block-editor');
        if (target === 'block') {
            var before = plain((read.getBlockAttributes(clientId) || {}).content);
            edit.updateBlockAttributes(clientId, { content: html(value) });
            return { before: before, after: plain((read.getBlockAttributes(clientId) || {}).content) };
        }
        var made = wp.blocks.createBlock('core/paragraph', { content: html(value) });
        edit.insertBlocks(made, read.getBlockIndex(clientId) + 1, read.getBlockRootClientId(clientId));
        var now = read.getBlock(made.clientId);
        return { before: '', after: now ? plain(now.attributes.content) : '' };
    }

    /** The words of the whole page in reading order, one block after the other: what a title is written for. */
    function pageText() {
        var out = [];
        (function walk(blocks) {
            blocks.forEach(function (b) {
                var own = TEXT_KIND[b.name] ? plain(b.attributes.content) : '';
                if (own) { out.push(own); }
                walk(b.innerBlocks || []);
            });
        })(wp.data.select('core/block-editor').getBlocks());
        return out.join('\n\n');
    }

    // the names a block gives its texts; any other text of a block is named after its attribute
    var NAMES = { 'core/button': { text: 'Button text' }, 'core/quote': { value: 'Quote', citation: 'Citation' }, 'core/pullquote': { value: 'Quote', citation: 'Citation' }, 'core/verse': { content: 'Verse' }, 'core/preformatted': { content: 'Text' }, 'core/details': { summary: 'Summary' }, 'core/paragraph': { content: 'Text' }, 'core/heading': { content: 'Heading' }, 'core/read-more': { content: 'Link text' }, 'core/post-excerpt': { moreText: 'Link text' }, 'core/search': { label: 'Label', buttonText: 'Button text', placeholder: 'Placeholder' } };
    function humanize(name) { return name.replace(/([a-z])([A-Z])/g, '$1 $2').replace(/[_-]+/g, ' ').replace(/^./, function (c) { return c.toUpperCase(); }); }

    /** Every text a block holds that is written in the block itself (rich text or plain text; not lists, which are made of items), with the name for it. */
    function textFields(props) {
        var type = wp.blocks.getBlockType(props.name);
        if (!type || IMAGE_ATTRS[props.name]) { return []; }
        var out = [];
        Object.keys(type.attributes || {}).forEach(function (name) {
            var def = type.attributes[name] || {};
            var writes = def.source === 'html' || def.source === 'text' || def.source === 'rich-text' || def.type === 'rich-text';
            var value = props.attributes[name];
            if (!writes || def.multiline === 'li' || typeof value !== 'string' && !(value && typeof value.toString === 'function' && value.originalHTML !== undefined)) { return; }
            var text = plain(value && value.originalHTML !== undefined ? value.originalHTML : value);
            if (!text) { return; }
            out.push({ id: name, label: (NAMES[props.name] || {})[name] || ((type.title || '') + ' ' + humanize(name)).trim(), text: text, heading: props.name === 'core/heading' });
        });
        return out;
    }

    function openForFields(props, fields) {
        if (!window.DvxPost || !window.DvxPost.openElement) { return; }
        window.DvxPost.openElement({
            kind: 'fields',
            label: wp.blocks.getBlockType(props.name).title,
            fields: fields,
            context: pageText(),
            apply: function (target, value) {
                var name = target.replace(/^el:/, '');
                var before = plain((wp.data.select('core/block-editor').getBlockAttributes(props.clientId) || {})[name]);
                var change = {};
                change[name] = html(value);
                wp.data.dispatch('core/block-editor').updateBlockAttributes(props.clientId, change);
                return { before: before, after: plain((wp.data.select('core/block-editor').getBlockAttributes(props.clientId) || {})[name]) };
            }
        });
    }

    function openForText(props) {
        if (!window.DvxPost || !window.DvxPost.openElement) { return; }
        window.DvxPost.openElement({
            kind: TEXT_KIND[props.name],
            text: plain(props.attributes.content),
            context: pageText(),
            apply: function (target, value) { return applyToBlock(props.clientId, target, value); }
        });
    }

    var withToolbar = wp.compose.createHigherOrderComponent(function (BlockEdit) {
        return function (props) {
            var fields = props.isSelected ? textFields(props) : [];
            if (fields.length) {
                return el(Fragment, null,
                    el(BlockEdit, props),
                    el(wp.blockEditor.BlockControls, { group: 'other' },
                        el(wp.components.ToolbarButton, {
                            icon: (cfg.logoBlack || cfg.logo) ? el('img', { src: cfg.logoBlack || cfg.logo, alt: '', style: { width: 20, height: 20 } }) : 'superhero',
                            label: __('Davix H2I: what can be done with this text', 'davix-h2i'),
                            onClick: function () { openForFields(props, textFields(props)); }
                        })));
            }
            var image = IMAGE_ATTRS[props.name];
            if (!image || !props.isSelected) { return el(BlockEdit, props); }
            var id = props.attributes[image.id];
            var icon = (cfg.logoBlack || cfg.logo) ? el('img', { src: cfg.logoBlack || cfg.logo, alt: '', style: { width: 20, height: 20 } }) : 'images-alt2';
            // an image that is there is edited; an empty block is where a new image is made
            return el(Fragment, null,
                el(BlockEdit, props),
                el(wp.blockEditor.BlockControls, { group: 'other' },
                    el(wp.components.ToolbarButton, {
                        icon: icon,
                        label: id ? __('Edit this image with Davix H2I', 'davix-h2i') : __('Make an image with Davix H2I', 'davix-h2i'),
                        onClick: function () {
                            if (!window.DvxPost) { return; }
                            window.DvxPost.openElement({
                                kind: 'image',
                                attachment: id || 0,
                                apply: function (target, made) {
                                    var attrs = {};
                                    attrs[image.id] = made.id;
                                    attrs[image.url] = made.url;
                                    props.setAttributes(Object.assign(attrs, image.more || {}));
                                    return { before: '', after: made.url };
                                }
                            });
                        }
                    })));
        };
    }, 'withDavixToolbar');

    wp.hooks.addFilter('editor.BlockEdit', 'davix-h2i/toolbar', withToolbar);

    // the button of the whole page, in the header bar of the editor next to the other pinned buttons
    if (wp.plugins && wp.plugins.registerPlugin) {
        wp.plugins.registerPlugin('davix-h2i-header', {
            render: function () {
                // the header bar keeps its pinned buttons in a slot of this name: whatever fills it shows next to them
                var Pinned = (wp.editor && wp.editor.PinnedItems) || (wp.editPost && wp.editPost.PinnedItems);
                if (!Pinned && wp.components.Fill) { Pinned = function (p) { return el(wp.components.Fill, { name: 'PinnedItems/' + p.scope }, p.children); }; }
                if (!Pinned) { return null; }
                var mark = cfg.logoBlack || cfg.logo;
                return el(Pinned, { scope: 'core' },
                    el(wp.components.Button, {
                        className: 'davix-h2i-header-btn',
                        icon: mark ? el('img', { src: mark, alt: '', style: { width: 20, height: 20 } }) : 'superhero',
                        label: __('Davix H2I: text, files and what can be made for this page', 'davix-h2i'),
                        onClick: function () { if (window.DvxPost && window.DvxPost.open) { window.DvxPost.open({ tab: 'post-text' }); } }
                    }));
            }
        });
    }
})(window.wp);
