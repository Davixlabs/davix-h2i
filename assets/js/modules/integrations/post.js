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

    /** What a field of the post holds right now (in the editor, not yet saved) as plain text: the same names the suggestions go into. */
    function readField(target, ctx) {
        var f = (ctx && ctx.fields) || {};
        switch (target) {
            case 'title': return currentTitle();
            case 'excerpt':
            case 'short_description': return currentExcerpt();
            case 'description':
            case 'content': return currentText();
            case 'slug':
                if (isBlock()) { return wp.data.select('core/editor').getEditedPostAttribute('slug') || ''; }
                return (field('post_name') || {}).value || '';
            default: return f[target] === undefined ? '' : f[target];
        }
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
        title: 'Title', excerpt: 'Excerpt', slug: 'Slug', content: 'The text (replaces it)',
        short_description: 'Short description', description: 'Description',
        seo_title: 'SEO title', seo_description: 'Meta description', seo_keywords: 'Keywords',
        attributes: 'Attributes'
    };

    // ------------------------------------------------------------------ one element of the page (a block, a widget)
    // What suits each kind of element, and where each result can go. The AI is asked for exactly this, nothing else.
    var ELEMENTS = {
        heading: { label: 'Heading', ops: ['ai.content.title', 'ai.documents.correct', 'ai.documents.rewrite', 'ai.documents.translate'] },
        text: { label: 'Text', ops: ['ai.documents.correct', 'ai.documents.rewrite', 'ai.documents.summarize', 'ai.documents.translate', 'ai.content.social-post'] }
    };
    var ELEMENT_KEY = { 'ai.content.title': 'title', 'ai.documents.correct': 'corrected_text', 'ai.documents.rewrite': 'rewritten_text', 'ai.documents.translate': 'translated_text', 'ai.documents.summarize': 'summary', 'ai.content.social-post': 'post_text' };
    var ELEMENT_WHERE = { 'ai.content.title': ['block'], 'ai.documents.correct': ['block', 'below'], 'ai.documents.rewrite': ['block', 'below'], 'ai.documents.translate': ['block', 'below'], 'ai.documents.summarize': ['below', 'block'], 'ai.content.social-post': ['below'] };
    var WHERE = { block: 'Replace the text of this element', below: 'Add as a new paragraph below it' };

    function plain(html) { var d = document.createElement('div'); d.innerHTML = String(html == null ? '' : html); return (d.textContent || '').replace(/\s+/g, ' ').trim(); }

    function elementTargets(op) {
        var out = {};
        var where = ELEMENT_WHERE[op] || [];
        if (ELEMENT_KEY[op]) { out[ELEMENT_KEY[op]] = where.map(function (id, i) { return { id: id, label: WHERE[id], optional: i > 0 }; }); }
        return out;
    }

    /**
     * Makes a new image and hands it back: opens the sidebar on what can be made, and when the person saves one, calls done with it ({ id, url }).
     * Closing the sidebar without saving ends the wait.
     */
    function makeImage(done, back) {
        if (!window.DvxDrawer) { return; }
        var saved = function (e) {
            var made = null;
            ((e.detail && e.detail.done) || []).forEach(function (d) {
                ((d.out && d.out.outputs) || []).forEach(function (o) { if (!made && o.attachment_id) { made = { id: o.attachment_id, url: o.url || '' }; } });
            });
            if (made) { stop(); done(made); }
        };
        var stop = function () { document.removeEventListener('dvx:saved', saved); document.removeEventListener('dvx:drawer-closed', stop); };
        document.addEventListener('dvx:saved', saved);
        document.addEventListener('dvx:drawer-closed', stop);
        window.DvxDrawer.openCreate({ back: back });
    }

    /** The sidebar for one element: only the actions that suit it, the element's own text as the input, and the result goes back into the element. */
    function openElement(el) {
        if (el.kind === 'image') {
            // an image that is there is edited in the Media Library sidebar (in place, so every place that shows it shows the change); an empty one is made
            if (el.attachment) { window.DvxDrawer.open([el.attachment]); } else { makeImage(function (image) { el.apply('image', image); }); }
            return;
        }
        var kind = ELEMENTS[el.kind];
        if (!kind || !window.DvxDrawer) { return; }
        ctxCache = { element: Object.assign({ ops: kind.ops, label: kind.label }, el), id: postId(), title: currentTitle(), text: el.text, fields: {}, images: [], product: false, seo: null };
        window.DvxDrawer.openPost(ctxCache);
    }

    function targetsFor(op, ctx) {
        if (ctx.element) { return elementTargets(op); }
        var product = !!ctx.product;
        var seo = ctx.seo ? ctx.seo.label : '';
        var t = function (id) { return { id: id, optional: id === 'slug' || id === 'content', label: id.indexOf('seo_') === 0 ? LABELS[id].replace('SEO', seo || 'SEO') : (product && id === 'excerpt' ? 'Short description' : (product && id === 'title' ? 'Product name' : LABELS[id])) }; };
        var withSeo = function (list) { return list.filter(function (id) { return id.indexOf('seo_') !== 0 || seo; }).map(t); };
        var map = {
            'ai.content.seo': { title: withSeo(['seo_title', 'title']), meta_description: withSeo(['seo_description', 'excerpt']), keywords: withSeo(['seo_keywords']), slug: withSeo(['slug']) },
            'ai.documents.summarize': { summary: withSeo([product ? 'short_description' : 'excerpt']) },
            'ai.content.title': { title: withSeo(['title']) },
            'ai.documents.correct': { corrected_text: withSeo(['content']) },
            'ai.content.product-description': { name: withSeo(['title']), short_description: withSeo(['short_description']), long_description: withSeo(['description']) },
        };
        var found = map[op] || {};
        // a page or a template has no excerpt: nothing is offered for a field that is not there
        if (ctx.fields && !('excerpt' in ctx.fields)) {
            Object.keys(found).forEach(function (k) { found[k] = found[k].filter(function (x) { return x.id !== 'excerpt' && x.id !== 'short_description'; }); });
        }
        // without an SEO plugin there is nowhere to put SEO text: it never replaces the title or the excerpt
        if (op === 'ai.content.seo' && !seo) { found = {}; }
        if (embed || ctx.server) {
            // a builder's page text is not one field: nothing can be replaced as a whole
            Object.keys(found).forEach(function (k) { found[k] = found[k].filter(function (x) { return x.id !== 'content'; }); });
        }
        return found;
    }

    /** Whether an action has a field of the post to write its result into. */
    function writes(op, ctx) {
        return (ctx.multi || [ctx]).some(function (p) {
            var found = targetsFor(op, p);
            return Object.keys(found).some(function (k) { return found[k].length > 0; });
        });
    }

    /** What to call these posts: "posts", "pages", "products", or "items" when they are of different kinds. */
    function nounOf(ctx, plural) {
        var list = ctx.multi || [ctx];
        var kinds = {};
        list.forEach(function (p) { kinds[p.noun || 'item'] = true; });
        var names = Object.keys(kinds);
        var one = names.length === 1 ? names[0] : 'item';
        return plural ? (one === 'category' ? 'categories' : one + 's') : one;
    }

    /** What an action is called in a post: the names WordPress uses for the fields it writes (excerpt, title, product name ...). '' = the usual name. */
    function label(op, ctx) {
        if (ctx.element) { return ''; } // one element of a page keeps the usual names
        var list = ctx.multi || [ctx];
        var product = list.length > 0 && list.every(function (p) { return p.product; });
        switch (op) {
            case 'ai.documents.summarize': return product ? 'Write the short description' : 'Write the excerpt';
            case 'ai.content.title': return product ? 'Write the product name' : 'Write the title';
            case 'ai.content.seo': return 'SEO title and meta description';
            default: return '';
        }
    }

    /** Whether a post, or any of a list of posts, has anything to file it under (categories, tags ...) or product attributes. */
    function hasTerms(ctx) {
        return (ctx.multi || [ctx]).some(function (p) { return (p.taxonomies || []).length > 0 || 'attributes' in (p.fields || {}); });
    }

    /** What the tab of terms is called: the names WordPress gives them ("Categories and tags", "Template categories"). */
    function termsLabel(ctx) {
        var names = {};
        (ctx.multi || [ctx]).forEach(function (p) { (p.taxonomies || []).forEach(function (t) { names[t.label] = true; }); });
        var list = Object.keys(names);
        return list.length && list.length <= 2 ? list.join(' and ') : 'Categories and tags';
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
            return { ok: ok, message: ok ? 'Done in the editor. Update to keep it.' : 'Some of it did not reach the editor.', changes: rows, outputs: [] };
        }).catch(function (err) { return { ok: false, message: err.message, outputs: [] }; });
    }

    /**
     * Saves the picks and reads every field back: what it was, what it is now, and whether it holds. On the server (a builder's frame, or a list of posts)
     * and for the SEO plugin's fields the site does it; the post's own fields change in the editor (read back from it) and are saved with the post.
     */
    function save(op, picks, ctx) {
        if (!picks.length) { return Promise.resolve({ ok: true, message: 'Nothing was chosen to use.', outputs: [] }); }
        if (ctx.element) { return saveElement(picks, ctx.element); }
        var remote = {};
        var local = [];
        picks.forEach(function (p) {
            if (embed || ctx.server || p.target.indexOf('seo_') === 0 || p.target.indexOf('product_') === 0) { remote[p.target] = p.value; } else { local.push(p); }
        });
        var chain = Promise.resolve();
        var rows = [];
        local.forEach(function (p) {
            chain = chain.then(function () {
                var before = plain(readField(p.target, ctx));
                return apply(p.target, p.value).then(function () {
                    var after = plain(readField(p.target, ctx));
                    // a long text is compared by its start (the editor text is cut when it is read back)
                    rows.push({ field: fieldName(p.target, ctx), before: before, after: after, ok: after.slice(0, 400) === plain(p.value).slice(0, 400) });
                });
            });
        });
        return chain.then(function () {
            if (!Object.keys(remote).length) { return null; }
            return Dvx.api('integrations/post/apply', { method: 'POST', body: { post_id: ctx.id, operation: op, fields: remote } });
        }).then(function (res) {
            var out = res || { ok: true, message: '', outputs: [] };
            var server = (out.changes || []).map(function (c) { return { field: c.label, before: c.before, after: c.after, ok: c.ok }; });
            out.changes = rows.concat(server);
            out.ok = out.changes.every(function (c) { return c.ok; });
            out.message = !out.ok ? 'Some of it was not saved.' : (rows.length ? 'Done in the editor. Update to keep it.' : (out.message || 'Saved.'));
            return out;
        }).catch(function (err) { return { ok: false, message: err.message, outputs: [] }; });
    }

    /** The name a person knows a field by. */
    function fieldName(target, ctx) {
        if (target.indexOf('tax:') === 0) {
            var tax = ((ctx && ctx.taxonomies) || []).filter(function (t) { return 'tax:' + t.name === target; })[0];
            return tax ? tax.label : 'Categories';
        }
        if (ctx && ctx.product && target === 'excerpt') { return 'Short description'; }
        if (ctx && ctx.product && target === 'title') { return 'Product name'; }
        return target.indexOf('seo_') === 0 ? LABELS[target].replace('SEO', ctx && ctx.seo ? ctx.seo.label : 'SEO') : LABELS[target];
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

    /** What the sidebar adds to the form of an action in a post: the image variables of a template, and where a new image goes. */
    function extras(op, box, ctx) {
        if ((op === 'render.html-to-image' || op === 'render.html-to-pdf') && (ctx.imageVars || []).length && !box.querySelector('.dvx-varbox')) {
            var html = box.querySelector('[data-p="html"]');
            var gallery = ctx.imageVars.filter(function (v) { return v.token.indexOf('gallery') > -1; }).length;
            var main = ctx.imageVars.length - gallery;
            var count = (main ? main + ' main image' + (main > 1 ? 's' : '') : '') + (main && gallery ? ' and ' : '') + (gallery ? gallery + ' gallery image' + (gallery > 1 ? 's' : '') : '');
            var info = document.createElement('div');
            info.className = 'dvx-varbox';
            info.innerHTML = '<strong>Images of this ' + esc(nounOf(ctx, false)) + '</strong><p>It has ' + esc(count) + '. Press one to put its address in your HTML (for example inside an img tag).</p><div class="dvx-varchips">' +
                ctx.imageVars.map(function (v) { return '<button type="button" class="dvx-varchip" data-token="' + esc(v.token) + '"><code>' + esc(v.token) + '</code><span>' + esc(v.label) + '</span></button>'; }).join('') + '</div>';
            var group = html && html.closest('.davix-h2i-field-group');
            if (group) { group.parentNode.insertBefore(info, group.nextSibling); } else { box.insertBefore(info, box.firstChild); }
            info.addEventListener('click', function (e) {
                var chip = e.target.closest('[data-token]');
                if (!chip || !html) { return; }
                var at = html.selectionStart == null ? html.value.length : html.selectionStart;
                html.value = html.value.slice(0, at) + chip.getAttribute('data-token') + html.value.slice(html.selectionEnd == null ? at : html.selectionEnd);
                html.focus();
                html.selectionStart = html.selectionEnd = at + chip.getAttribute('data-token').length;
                fire(html);
            });
        }
        if (op === 'ai.generation.generate' && (ctx.places || []).length && !box.querySelector('[data-dvx-place]')) {
            var pick = document.createElement('div');
            pick.className = 'davix-h2i-field-group';
            pick.innerHTML = '<label class="davix-h2i-label">Put the new image in</label><select class="davix-h2i-select" data-dvx-place><option value="">Only add it to the Media Library</option>' +
                ctx.places.map(function (p) { return '<option value="' + esc(p.id) + '">' + esc(p.label) + '</option>'; }).join('') + '</select>';
            box.insertBefore(pick, box.firstChild);
        }
    }

    function prefill(op, box, ctx) {
        extras(op, box, ctx);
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

    window.DvxPost = { noun: nounOf, hasTerms: hasTerms, termsLabel: termsLabel, backToImages: backToImages, label: label, writes: writes, targetsFor: targetsFor, save: save, prefill: prefill, current: current, openElement: openElement, makeImage: makeImage, readField: readField, plain: plain, fieldName: fieldName };

    // ------------------------------------------------------------------ opening the sidebar
    function context() {
        var id = postId();
        if (!id) { return Promise.reject(new Error('Save it first, so there is something to work on.')); }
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

    // ------------------------------------------------------------------ the tabs that are not forms
    /** The Back button of the sidebars opened from the Images tab of a post (or of a list of posts): the Images tab again, with the same picks. */
    function backToImages(ctx) {
        return {
            label: ctx.multi ? 'Back to the images of these ' + nounOf(ctx, true) : 'Back to the images of this ' + nounOf(ctx, false),
            run: function () {
                if (ctx.multi) { ctx.tab = 'post-images'; window.DvxDrawer.openPost(ctx); } else { openSidebar({ tab: 'post-images' }); }
            }
        };
    }

    function imagesTab(host, ctx) {
        var imgs = ctx.images || [];
        var html = '<div class="dvx-post-tool"><h3>Images in ' + (ctx.multi ? 'these ' + nounOf(ctx, true) : 'this ' + nounOf(ctx, false)) + '</h3>';
        if (!imgs.length) { host.innerHTML = html + '<p class="dvx-muted">' + (ctx.multi ? 'These ' + nounOf(ctx, true) + ' have' : 'This ' + nounOf(ctx, false) + ' has') + ' no images yet.</p></div>'; return; }
        html += '<p class="description">Pick the images you want to work on, then press Edit selected images.</p><div class="dvx-post-thumbs">' + imgs.map(function (i) {
            return '<label class="dvx-post-thumb"><input type="checkbox" class="dvx-check"' + (!ctx.pick || ctx.pick.indexOf(i.id) > -1 ? ' checked' : '') + ' value="' + i.id + '" /><img src="' + esc(i.thumb) + '" alt="" /><span class="dvx-post-thumb__name" title="' + esc(i.title || ('#' + i.id)) + '">' + esc(i.title || ('#' + i.id)) + '</span>' + (i.featured ? '<em class="dvx-post-thumb__note">Featured image</em>' : '') + (i.alt ? '' : '<em class="dvx-warn dvx-post-thumb__note">no alt text</em>') + '</label>';
        }).join('') + '</div>';
        html += '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-open>Edit selected images</button></div>';
        host.innerHTML = html;
        host.onclick = function (e) {
            var open = e.target.closest('[data-open]');
            if (open) {
                var picked = Dvx.qsa('input[type=checkbox]:checked', host).map(function (c) { return Number(c.value); });
                if (!picked.length) { Dvx.toast('Pick at least one image.', 'info'); return; }
                ctx.pick = picked;
                window.DvxDrawer.open(picked, { back: backToImages(ctx) });
            }
        };
    }

    document.addEventListener('dvx:drawer-tab', function (e) {
        var c = ctxCache;
        if (!e.detail || !c) { return; }
        var drawer = document.getElementById('davix-h2i-modal');
        if (e.detail.id === 'post-images' && c.multi) { imagesTab(Dvx.qs('[data-dvx-post-images]', drawer), c); }
        if (e.detail.id === 'post-images' && !c.multi && window.DvxPostFields) { window.DvxPostFields.images(Dvx.qs('[data-dvx-post-images]', drawer), c); }
        var fields = e.detail.id.indexOf('post-') === 0 ? Dvx.qs('[data-dvx-post-fields="' + e.detail.id.slice(5) + '"]', drawer) : null;
        if (fields && window.DvxPostFields) { window.DvxPostFields.fields(e.detail.id.slice(5), fields, c); }
    });

    // the button of the box on the post screen opens the sidebar on a tab
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-dvx-open-post]');
        if (b) { e.preventDefault(); openSidebar({ tab: b.getAttribute('data-dvx-open-post') }); }
    });

})();
