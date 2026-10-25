/* The Davix H2I button in the Bricks toolbar, with the other actions on the right (before "Edit in WordPress"), and one in the header of the settings of a
   heading or a text element: the sidebar for that element, with the actions that suit it. What the AI suggests goes back into the element. */
(function () {
    'use strict';
    var host = window.DavixBuilderHost;
    if (!host) { return; }
    function postId() { return window.bricksData ? parseInt(window.bricksData.postId, 10) || 0 : 0; }

    host.keep(function () {
        var end = document.querySelector('#bricks-toolbar-top .group-wrapper.end');
        if (!end || end.querySelector('.davix-builder-btn')) { return; }
        var ref = end.querySelector('li.wordpress') || end.querySelector('li.preview');
        var li = host.button('li', ref ? ref.className.replace(/\b(wordpress|new-tab|preview|active)\b/g, '').trim() : '', postId);
        li.setAttribute('data-balloon', 'Davix H2I');
        li.setAttribute('data-balloon-pos', 'bottom');
        end.insertBefore(li, ref || null);
    });

    // ------------------------------------------------------------ one element
    // the elements that hold a text, what kind of element each is for the sidebar (the text is in the element's `text` setting)
    var KINDS = { heading: 'heading', 'text-basic': 'text', text: 'text' };

    function plain(html) { var d = document.createElement('div'); d.innerHTML = String(html == null ? '' : html); return (d.textContent || '').replace(/\s+/g, ' ').trim(); }
    function escaped(text) { var d = document.createElement('div'); d.textContent = String(text); return d.innerHTML.split('\n').join('<br>'); }

    /** The builder's own functions and its list of elements (Bricks keeps them in its Vue app). */
    function builder() {
        var nodes = document.querySelectorAll('body *');
        for (var i = 0; i < nodes.length; i++) {
            if (nodes[i].__vue_app__) {
                var gp = nodes[i].__vue_app__.config.globalProperties;
                return gp && gp.$_state && gp.$_updateSetting ? gp : null;
            }
        }
        return null;
    }
    function find(gp, id) { return (gp.$_state.content || []).filter(function (e) { return e.id === id; })[0] || null; }

    /** The words of the whole page, in reading order: what a title is written for. */
    function pageText(gp) {
        return (gp.$_state.content || []).filter(function (e) { return KINDS[e.name] && e.settings && e.settings.text; }).map(function (e) { return plain(e.settings.text); }).filter(Boolean).join('\n\n');
    }

    /** Changes the element, or adds a text element under it, and reads it back so the sidebar can say what really happened. */
    function apply(gp, id, target, value) {
        var el = find(gp, id);
        if (target === 'block') {
            var before = plain(el.settings.text);
            gp.$_updateSetting(id, 'text', KINDS[el.name] === 'heading' ? escaped(value) : '<p>' + escaped(value) + '</p>');
            return { before: before, after: plain(find(gp, id).settings.text) };
        }
        var known = (gp.$_state.content || []).map(function (e) { return e.id; });
        var siblings = el.parent ? (find(gp, el.parent).children || []) : (gp.$_state.content || []).filter(function (e) { return !e.parent; }).map(function (e) { return e.id; });
        gp.$_addNewElement({ element: { name: 'text-basic', settings: { text: '<p>' + escaped(value) + '</p>' } }, parent: el.parent || 0, index: siblings.indexOf(id) + 1 });
        var made = (gp.$_state.content || []).filter(function (e) { return known.indexOf(e.id) < 0; })[0];
        return { before: '', after: made ? plain(made.settings.text) : '' };
    }

    function open(id) {
        var gp = builder();
        var el = gp && find(gp, id);
        if (!el || !KINDS[el.name] || !plain(el.settings.text)) { return; }
        host.open(postId(), '', {
            kind: KINDS[el.name],
            text: plain(el.settings.text),
            context: pageText(gp),
            apply: function (target, value) { return apply(gp, id, target, value); }
        });
    }

    // the button sits with the other actions in the header of the element's settings; Bricks redraws the header when another element is chosen
    host.keep(function () {
        var actions = document.querySelector('#bricks-panel-element #bricks-panel-header ul.actions');
        var gp = builder();
        if (!actions || !gp) { return; }
        var id = gp.$_state.activeId;
        var el = id ? find(gp, id) : null;
        var mine = actions.querySelector('.davix-element-btn');
        if (!el || !KINDS[el.name]) { if (mine) { mine.remove(); } return; }
        if (mine && mine.getAttribute('data-id') === id) { return; }
        if (mine) { mine.remove(); }
        var li = host.icon('li', 'davix-element-btn', function () { open(id); });
        li.setAttribute('data-id', id);
        li.setAttribute('data-balloon', 'Davix H2I: what can be done with this text');
        li.setAttribute('data-balloon-pos', 'bottom');
        actions.appendChild(li);
    });
})();
