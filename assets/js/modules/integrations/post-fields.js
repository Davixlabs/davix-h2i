/* The tabs of the sidebar of one post, page or product. Each tab is a list of the fields of the post: the title, the excerpt (for a product the name and the two
   descriptions), the search engine text, the tags and categories of a product. A field has the actions that can write it (suggest, summarize, fix the grammar,
   translate ...): choose one and press Write, and the suggestion is shown next to what the field holds now; it goes into that field only when you accept it,
   and is read back. The Images tab does the same for the alt text and caption of each image. */
(function () {
    'use strict';
    if (!window.Dvx || !window.DvxPost) { return; }
    var esc = Dvx.esc;
    var P = window.DvxPost;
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
        var alt = (ctx.fields && ctx.fields.alt) || '';
        return { name: name, short: shortText, long: longText, all: [name, shortText, longText, alt].filter(Boolean).join('\n\n') };
    }
    function mainPhoto(ctx) { var list = ctx.images || []; return list.filter(function (i) { return i.featured; })[0] || list[0] || null; }

    // An action: what it is called, which operation does it, which part of the answer goes in the field, and what it is given. `ofField` actions work on the text the field holds.
    function write(key, label) { return { label: label, op: 'ai.content.product-description', key: key, params: function (ctx) { var w = words(ctx); return { product_name: w.name, text: [w.short, w.long].filter(Boolean).join('\n\n') }; } }; }
    var TITLES = { label: 'Suggest titles', op: 'ai.content.title', key: 'title', params: function (ctx) { return { text: words(ctx).all }; } };
    // the address of the page: made from what the page is about, turned into a short address (letters, numbers, dashes) when it is put in
    var SLUG = { label: 'Suggest a short address', op: 'ai.content.title', key: 'title', params: function (ctx) { return { text: words(ctx).all }; } };
    var SUMMARY = { label: 'Write it from the text', op: 'ai.documents.summarize', key: 'summary', params: function (ctx) { var w = words(ctx); return { text: w.long || w.short || w.all }; } };
    var CORRECT = { label: 'Fix grammar and spelling', op: 'ai.documents.correct', key: 'corrected_text', ofField: true, params: function (ctx, f) { return { text: P.readField(f.target, ctx) }; } };
    var TRANSLATE = { label: 'Translate', op: 'ai.documents.translate', key: 'translated_text', ofField: true, lang: true, params: function (ctx, f, lang) { return { text: P.readField(f.target, ctx), target_language: lang }; } };
    // Rewrite follows what the person says ("friendlier", "shorter", "for beginners"): the words are asked for, and required.
    var REWRITE = { label: 'Rewrite…', op: 'ai.documents.rewrite', key: 'rewritten_text', ofField: true, instr: true, required: true, hint: 'How? For example: friendlier, shorter, for beginners', params: function (ctx, f, lang, instr) { return { text: P.readField(f.target, ctx), instructions: instr }; } };
    // a rewrite of the body keeps its paragraphs, so the new words can go back into the same places
    var REWRITE_BODY = Object.assign({}, REWRITE, { params: function (ctx, f, lang, instr) { return { text: P.readField(f.target, ctx), instructions: instr + ' Keep exactly the same number of paragraphs, each separated by a blank line.' }; } });
    function seo(key) { return { label: 'Write it', op: 'ai.content.seo', key: key, params: function (ctx) { return { text: words(ctx).all }; } }; }

    // ------------------------------------------------------------------ our own prompts, through the chat endpoint
    // Every field row can also be written, shortened, lengthened, corrected, rewritten, summarized or translated with prompts of the plugin, also where the
    // service has no action made for that field. The chat endpoint reads text only, so what a picture shows is left to the picture actions.
    function own(task, label, extra) {
        return Object.assign({
            label: label, op: 'ai.write', key: 'written_text', ofField: task !== 'write', own: task,
            params: function (ctx, f, lang, instr) {
                return { task: task, field: f.target, label: String(f.label).replace(/\s*\(.*\)$/, ''), text: P.readField(f.target, ctx), context: (ctx.element && ctx.element.context) || words(ctx).all, instructions: instr || '', language: lang || '' };
            }
        }, extra || {});
    }
    var NO_OWN = { slug: 1, attributes: 1, seo_keywords: 1 };
    /** The actions of a row, and the ones of ours it does not have yet. */
    function withOwn(f) {
        if (!allowed('ai.write') || f.target.indexOf('tax:') === 0 || NO_OWN[f.target]) { return f.actions; }
        var has = function (op) { return f.actions.some(function (a) { return a.op === op; }); };
        var fromFile = f.actions.some(function (a) { return a.file; });
        var body = f.target === 'content';
        var list = f.actions.slice();
        if (!fromFile && !body) { list.push(own('write', 'Write a new one…', { instr: true, hint: 'Optional: what should it say or be about?' })); }
        if (!has('ai.documents.correct')) { list.push(own('fix', 'Fix grammar and spelling')); }
        if (!has('ai.documents.rewrite')) { list.push(own('rewrite', 'Rewrite…', { instr: true, required: true, hint: 'How? For example: friendlier, shorter, for beginners' })); }
        list.push(own('shorter', 'Make it shorter'), own('longer', 'Make it longer'));
        if (!has('ai.documents.summarize') && !body && /^(description|short_description|excerpt)$/.test(f.target)) { list.push(own('summarize', 'Summarize')); }
        if (!has('ai.documents.translate')) { list.push(own('translate', 'Translate', { lang: true })); }
        return list;
    }

    /** An action that works from the file itself (the picture, the document), not from a text. */
    function fromFile(label, op, key) { return { label: label, op: op, key: key, file: true, params: function () { return {}; } }; }

    /** The fields of a file of the Media Library: a row for each, with what can write it, and the terms it can be filed under. */
    function fileRows(ctx) {
        var rows = [{ id: 'title', label: 'Title', target: 'title', actions: (ctx.kind === 'other' ? [] : [fromFile('Suggest titles from the file', 'ai.content.title', 'title')]).concat([CORRECT, REWRITE, TRANSLATE]) }];
        if (ctx.kind === 'image') {
            rows.push({ id: 'alt', label: 'Alternative text', target: 'alt', actions: [fromFile('Write it from the picture', 'ai.content.alt-text', 'alt_text'), CORRECT, REWRITE, TRANSLATE] });
            rows.push({ id: 'caption', label: 'Caption', target: 'excerpt', actions: [fromFile('Write it from the picture', 'ai.content.caption', 'caption'), CORRECT, REWRITE, TRANSLATE] });
            rows.push({ id: 'description', label: 'Description', target: 'description', actions: [fromFile('Write it from the picture', 'ai.content.alt-text', 'long_description'), fromFile('Read the text in the picture', 'ai.ocr.text', 'ocr_text'), CORRECT, REWRITE, TRANSLATE] });
        } else if (ctx.kind === 'document') {
            rows.push({ id: 'caption', label: 'Caption', target: 'excerpt', actions: [fromFile('Write a one-line caption from the document', 'ai.content.document-description', 'one_liner'), CORRECT, REWRITE, TRANSLATE] });
            rows.push({ id: 'description', label: 'Description', target: 'description', actions: [fromFile('Write it from the document', 'ai.content.document-description', 'description'), fromFile('Summarize the document', 'ai.documents.summarize', 'summary'), CORRECT, REWRITE, TRANSLATE] });
        } else {
            // a file the AI cannot read (audio, video ...): only what is already written can be worked on
            rows.push({ id: 'caption', label: 'Caption', target: 'excerpt', actions: [CORRECT, REWRITE, TRANSLATE] });
            rows.push({ id: 'description', label: 'Description', target: 'description', actions: [CORRECT, REWRITE, TRANSLATE] });
        }
        return rows.concat(termRows(ctx));
    }

    /** The fields of each tab, with the actions that can write them. */
    function fieldsOf(tab, ctx) {
        if (tab === 'file') { return fileRows(ctx); }
        if (tab === 'text' && ctx.element && ctx.element.fields) { return elementRows(ctx); }
        if (tab === 'text' && ctx.product) {
            return [
                { id: 'name', label: 'Product name', target: 'title', actions: [write('name', 'Suggest a name from the product'), CORRECT, REWRITE, TRANSLATE] },
                { id: 'slug', label: 'Address (slug)', target: 'slug', actions: [SLUG] },
                { id: 'short', label: 'Short description', target: 'short_description', actions: [write('short_description', 'Write it from the product'), SUMMARY, CORRECT, REWRITE, TRANSLATE] },
                { id: 'long', label: 'Description', target: 'description', actions: [write('long_description', 'Write it from the product'), CORRECT, REWRITE, TRANSLATE] }
            ].concat(termRows(ctx));
        }
        if (tab === 'text') {
            return [
                { id: 'title', label: 'Title', target: 'title', actions: [TITLES, CORRECT, REWRITE, TRANSLATE] },
                { id: 'slug', label: 'Address (slug)', target: 'slug', actions: [SLUG] },
                { id: 'excerpt', label: 'Excerpt', target: 'excerpt', actions: [SUMMARY, CORRECT, REWRITE, TRANSLATE] },
                // the words of the paragraphs and headings; pictures, columns and the rest are left as they are
                { id: 'content', label: 'Body text', target: 'content', note: 'only the words of the paragraphs and headings change; pictures and layout stay', actions: [CORRECT, REWRITE_BODY, TRANSLATE] }
            ].filter(function (f) { return (f.id !== 'excerpt' || 'excerpt' in (ctx.fields || {})) && (f.id !== 'slug' || 'slug' in (ctx.fields || {})) && (f.id !== 'content' || 'content' in (ctx.fields || {})); }).concat(termRows(ctx));
        }
        if (tab === 'seo') {
            var seoName = ctx.seo ? ctx.seo.label : 'SEO';
            return [
                { id: 'seo_title', label: seoName + ' title', target: 'seo_title', actions: [seo('title')] },
                { id: 'seo_description', label: seoName + ' description', target: 'seo_description', actions: [seo('meta_description')] },
                { id: 'seo_keywords', label: seoName + ' keywords', target: 'seo_keywords', actions: [seo('keywords')] }
            ];
        }
        return termRows(ctx);
    }

    /** The fields of one element of a page (a block, a widget): a row for each text it holds, named as the builder names it, with what can write it. */
    var SUMMARIZE = { label: 'Summarize', op: 'ai.documents.summarize', key: 'summary', ofField: true, params: function (ctx, f) { return { text: P.readField(f.target, ctx) }; } };
    var SOCIAL = { label: 'Make a social post from it', op: 'ai.content.social-post', key: 'post_text', ofField: true, params: function (ctx, f) { return { text: P.readField(f.target, ctx) }; } };
    var TITLE_FROM = { label: 'Suggest a title', op: 'ai.content.title', key: 'title', ofField: true, params: function (ctx, f) { return { text: ctx.element.context || P.readField(f.target, ctx) }; } };
    function elementRows(ctx) {
        return ctx.element.fields.map(function (x) {
            var long = String(x.text || '').length > 240;
            var actions = [CORRECT, REWRITE];
            if (long) { actions.push(SUMMARIZE); }
            actions.push(TRANSLATE);
            if (x.heading) { actions.unshift(TITLE_FROM); }
            if (long) { actions.push(SOCIAL); }
            return { id: 'el-' + x.id, label: x.label, target: 'el:' + x.id, actions: actions };
        });
    }

    /** A row for each list of terms the item can be filed under (categories, tags ...), and for the attributes of a product. */
    function termRows(ctx) {
        var main = mainPhoto(ctx);
        var list = [];
        (ctx.taxonomies || []).forEach(function (t) {
            var actions = [];
            if (t.terms.length) {
                actions.push({ label: 'Choose from the ones you have', op: 'ai.documents.classify', key: 'categories', instr: true, hint: 'Optional: what should it look at?', params: function (c, f, lang, instr) { var own = (c.taxonomies || []).filter(function (x) { return x.name === t.name; })[0]; var p = { text: words(c).all, labels: own ? own.terms : [] }; if (instr) { p.instructions = instr; } return p; } });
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

    /** Whether a post has the field a row writes. */
    function hasField(p, target) {
        if (target === 'title' || target.indexOf('el:') === 0) { return true; }
        if (target.indexOf('tax:') === 0) { return (p.taxonomies || []).some(function (t) { return 'tax:' + t.name === target; }); }
        return target in (p.fields || {});
    }

    /**
     * Runs the chosen action of a field for the post, or for every ticked post that has the field; each answer goes in that field, next to what it holds now,
     * when the person accepts it. All the answers are looked at together.
     */
    function runField(group, f, action, lang, instr, button) {
        if (action.required && !instr) { Dvx.toast('Say it first: ' + action.hint.replace(/^[^?:]*[?:]\s*/, ''), 'info'); return; }
        if (action.lang && !lang) { Dvx.toast('Choose the language first.', 'info'); return; }
        var many = group.posts.length > 1;
        var posts = group.posts.filter(function (p) { return hasField(p, f.target); });
        var items = [];
        var chain = Promise.resolve();
        var skipped = 0;
        posts.forEach(function (p) {
            var params = action.params(p, f, lang, instr);
            if (action.ofField && !String(params.text || '').trim()) { skipped += 1; return; }
            var title = (many ? p.title + ': ' : '') + f.label + (many ? '' : ': ' + action.label);
            chain = chain.then(function () {
                var object = action.file ? p.id : (action.object || 0);
                return Dvx.runOperation({ operation: action.op, object_id: object, params: params, post_id: p.isFile ? 0 : p.id, source: 'editor', preview: true }).then(function (out) {
                    var item = { title: title, op: action.op, objectId: object, mode: '', name: '', outcome: out };
                    if (out && out.ok && out.preview && out.preview.kind === 'text') {
                        var targets = {};
                        targets[action.key] = [{ id: f.target, label: P.fieldName(f.target, p), optional: false }];
                        item.targets = targets;
                        item.current = function (key) { return key === action.key ? P.readField(f.target, p) : null; };
                        item.save = function (picks) { return P.save(action.op, picks, p); };
                    }
                    items.push(item);
                }).catch(function (err) { items.push(failed(title, action.op, err)); });
            });
        });
        if (!posts.length || (posts.length === skipped)) { Dvx.toast(many ? 'None of them has anything in this field to work on.' : 'This field is empty: there is nothing to work on yet.', 'info'); return; }
        button.disabled = true;
        chain.then(function () { window.DvxDrawer.enterReview(items); }).then(function () { button.disabled = false; });
    }

    function languageSelect() {
        var langs = (Dvx.config && Dvx.config.languages) || {};
        return '<select class="davix-h2i-select dvx-frow__lang" data-lang hidden><option value="">Language…</option>' + Object.keys(langs).map(function (code) { return '<option value="' + esc(code) + '">' + esc(langs[code]) + '</option>'; }).join('') + '</select>';
    }

    function row(group, f) {
        var usable = f.actions.filter(function (a) { return allowed(a.op); });
        if (!usable.length) { return ''; }
        f.usable = usable;
        var many = group.posts.length > 1;
        var count = many ? group.posts.filter(function (p) { return hasField(p, f.target); }).length : 0;
        var now = many ? '' : shorten(P.readField(f.target, group.posts[0]));
        return '<div class="dvx-frow" data-f="' + f.id + '"><div class="dvx-frow__head"><strong>' + esc(f.label) + '</strong><span class="dvx-field__now">' + (many ? esc(count + ' of the ticked ' + P.noun(group.ctx, true)) : (now ? esc(now) : '<em>empty</em>')) + (f.note ? '<small>' + esc(f.note) + '</small>' : '') + '</span></div>' +
            '<div class="dvx-frow__do">' + (usable.length > 1 ? '<select class="davix-h2i-select" data-action>' + usable.map(function (a, i) { return '<option value="' + i + '">' + esc(a.label) + '</option>'; }).join('') + '</select>' : '<span class="dvx-muted">' + esc(usable[0].label) + '</span><input type="hidden" data-action value="0" />') +
            languageSelect() + '<input type="text" class="davix-h2i-input dvx-frow__instr" data-instr hidden maxlength="200" />' + '<button type="button" class="dvs-btn dvx-frow__go" data-write>Write</button><span class="dvx-muted" data-cost></span></div></div>';
    }

    /** The ticked posts the writing is for (all of them until some are unticked). */
    function chosenOf(ctx) {
        return ctx.multi.filter(function (p) { return ctx.noPick || !ctx.pickIds || ctx.pickIds.indexOf(p.id) > -1; });
    }

    /** "Apply to": every ticked post with a box, so a text can be written for all of them or only some. */
    function applyTo(ctx) {
        if (!ctx.multi || ctx.multi.length < 2 || ctx.noPick) { return ''; }
        var chosen = chosenOf(ctx);
        return '<div class="dvx-applyto"><div class="dvx-applyto__head"><strong>Apply to</strong><label class="dvx-applyto__all"><input type="checkbox" class="dvx-check" data-pick-all' + (chosen.length === ctx.multi.length ? ' checked' : '') + ' /> All ' + ctx.multi.length + '</label></div>' +
            '<div class="dvx-applyto__list">' + ctx.multi.map(function (p) {
                return '<label class="dvx-applyto__one" title="' + esc(p.title || ('#' + p.id)) + '"><input type="checkbox" class="dvx-check" data-pick-post="' + p.id + '"' + (chosen.indexOf(p) > -1 ? ' checked' : '') + ' /> <span>' + esc(p.title || ('#' + p.id)) + '</span></label>';
            }).join('') + '</div></div>';
    }

    /**
     * The fields of what is open, grouped by kind: one post is one group; ticked posts make one group for the products and one for the others, each with the
     * fields that kind has, so the rows are the same as for a single post.
     */
    function groups(ctx) {
        if (!ctx.multi) { return [{ ctx: ctx, posts: [ctx] }]; }
        var kinds = {};
        var chosen = chosenOf(ctx);
        var kindOf = function (p) { return p.isFile ? p.kind : (p.product ? 'product' : 'post'); };
        chosen.forEach(function (p) { (kinds[kindOf(p)] = kinds[kindOf(p)] || []).push(p); });
        return Object.keys(kinds).map(function (k) {
            var posts = kinds[k];
            var fieldsOf = {};
            var taxes = {};
            posts.forEach(function (p) {
                Object.keys(p.fields || {}).forEach(function (n) { fieldsOf[n] = ''; });
                (p.taxonomies || []).forEach(function (t) { if (!taxes[t.name]) { taxes[t.name] = t; } });
            });
            return { ctx: { multi: posts, product: k === 'product', isFile: posts[0].isFile, kind: posts[0].kind, fields: fieldsOf, taxonomies: Object.keys(taxes).map(function (n) { return taxes[n]; }), seo: posts[0].seo, images: [], noun: posts[0].noun }, posts: posts };
        });
    }

    /** One tab of fields (text, seo, terms): a row for each field, for one post or for every ticked one. */
    function fields(tab, host, ctx) {
        var rows = '';
        var byId = {};
        var all = groups(ctx);
        all.forEach(function (g, gi) {
            fieldsOf(tab, g.ctx).forEach(function (f) {
                f.actions = withOwn(f);
                f.id = 'g' + gi + '-' + f.id;
                if (all.length > 1 && g.ctx.isFile) { f.label += ' (' + (g.ctx.kind === 'image' ? 'images' : (g.ctx.kind === 'document' ? 'documents' : 'other files')) + ')'; }
                f.group = g;
                var html = row(g, f);
                if (html) { rows += html; byId[f.id] = f; }
            });
        });
        var intro = { text: 'Choose what to do for each field (the text, and the categories and tags) and press Write. The suggestion is shown next to what the field holds now, and goes into that field only when you accept it.', seo: 'The text search engines show for this page. Each suggestion is shown next to what is there now.', terms: 'What it chooses is added to what this already has. It only chooses from the ones that exist; new tags are made only for tags.', file: 'Choose what to do for each field and press Write. The suggestion is shown next to what the field holds now, and goes into that field only when you accept it.' }[tab];
        if (ctx.element && ctx.element.fields) { intro = 'Choose what to do with each text and press Write. The suggestion is shown next to what is there now, and goes in only when you accept it.'; }
        var none = { text: 'Your plan does not include writing for these fields.', seo: 'Your plan does not include writing for these fields.', terms: 'There is nothing to file ' + (ctx.multi ? 'these' : 'this') + ' under yet. Make some categories or tags first.', file: 'Your plan does not include writing for these fields.' }[tab];
        host.innerHTML = '<div class="dvx-post-tool">' + applyTo(ctx) + '<p class="description">' + esc(intro + (ctx.multi ? ' Each ticked ' + P.noun(ctx, false) + ' is read on its own, and you look at all the suggestions together before anything is saved.' : '')) + '</p>' + (rows || '<p class="dvx-muted">' + esc(ctx.multi && !chosenOf(ctx).length ? 'Tick at least one to write for.' : none) + '</p>') + '</div>';

        function sync(box) {
            var f = byId[box.getAttribute('data-f')];
            var action = f.usable[Number(Dvx.qs('[data-action]', box).value)];
            Dvx.qs('[data-lang]', box).hidden = !action.lang;
            var instr = Dvx.qs('[data-instr]', box);
            instr.hidden = !action.instr;
            instr.placeholder = action.hint || '';
            var each = cost(action.op) * f.group.posts.filter(function (p) { return hasField(p, f.target); }).length;
            Dvx.qs('[data-cost]', box).textContent = each ? Dvx.units(each) : '';
        }
        Dvx.qsa('.dvx-frow', host).forEach(sync);
        host.onchange = function (e) {
            if (ctx.multi && !ctx.noPick && (e.target.matches('[data-pick-all]') || e.target.matches('[data-pick-post]'))) {
                ctx.pickIds = e.target.matches('[data-pick-all]') ? (e.target.checked ? ctx.multi.map(function (p) { return p.id; }) : []) : Dvx.qsa('[data-pick-post]:checked', host).map(function (c) { return Number(c.getAttribute('data-pick-post')); });
                fields(tab, host, ctx);
                return;
            }
            var box = e.target.closest('.dvx-frow');
            if (box) { sync(box); }
        };
        host.onclick = function (e) {
            var go = e.target.closest('[data-write]');
            if (!go) { return; }
            var box = go.closest('.dvx-frow');
            var f = byId[box.getAttribute('data-f')];
            runField(f.group, f, f.usable[Number(Dvx.qs('[data-action]', box).value)], Dvx.qs('[data-lang]', box).value, Dvx.qs('[data-instr]', box).value.trim(), go);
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

    /** The images: a tile for each, with small icon buttons for its alternative text, its caption and the Media Library tools. */
    function images(host, ctx) {
        var photos = (ctx.images || []).slice(0, MAX_PHOTOS);
        var ops = [{ id: 'alt', label: 'Alternative text', op: 'ai.content.alt-text' }, { id: 'caption', label: 'Caption', op: 'ai.content.caption' }].filter(function (o) { return allowed(o.op); });
        var noun = P.noun(ctx, false);
        var html = '<div class="dvx-post-tool">';
        if (!photos.length) {
            html += '<p class="dvx-muted">This ' + esc(noun) + ' has no images yet. The Make tab makes them.</p>';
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
        html += '</div>';
        host.innerHTML = html;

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

    /** The Write tab of the Media Library: the fields of the chosen files, read from the site, as rows. */
    function files(host, ids) {
        if (!host) { return; }
        if (!ids.length) { host.innerHTML = '<p class="dvx-muted">Choose a file first.</p>'; return; }
        host.innerHTML = '<div class="dvs-empty-state"><p>Loading…</p></div>';
        Dvx.api('integrations/posts/context', { query: { ids: ids.join(',') } }).then(function (res) {
            if (!res.posts.length) { host.innerHTML = '<p class="dvx-muted">You are not allowed to change these files.</p>'; return; }
            fields('file', host, { noPick: true, multi: res.posts.map(function (p) { return Object.assign({}, p, { server: true }); }) });
        }).catch(function (err) { host.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
    }

    window.DvxPostFields = { fields: fields, images: images, files: files };
})();
