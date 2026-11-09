/* The "?" marks of the plugin's own pages, attached to what the page already says. The page text is written once in PHP (a title with a line under it, a setting
 * with its grey note); this script turns each explanation into a hint beside its label, so the page itself stays clean and every label explains itself the same
 * way as in Studio. The pages are re-drawn by the tabs and by the rule editor, so it runs again whenever the content changes.
 *
 * Only labels and titles get a hint: never a button, a switch or a column head. */
(function () {
  'use strict';

  // What the grey note does not say: what the thing is for and how to set it up. Added under the note, keyed by the label's text.
  var MORE = {
    'overview': 'Your starting point: your plan and what is left of its allowance, quick actions, the state of your media library, and what happened lately.',
    'automatic': 'Rules that run by themselves when you upload a file or publish a post, for example "optimise every new image" or "write the alt text of every new picture". You set a rule once and Davix H2I does the work.\n\nTo start: choose a tab (Images, PDFs…), press New rule, say when it happens and what to do, then switch the rule on.',
    'ai settings': 'How the AI writes for you: the language and the tone. Set them once and every AI feature of this plugin (alt text, titles, descriptions) follows them.',
    'history': 'Everything done through this plugin, with its result and how much smaller a file became. Use the filters to find an item, and open a row to see the details or to restore the original.',
    'background jobs': 'Uploads and bulk runs wait here and run in the background, so your site stays fast. Run now starts the waiting jobs at once, Retry failed tries the failed ones again, and Clear finished removes the old ones from the list.',
    'presets': 'A preset is a saved set of options for one action, for example "Web photo": resize to 1600 px and convert to WebP. Presets live in your Davix H2I account, so they are the same here, in Studio and in the API.',
    'templates': 'A template is a document with {{variables}} that you fill in later. Templates live in your Davix H2I account, so you can use them here, in Studio and through the API.',
    'connection': 'Connects this website to your Davix H2I account. Paste your API key and press Test: it should say Connected, with your plan. Everything else in the plugin works only after that.',
    'api key': 'Where to get it: sign in to the Davix H2I Dashboard, open API Keys and create a key (one key per website is best). Paste it here, press Test, then save. It is stored hidden and is never shown again; leave the field empty to keep the saved key.',
    'performance': 'How the plugin talks to Davix H2I and how it works through your files. The defaults suit most sites. Change them only if uploads time out or your server is slow.',
    'requests': 'How patient the plugin is when it asks Davix H2I to do something, and what it does when a request fails for a moment.',
    'background work': 'How files waiting in the queue are handled, so your site never slows down while they are processed.',
    'your plan': 'Your Davix H2I plan, what is left of its allowance in this period, and when it renews.',
    'quick actions': 'Shortcuts for the things people do most. Each one opens the right screen.',
    'your library': 'A summary of your media library: how many files there are and how many Davix H2I has already improved.',
    'recent activity': 'The latest things Davix H2I did on this site. History has the full list.',
    'which files': 'Narrow the rule to the files you want it to touch, by type and by size. Leave the options empty to use the defaults of the action.',
    'writing': 'The language and the style the AI uses when it writes text for you.',
    'settings': 'Choose how the rule behaves.',
    'about': 'The version of the plugin, the SDK it uses and the API it talks to. Give these numbers to support if you ask for help.',
    'it happens when': 'The moment that starts the rule: a file is uploaded, a post is published or updated, and so on.',
    'what to work on': 'Which files or content the rule looks at when it starts.',
    'what to do': 'The action the rule performs, for example optimise, convert, resize or write alt text.',
    'result': 'What the plugin does with the result: keep the original next to it, replace the file, or only add it. Keeping the original lets you restore it later.'
  };

  var norm = function (s) { return String(s || '').replace(/\s+/g, ' ').replace(/[*:]+$/, '').trim().toLowerCase(); };
  var txt = function (el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; };

  function add(label, title, text) {
    if (!label || label.getAttribute('data-hint-done') === '1' || label.querySelector('.hint-btn')) return false;
    if (!window.DavixH2IUI || !DavixH2IUI.hint) return false;
    var more = MORE[norm(title)];
    var body = [text, more && more !== text ? more : ''].filter(Boolean).join('\n\n');
    if (!body) return false;
    label.setAttribute('data-hint-done', '1');
    var holder = document.createElement('span');
    holder.innerHTML = DavixH2IUI.hint({ title: title, body: body });
    if (holder.firstChild) label.appendChild(holder.firstChild);
    return true;
  }
  function hide(el) { if (el) el.style.display = 'none'; }

  function run() {
    var root = document.querySelector('.davix-h2i-admin-page, .davix-h2i-admin') || document.getElementById('wpbody-content') || document;
    // a panel's title and the line under it
    root.querySelectorAll('.dvs-panel-title').forEach(function (h) {
      var panel = h.closest('.dvs-panel, .davix-h2i-subtab-panel');
      var lead = h.nextElementSibling && h.nextElementSibling.classList.contains('dvs-panel-lead') ? h.nextElementSibling : (h.parentElement && h.parentElement.querySelector(':scope > .dvs-panel-lead'));
      if (!lead && panel && panel.querySelectorAll('.dvs-panel-title').length === 1) lead = panel.querySelector('.dvs-panel-lead');
      if (add(h, txt(h), lead ? txt(lead) : '') && lead) hide(lead);
    });
    // a section title inside a panel
    root.querySelectorAll('.dvs-panel h3, .davix-h2i-subtab-panel h3, .dvx-auto-subtitle').forEach(function (h) {
      if (h.closest('.dvs-drawer-title, button, a, table')) return;
      add(h, txt(h), '');
    });
    // a field: its name, and the grey note under it
    root.querySelectorAll('label.davix-h2i-label').forEach(function (label) {
      if (label.closest('.dvx-fpanel__field')) return;
      var scope = label.closest('tr') || label.parentElement;
      var note = scope && scope.querySelector('p.description');
      if (note && label.closest('th') && !note.closest('td')) note = null;
      if (add(label, txt(label), note ? txt(note) : '') && note) hide(note);
    });
    // a settings table row whose name is plain text in the left column
    root.querySelectorAll('.form-table tr').forEach(function (tr) {
      var th = tr.querySelector('th');
      if (!th || th.querySelector('label, .hint-btn')) return;
      var note = tr.querySelector('td p.description');
      if (add(th, txt(th), note ? txt(note) : '') && note) hide(note);
    });
  }

  var queued = false;
  function queue() { if (queued) return; queued = true; requestAnimationFrame(function () { queued = false; run(); }); }
  function start() {
    run();
    var host = document.getElementById('wpbody-content') || document.body;
    if (window.MutationObserver) new MutationObserver(queue).observe(host, { childList: true, subtree: true });
    if (document.body && window.MutationObserver) new MutationObserver(queue).observe(document.body, { childList: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
