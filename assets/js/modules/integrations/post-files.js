/* The Files tab of a post (or of every ticked post): every file the post uses, of any kind, with a filter by kind.
   The files the plugin has tools for (pictures, PDFs, documents) can be ticked; the others (audio, video ...) are shown dimmed.
   "Edit" opens the same sidebar the Media Library opens for those files: one file or several, of one kind at a time. */
(function () {
    'use strict';
    var esc = Dvx.esc;
    var KINDS = [['all', 'All'], ['image', 'Pictures'], ['pdf', 'PDFs'], ['document', 'Documents'], ['other', 'Other']];
    var ONE = { image: 'pictures', pdf: 'PDFs', document: 'documents' };

    /** The group a kind is filtered under: audio, video and the rest are "other". */
    function group(kind) { return kind === 'image' || kind === 'pdf' || kind === 'document' ? kind : 'other'; }

    function tile(f, checked, single, sharedBy) {
        var off = !f.supported;
        var thumb = f.thumb ? '<img src="' + esc(f.thumb) + '" alt="" />' : '<span class="dvx-pfile__ext">' + esc(f.ext || f.kind.toUpperCase()) + '</span>';
        var notes = (f.featured ? '<em class="dvx-post-thumb__note">Featured image</em>' : '') + (f.kind === 'image' && !f.alt ? '<em class="dvx-warn dvx-post-thumb__note">no alt text</em>' : '') + (off ? '<em class="dvx-post-thumb__note">Not supported</em>' : '') + (sharedBy ? '<em class="dvx-post-thumb__note dvx-pfile-shared">Also in ' + (sharedBy - 1) + ' more</em>' : '');
        return '<label class="dvx-post-thumb dvx-pfile' + (off ? ' is-off' : '') + '"' + (off ? ' title="Davix H2I has no tools for this kind of file yet"' : '') + ' data-kind="' + esc(group(f.kind)) + '"><input type="checkbox" class="dvx-check"' + (checked && !off ? ' checked' : '') + (off ? ' disabled' : '') + ' value="' + f.id + '" data-k="' + esc(f.kind) + '" />' + thumb +
            '<span class="dvx-post-thumb__name" title="' + esc(f.file || f.title) + '">' + esc(f.title || f.file || ('#' + f.id)) + '</span>' + notes + '</label>';
    }

    function files(host, ctx) {
        var list = ctx.files || [];
        var noun = window.DvxPost.noun(ctx, false);
        var nouns = window.DvxPost.noun(ctx, true);
        if (!list.length) {
            host.innerHTML = '<div class="dvx-post-tool"><p class="dvx-muted">' + (ctx.multi ? 'These ' + esc(nouns) + ' use' : 'This ' + esc(noun) + ' uses') + ' no files yet.' + (ctx.multi ? '' : ' The Make tab makes them.') + '</p></div>';
            return;
        }
        var count = { all: list.length };
        list.forEach(function (f) { count[group(f.kind)] = (count[group(f.kind)] || 0) + 1; });
        var filter = ctx.fileFilter || 'all';
        if (!count[filter]) { filter = 'all'; }
        var chips = KINDS.filter(function (k) { return count[k[0]]; }).map(function (k) {
            return '<button type="button" class="dvx-pill' + (k[0] === filter ? ' is-on' : '') + '" data-filter="' + k[0] + '" aria-pressed="' + (k[0] === filter) + '">' + esc(k[1]) + ' <span class="dvx-muted">' + count[k[0]] + '</span></button>';
        }).join('');
        // one ticked post: its files in one grid; several: the files of each one apart, and a note on the files that more than one of them uses
        var used = {};
        (ctx.multi || []).forEach(function (p) { (p.files || []).forEach(function (f) { used[f.id] = (used[f.id] || 0) + 1; }); });
        var tiles = function (arr) { return arr.map(function (f) { return tile(f, false, !ctx.multi, used[f.id] > 1 ? used[f.id] : 0); }).join(''); };
        var body = ctx.multi && ctx.multi.length > 1
            ? ctx.multi.map(function (p) {
                var mine = p.files || [];
                return '<section class="dvx-pfile-post"><h4 class="dvx-pfile-post__title">' + esc(p.title || ('#' + p.id)) + '<span class="dvx-muted">' + mine.length + (mine.length === 1 ? ' file' : ' files') + '</span></h4>' +
                    (mine.length ? '<div class="dvx-post-thumbs" data-grid>' + tiles(mine) + '</div>' : '<p class="dvx-muted">No files.</p>') + '</section>';
            }).join('')
            : '<div class="dvx-post-thumbs" data-grid>' + tiles(list) + '</div>';
        host.innerHTML = '<div class="dvx-post-tool"><h3>Files in ' + (ctx.multi ? 'these ' + esc(nouns) : 'this ' + esc(noun)) + '</h3>' +
            '<p class="description">Every file used ' + (ctx.multi && ctx.multi.length > 1 ? 'in each one' : 'here') + '. Tick the ones you want to change and press Edit: it opens the same tools as the Media Library. Choose one kind of file at a time.</p>' +
            '<div class="dvx-pfile-filter" role="group" aria-label="Kind of file">' + chips + '</div>' + body +
            '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-edit-files>Edit selected files</button></div></div>';

        function apply() {
            Dvx.qsa('.dvx-pfile', host).forEach(function (t) { t.hidden = filter !== 'all' && t.getAttribute('data-kind') !== filter; });
            Dvx.qsa('.dvx-pfile-post', host).forEach(function (sec) { sec.hidden = filter !== 'all' && !Dvx.qsa('.dvx-pfile:not([hidden])', sec).length; });
            Dvx.qsa('[data-filter]', host).forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-filter') === filter); b.setAttribute('aria-pressed', String(b.getAttribute('data-filter') === filter)); });
        }
        if (ctx.pick) { Dvx.qsa('input[type=checkbox]', host).forEach(function (c) { c.checked = ctx.pick.indexOf(Number(c.value)) > -1 && !c.disabled; }); }
        apply();
        host.onclick = function (e) {
            var chip = e.target.closest('[data-filter]');
            if (chip) { filter = ctx.fileFilter = chip.getAttribute('data-filter'); apply(); return; }
            if (!e.target.closest('[data-edit-files]')) { return; }
            var boxes = Dvx.qsa('input[type=checkbox]:checked', host);
            if (!boxes.length) { Dvx.toast('Tick at least one file.', 'info'); return; }
            var kinds = {};
            boxes.forEach(function (c) { kinds[c.getAttribute('data-k')] = true; });
            if (Object.keys(kinds).length > 1) {
                Dvx.toast('You can only select one kind of file at a time: pictures, or PDFs, or documents, not a mix. Untick some and try again.', 'info');
                return;
            }
            ctx.pick = boxes.map(function (c) { return Number(c.value); }).filter(function (id, i, all) { return all.indexOf(id) === i; });
            window.DvxDrawer.open(ctx.pick, { back: window.DvxPost.backToImages(ctx) });
        };
    }

    window.DvxPostFiles = { files: files, ONE: ONE };
})();
