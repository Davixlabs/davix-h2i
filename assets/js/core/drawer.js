/* The Media Library sidebar. It opens on one or more files ([data-dvx-open-drawer], or the bulk action "Davix H2I") and
   shows one tab per kind of work that fits the files: Image (the chips), Analyze, AI, PDF, Document, Render ...; "History" for a
   single file. A tab of kind "ops" lists the actions of its module that fit every chosen file, and shows the form of the chosen one. */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var handlers = {};     // tab id -> { run(ctx) }

    var drawer, backdrop, tabsBox, panel, results, runBtn, costEl;
    var oneTab = false;
    var runLabel = 'Run'; // what the main button says: an action with steps (the metadata) says Read first
    var backTo = null; // where the Back button leads: { label, run } of the sidebar that opened this one
    var lastOpts = null, showAll = false, ids = [], infos = [], activeTab = null, actionOp = '', extraSel = {}, creating = false, reviewing = null, retried = false, flowCtl = null, postMode = null;   // postMode: opened for a post (the Davix H2I button of the editor), not for files
    var flows = {};        // flow id -> { mount(box, ctx) -> controller { collect(), summary() } }: an action with its own screen instead of a form   // creating: opened with no file, to make something new

    function mimeOk(mimes) {
        if (!mimes.length) { return true; }
        return infos.length > 0 && infos.every(function (i) { return mimes.some(function (m) { return i.mime.indexOf(m) === 0; }); });
    }

    /** The actions every chosen file can use. "Show all" adds the ones that suit the kind of file but not its exact format (a HEIC photo, an SVG ...). */
    function fitOf(i) { return showAll ? i.ops.concat(i.near || []) : i.ops; }
    function opsForAll() {
        if (!infos.length) { return []; }
        var first = fitOf(infos[0]);
        return first.filter(function (op) { return infos.every(function (i) { return fitOf(i).indexOf(op) > -1; }); });
    }
    /** Actions hidden only because of the exact format of one of the chosen files: { count, formats: ['HEIC'] }. */
    function hiddenByFormat() {
        if (!infos.length || creating || postMode) { return { count: 0, formats: [] }; }
        var kindFit = infos[0].ops.concat(infos[0].near || []).filter(function (op) { return infos.every(function (i) { return i.ops.indexOf(op) > -1 || (i.near || []).indexOf(op) > -1; }); });
        var shown = infos[0].ops.filter(function (op) { return infos.every(function (i) { return i.ops.indexOf(op) > -1; }); });
        var hidden = kindFit.filter(function (op) { return shown.indexOf(op) < 0 && allowed(op); });
        var formats = [];
        infos.forEach(function (i) { if ((i.near || []).length && i.format && formats.indexOf(i.format) < 0) { formats.push(i.format); } });
        return { count: hidden.length, formats: formats };
    }
    /** The line under the tabs that says some actions are hidden, with the switch that shows them. */
    function renderFitNote() {
        var note = Dvx.qs('[data-dvx-fit-note]', drawer);
        if (!note) { return; }
        var h = hiddenByFormat();
        // a plain JPEG, PNG, WebP or PDF that only misses one odd action is not worth a line: say it when many are hidden or the format is an unusual one
        var plain = h.formats.every(function (f) { return ['JPEG', 'PNG', 'WebP', 'PDF'].indexOf(f) > -1; });
        if ((!h.count || (h.count < 3 && plain)) && !showAll) { note.hidden = true; note.innerHTML = ''; return; }
        var what = h.formats.length ? h.formats.join(', ') + (h.formats.length > 1 ? ' files are' : ' files are') : 'This kind of file is';
        note.hidden = false;
        note.innerHTML = '<span class="dvx-fit-text">' + (showAll
            ? 'Showing every action for these files. One that cannot read the format will tell you what to do.'
            : esc(h.count + (h.count === 1 ? ' action is' : ' actions are') + ' hidden because ' + what + ' not supported by ' + (h.count === 1 ? 'it' : 'them') + '. Convert the file to JPEG or PNG to use more actions.')) + '</span>' +
            '<button type="button" class="dvx-fit-toggle" data-dvx-fit-toggle>' + (showAll ? 'Hide the ones that do not fit' : 'Show all') + '</button>';
    }

    /** How many things the open action runs for: the chosen files, the ticked posts, or one (making something new). */
    function howMany() {
        if (postMode) { return 1; }
        return creating ? 1 : Math.max(1, ids.length);
    }

    /**
     * Whether an action works with this many chosen files on this plan. One call per file (the default) works for any number; an action that takes
     * several files in one call is limited to what the plan allows per call; comparing works with two.
     */
    function countOk(op, n) {
        var kind = (Dvx.config.opBatch || {})[op] || 'each';
        if (n < 2 || kind === 'each') { return true; }
        if (kind === 'pair') { return n === 2; }
        var info = window.DvxGate ? window.DvxGate.info(op) : null;
        return !info || n <= info.batch;
    }

    function label(op) {
        return (Dvx.config.opLabels || {})[op] || op;
    }
    function allowed(op) { return window.DvxGate ? window.DvxGate.allowed(op) : true; }

    function buildTabs() {
        var tabs = [];
        var fits = opsForAll();
        Dvx.qsa('template[data-dvx-drawer-template]', drawer).forEach(function (t) {
            var mimes = (t.getAttribute('data-mimes') || '').split(',').filter(Boolean);
            var tab = { id: t.getAttribute('data-dvx-drawer-template'), label: t.getAttribute('data-label'), tpl: t, nofile: t.getAttribute('data-nofile') === '1' };
            var context = t.getAttribute('data-context') || 'file';
            if (postMode || context === 'post') {
                // the sidebar of a post: only the tabs made for a post
                if (!postMode || context !== 'post') { return; }
                if (postMode.element) {
                    // one element of the page: only the actions that suit it
                    if (postMode.element.fields) {
                        // an element with texts of its own: one list of its fields, named as the builder names them
                        if (tab.id === 'post-text') { tabs.push({ id: tab.id, label: postMode.element.label, tpl: t, norun: true }); }
                        return;
                    }
                    var suit = postMode.element.ops.filter(allowed);
                    if (tab.id === 'post-write' && suit.length) { tabs.push({ id: tab.id, label: postMode.element.label, ops: suit }); }
                    return;
                }
                // the fields of the post (or of every ticked post) and its images; one post also has what can be made for it
                var mine = postMode.multi ? ['post-text', 'post-seo', 'post-images'] : ['post-text', 'post-seo', 'post-images', 'post-make'];
                if (mine.indexOf(tab.id) < 0 || (tab.id === 'post-seo' && !postMode.seo)) { return; }
                if (t.getAttribute('data-kind') === 'ops') {
                    var wanted = (t.getAttribute('data-post') || '').split(',').filter(Boolean).filter(allowed);
                    if (wanted.length) { tabs.push({ id: tab.id, label: tab.label, ops: wanted }); }
                } else {
                    tab.norun = t.getAttribute('data-norun') === '1';
                    tabs.push(tab);
                }
                return;
            }
            if (creating) {
                // making something new: only the tabs that name what can be made from scratch
                var made = (t.getAttribute('data-create') || '').split(',').filter(Boolean).filter(allowed);
                if (made.length) { tabs.push({ id: tab.id, label: tab.label, ops: made }); }
                return;
            }
            if (t.getAttribute('data-kind') === 'ops') {
                var any = t.getAttribute('data-any') === '1';
                var list = (t.getAttribute('data-ops') || '').split(',').filter(Boolean).filter(function (op) { return (any || fits.indexOf(op) > -1) && allowed(op) && countOk(op, ids.length); });
                if (!list.length || !mimeOk(mimes)) { return; }
                tab.ops = list; tab.tpl = null; tab.nofile = t.getAttribute('data-nofile') === '1';
            } else {
                // a tab of its own: it needs the right kind of file, and (when it names actions) at least one the plan allows; some are for one file only
                var needs = (t.getAttribute('data-ops') || '').split(',').filter(Boolean);
                if (!mimeOk(mimes) || (needs.length && !needs.some(allowed)) || (t.getAttribute('data-single') === '1' && ids.length !== 1)) { return; }
                tab.norun = t.getAttribute('data-norun') === '1';
            }
            tabs.push(tab);
        });
        if (ids.length === 1 && !creating && !postMode) { tabs.push({ id: 'history', label: 'History' }); }
        return tabs;
    }

    /** The active tab is brought to the middle of the bar when the bar scrolls sideways (same as the plugin's sub-tab strips). */
    function centerActiveTab(smooth) {
        var active = tabsBox && tabsBox.querySelector('.is-active');
        if (!active || tabsBox.scrollWidth <= tabsBox.clientWidth + 1) { return; }
        var s = tabsBox.getBoundingClientRect();
        var a = active.getBoundingClientRect();
        var delta = (a.left + a.width / 2) - (s.left + s.width / 2);
        var target = Math.max(0, Math.min(tabsBox.scrollWidth - tabsBox.clientWidth, tabsBox.scrollLeft + delta));
        if (smooth && tabsBox.scrollTo) { tabsBox.scrollTo({ left: target, behavior: 'smooth' }); } else { tabsBox.scrollLeft = target; }
    }
    window.addEventListener('resize', function () { centerActiveTab(false); });

    /** "New file name (optional)" shows while the result is "Save as a new copy" and one file is chosen (a name for several files would collide). */
    function syncCopyName() {
        Dvx.qsa('[data-dvx-copyname]', panel).forEach(function (box) {
            // the mode choice that sits next to this field (the Image tab has two: one for the steps, one for the single action)
            var scope = box.parentNode;
            var select = Dvx.qs('[data-dvx-drawer-mode], #dvx-drawer-image-mode', scope);
            var result = select && select.closest('[data-dvx-result]');
            box.hidden = !(select && select.value === 'copy' && ids.length === 1) || !!(result && result.hidden);
        });
    }

    /** The name typed for the new copy: only the field that is showing counts (it only shows when "Save new copy" is chosen). */
    function copyName() {
        var found = Dvx.qsa('[data-dvx-copyname]:not([hidden]) [data-dvx-copyname-input]', panel).filter(function (i) { return i.offsetParent !== null; })[0];
        return found ? found.value.trim() : '';
    }

    function selectTab(tab) {
        activeTab = tab;
        extraSel = {};
        flowCtl = null;
        actionOp = '';
        Dvx.qsa('.dvs-drawer-tab', tabsBox).forEach(function (b) {
            var on = b.getAttribute('data-tab') === tab.id;
            b.classList.toggle('is-active', on);
            b.classList.toggle('nav-tab-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        centerActiveTab(true);
        panel.innerHTML = '';
        runBtn.disabled = !!tab.norun;
        drawer.classList.toggle('is-norun', !!tab.norun);
        costEl.textContent = '';
        if (tab.ops) {
            mountOps(tab.ops);
        } else if (tab.tpl) {
            panel.appendChild(tab.tpl.content.cloneNode(true));
            if (window.DvxChips) { Dvx.qsa('[data-chip-row]', panel).forEach(function (r) { window.DvxChips.sync(r.getAttribute('data-chip-row')); }); }
            document.dispatchEvent(new CustomEvent('dvx:drawer-tab', { detail: { id: tab.id, ids: ids.slice() } }));
        } else if (tab.mount) {
            // a tab made by whoever opened the sidebar (the Make tab of a page builder's image)
            tab.mount(panel);
        } else if (tab.id === 'history') {
            runBtn.disabled = true;
            mountHistory();
        }
    }

    /** What the forms are filled for, so a template only offers the variables that exist for it. */
    function scopeOfWhatIsOpen() {
        if (postMode) {
            var list = postMode.multi || [postMode];
            var has = [];
            list.forEach(function (p) {
                if ('excerpt' in (p.fields || {})) { has.push('excerpt'); }
                (p.taxonomies || []).forEach(function (t) { has.push('tax:' + t.name); });
                if ((p.places || []).some(function (x) { return x.id === 'featured'; })) { has.push('featured'); }
            });
            // a variable for each image of each ticked item (a product's main image, every gallery image), under the name of the kind of image
            var extra = [];
            list.forEach(function (p) { (p.imageVars || []).forEach(function (v) { extra.push({ group: 'Images of ' + (p.noun ? 'a ' + p.noun : 'the item'), token: v.token, label: v.label }); }); });
            return { kind: 'post', product: list.some(function (p) { return p.product; }), has: has, extra: extra };
        }
        if (creating) { return { kind: 'none', product: false, has: [], extra: [] }; }
        var kinds = [];
        infos.forEach(function (i) { var k = i.mime === 'application/pdf' ? 'pdf' : 'image'; if (kinds.indexOf(k) < 0) { kinds.push(k); } });
        return { kind: 'media', product: false, has: kinds, extra: [] };
    }

    function loadForm(op, box) {
        Dvx.setVarScope(scopeOfWhatIsOpen());
        runLabel = 'Run';
        runBtn.textContent = runLabel;
        actionOp = op;
        extraSel = {};
        flowCtl = null;
        box.innerHTML = '';
        runBtn.disabled = !op;
        if (!op) { costEl.textContent = ''; return; }
        var info = window.DvxGate && window.DvxGate.info(op);
        box.innerHTML = '<div class="dvs-empty-state"><p>Loading…</p></div>';
        Dvx.api('drawer/form', { query: { operation: op } }).then(function (res) {
            if (actionOp !== op) { return; }
            box.innerHTML = res.html;
            if (postMode && window.DvxPost) { window.DvxPost.prefill(op, box, postMode); }
            if (res.flow && flows[res.flow] && ids.length === 1) {
                // its own screen (the metadata editor): it reads the file first, then lets the person decide what to change
                var slot = document.createElement('div');
                slot.setAttribute('data-dvx-flow', '');
                box.insertBefore(slot, box.firstChild);
                runBtn.disabled = true;
                costEl.textContent = info ? 'Cost: ' + Dvx.units(info.cost) : '';
                flowCtl = flows[res.flow].mount(slot, { id: ids[0], op: op, read: res.read, info: infos[0], setRun: function (on, label) { if (actionOp === op) { runBtn.disabled = !on; runLabel = label || 'Run'; runBtn.textContent = runLabel; } }, stage: syncBack, output: function (on) { var g = Dvx.qs('[data-dvx-result]', box); if (g) { g.hidden = !on; } syncCopyName(); } });
                return;
            }
            var f = box.querySelector('[data-op-form]');
            if (f) { f.classList.remove('dvx-hidden'); }
            var each = !f || (f.getAttribute('data-batch') || 'each') === 'each';
            costEl.textContent = info ? 'Cost: ' + Dvx.units(info.cost * (each ? howMany() : 1)) : '';
        }).catch(function (err) { box.innerHTML = '<p class="dvx-muted">' + esc(err.message) + '</p>'; });
    }

    /** The actions of one tab: a choice of action (when there are several) and the form of the chosen one. */
    function mountOps(ops, host) {
        host = host || panel;
        if (!ops.length) { host.innerHTML = '<div class="dvs-empty-state"><p>No action fits every chosen file.</p></div>'; runBtn.disabled = true; return; }
        if (ops.length === 1) {
            // the only action there is: it is named, so the person knows what the form below will do
            var hint = (Dvx.config.opHints || {})[ops[0]] || '';
            host.innerHTML = '<h3 class="dvx-op-name">' + esc(label(ops[0])) + '</h3>' + (hint ? '<p class="dvx-op-hint">' + esc(hint) + '</p>' : '') + '<div data-dvx-drawer-opform></div>';
            loadForm(ops[0], Dvx.qs('[data-dvx-drawer-opform]', host));
            return;
        }
        host.innerHTML = '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-drawer-op">Action <button type="button" class="hint-btn davix-hint" aria-haspopup="dialog" aria-label="Help: Action" data-hint-body="What Davix H2I should do with this file. Choose one and its settings appear below. Every setting has a ? with an example, so you can leave the ones you do not need empty."><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg></button></label><select id="dvx-drawer-op" class="davix-h2i-select"><option value="">Choose an action…</option>' +
            ops.map(function (op) { return '<option value="' + esc(op) + '">' + esc(label(op)) + '</option>'; }).join('') + '</select></div><div data-dvx-drawer-opform></div>';
        runBtn.disabled = true;
        actionOp = '';
        var sel = Dvx.qs('select', host);
        sel.addEventListener('change', function () { loadForm(sel.value, Dvx.qs('[data-dvx-drawer-opform]', host)); });
    }

    /** Of a list of actions: the ones that fit every chosen file and that the plan allows. */
    function filterOps(list) {
        var fits = opsForAll();
        return list.filter(function (op) { return fits.indexOf(op) > -1 && allowed(op) && countOk(op, ids.length); });
    }

    function mountHistory() {
        panel.innerHTML = '<div class="dvs-empty-state"><p>Loading…</p></div>';
        Dvx.api('history', { query: { object_id: ids[0], per_page: 10 } }).then(function (res) {
            if (!res.items.length) { panel.innerHTML = '<div class="dvs-empty-state"><p>Nothing has been done to this file yet.</p></div>'; return; }
            var rows = res.items.map(function (r) {
                var tone = { success: 'success', failed: 'danger', pending_review: 'warning', restored: 'info' }[r.status] || 'info';
                return '<tr><td>' + esc(r.label) + '</td><td><span class="dvs-badge dvs-badge--' + tone + '">' + esc(r.status.replace('_', ' ')) + '</span></td><td class="dvx-muted">' + esc(r.ago) + ' ago</td><td>' +
                    Dvx.recoverButton(r) + '</td></tr>';
            }).join('');
            panel.innerHTML = '<div class="dvx-table-wrap"><table class="dvx-table"><tbody>' + rows + '</tbody></table></div>';
        });
        panel.onclick = function (e) { Dvx.recoverClick(e, mountHistory); };
    }

    /** A new file is in the Media Library: the open Media Library window (and the grid) lists it without a reload. */
    function refreshLibrary() {
        try {
            if (window.wp && wp.media && wp.media.model && wp.media.model.Attachments) {
                wp.media.model.Attachments.all.props.set({ ignore: +new Date() });
                var view = wp.media.frame && wp.media.frame.content && wp.media.frame.content.get();
                if (view && view.collection) { view.collection.props.set({ ignore: +new Date() }); }
            }
        } catch (e) { /* the list is only refreshed when the window offers it */ }
    }

    /** "Generate": a button next to "Add Media File" on the Media Library page (and in the toolbar of its grid view). Nowhere else: not in the lists of posts, not in the window that chooses a picture. */
    function addCreateButtons() {
        if (!document.body.classList.contains('upload-php')) { return; }
        var words = (Dvx.i18n && Dvx.i18n.createWithAi) || 'Generate';
        var logo = (window.DavixH2I && DavixH2I.logoBlack) ? '<img src="' + DavixH2I.logoBlack + '" alt="" />' : '';
        var make = function (cls) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = cls + ' dvx-create-btn';
            b.setAttribute('data-dvx-create', '1');
            b.innerHTML = logo + '<span>' + Dvx.esc(words) + '</span>';
            return b;
        };
        var add = Dvx.qs('.wrap .page-title-action');
        if (add && !Dvx.qs('.wrap [data-dvx-create]')) { add.parentNode.insertBefore(make('page-title-action dvx-brand-btn'), add.nextSibling); }
        Dvx.qsa('.media-frame-router .media-router').forEach(function (router) {
            if (!router.querySelector('[data-dvx-create]')) { router.appendChild(make('media-menu-item dvx-brand-btn dvx-create-menu')); }
        });
    }

    function title(id) { return (infos.filter(function (i) { return i.id === id; })[0] || {}).title || ('#' + id); }

    /** The sidebar goes in front of whatever window is open when it opens (the Media Library window, another plugin's dialog), whatever z-index that window has. */
    function raise() {
        // directly under the body, so no container of the page (with its own z-index or transform) can keep it behind a window
        if (drawer.parentNode !== document.body) { document.body.appendChild(backdrop); document.body.appendChild(drawer); }
        var top = 0;
        Dvx.qsa('.media-modal, .media-modal-backdrop, .media-frame, [role="dialog"], .ui-dialog, .elementor-lightbox, .components-modal__screen-overlay').forEach(function (el) {
            if (el === drawer || drawer.contains(el) || el === backdrop || !el.offsetParent && getComputedStyle(el).position !== 'fixed') { return; }
            var cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden') { return; }
            var z = parseInt(cs.zIndex, 10);
            if (z > top) { top = z; }
        });
        var base = Math.min(2147483000, Math.max(166900, top + 20));
        drawer.style.setProperty('z-index', String(base), 'important');
        backdrop.style.setProperty('z-index', String(base - 5), 'important');
        // a list of the sidebar, and a Media Library window the sidebar itself opens, must be in front of it
        document.body.style.setProperty('--dvx-menu-z', String(Math.max(200000, base + 50)));
        document.body.style.setProperty('--dvx-front-z', String(base + 100));
    }

    /** The Davix H2I sidebar of a post: the same sidebar, with the tools for the post (write, images, product, create). */
    /** Shows the Back buttons (header and footer) when this sidebar was opened from another one, and leaves them out otherwise. */
    function setBack(back) {
        backTo = back && back.run ? back : null;
        syncBack();
    }

    /** The arrow shows while a result is being looked at (it goes back to the options) or when this sidebar was opened from another one. */
    function syncBack() {
        var inReview = !!(reviewing && reviewing.canBack()) || !!(flowCtl && flowCtl.canBack && flowCtl.canBack());
        Dvx.qsa('[data-dvx-drawer-back]', drawer).forEach(function (b) {
            b.hidden = !(inReview || backTo);
            b.title = inReview ? 'Back' : (backTo && backTo.label ? backTo.label : 'Back');
        });
    }

    function goBack() {
        if (reviewing && reviewing.canBack()) { reviewing.back(); return; }
        // a screen of an action that has steps (the metadata): back to its first step
        if (flowCtl && flowCtl.canBack && flowCtl.canBack()) { flowCtl.back(); return; }
        var b = backTo;
        if (!b) { return; }
        if (reviewing) { reviewing.discard(); leaveReview(false); }
        setBack(null);
        b.run();
    }

    function openPost(ctx, opts) {
        if (reviewing) { reviewing.discard(); leaveReview(false); }
        ids = []; infos = []; creating = false; postMode = ctx;
        setBack(opts && opts.back);
        results.innerHTML = '';
        drawer.hidden = false; backdrop.hidden = false;
        requestAnimationFrame(function () { drawer.classList.add('is-open'); backdrop.classList.add('is-open'); });
        raise();
        document.body.classList.add('dvs-drawer-open');
        var tabs = buildTabs();
        if (!tabs.length) { panel.innerHTML = '<div class="dvs-empty-state"><p>Nothing is available for this ' + esc(ctx.noun || 'item') + ' with your plan.</p></div>'; runBtn.disabled = true; tabsBox.innerHTML = ''; return; }
        showTabs(tabs);
        if (ctx.tab) {
            var wanted = tabs.filter(function (t) { return t.id === ctx.tab; })[0];
            if (wanted) { selectTab(wanted); }
        }
        if (ctx.op) {
            var pick = Dvx.qs('#dvx-drawer-op', panel);
            if (pick && Dvx.qs('option[value="' + ctx.op + '"]', pick)) { pick.value = ctx.op; pick.dispatchEvent(new Event('change', { bubbles: true })); }
        }
    }

    function openCreate(opts) {
        if (reviewing) { reviewing.discard(); leaveReview(false); }
        setBack(opts && opts.back);
        postMode = null;
        ids = []; infos = []; creating = true;
        results.innerHTML = '';
        drawer.hidden = false; backdrop.hidden = false;
        requestAnimationFrame(function () { drawer.classList.add('is-open'); backdrop.classList.add('is-open'); });
        raise();
        document.body.classList.add('dvs-drawer-open');
        var tabs = buildTabs();
        if (!tabs.length) { panel.innerHTML = '<div class="dvs-empty-state"><p>Your plan does not include anything that can be made here.</p></div>'; runBtn.disabled = true; tabsBox.innerHTML = ''; return; }
        showTabs(tabs);
    }

    var nofileOpen = false;
    function showTabs(tabs, keep) {
        // the tabs that do not use the chosen file (Render: your own HTML) sit behind one switch, so they never crowd the ones that do
        var withFile = tabs.filter(function (t) { return !t.nofile; });
        var without = tabs.filter(function (t) { return t.nofile; });
        if (!withFile.length) { without.forEach(function (t) { t.nofile = false; }); withFile = tabs; without = []; }
        var btn = function (t) { return '<button type="button" role="tab" class="nav-tab dvs-drawer-tab davix-h2i-tab-btn' + (t.nofile ? ' is-nofile' : '') + '" data-tab="' + esc(t.id) + '">' + esc(t.label) + '</button>'; };
        var render = function () {
            tabsBox.innerHTML = withFile.map(btn).join('') + (without.length ? '<button type="button" class="dvx-nofile-switch' + (nofileOpen ? ' is-open' : '') + '" data-dvx-nofile aria-expanded="' + (nofileOpen ? 'true' : 'false') + '" title="Actions that do not use your file: you write the content yourself">No file needed ' + (nofileOpen ? '▴' : '▾') + '</button>' + (nofileOpen ? without.map(btn).join('') : '') : '');
            if (activeTab) { Dvx.qsa('.dvs-drawer-tab', tabsBox).forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-tab') === activeTab.id); b.setAttribute('aria-selected', b.getAttribute('data-tab') === activeTab.id ? 'true' : 'false'); }); }
        };
        var active = keep && tabs.filter(function (t) { return t.id === keep; })[0];
        if (active && active.nofile) { nofileOpen = true; }
        render();
        tabsBox.onclick = function (e) {
            if (e.target.closest('[data-dvx-nofile]')) { nofileOpen = !nofileOpen; render(); return; }
            var b = e.target.closest('[data-tab]');
            if (!b) { return; }
            var t = tabs.filter(function (x) { return x.id === b.getAttribute('data-tab'); })[0];
            if (t) { selectTab(t); }
        };
        // one tab is not a choice: no bar
        oneTab = tabs.length < 2;
        // in a post's sidebar the only tab is shown as a label, not as a tab to choose
        tabsBox.classList.toggle('is-label', oneTab && !!postMode);
        tabsBox.hidden = oneTab && !postMode;
        if (oneTab && postMode) { tabsBox.innerHTML = '<h3 class="dvx-one-label">' + esc(tabs[0].label) + '</h3>'; }
        selectTab(active || withFile[0] || tabs[0]);
        if (without.length && active && active.nofile) { render(); }
        renderFitNote();
    }

    function open(list, opts) {
        ids = list.map(Number).filter(Boolean);
        if (!ids.length) { return; }
        showAll = false; nofileOpen = false; lastOpts = opts;
        if (reviewing) { reviewing.discard(); leaveReview(false); }
        setBack(opts && opts.back);
        creating = false;
        postMode = null;
        results.innerHTML = '';
        panel.innerHTML = '<div class="dvs-empty-state"><p>Loading…</p></div>';
        drawer.hidden = false; backdrop.hidden = false;
        requestAnimationFrame(function () { drawer.classList.add('is-open'); backdrop.classList.add('is-open'); });
        raise();
        document.body.classList.add('dvs-drawer-open');
        Dvx.api('media/info', { query: { ids: ids.join(',') } }).then(function (res) {
            infos = res.items;
            ids = infos.map(function (i) { return i.id; });
            var tabs = buildTabs();
            ((opts && opts.extraTabs) || []).forEach(function (t) { tabs.push({ id: t.id, label: t.label, norun: true, mount: t.mount }); });
            if (!tabs.length) { panel.innerHTML = '<div class="dvs-empty-state"><p>Nothing here fits these files.</p></div>'; runBtn.disabled = true; tabsBox.innerHTML = ''; return; }
            showTabs(tabs);
        }).catch(function (err) { panel.innerHTML = '<div class="dvs-empty-state"><p>' + esc(err.message) + '</p></div>'; });
    }

    function close() {
        if (reviewing) { reviewing.discard(); leaveReview(false); }
        drawer.classList.remove('is-open'); backdrop.classList.remove('is-open');
        setBack(null);
        Dvx.setVarScope(null);
        document.body.classList.remove('dvs-drawer-open');
        setTimeout(function () { drawer.hidden = true; backdrop.hidden = true; }, 280);
        document.dispatchEvent(new CustomEvent('dvx:drawer-closed'));
    }

    /** The body shows only the result (nothing of the options), and the footer offers Save or Retry. */
    function enterReview(items) {
        var body = Dvx.qs('[data-dvx-drawer-body]', drawer);
        var host = Dvx.qs('[data-dvx-drawer-review]', drawer);
        if (!host) { host = document.createElement('div'); host.setAttribute('data-dvx-drawer-review', ''); body.appendChild(host); }
        panel.hidden = true; results.hidden = true; tabsBox.hidden = true; runBtn.hidden = true; costEl.hidden = true; host.hidden = false;
        drawer.classList.add('is-reviewing');
        var actions = Dvx.qs('.davix-h2i-actions', drawer);
        reviewing = Dvx.review({
            host: host,
            items: items,
            actions: actions,
            source: 'drawer',
            onRetry: function () { leaveReview(true); },
            onDone: function () { leaveReview(false); },
            onSaved: function (done) { afterSave(done); syncBack(); }
        });
        syncBack();
    }

    function leaveReview(again) {
        var host = Dvx.qs('[data-dvx-drawer-review]', drawer);
        if (host) { host.hidden = true; host.innerHTML = ''; }
        panel.hidden = false; results.hidden = false; tabsBox.hidden = oneTab && !postMode; runBtn.hidden = false; costEl.hidden = false;
        drawer.classList.remove('is-reviewing');
        reviewing = null;
        syncBack();
        // the buttons of a review that was left (closed, or another action opened) must not stay in the footer
        Dvx.qsa('.davix-h2i-actions .dvx-rv-save, .davix-h2i-actions .dvx-rv-finish', drawer).forEach(function (b) { b.remove(); });
        retried = !!again;
        centerActiveTab(false);
    }

    /** Something was saved: the open Media Library window shows the new file or the changed one without a reload. */
    function afterSave(done) {
        try {
            (done || []).forEach(function (d) {
                ((d.out && d.out.outputs) || []).forEach(function (o) { if (o.attachment_id && window.wp && wp.media && wp.media.attachment) { wp.media.attachment(o.attachment_id).fetch(); } });
            });
        } catch (e) { /* the window refreshes the next time it is opened */ }
        refreshLibrary();
        document.dispatchEvent(new CustomEvent('dvx:saved', { detail: { done: done } }));
    }

    /** Runs the open action on the chosen files: one call per file, one call for all of them, or one call for a pair. */
    function runAction(done) {
        results.innerHTML = ''; // what an earlier run said is not the answer to this one
        // an action with steps: the main button moves it to its next step (the first one reads the file) before anything runs
        if (flowCtl && flowCtl.advance && flowCtl.advance(done)) { return; }
        if (!postMode && !creating && ids.length > (Dvx.config.maxReview || 50)) {
            // each result waits for the person's OK, so a very long list is done in several runs
            Dvx.toast('Choose up to ' + (Dvx.config.maxReview || 50) + ' files at a time: each result waits for your OK.', 'error');
            done();
            return;
        }
        var f = Dvx.qs('[data-op-form]', panel);
        var params;
        try { params = flowCtl ? flowCtl.collect() : Dvx.collectParams(f); } catch (e) { Dvx.toast(e.message, 'error'); done(); return; }
        var mode = (Dvx.qs('[data-dvx-drawer-mode]', panel) || {}).value || '';
        var place = (Dvx.qs('[data-dvx-place]', panel) || {}).value || '';
        var batch = f ? (f.getAttribute('data-batch') || 'each') : 'each';
        var note = flowCtl && flowCtl.summary ? flowCtl.summary() : '';
        var name = mode === 'copy' ? copyName() : '';
        var fresh = retried;
        retried = false;
        var base = { operation: actionOp, params: params, mode: mode, source: 'drawer', name: name, preview: true, fresh: fresh };
        var items = [];
        // the first step of each call: the result is kept for the person to look at
        // in a post, a text result is applied to the post (title, excerpt, SEO text ...), not to a file
        var withPost = function (item) {
            if (postMode && window.DvxPost && item.outcome && item.outcome.ok && item.outcome.preview && item.outcome.preview.kind === 'text') {
                var op = item.op;
                item.targets = window.DvxPost.targetsFor(op);
                item.current = function (key) { return window.DvxPost.current(op, key, postMode); };
                item.save = function (picks) { return window.DvxPost.save(op, picks, postMode); };
            }
            return item;
        };
        var step = function (label, id, extraBody) {
            return Dvx.runOperation(Object.assign({}, base, { object_id: id, extra: extraSel }, extraBody || {}))
                .then(function (out) { items.push(withPost({ title: label, op: actionOp, objectId: id, mode: mode, name: name, place: place, note: note, outcome: out })); })
                .catch(function (err) { items.push({ title: label, op: actionOp, objectId: id, mode: mode, name: name, outcome: err.data && err.data.ok === false ? err.data : null, error: err }); });
        };
        var chain = Promise.resolve();
        if (postMode) {
            chain = step(label(actionOp), 0, { post_id: postMode.id, source: 'editor' });
        } else if (creating) {
            chain = step(label(actionOp), 0);
        } else if (batch === 'all') {
            chain = step(ids.length + ' files', ids[0], { object_ids: ids });
        } else if (batch === 'pair') {
            var extra = Object.assign({}, extraSel);
            var field = (Dvx.qs('[data-dvx-pick-extra]', f || panel) || {}).getAttribute ? Dvx.qs('[data-dvx-pick-extra]', f).getAttribute('data-dvx-pick-extra') : '';
            if (ids.length === 2 && field) { extra[field] = ids[1]; }
            else if (ids.length > 2) { Dvx.toast('Choose two files to compare.', 'error'); done(); return; }
            else if (!extra[field]) { Dvx.toast('Choose the second file first.', 'error'); done(); return; }
            chain = step(title(ids[0]), ids[0], { extra: extra });
        } else {
            ids.forEach(function (id) { chain = chain.then(function () { return step(title(id), id); }); });
        }
        chain.then(function () {
            var reviewable = items.some(function (i) { return i.outcome && i.outcome.ok && i.outcome.preview; });
            if (reviewable) { enterReview(items); return; }
            // nothing to look at (an error, or work that carries on in the background): shown under the options as before
            items.forEach(function (i) { Dvx.renderResult(results, i.title, i.outcome, i.error || null); });
        }).then(done, done);
    }

    function run() {
        var ctx = { ids: ids.slice(), infos: infos, box: results, source: 'drawer', panel: panel, review: enterReview, fresh: retried, runAction: runAction, actionOp: function () { return actionOp; }, done: done };
        retried = false;
        runBtn.disabled = true; runBtn.textContent = Dvx.i18n.working;
        var done = function () { runBtn.disabled = false; runBtn.textContent = runLabel; };
        if (activeTab && activeTab.ops) {
            if (!actionOp) { Dvx.toast('Choose an action first.', 'info'); done(); return; }
            runAction(done);
            return;
        }
        var h = activeTab ? handlers[activeTab.id] : null;
        if (h && h.run) {
            Promise.resolve(h.run(ctx)).then(done, done);
        } else { done(); }
    }

    Dvx.ready(function () {
        drawer = document.getElementById('davix-h2i-modal');
        backdrop = document.getElementById('dvx-drawer-backdrop');
        if (!drawer || !backdrop) { return; }
        tabsBox = Dvx.qs('[data-dvx-drawer-tabs]', drawer);
        drawer.addEventListener('click', function (e) {
            if (!e.target.closest('[data-dvx-fit-toggle]')) { return; }
            showAll = !showAll;
            var keep = activeTab && activeTab.id;
            var tabs = buildTabs();
            ((lastOpts && lastOpts.extraTabs) || []).forEach(function (t) { tabs.push({ id: t.id, label: t.label, norun: true, mount: t.mount }); });
            if (tabs.length) { showTabs(tabs, keep); }
        });
        panel = Dvx.qs('[data-dvx-drawer-panel]', drawer);
        new MutationObserver(function () { syncCopyName(); }).observe(panel, { childList: true, subtree: true }); // the forms arrive a moment after a tab opens
        results = Dvx.qs('[data-dvx-drawer-results]', drawer);
        runBtn = Dvx.qs('[data-dvx-drawer-run]', drawer);
        costEl = Dvx.qs('[data-dvx-drawer-cost]', drawer);
        Dvx.qsa('[data-dvx-drawer-back]', drawer).forEach(function (b) { b.addEventListener('click', goBack); });
        runBtn.addEventListener('click', run);
        // Extra files (a logo, a mask, a second image or PDF) are chosen from the Media Library.
        drawer.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-dvx-pick-extra]');
            if (!btn) { return; }
            if (!window.wp || !wp.media) { Dvx.toast('The Media Library is not available here.', 'error'); return; }
            var field = btn.getAttribute('data-dvx-pick-extra');
            var frame = Dvx.frontFrame(wp.media({ title: Dvx.i18n.chooseFiles, multiple: false, library: {} }));
            frame.on('select', function () {
                var a = frame.state().get('selection').first().toJSON();
                extraSel[field] = a.id;
                var lab = Dvx.qs('[data-extra-label="' + field + '"]', drawer);
                if (lab) { lab.textContent = a.title || a.filename; }
            });
            frame.open();
        });
        backdrop.addEventListener('click', close);
        Dvx.qs('[data-dvx-drawer-close]', drawer).addEventListener('click', close);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !drawer.hidden) { close(); } });
        document.addEventListener('click', function (e) {
            var t = e.target.closest('[data-dvx-open-drawer]');
            if (!t) { return; }
            e.preventDefault();
            open([t.getAttribute('data-dvx-open-drawer')]);
        });
        // The button under the image of the attachment window (next to "Edit Image"). The window is built by WordPress when a file is opened, so it is added then.
        function addBelowImage() {
            Dvx.qsa('.attachment-details').forEach(function (box) {
                // the file's id is on the button WordPress already lists in the details (it is printed with the other fields, a moment after the window opens)
                var own = box.querySelector('.compat-field-davix_h2i [data-dvx-open-drawer]');
                var id = own ? own.getAttribute('data-dvx-open-drawer') : '';
                var actions = box.querySelector('.attachment-actions');
                var mine = box.querySelector('.dvx-below-image button');
                if (!id || !actions) { return; }
                if (mine) { mine.setAttribute('data-dvx-open-drawer', id); return; }
                var words = Dvx.esc((own.textContent || '').trim() || 'Edit file');
                var logo = (window.DavixH2I && DavixH2I.logoBlack) ? '<img src="' + DavixH2I.logoBlack + '" alt="" />' : '';
                var wrap = document.createElement('span');
                wrap.className = 'dvx-below-image';
                wrap.innerHTML = '<button type="button" class="button dvx-brand-btn" data-dvx-open-drawer="' + Dvx.esc(id) + '">' + logo + '<span>' + words + '</span></button>';
                actions.appendChild(wrap);
            });
        }
        addBelowImage();
        addCreateButtons();
        new MutationObserver(function () { addBelowImage(); addCreateButtons(); }).observe(document.body, { childList: true, subtree: true });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-dvx-create]')) { return; }
            e.preventDefault();
            openCreate();
        });

        // A link such as the Overview's "Generate something new" opens the sidebar on what can be made.
        if (/[?&]davix_h2i=create(&|$)/.test(window.location.search)) { openCreate(); }

        // The bulk action "Davix H2I" on the Media Library list: open the sidebar on every ticked file.
        var list = document.body.classList.contains('upload-php') ? document.getElementById('posts-filter') : null;
        if (list) {
            list.addEventListener('submit', function (e) {
                var a = (list.querySelector('select[name="action"]') || {}).value;
                var b = (list.querySelector('select[name="action2"]') || {}).value;
                if (a !== 'davix_h2i_open' && b !== 'davix_h2i_open') { return; }
                e.preventDefault();
                var picked = Dvx.qsa('input[name="media[]"]:checked', list).map(function (c) { return c.value; });
                if (!picked.length) { Dvx.toast('Tick the files you want to work on first.', 'info'); return; }
                open(picked);
            });
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target && e.target.closest && e.target.closest('#davix-h2i-modal') && e.target.matches('[data-dvx-drawer-mode], #dvx-drawer-image-mode')) { syncCopyName(); }
    });
    document.addEventListener('dvx:drawer-panel', syncCopyName);

    window.DvxDrawer = {
        ids: function () { return ids.slice(); },
        // what is open: the file or the post the variables are filled from
        context: function () { return { attachment_id: ids.length ? ids[0] : 0, post_id: postMode && postMode.id ? postMode.id : 0 }; },
        copyName: function () { return copyName(); },
        open: open,
        openCreate: openCreate,
        openPost: openPost,
        enterReview: enterReview,
        close: close,
        registerTab: function (id, handler) { handlers[id] = handler; },
        registerFlow: function (id, flow) { flows[id] = flow; },
        mountOps: function (host, list) { actionOp = ''; flowCtl = null; mountOps(filterOps(list), host); },
        clearAction: function () { actionOp = ''; flowCtl = null; },
        setRun: function (on, op) {
            runBtn.disabled = !on;
            // the cost of what runs, on this person's plan: one call per file
            var info = op && window.DvxGate ? window.DvxGate.info(op) : null;
            costEl.textContent = info ? 'Cost: ' + Dvx.units(info.cost * Math.max(1, ids.length)) : '';
        },
        syncCopyName: syncCopyName,
        /** What a report needs to know: the open action and the kind and size of the chosen files (never their names). */
        reportContext: function () {
            return { op: actionOp || '', files: infos.map(function (i) { var m = /\.([A-Za-z0-9]{1,8})$/.exec(i.filename || ''); return { ext: m ? m[1].toLowerCase() : '', type: i.mime, size: i.size }; }) };
        }
    };
})();
