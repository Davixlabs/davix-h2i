/* The Davix H2I button of the post editor (block editor and classic editor, products included) and what its sidebar needs from the post.

   The sidebar is the same one the Media Library opens, with the tools for the post: Write (SEO text, summary, titles ...), Images (every image of the post), Product
   (WooCommerce), Create. Texts are shown first and put where the person chooses (title, excerpt, SEO plugin ...); nothing changes before they press Save, and in the
   editor nothing is stored before they update the post. */
(function () {
    'use strict';
    if (!window.Dvx || !window.DvxDrawer) { return; }
    var esc = Dvx.esc;
    var cfg = window.DavixH2I || {};
    var ctxCache = null;
    var embed = cfg.embed || null; // inside a page builder's frame: the post lives on the server, not in an editor of this page

    function isBlock() { return !embed && document.body.classList.contains('block-editor-page') && window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId; }
    function field(id) { return document.getElementById(id); }
    function fire(el) { el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }

    function postId() {
        if (embed) { return embed.postId; }
        if (isBlock()) { return wp.data.select('core/editor').getCurrentPostId(); }
        var f = field('post_ID');
        return f ? parseInt(f.value, 10) || 0 : 0;
    }

    function stripHtml(html) {
        var div = document.createElement('div');
        div.innerHTML = html || '';
        return (div.textContent || '').replace(/\s+\n/g, '\n').trim();
    }

    function currentTitle() {
        if (embed) { return ''; }
        if (isBlock()) { return wp.data.select('core/editor').getEditedPostAttribute('title') || ''; }
        return (field('title') || {}).value || '';
    }

    function currentText() {
        if (embed) { return ''; }
        var html = '';
        if (isBlock()) { html = wp.data.select('core/editor').getEditedPostContent() || ''; }
        else if (window.tinyMCE && tinyMCE.get('content') && !tinyMCE.get('content').isHidden()) { html = tinyMCE.get('content').getContent(); }
        else { html = (field('content') || {}).value || ''; }
        return stripHtml(html).slice(0, 8000);
    }

    function currentExcerpt() {
        if (embed) { return (ctxCache && ctxCache.excerpt) || ''; }
        if (isBlock()) { return wp.data.select('core/editor').getEditedPostAttribute('excerpt') || ''; }
        var ed = window.tinyMCE && tinyMCE.get('excerpt');
        return stripHtml(ed && !ed.isHidden() ? ed.getContent() : (field('excerpt') || {}).value || '');
    }

    function setClassicEditor(id, html) {
        var ed = window.tinyMCE && tinyMCE.get(id);
        if (ed && !ed.isHidden()) { ed.setContent(html); ed.save(); return; }
        var ta = field(id);
        if (ta) { ta.value = html; fire(ta); }
    }

    function paragraphs(text) {
        return String(text || '').split(/\n{2,}/).map(function (p) { return p.trim(); }).filter(Boolean).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join('\n');
    }

    // ------------------------------------------------------------------ putting a text where it belongs
    var LABELS = {
        title: 'Post title', excerpt: 'Excerpt', slug: 'Link ending (slug)', content: 'The text of the post (replaces it)',
        short_description: 'Short description', description: 'Description',
        seo_title: 'SEO title', seo_description: 'SEO description', seo_keywords: 'SEO keywords'
    };

    // ------------------------------------------------------------------ one element of the page (a block, a widget)
    // What suits each kind of element, and where each result can go. The AI is asked for exactly this, nothing else.
    var ELEMENTS = {
        heading: { label: 'Heading', ops: ['ai.content.title', 'ai.documents.correct', 'ai.documents.translate'] },
        text: { label: 'Text', ops: ['ai.documents.correct', 'ai.documents.summarize', 'ai.documents.translate', 'ai.content.social-post'] }
    };
    var ELEMENT_KEY = { 'ai.content.title': 'title', 'ai.documents.correct': 'corrected_text', 'ai.documents.translate': 'translated_text', 'ai.documents.summarize': 'summary', 'ai.content.social-post': 'post_text' };
    var ELEMENT_WHERE = { 'ai.content.title': ['block'], 'ai.documents.correct': ['block', 'below'], 'ai.documents.translate': ['block', 'below'], 'ai.documents.summarize': ['below', 'block'], 'ai.content.social-post': ['below'] };
    var WHERE = { block: 'Replace the text of this element', below: 'Add as a new paragraph below it' };

    function plain(html) { var d = document.createElement('div'); d.innerHTML = String(html == null ? '' : html); return (d.textContent || '').replace(/\s+/g, ' ').trim(); }

    function elementTargets(op) {
        var out = {};
        var where = ELEMENT_WHERE[op] || [];
        if (ELEMENT_KEY[op]) { out[ELEMENT_KEY[op]] = where.map(function (id, i) { return { id: id, label: WHERE[id], optional: i > 0 }; }); }
        return out;
    }

    /** The sidebar for one element: only the actions that suit it, the element's own text as the input, and the result goes back into the element. */
    function openElement(el) {
        var kind = ELEMENTS[el.kind];
        if (!kind || !window.DvxDrawer) { return; }
        ctxCache = { element: Object.assign({ ops: kind.ops, label: kind.label }, el), id: postId(), title: currentTitle(), text: el.text, fields: {}, images: [], product: false, seo: null };
        window.DvxDrawer.openPost(ctxCache);
    }

    function targetsFor(op, ctx) {
        if (ctx.element) { return elementTargets(op); }
        var product = !!ctx.product;
        var seo = ctx.seo ? ctx.seo.label : '';
        var t = function (id) { return { id: id, optional: id === 'slug' || id === 'content', label: id.indexOf('seo_') === 0 ? LABELS[id].replace('SEO', seo || 'SEO') : (product && id === 'excerpt' ? 'Short description' : LABELS[id]) }; };
        var withSeo = function (list) { return list.filter(function (id) { return id.indexOf('seo_') !== 0 || seo; }).map(t); };
        var map = {
            'ai.content.seo': { title: withSeo(['seo_title', 'title']), meta_description: withSeo(['seo_description', 'excerpt']), keywords: withSeo(['seo_keywords']), slug: withSeo(['slug']) },
            'ai.documents.summarize': { summary: withSeo([product ? 'short_description' : 'excerpt']) },
            'ai.content.title': { title: withSeo(['title']) },
            'ai.documents.correct': { corrected_text: withSeo(['content']) },
            'ai.content.product-description': { name: withSeo(['title']), short_description: withSeo(['short_description']), long_description: withSeo(['description']) }
        };
        var found = map[op] || {};
        if (embed || ctx.server) {
            // a builder's page text is not one field: nothing can be replaced as a whole
            Object.keys(found).forEach(function (k) { found[k] = found[k].filter(function (x) { return x.id !== 'content'; }); });
        }
        return found;
    }

    /** A field of the editor on this page (the post's own fields are changed in the editor and saved with the post). */
    function apply(target, value) {
        switch (target) {
            case 'title':
                if (isBlock()) { wp.data.dispatch('core/editor').editPost({ title: value }); } else { var t = field('title'); if (t) { t.value = value; fire(t); } }
                return Promise.resolve();
            case 'excerpt':
                if (isBlock()) { wp.data.dispatch('core/editor').editPost({ excerpt: value }); } else { setClassicEditor('excerpt', paragraphs(value)); }
                return Promise.resolve();
            case 'short_description':
                setClassicEditor('excerpt', paragraphs(value));
                return Promise.resolve();
            case 'description':
                setClassicEditor('content', paragraphs(value));
                return Promise.resolve();
            case 'slug':
                if (isBlock()) { wp.data.dispatch('core/editor').editPost({ slug: value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') }); } else { var s = field('post_name'); if (s) { s.value = value; fire(s); } }
                return Promise.resolve();
            case 'content':
                if (isBlock()) { wp.data.dispatch('core/editor').editPost({ content: wp.blocks && wp.blocks.serialize ? wp.blocks.serialize(wp.blocks.parse(paragraphs(value))) : paragraphs(value) }); } else { setClassicEditor('content', paragraphs(value)); }
                return Promise.resolve();
            default:
                return Promise.resolve();
        }
    }

    /**
     * Saves the picks. On the server (a builder's frame, or a list of posts) every field is written, read back and reported with what it was and what it is.
     * In the editor the SEO plugin's fields are saved that way; the post's own fields change in the editor and are saved with the post.
     */
    /** Puts the picks into the element, then reads the element back: what it was, what it is, and whether it holds. */
    function saveElement(picks, el) {
        var rows = [];
        var chain = Promise.resolve();
        picks.forEach(function (p) {
            chain = chain.then(function () { return el.apply(p.target, p.value); }).then(function (r) {
                rows.push({ field: WHERE[p.target], before: plain(r.before), after: plain(r.after), ok: plain(r.after) === plain(p.value) });
            });
        });
        return chain.then(function () {
            var ok = rows.every(function (r) { return r.ok; });
            return { ok: ok, message: ok ? 'Done in the editor. Update the post to keep it.' : 'Some of it did not reach the editor.', changes: rows, outputs: [] };
        }).catch(function (err) { return { ok: false, message: err.message, outputs: [] }; });
    }

    function save(op, picks, ctx) {
        if (!picks.length) { return Promise.resolve({ ok: true, message: 'Nothing was chosen to use.', outputs: [] }); }
        if (ctx.element) { return saveElement(picks, ctx.element); }
        var remote = {};
        var local = [];
        picks.forEach(function (p) {
            if (embed || ctx.server || p.target.indexOf('seo_') === 0) { remote[p.target] = p.value; } else { local.push(p); }
        });
        var chain = Promise.resolve();
        local.forEach(function (p) { chain = chain.then(function () { return apply(p.target, p.value); }); });
        return chain.then(function () {
            if (!Object.keys(remote).length) { return null; }
            return Dvx.api('integrations/post/apply', { method: 'POST', body: { post_id: ctx.id, operation: op, fields: remote } });
        }).then(function (res) {
            var out = res || { ok: true, message: '', outputs: [] };
            var names = local.map(function (p) { return ctx.product && p.target === 'excerpt' ? 'Short description' : LABELS[p.target]; });
            out.message = ((out.message && out.message !== 'Saved.') ? out.message + ' ' : '') + (names.length ? 'Put in the editor: ' + names.join(', ') + '. Update the post to keep it.' : (out.message || 'Saved.'));
            out.changes = (out.changes || []).map(function (c) { return { field: c.label, before: c.before, after: c.after, ok: c.ok }; });
            return out;
        }).catch(function (err) { return { ok: false, message: err.message, outputs: [] }; });
    }

    /** What the post has now where a suggested text would go (shown next to the suggestion). */
    function current(op, key, ctx) {
        if (ctx.element) { return (ELEMENT_WHERE[op] || [])[0] === 'block' ? ctx.element.text : ''; }
        var first = (targetsFor(op, ctx)[key] || []).filter(function (t) { return !t.optional; })[0];
        if (!first) { return null; }
        if (!embed && !ctx.server) {
            if (first.id === 'title') { return currentTitle(); }
            if (first.id === 'excerpt' || first.id === 'short_description') { return currentExcerpt(); }
        }
        var f = ctx.fields || {};
        return f[first.id] === undefined ? '' : f[first.id];
    }

    function prefill(op, box, ctx) {
        var text = box.querySelector('[data-p="text"]');
        if (ctx.element) {
            // a title is written for the whole page; everything else works on the text of the element
            if (text) { text.value = op === 'ai.content.title' ? (ctx.element.context || ctx.element.text) : ctx.element.text; fire(text); }
            return;
        }
        if (text && !text.value) { text.value = ctx.text || ''; fire(text); }
        var name = box.querySelector('[data-p="product_name"]');
        if (name && !name.value) { name.value = ctx.title || ''; fire(name); }
        if (op === 'ai.content.product-description' && text && !text.value) { text.value = currentExcerpt(); }
    }

    window.DvxPost = { targetsFor: targetsFor, save: save, prefill: prefill, current: current, openElement: openElement };

    // ------------------------------------------------------------------ opening the sidebar
    function context() {
        var id = postId();
        if (!id) { return Promise.reject(new Error('Save the post first, so there is something to work on.')); }
        return Dvx.api('integrations/post/context', { query: { post_id: id } }).then(function (c) {
            c.title = currentTitle() || c.title;
            c.text = embed ? c.text : currentText();
            ctxCache = c;
            return c;
        });
    }

    function openSidebar(extra) {
        context().then(function (c) { window.DvxDrawer.openPost(Object.assign({}, c, extra || {})); }).catch(function (err) { Dvx.toast(err.message, 'error'); });
    }
    window.DvxPost.open = openSidebar;

    /** The ticked posts of a list: one sidebar for all of them (the same text tools for each, and the images of all of them). */
    window.DvxPost.openMany = function (posts) {
        var seen = {};
        var images = [];
        posts.forEach(function (p) { (p.images || []).forEach(function (i) { if (!seen[i.id]) { seen[i.id] = true; images.push(i); } }); });
        ctxCache = { multi: posts.map(function (p) { return Object.assign({}, p, { server: true }); }), server: true, id: 0, title: '', text: '', fields: {}, images: images, product: false, seo: posts[0] ? posts[0].seo : null };
        window.DvxDrawer.openPost(ctxCache);
    };

    // ------------------------------------------------------------------ the button in the header (block editor) or next to "Add Media" (classic editor)
    /** The black logo on the buttons with words; the coloured one in the header of the editors. */
    function logo(coloured) { var src = coloured ? (cfg.logo || cfg.logoBlack) : (cfg.logoBlack || cfg.logo); return src ? '<img src="' + esc(src) + '" alt="" width="22" height="22" />' : ''; }

    function addButtons() {
        if (embed) { return; }
        if (isBlock()) {
            if (document.querySelector('.dvx-header-btn')) { return; }
            // first in the settings of the header, just before the preview button
            var bar = document.querySelector('.editor-header__settings, .edit-post-header__settings');
            if (!bar) { return; }
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'components-button has-icon dvx-header-btn';
            b.setAttribute('aria-label', 'Davix H2I');
            b.setAttribute('title', 'Davix H2I');
            b.innerHTML = logo(true);
            b.addEventListener('click', function () { openSidebar(); });
            bar.insertBefore(b, bar.firstChild);
        } else if (!document.body.classList.contains('post-type-product')) {
            // a product has its own box with the button, so there it is not repeated next to "Add Media"
            var media = document.getElementById('wp-content-media-buttons');
            if (media && !media.querySelector('.dvx-classic-btn')) {
                var c = document.createElement('button');
                c.type = 'button';
                c.className = 'button dvx-brand-btn dvx-classic-btn';
                c.innerHTML = logo() + '<span>Davix H2I</span>';
                c.addEventListener('click', function () { openSidebar(); });
                media.appendChild(c);
            }
        }
    }

    // ------------------------------------------------------------------ the tabs that are not forms
    function imagesTab(host, ctx) {
        var imgs = ctx.images || [];
        var html = '<div class="dvx-post-tool"><h3>Images in ' + (ctx.multi ? 'these posts' : 'this post') + '</h3>';
        if (!imgs.length) { host.innerHTML = html + '<p class="dvx-muted">' + (ctx.multi ? 'These posts have' : 'This post has') + ' no images yet.</p></div>'; return; }
        html += '<p class="description">Pick the images, then open the same tools you get in the Media Library.</p><div class="dvx-post-thumbs">' + imgs.map(function (i) {
            return '<label class="dvx-post-thumb"><input type="checkbox" class="dvx-check" checked value="' + i.id + '" /><img src="' + esc(i.thumb) + '" alt="" /><span>' + esc(i.title || ('#' + i.id)) + (i.featured ? ' <em>(featured)</em>' : '') + (i.alt ? '' : ' <em class="dvx-warn">no alt text</em>') + '</span></label>';
        }).join('') + '</div>';
        html += '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-open>Open the tools for the picked images</button></div>';
        if (!ctx.multi) {
            html += '<h3>For all images of this post</h3><div class="dvx-toolbar"><button type="button" class="dvs-btn" data-bulk="davix_h2i_alt">Write alt text for the ones without it</button><button type="button" class="dvs-btn" data-bulk="davix_h2i_optimize">Make the images smaller</button></div><p class="dvx-muted">Each image costs ' + esc(Dvx.units(window.DvxGate && window.DvxGate.info('ai.content.alt-text') ? window.DvxGate.info('ai.content.alt-text').cost : 1)) + ' for alt text, ' + esc(Dvx.units(window.DvxGate && window.DvxGate.info('images.auto-optimize') ? window.DvxGate.info('images.auto-optimize').cost : 1)) + ' to make smaller, on your plan.</p><p class="dvx-muted" data-msg aria-live="polite"></p></div>';
        }
        host.innerHTML = html;
        host.onclick = function (e) {
            var open = e.target.closest('[data-open]');
            var bulk = e.target.closest('[data-bulk]');
            if (open) {
                var picked = Dvx.qsa('input[type=checkbox]:checked', host).map(function (c) { return Number(c.value); });
                if (!picked.length) { Dvx.toast('Pick at least one image.', 'info'); return; }
                window.DvxDrawer.open(picked);
            }
            if (bulk) {
                Dvx.api('integrations/post/bulk', { method: 'POST', body: { post_id: ctx.id, action: bulk.getAttribute('data-bulk') } }).then(function (res) {
                    host.querySelector('[data-msg]').textContent = res.queued ? res.queued + ' queued in the background (' + res.skipped + ' already done). Follow it in Activity.' : 'Nothing to do: these images are already done.';
                }).catch(function (err) { Dvx.toast(err.message, 'error'); });
            }
        };
    }

    var CARD_HTML = '<div class="card"><img src="{product_image_url}" alt=""><div class="info"><div class="shop">{site_name}</div><h1>{product_name}</h1><p>{product_short_description}</p><div class="price">{product_price}</div></div></div>';
    var CARD_CSS = 'body{margin:0;font-family:system-ui,sans-serif}.card{display:flex;width:1200px;height:630px;overflow:hidden;background:#fff;color:#111}.card img{width:50%;height:100%;object-fit:cover}.info{padding:56px;display:flex;flex-direction:column;justify-content:center;gap:16px}.shop{color:#c0007a;font-weight:700;text-transform:uppercase;letter-spacing:.08em}h1{margin:0;font-size:56px}p{margin:0;font-size:24px;color:#444}.price{font-size:44px;font-weight:800}';

    function costOf(op) { var g = window.DvxGate && window.DvxGate.info(op); return g ? ' <span class="dvx-cost-pill">' + esc(Dvx.units(g.cost)) + '</span>' : ''; }

    function productTab(host, ctx) {
        host.innerHTML = '<div class="dvx-post-tool"><h3>This product</h3>' +
            '<div class="dvx-post-card"><div><strong>Write the descriptions' + costOf('ai.content.product-description') + '</strong><p>The AI looks at the product photos and the name, and suggests the short and the long description.</p></div><button type="button" class="dvs-btn" data-act="describe">Write</button></div>' +
            '<div class="dvx-post-card"><div><strong>Alt text for the product photos' + costOf('ai.content.alt-text') + '</strong><p>For every photo of the product and its gallery that has none.</p></div><button type="button" class="dvs-btn" data-act="alt">Write</button></div>' +
            '<div class="dvx-post-card"><div><strong>Make the product photos smaller' + costOf('images.auto-optimize') + '</strong><p>Faster pages. A backup of each original is kept.</p></div><button type="button" class="dvs-btn" data-act="optimize">Start</button></div>' +
            '<div class="dvx-post-card"><div><strong>A card image of the product' + costOf('render.html-to-image') + '</strong><p>Photo, name, short description and price, ready for social media. You see it first.</p></div><button type="button" class="dvs-btn" data-act="card">Make</button></div>' +
            '<div class="dvx-post-card"><div><strong>SEO title and description' + costOf('ai.content.seo') + '</strong><p>Written from the product text, put into ' + esc(ctx.seo ? ctx.seo.label : 'your SEO plugin') + '.</p></div><button type="button" class="dvs-btn" data-act="seo">Write</button></div>' +
            '<p class="dvx-muted" data-msg aria-live="polite"></p></div>';
        host.onclick = function (e) {
            var b = e.target.closest('[data-act]');
            if (!b) { return; }
            var act = b.getAttribute('data-act');
            var msg = host.querySelector('[data-msg]');
            if (act === 'describe') { window.DvxDrawer.openPost(Object.assign({}, ctx, { tab: 'post-write', op: 'ai.content.product-description' })); }
            if (act === 'seo') { window.DvxDrawer.openPost(Object.assign({}, ctx, { tab: 'post-write', op: 'ai.content.seo' })); }
            if (act === 'alt' || act === 'optimize') {
                Dvx.api('integrations/post/bulk', { method: 'POST', body: { post_id: ctx.id, action: act === 'alt' ? 'davix_h2i_alt' : 'davix_h2i_optimize' } }).then(function (res) {
                    msg.textContent = res.queued ? res.queued + ' queued in the background (' + res.skipped + ' already done). Follow it in Activity.' : 'Nothing to do: these photos are already done.';
                }).catch(function (err) { Dvx.toast(err.message, 'error'); });
            }
            if (act === 'card') {
                b.disabled = true;
                Dvx.runOperation({ operation: 'render.html-to-image', params: { html: CARD_HTML, css: CARD_CSS, width: 1200, height: 630 }, post_id: ctx.id, object_id: 0, source: 'editor', preview: true })
                    .then(function (out) { window.DvxDrawer.enterReview([{ title: 'Product card', op: 'render.html-to-image', objectId: 0, mode: '', name: '', outcome: out }]); })
                    .catch(function (err) { Dvx.toast(err.message, 'error'); })
                    .then(function () { b.disabled = false; });
            }
        };
    }

    document.addEventListener('dvx:drawer-tab', function (e) {
        var c = ctxCache;
        if (!e.detail || !c) { return; }
        var drawer = document.getElementById('davix-h2i-modal');
        if (e.detail.id === 'post-images') { imagesTab(Dvx.qs('[data-dvx-post-images]', drawer), c); }
        if (e.detail.id === 'post-product') { productTab(Dvx.qs('[data-dvx-post-product]', drawer), c); }
    });

    // buttons elsewhere on the screen (the product box) that open the sidebar on a tab
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-dvx-open-post]');
        if (b) { e.preventDefault(); openSidebar({ tab: b.getAttribute('data-dvx-open-post') }); }
    });

    Dvx.ready(function () {
        addButtons();
        new MutationObserver(addButtons).observe(document.body, { childList: true, subtree: true });
    });
})();
