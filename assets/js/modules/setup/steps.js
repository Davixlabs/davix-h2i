/* The steps of the setup wizard: what each asks, in plain words, with the choices that suit most sites already made. A step is { id, label, icon, title, lead, render(ctx) -> html,
   next(ctx) -> Promise<boolean> (optional: runs before leaving the step) }. The page script (wizard.js) draws them, binds the controls and saves the answers. A control
   is tied to an answer by data-wz="group.name" (data-wz-type: bool, num or str); data-wz-if="group.name" shows a part only while that answer is on. */
(function () {
    'use strict';
    var esc = Dvx.esc;

    // ------------------------------------------------------------------ the small parts the steps are made of
    function bind(path, type) { return ' data-wz="' + path + '" data-wz-type="' + (type || 'str') + '"'; }

    /** A choice that is switched on or off, with its settings under it while it is on. */
    function option(o) {
        return '<div class="dvx-wz-opt" data-wz-card="' + o.path + '"><label class="dvx-wz-opt__head">' +
            '<span class="dvx-wz-opt__icon dashicons ' + o.icon + '" aria-hidden="true"></span>' +
            '<span class="dvx-wz-opt__txt"><strong>' + esc(o.title) + '</strong><small>' + esc(o.text) + '</small></span>' +
            '<span class="dvs-switch"><input type="checkbox" class="davix-h2i-checkbox"' + bind(o.path, 'bool') + ' aria-label="' + esc(o.title) + '" /><span class="dvs-switch-ui" aria-hidden="true"></span></span></label>' +
            (o.body ? '<div class="dvx-wz-opt__body" data-wz-if="' + o.path + '">' + o.body + '</div>' : '') + '</div>';
    }

    /** One choice among a few, as large cards. */
    function choices(path, list) {
        return '<div class="dvx-wz-choices" role="radiogroup">' + list.map(function (c) {
            return '<button type="button" class="dvx-wz-choice" role="radio" data-wz-choice="' + path + '" data-value="' + esc(c.value) + '"><span class="dvx-wz-choice__icon dashicons ' + c.icon + '" aria-hidden="true"></span>' +
                '<span class="dvx-wz-choice__txt"><strong>' + esc(c.title) + '</strong><small>' + esc(c.text) + '</small></span><span class="dvx-wz-choice__tick" aria-hidden="true"></span></button>';
        }).join('') + '</div>';
    }

    function field(label, hint, control) {
        return '<div class="dvx-wz-field"><label class="dvx-wz-field__label">' + esc(label) + '</label>' + control + (hint ? '<p class="dvx-wz-field__hint">' + esc(hint) + '</p>' : '') + '</div>';
    }

    function range(path, min, max, step, unit) {
        return '<div class="dvx-range dvx-wz-range"><input type="range" min="' + min + '" max="' + max + '" step="' + step + '"' + bind(path, 'num') + ' aria-label="' + esc(path) + '" />' +
            '<input type="number" class="davix-h2i-input" min="' + min + '" max="' + max + '" step="' + step + '"' + bind(path, 'num') + ' />' + (unit ? '<span class="dvx-wz-unit">' + esc(unit) + '</span>' : '') + '</div>';
    }

    function select(path, map, first) {
        return '<select class="davix-h2i-select"' + bind(path, 'str') + '>' + (first !== undefined ? '<option value="">' + esc(first) + '</option>' : '') +
            Object.keys(map).map(function (k) { return '<option value="' + esc(k) + '">' + esc(map[k]) + '</option>'; }).join('') + '</select>';
    }

    function check(path, label) {
        return '<label class="davix-h2i-checkbox-item"><input type="checkbox" class="dvx-check"' + bind(path, 'bool') + ' /> ' + esc(label) + '</label>';
    }

    function tip(text) { return '<p class="dvx-wz-tip"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><span>' + esc(text) + '</span></p>'; }

    // ------------------------------------------------------------------ the steps
    var steps = [
        {
            id: 'welcome', label: 'Welcome', icon: 'dashicons-superhero', title: 'Let us set up Davix H2I',
            lead: 'A few short steps connect your account and put the automatic work in place, so your site gets lighter, more accessible and easier to find without you doing it by hand.',
            render: function () {
                var items = [
                    ['dashicons-performance', 'Faster pages', 'New pictures are made smaller and get WebP copies that browsers use automatically.'],
                    ['dashicons-universal-access-alt', 'Alt text, written for you', 'The AI describes every new picture for people who cannot see it, and for search engines.'],
                    ['dashicons-edit-page', 'Posts that complete themselves', 'A missing excerpt is written, a social card is made, and the pictures of a post are checked.'],
                    ['dashicons-privacy', 'Safe by default', 'Your originals are backed up, the location is removed from photos, and you are told when something needs you.']
                ];
                return '<div class="dvx-wz-grid">' + items.map(function (i) {
                    return '<div class="dvx-wz-feature"><span class="dvx-wz-feature__icon dashicons ' + i[0] + '" aria-hidden="true"></span><strong>' + esc(i[1]) + '</strong><small>' + esc(i[2]) + '</small></div>';
                }).join('') + '</div>' + tip('It takes about three minutes. Every answer is saved as you go, so you can leave and come back. Nothing on your site changes until you press Finish at the end.');
            }
        },
        {
            id: 'connect', label: 'Connect', icon: 'dashicons-admin-network', title: 'Connect your account',
            lead: 'Paste the API key from your Davix H2I Dashboard, then test it. Every action uses your own plan.',
            render: function (ctx) {
                var k = ctx.key;
                var connected = k.has && !ctx.replacingKey;
                var body = '';
                if (connected) {
                    body += '<div class="dvx-wz-status is-ok"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><div><strong>Connected</strong><small>' + esc((k.plan ? 'Plan: ' + k.plan + '. ' : '') + (k.email ? k.email + '. ' : '') + (k.masked ? 'Key ' + k.masked : '')) + '</small></div></div>';
                    body += '<div class="dvx-wz-actions"><button type="button" class="dvs-btn" data-wz-test-saved>Test the connection again</button>' + (k.source === 'constant' ? '' : '<button type="button" class="dvs-btn" data-wz-replace-key>Use a different key</button>') + '</div><p class="dvx-wz-result" data-wz-result role="status" aria-live="polite"></p>';
                } else {
                    body += field('API key', 'Starts with h2i_. Find it in your Dashboard, under API keys.', '<div class="dvx-wz-keyrow"><input type="password" class="davix-h2i-input" data-wz-key autocomplete="new-password" placeholder="h2i_xxxxxxxxxxxxxxxx" /><button type="button" class="dvs-btn" data-wz-show-key aria-label="Show the key" aria-pressed="false"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button><button type="button" class="dvs-save-button" data-wz-test-new>Test</button></div>');
                    body += '<p class="dvx-wz-result" data-wz-result role="status" aria-live="polite"></p>';
                    body += '<p class="dvx-wz-help">No key yet? <a href="' + esc(ctx.urls.dashboard) + '" target="_blank" rel="noopener noreferrer">Open your Dashboard</a> and create one. It takes a minute.</p>';
                    if (k.has) { body += '<div class="dvx-wz-actions"><button type="button" class="dvs-btn" data-wz-keep-key>Keep the key I have</button></div>'; }
                }
                return '<div class="dvx-wz-panel">' + body + '</div>';
            },
            next: function (ctx) { return ctx.saveKeyIfNew(); }
        },
        {
            id: 'output', label: 'Your files', icon: 'dashicons-backup', title: 'How should files be changed?',
            lead: 'When Davix H2I makes a picture or a PDF smaller, it can change the file you uploaded, or leave it alone and make a new one.',
            render: function () {
                return choices('output.mode', [
                    { value: 'replace', icon: 'dashicons-update', title: 'Change the original', text: 'The file you uploaded is replaced, so every page that uses it gets the better one. Nothing to fix by hand.' },
                    { value: 'copy', icon: 'dashicons-admin-page', title: 'Make a new copy', text: 'The original stays exactly as it is. The better file is added next to it (pages keep using the original).' }
                ]) +
                '<div class="dvx-wz-opt dvx-wz-opt--plain" data-wz-if="output.mode=replace">' + option({ path: 'output.backup', icon: 'dashicons-shield', title: 'Keep a backup of every original', text: 'You can put the first version back from History.', body: field('Keep the backup for', 'After this, the backup is removed to save space.', select('output.keep', { '3': '3 hours', '24': '1 day', '72': '3 days', '168': '1 week', '720': '30 days' })) }) + '</div>' +
                tip('You can change this later for each rule, and the Media Library always lets you choose for a single file.');
            }
        },
        {
            id: 'images', label: 'Pictures', icon: 'dashicons-format-image', title: 'Make every new picture lighter',
            lead: 'Pictures are most of a page\'s weight. These rules run by themselves on every picture you upload, in the background, so an upload never waits.',
            render: function (ctx) {
                return option({ path: 'images.optimize', icon: 'dashicons-performance', title: 'Optimize every new picture', text: 'Smaller files with the same look, so pages load faster.', body: field('Never wider than', 'Bigger pictures are made smaller to this width. 0 keeps the size.', range('images.max_width', 0, 4000, 100, 'px')) }) +
                    option({ path: 'images.strip_gps', icon: 'dashicons-location', title: 'Remove the location from photos', text: 'Photos from a phone know where they were taken. This makes sure that is never published.' }) +
                    option({ path: 'images.modern', icon: 'dashicons-images-alt2', title: 'Make WebP copies for browsers', text: 'Modern browsers get a lighter copy automatically. Your original files are not touched.', body: field('Quality', 'Higher is sharper and heavier. 80 suits most sites.', range('images.quality', 40, 95, 5, '')) + check('images.avif', 'Also make AVIF copies (even lighter, a little slower to make)') });
            }
        },
        {
            id: 'alt', label: 'Alt text', icon: 'dashicons-universal-access-alt', title: 'Let the AI describe your pictures',
            lead: 'Alt text helps people who cannot see a picture, and search engines. It is written only into pictures that have none, so your own words are never replaced.',
            render: function (ctx) {
                return option({
                    path: 'alt.enabled', icon: 'dashicons-edit', title: 'Write alt text for every new picture', text: 'In the language and tone you choose.',
                    body: field('Language', 'Leave empty to write in the language of the picture\'s page.', select('alt.language', ctx.languages, 'Automatic')) + field('Tone', '', select('alt.tone', ctx.tones, 'Default'))
                }) +
                    option({ path: 'alt.caption', icon: 'dashicons-format-quote', title: 'Also write a caption', text: 'A short line that can be shown under the picture.' }) +
                    option({ path: 'alt.title', icon: 'dashicons-tag', title: 'Also give the picture a clear title', text: 'Instead of names like IMG_2043.' }) +
                    tip('Each picture costs a little of your plan. You can see the cost of every rule on the Automatic page.');
            }
        },
        {
            id: 'posts', label: 'Posts', icon: 'dashicons-edit-page', title: 'Help your posts finish themselves',
            lead: 'These start when you publish or update a post. They only fill what is missing, and never replace what a person wrote.',
            render: function (ctx) {
                var types = check('posts.pages', 'Pages') + (ctx.woo ? check('posts.products', 'Products') : '');
                return option({ path: 'posts.excerpt', icon: 'dashicons-text-page', title: 'Write the excerpt when it is missing', text: 'When you publish a post with no excerpt, the AI writes one from what the post says.' }) +
                    option({ path: 'posts.social', icon: 'dashicons-share', title: 'Make a social card', text: 'A card image for sharing is made when you publish, and used as the featured image if the post has none.' }) +
                    option({ path: 'posts.pictures', icon: 'dashicons-format-gallery', title: 'Check the pictures of a post', text: 'When a post is published or updated, pictures it uses that were never described get alt text.', body: field('Also for', '', '<div class="davix-h2i-checkbox-list">' + types + '</div>') });
            }
        },
        {
            id: 'pdf', label: 'PDFs', icon: 'dashicons-media-document', title: 'Lighter PDFs',
            lead: 'Documents you upload can be made smaller for faster downloads. This step is optional.',
            render: function () {
                return option({
                    path: 'pdf.compress', icon: 'dashicons-media-default', title: 'Compress every new PDF', text: 'Smaller files, readable on any screen.',
                    body: field('How much', '', select('pdf.profile', { screen: 'Smallest file (screen reading)', ebook: 'Balanced (recommended)', printer: 'High quality', prepress: 'Print-ready' }))
                }) + option({ path: 'pdf.cover', icon: 'dashicons-format-image', title: 'Make a picture of the first page', text: 'A cover image you can show next to the download link.' });
            }
        },
        {
            id: 'alerts', label: 'Alerts', icon: 'dashicons-bell', title: 'Stay in the loop',
            lead: 'Work runs in the background. You will only hear from Davix H2I when something needs you.',
            render: function (ctx) {
                return option({ path: 'alerts.email', icon: 'dashicons-email-alt', title: 'Send me an email when something needs me', text: 'A job fails, the work is paused, or your plan is nearly used up.', body: field('Send it to', 'Leave empty to use ' + ctx.adminEmail + '.', '<input type="email" class="davix-h2i-input"' + bind('alerts.to', 'str') + ' placeholder="' + esc(ctx.adminEmail) + '" />') + field('Warn me when I have used', 'Of your plan for the period.', range('alerts.threshold', 50, 99, 1, '%')) });
            }
        }
    ];

    window.DvxSetupSteps = { steps: steps, ui: { option: option, choices: choices, field: field, range: range, select: select, check: check, tip: tip, esc: esc } };
})();
