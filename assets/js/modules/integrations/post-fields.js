/* The tabs of the sidebar of one post, page or product. Each tab is a list of the fields of the post: the title, the excerpt (for a product the name and the two
   descriptions), the search engine text, the tags and categories of a product. A field has the actions that can write it (suggest, summarize, fix the grammar,
   translate ...): choose one and press Write, and the suggestion is shown next to what the field holds now; it goes into that field only when you accept it,
   and is read back. The Images tab does the same for the alt text and caption of each image. */
(function () {
    'use strict';
    if (!window.Dvx || !window.DvxPost) { return; }
    var esc = Dvx.esc;
    var P = window.DvxPost;
    var CARD_HTML = '<div class="card"><img src="{product_image_url}" alt=""><div class="info"><div class="shop">{site_name}</div><h1>{product_name}</h1><p>{product_short_description}</p><div class="price">{product_price}</div></div></div>';
    var CARD_CSS = 'body{margin:0;font-family:system-ui,sans-serif}.card{display:flex;width:1200px;height:630px;overflow:hidden;background:#fff;color:#111}.card img{width:50%;height:100%;object-fit:cover}.info{padding:56px;display:flex;flex-direction:column;justify-content:center;gap:16px}.shop{color:#c0007a;font-weight:700;text-transform:uppercase;letter-spacing:.08em}h1{margin:0;font-size:56px}p{margin:0;font-size:24px;color:#444}.price{font-size:44px;font-weight:800}';
    var MAX_PHOTOS = 12;

    function allowed(op) { return !window.DvxGate || window.DvxGate.allowed(op); }
    function cost(op) { var g = window.DvxGate && window.DvxGate.info(op); return g ? Number(g.cost) : 0; }
    function shorten(text) { text = P.plain(text); return text.length > 110 ? text.slice(0, 110) + '…' : text; }

    // ------------------------------------------------------------------ what each action works from
    /** The words of the post: the name or title, the short text, the long text. */
    function words(ctx) {
        var name = P.readField('title', ctx);
        var shortText = P.readField(ctx.product ? 'short_description' : 'excerpt', ctx);
        var longText = P.readField(ctx.product ? 'description' : 'content', ctx);
        return { name: name, short: shortText, long: longText, all: [name, shortText, longText].filter(Boolean).join('\n\n') };
    }
    function mainPhoto(ctx) { var list = ctx.images || []; return list.filter(function (i) { return i.featured; })[0] || list[0] || null; }

    // An action: what it is called, which operation does it, which part of the answer goes in the field, and what it is given. `ofField` actions work on the text the field holds.
    function write(key, label) { return { label: label, op: 'ai.content.product-description', key: key, params: function (ctx) { var w = words(ctx); return { product_name: w.name, text: [w.short, w.long].filter(Boolean).join('\n\n') }; } }; }
    var TITLES = { label: 'Suggest titles', op: 'ai.content.title', key: 'title', params: function (ctx) { return { text: words(ctx).all }; } };
    var SUMMARY = { label: 'Write it from the text', op: 'ai.documents.summarize', key: 'summary', params: function (ctx) { var w = words(ctx); return { text: w.long || w.short || w.all }; } };
    var CORRECT = { label: 'Fix grammar and spelling', op: 'ai.documents.correct', key: 'corrected_text', ofField: true, params: function (ctx, f) { return { text: P.readField(f.target, ctx) }; } };
    var TRANSLATE = { label: 'Translate', op: 'ai.documents.translate', key: 'translated_text', ofField: true, lang: true, params: function (ctx, f, lang) { return { text: P.readField(f.target, ctx), target_language: lang }; } };
    // Rewrite follows what the person says ("friendlier", "shorter", "for beginners"): the words are asked for, and required.
    var REWRITE = { label: 'Rewrite…', op: 'ai.documents.rewrite', key: 'rewritten_text', ofField: true, instr: true, required: true, hint: 'How? For example: friendlier, shorter, for beginners', params: function (ctx, f, lang, instr) { return { text: P.readField(f.target, ctx), instructions: instr }; } };
    function seo(key) { return { label: 'Write it', op: 'ai.content.seo', key: key, params: function (ctx) { return { text: words(ctx).all }; } }; }

    /** The fields of each tab, with the actions that can write them. */
    function fieldsOf(tab, ctx) {
        if (tab === 'text' && ctx.product) {
            return [
                { id: 'name', label: 'Product name', target: 'title', actions: [write('name', 'Suggest a name from the product'), CORRECT, REWRITE, TRANSLATE] },
                { id: 'short', label: 'Short description', target: 'short_description', actions: [write('short_description', 'Write it from the product'), SUMMARY, CORRECT, REWRITE, TRANSLATE] },
                { id: 'long', label: 'Description', target: 'description', actions: [write('long_description', 'Write it from the product'), CORRECT, REWRITE, TRANSLATE] }
            ];
        }
        if (tab === 'text') {
            return [
                { id: 'title', label: 'Title', target: 'title', actions: [TITLES, CORRECT, REWRITE, TRANSLATE] },
                { id: 'excerpt', label: 'Excerpt', target: 'excerpt', actions: [SUMMARY, CORRECT, REWRITE, TRANSLATE] }
            ].filter(function (f) { return f.id !== 'excerpt' || 'excerpt' in (ctx.fields || {}); });
        }
        if (tab === 'seo') {
            var seoName = ctx.seo ? ctx.seo.label : 'SEO';
            return [
                { id: 'seo_title', label: seoName + ' title', target: 'seo_title', actions: [seo('title')] },
                { id: 'seo_description', label: seoName + ' description', target: 'seo_description', actions: [seo('meta_description')] },
                { id: 'seo_keywords', label: seoName + ' keywords', target: 'seo_keywords', actions: [seo('keywords')] }
            ];
        }
        var main = mainPhoto(ctx);
        var list = [];
        (ctx.taxonomies || []).forEach(function (t) {
            var actions = [];
            if (t.terms.length) {
                actions.push({ label: 'Choose from the ones you have', op: 'ai.documents.classify', key: 'categories', instr: true, hint: 'Optional: what should it look at?', params: function (c, f, lang, instr) { var p = { text: words(c).all, labels: t.terms }; if (instr) { p.instructions = instr; } return p; } });
            }
            if (t.flat) {
                actions.push({ label: 'Suggest from the text', op: 'ai.documents.keywords', key: 'keywords', params: function (c) { return { text: words(c).all, max: 8 }; } });
            }
            if (t.name === 'product_tag' && main) {
                actions.push({ label: 'Suggest from the main photo', op: 'ai.content.tags', key: 'tags', object: main.id, params: function () { return {}; } });
            }
            if (actions.length) {
                list.push({ id: 'tax-' + t.name, label: t.label, target: 'tax:' + t.name, note: t.flat ? 'added to the ones it has' : 'only from the ones you already have; added to the ones it has', actions: actions });
            }
        });
        if ('attributes' in (ctx.fields || {})) {
            list.push({ id: 'attributes', label: 'Attributes', target: 'attributes', note: 'the details it finds are added to the attributes of the product', actions: [{ label: 'Fill from the description', op: 'ai.documents.extract', key: 'attributes', instr: true, required: true, hint: 'Which details? For example: Material, Size, Color', params: function (c, f, lang, instr) { return { text: words(c).all, fields: instr.split(',').map(function (n) { return n.trim(); }).filter(Boolean).map(function (n) { return { name: n }; }) }; } }] });
        }
        return list;
    }

    // ------------------------------------------------------------------ running one action and showing what it suggests
    function review(item) { window.DvxDrawer.enterReview([item]); }

    function failed(title, op, err) { return { title: title, op: op, objectId: 0, outcome: err.data && err.data.ok === false ? err.data : null, error: err }; }

    /** Runs the chosen action of a field; its answer goes in that field, next to what it holds now, when the person accepts it. */
    function runField(ctx, f, action, lang, instr, button) {
        if (action.required && !instr) { Dvx.toast('Say it first: ' + action.hint.replace(/^[^?:]*[?:]\s*/, ''), 'info'); return; }
        var params = action.params(ctx, f, lang, instr);
        if (action.ofField && !String(params.text || '').trim()) { Dvx.toast('This field is empty: there is nothing to work on yet.', 'info'); return; }
        if (action.lang && !lang) { Dvx.toast('Choose the language first.', 'info'); return; }
        var title = f.label + ': ' + action.label;
        button.disabled = true;
        Dvx.runOperation({ operation: action.op, object_id: action.object || 0, params: params, post_id: ctx.id, source: 'editor', preview: true })
            .then(function (out) {
                var item = { title: title, op: action.op, objectId: action.object || 0, mode: '', name: '', outcome: out };
                if (out && out.ok && out.preview && out.preview.kind === 'text') {
                    var targets = {};
                    targets[action.key] = [{ id: f.target, label: P.fieldName(f.target, ctx), optional: false }];
                    item.targets = targets;
                    item.current = function (key) { return key === action.key ? P.readField(f.target, ctx) : null; };
                    item.save = function (picks) { return P.save(action.op, picks, ctx); };
                }
                review(item);
            })
            .catch(function (err) { review(failed(title, action.op, err)); })
            .then(function () { button.disabled = false; });
    }

    function languageSelect() {
        var langs = (Dvx.config && Dvx.config.languages) || {};
        return '<select class="davix-h2i-select dvx-frow__lang" data-lang hidden><option value="">Language…</option>' + Object.keys(langs).map(function (code) { return '<option value="' + esc(code) + '">' + esc(langs[code]) + '</option>'; }).join('') + '</select>';
    }

    function row(ctx, f) {
        var usable = f.actions.filter(function (a) { return allowed(a.op); });
        if (!usable.length) { return ''; }
        f.usable = usable;
        var now = shorten(P.readField(f.target, ctx));
        return '<div class="dvx-frow" data-f="' + f.id + '"><div class="dvx-frow__head"><strong>' + esc(f.label) + '</strong><span class="dvx-field__now">' + (now ? esc(now) : '<em>empty</em>') + (f.note ? '<small>' + esc(f.note) + '</small>' : '') + '</span></div>' +
            '<div class="dvx-frow__do">' + (usable.length > 1 ? '<select class="davix-h2i-select" data-action>' + usable.map(function (a, i) { return '<option value="' + i + '">' + esc(a.label) + '</option>'; }).join('') + '</select>' : '<span class="dvx-muted">' + esc(usable[0].label) + '</span><input type="hidden" data-action value="0" />') +
            languageSelect() + '<input type="text" class="davix-h2i-input dvx-frow__instr" data-instr hidden maxlength="200" />' + '<button type="button" class="dvs-btn dvx-frow__go" data-write>Write</button><span class="dvx-muted" data-cost></span></div></div>';
    }

    /** The terms tab of a list of posts: the taxonomy to file them under, and what the AI should look at; each post is read with its own text. */
    function bulkTerms(host, ctx) {
        var kinds = {};
        ctx.multi.forEach(function (p) { (p.taxonomies || []).forEach(function (t) { if (t.terms.length) { kinds[t.name] = t.label; } }); });
        var names = Object.keys(kinds);
        if (!names.length || !allowed('ai.documents.classify')) {
            host.innerHTML = '<div class="dvx-post-tool"><p class="dvx-muted">' + (names.length ? 'Your plan does not include choosing categories.' : 'These ' + esc(P.noun(ctx, true)) + ' have nothing to be filed under yet. Make some categories or tags first.') + '</p></div>';
            return;
        }
        host.innerHTML = '<div class="dvx-post-tool"><p class="description">The AI reads each of the ticked ' + esc(P.noun(ctx, true)) + ' and chooses from the ones you already have. You see each choice before it is saved.</p>' +
            '<div class="dvx-frow"><div class="dvx-frow__head"><strong>File them under</strong></div><div class="dvx-frow__do"><select class="davix-h2i-select" data-tax>' + names.map(function (n) { return '<option value="' + esc(n) + '">' + esc(kinds[n]) + '</option>'; }).join('') + '</select>' +
            '<input type="text" class="davix-h2i-input dvx-frow__instr" data-instr maxlength="200" placeholder="Optional: what should it look at?" /><button type="button" class="dvs-btn dvx-frow__go" data-go>Choose</button><span class="dvx-muted">' + (cost('ai.documents.classify') ? esc(Dvx.units(cost('ai.documents.classify') * ctx.multi.length)) : '') + '</span></div></div></div>';
        host.onclick = function (e) {
            var go = e.target.closest('[data-go]');
            if (!go) { return; }
            var name = Dvx.qs('[data-tax]', host).value;
            var instr = Dvx.qs('[data-instr]', host).value.trim();
            var items = [];
            var chain = Promise.resolve();
            go.disabled = true;
            ctx.multi.forEach(function (p) {
                var tax = (p.taxonomies || []).filter(function (t) { return t.name === name; })[0];
                if (!tax || !tax.terms.length) { return; }
                var params = { text: [p.title, p.text].filter(Boolean).join('\n\n'), labels: tax.terms };
                if (instr) { params.instructions = instr; }
                chain = chain.then(function () {
                    return Dvx.runOperation({ operation: 'ai.documents.classify', object_id: 0, params: params, post_id: p.id, source: 'editor', preview: true }).then(function (out) {
                        var item = { title: p.title, op: 'ai.documents.classify', objectId: 0, mode: '', name: '', outcome: out };
                        if (out && out.ok && out.preview && out.preview.kind === 'text') {
                            item.targets = { categories: [{ id: 'tax:' + name, label: tax.label, optional: false }] };
                            item.current = function () { return (p.fields || {})['tax:' + name] || ''; };
                            item.save = function (picks) { return P.save('ai.documents.classify', picks, p); };
                        }
                        items.push(item);
                    }).catch(function (err) { items.push(failed(p.title, 'ai.documents.classify', err)); });
                });
            });
            chain.then(function () { if (items.length) { window.DvxDrawer.enterReview(items); } else { Dvx.toast('None of them has that.', 'info'); } }).then(function () { go.disabled = false; });
        };
    }

    /** One tab of fields (text, seo, terms). */
    function fields(tab, host, ctx) {
        if (ctx.multi) { bulkTerms(host, ctx); return; }
        var list = fieldsOf(tab, ctx);
        var rows = list.map(function (f) { return row(ctx, f); }).join('');
        var intro = { text: 'Choose what to do for each field and press Write. The suggestion is shown next to what the field holds now, and goes into that field only when you accept it.', seo: 'The text search engines show for this page. Each suggestion is shown next to what is there now.', terms: 'What it chooses is added to what this already has. It only chooses from the ones that exist; new tags are made only for tags.' }[tab];
        host.innerHTML = '<div class="dvx-post-tool"><p class="description">' + esc(intro) + '</p>' + (rows || '<p class="dvx-muted">Your plan does not include writing for these fields.</p>') + '</div>';
        var byId = {};
        list.forEach(function (f) { byId[f.id] = f; });

        function sync(box) {
            var f = byId[box.getAttribute('data-f')];
            var action = f.usable[Number(Dvx.qs('[data-action]', box).value)];
            Dvx.qs('[data-lang]', box).hidden = !action.lang;
            var instr = Dvx.qs('[data-instr]', box);
            instr.hidden = !action.instr;
            instr.placeholder = action.hint || '';
            Dvx.qs('[data-cost]', box).textContent = cost(action.op) ? Dvx.units(cost(action.op)) : '';
        }
        Dvx.qsa('.dvx-frow', host).forEach(sync);
        host.onchange = function (e) { var box = e.target.closest('.dvx-frow'); if (box) { sync(box); } };
        host.onclick = function (e) {
            var go = e.target.closest('[data-write]');
            if (!go) { return; }
            var box = go.closest('.dvx-frow');
            var f = byId[box.getAttribute('data-f')];
            runField(ctx, f, f.usable[Number(Dvx.qs('[data-action]', box).value)], Dvx.qs('[data-lang]', box).value, Dvx.qs('[data-instr]', box).value.trim(), go);
        };
    }

    // ------------------------------------------------------------------ the images of the post
    function photoItem(ctx, photo, op, label) {
        var title = label + ': ' + (photo.title || ('#' + photo.id));
        return Dvx.runOperation({ operation: op, object_id: photo.id, params: {}, post_id: ctx.id, source: 'editor', preview: true })
            .then(function (out) { return { title: title, op: op, objectId: photo.id, mode: '', name: '', outcome: out }; })
            .catch(function (err) { return failed(title, op, err); });
    }

    // the small icons of the buttons of an image
    var ICONS = {
        alt: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7V5h16v2M12 5v14M9 19h6"/></svg>',
        caption: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h9"/></svg>',
        edit: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>'
    };

    /** What can be made for a post: a new image, and for a product its card image (a new card takes the place of the one made before). */
    function makes(ctx) {
        var list = [{ id: 'new', label: 'A new image', note: 'Describe it and the AI makes it. It is added to your Media Library; you see it first.' }];
        if (ctx.product && allowed('render.html-to-image')) {
            list.push({ id: 'card', label: 'A card image of the product', note: 'Photo, name, short description and price, ready for social media. You see it first.' + (ctx.card ? ' It takes the place of the card image made before.' : '') });
        }
        return list;
    }

    /** The card image of a product: made, shown for a look, and when saved it replaces the one made before. */
    function makeCard(ctx, button) {
        button.disabled = true;
        Dvx.runOperation({ operation: 'render.html-to-image', params: { html: CARD_HTML, css: CARD_CSS, width: 1200, height: 630 }, post_id: ctx.id, object_id: 0, source: 'editor', preview: true })
            .then(function (out) {
                var item = { title: 'Product card', op: 'render.html-to-image', objectId: 0, mode: '', name: '', replace: ctx.card || 0, outcome: out };
                // the file that holds the card is remembered, so the next card takes its place
                var saved = function (e) {
                    document.removeEventListener('dvx:saved', saved);
                    var id = 0;
                    ((e.detail && e.detail.done) || []).forEach(function (d) { ((d.out && d.out.outputs) || []).forEach(function (o) { if (!id && o.attachment_id) { id = o.attachment_id; } }); });
                    if (id) { ctx.card = id; Dvx.api('integrations/post/card', { method: 'POST', body: { post_id: ctx.id, attachment_id: id } }).catch(function () {}); }
                };
                document.addEventListener('dvx:saved', saved);
                document.addEventListener('dvx:drawer-closed', function gone() { document.removeEventListener('dvx:saved', saved); document.removeEventListener('dvx:drawer-closed', gone); });
                review(item);
            })
            .catch(function (err) { Dvx.toast(err.message, 'error'); })
            .then(function () { button.disabled = false; });
    }

    /** The images: a tile for each, with small icon buttons for its alternative text, its caption and the Media Library tools; and what can be made. */
    function images(host, ctx) {
        var photos = (ctx.images || []).slice(0, MAX_PHOTOS);
        var ops = [{ id: 'alt', label: 'Alternative text', op: 'ai.content.alt-text' }, { id: 'caption', label: 'Caption', op: 'ai.content.caption' }].filter(function (o) { return allowed(o.op); });
        var noun = P.noun(ctx, false);
        var html = '<div class="dvx-post-tool">';
        if (!photos.length) {
            html += '<p class="dvx-muted">This ' + esc(noun) + ' has no images yet. You can make one.</p>';
        } else {
            html += '<p class="description">The images of this ' + esc(noun) + '. The buttons write the alternative text or the caption of one image, or open it in the Media Library tools; the suggestion is shown next to what it has now.</p><div class="dvx-ptiles">';
            photos.forEach(function (i) {
                html += '<div class="dvx-ptile"><img src="' + esc(i.thumb) + '" alt="" /><span class="dvx-ptile__name" title="' + esc(i.title || ('#' + i.id)) + '">' + esc(i.title || ('#' + i.id)) + '</span>' +
                    (i.featured ? '<em class="dvx-ptile__note">Main image</em>' : '') + (i.alt ? '' : '<em class="dvx-ptile__note dvx-warn">no alternative text</em>') + '<span class="dvx-ptile__tools">' +
                    ops.map(function (o) { return '<button type="button" class="dvx-iconbtn" data-photo="' + i.id + '" data-pop="' + o.id + '" title="Write the ' + esc(o.label.toLowerCase()) + '" aria-label="Write the ' + esc(o.label.toLowerCase()) + '">' + ICONS[o.id] + '</button>'; }).join('') +
                    '<button type="button" class="dvx-iconbtn" data-edit="' + i.id + '" title="Edit the image" aria-label="Edit the image">' + ICONS.edit + '</button></span></div>';
            });
            html += '</div>';
            if (allowed('ai.content.alt-text') && photos.some(function (i) { return !i.alt; })) {
                html += '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-missing>Write the alternative text of the images that have none</button></div>';
            }
        }
        var list = makes(ctx);
        html += '<h4 class="dvx-fields__title">Make</h4><div class="dvx-makebar"><select class="davix-h2i-select" data-make>' + list.map(function (m) { return '<option value="' + m.id + '">' + esc(m.label) + '</option>'; }).join('') + '</select><button type="button" class="dvs-btn" data-make-go>Make</button></div>' +
            '<p class="description" data-make-note>' + esc(list[0].note) + '</p></div>';
        host.innerHTML = html;

        host.onchange = function (e) {
            if (e.target.matches('[data-make]')) { Dvx.qs('[data-make-note]', host).textContent = list.filter(function (m) { return m.id === e.target.value; })[0].note; }
        };
        host.onclick = function (e) {
            var photoBtn = e.target.closest('[data-photo]');
            var edit = e.target.closest('[data-edit]');
            if (photoBtn) {
                var photo = photos.filter(function (i) { return String(i.id) === photoBtn.getAttribute('data-photo'); })[0];
                var o = ops.filter(function (x) { return x.id === photoBtn.getAttribute('data-pop'); })[0];
                photoBtn.disabled = true;
                photoItem(ctx, photo, o.op, o.label).then(review).then(function () { photoBtn.disabled = false; });
            }
            if (edit) { window.DvxDrawer.open([Number(edit.getAttribute('data-edit'))], { back: window.DvxPost.backToImages(ctx) }); }
            var go = e.target.closest('[data-make-go]');
            if (go) {
                if (Dvx.qs('[data-make]', host).value === 'card') { makeCard(ctx, go); } else { window.DvxDrawer.openCreate({ back: window.DvxPost.backToImages(ctx) }); }
            }
            if (e.target.closest('[data-missing]')) {
                var btn = e.target.closest('[data-missing]');
                btn.disabled = true;
                var items = [];
                var chain = Promise.resolve();
                photos.filter(function (i) { return !i.alt; }).forEach(function (i) { chain = chain.then(function () { return photoItem(ctx, i, 'ai.content.alt-text', 'Alternative text'); }).then(function (item) { items.push(item); }); });
                chain.then(function () { window.DvxDrawer.enterReview(items); }).then(function () { btn.disabled = false; });
            }
        };
    }

    window.DvxPostFields = { fields: fields, images: images };
})();
