=== Davix H2I ===
Contributors: davixlabs
Tags: image optimization, media library, pdf, alt text, ai
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Use your Davix H2I account inside WordPress: optimize and edit images, make social cards, write alt text and SEO with AI, work with PDFs, and keep a history of everything it does.

== Description ==

Davix H2I for WordPress connects your site to your own Davix H2I account with your customer API key. Every action uses your plan, so you always see what you can use and what it costs.

* **Quick setup**: one click sets up faster pages, better SEO, social cards, photo privacy or an online store.
* **Bulk**: do one thing to every file you already have (smaller images, WebP and AVIF copies, alt text, location removal, PDF compression), with a cost estimate, progress, pause and cancel.
* **WebP and AVIF delivery**: modern copies are kept next to your images and shown only to browsers that can use them. Originals never change.
* **Notifications**: a warning when your plan is nearly used up, an email when background work stops, and signed webhooks for your own tools.
* **Images**: optimize, convert, resize, crop, rotate, effects, watermark, remove a plain background, edit metadata, create responsive sizes. Chips let you combine steps.
* **Automatic rules** for new uploads (optimize, convert to WebP, resize, watermark, remove location data, alt text, compress PDFs), run in the background. Uploads never wait. Each rule can say where the file must come from (the Media Library, a post or page editor, a WooCommerce product, Elementor, Bricks and more), what the file must be like (size, shape, name, who uploaded it), and can stop the rules after it.
* **Starter automations** and **recipes**: add a ready-made set of rules with one click, and save your own named pieces of work to run by hand or in rules.
* **Test your rules**: choose a file and a place and see which rules would run and why the others would not.
* **More tools**: SVG optimization, blur or hide parts of a picture, PDF clean-up, page numbers, document previews, an accessibility check and a few AI helpers.
* **AI**: alt text, captions, tags, SEO text, safety checks, summaries, translation, grammar and image creation (the features your plan includes and that are ready).
* **PDF and documents**: compress, thumbnails, merge, split, extract pages, watermark, password protection, convert.
* **H2I Render**: HTML to image or PDF, social cards for new posts, charts.
* **Generate**: write text, create images, turn a page into an image or PDF, charts and QR codes (the Generate button of the Media Library).
* **Media Library sidebar**: every action that fits the files you pick, with all the options the service supports.
* **History**: a list of everything you did through this plugin, with the original one click away.
* **Background jobs**, bulk runs with a cost estimate, and a debug log.
* **WP-CLI**: `wp davix verify`, `wp davix optimize`, `wp davix queue`, and more.

An API key from your Davix H2I Dashboard is required.

== External Services ==

This plugin sends the files and text you choose to your Davix H2I service to be processed, and receives the result.

Service provider: Davix Labs (Davix H2I). Terms and privacy: https://h2i.davixlabs.io/

What is sent, and when:

* The file or text of an action, only when you run it, or when you switch on an automatic rule (for example an automatic rule for optimizing or AI on upload).
* Your API key, in a request header, to identify your account.
* Nothing is sent for browsing the plugin screens, except plan and usage questions (no files).
* Files that visitors upload through forms are never sent unless you turn on "Process files uploaded by visitors" in Settings, Privacy & data. Suggested wording for your privacy policy is added to Settings, Privacy of WordPress.

AI features are off for new uploads until you switch them on in AI > Settings.

== Installation ==

1. Upload the plugin and activate it.
2. Open Davix H2I > Account, paste your API key and choose Test Connection.
3. Save the connection.

Optional: define `DAVIX_H2I_API_KEY` in wp-config.php so the key is not stored in the database.

== Frequently Asked Questions ==

= Where do I get an API key? =
In your Davix H2I Dashboard under API keys.

= Does it slow down uploads? =
No. Uploads only add work to a background queue.

= Can I undo a change? =
Yes. By default the original is kept as a backup. Open History and choose Restore original.

= What does it cost? =
Each action shows its cost in the units of your plan before you run it.

= How do I update the plugin? =
When a new version is out, the Plugins page shows "There is a new version of Davix H2I available. Update now". Click it. "Check for updates" next to Deactivate asks right away. You can also switch on automatic updates for it there.

== Changelog ==

= 2.4.0 =

* New: Report a problem. A small flag button in the header of every screen and in the sidebars sends the team a short note, with the screen, tab and action you were on and the versions of the plugin, WordPress and PHP. Never your files, their names or your site address. Errors that are ours to fix also get a Report button.
* New: the sidebar shows only the actions that can read the exact format of the file you chose (a HEIC photo, an SVG, a PDF, a Word file), checked against what the service itself accepts. When some are hidden the sidebar says why, with a Show all switch, and an action that cannot read the file explains what to do (for example convert it to JPEG first).
* New: actions that need no file (Render: HTML to image, HTML to PDF) stay available for every kind of file, behind a "No file needed" switch. Above the HTML box, one click inserts your chosen picture, uses it as a background or links to the file; the picture's width and height are new variables.
* Improved: the PHP SDK is the app's newest (the report endpoint).

= 2.3.0 =
* New: automatic rules know where a file came from. The place is recorded when a file is added (Media Library, post or page editor, WooCommerce product, Elementor, Bricks, another builder, Customizer, a visitor or form, REST API, import, WP-CLI) and kept on the file; copies made by the plugin inherit it. A rule can be limited to some places and some kinds of content, and a rule can be marked "stop after this rule".
* New: more conditions on a rule: largest size, width and height limits, shape, text in the name or not in it, and who uploaded it. A rule can have a name of its own.
* New: Test your rules. Choose a file, a place and a role: see which rules would run, in order, and why each of the others would not. Nothing is queued or sent.
* New: Starters (ready-made automations such as web-ready pictures, product photos, a watermark for Media Library pictures only, privacy and smaller PDFs) and Recipes (named pieces of work you run by hand from a new Recipes tab in the Media Library sidebar or from Library, Recipes, or use in rules so that changing the recipe changes every rule that uses it).
* New: More tools in the Media Library sidebar and in the automatic rules: SVG optimize and trace, invisible watermark, blur parts of a picture or its background, hide text, change a colour, artistic filters, scan clean-up, social media sizes, print sizes, stickers, profile pictures, main colours, PDF clean-up, remove blank pages, straighten pages, page numbers and headers, cover page, delete pages by text, a long picture of a PDF, a PDF check, a preview picture and compression of Office files, an accessibility check, and AI object erase, style change and personal-data search.
* New: the plugin tells you about other optimizers (Smush, ShortPixel, Imagify, EWWW and more) that work on the same uploads, and about cloud storage plugins that keep files away from the server.
* New: files that visitors upload through forms are not processed unless you allow it (Settings, Privacy & data), and the plugin adds suggested wording to the WordPress privacy policy page.
* New: AI agents can list and run recipes, add starter automations and test the rules, and the rule they add can use the new conditions.
* Improved: when something goes wrong the plugin explains it the way the Davix H2I app does: what happened, why, what to do, and buttons (renew, upgrade, add a key, open the docs, contact support) with the technical details one click away. It shows in the Media Library sidebar, the editors, the connection test, Activity and History.
* Improved: every setting has a ? mark with a plain explanation and an example inside its empty box, in the sidebar, the rules, the settings, the render, notify and library screens, and in the forms of rows.
* Improved: the PHP SDK is the one the app publishes now (388 endpoints). The contract is read one endpoint at a time instead of all at once, which saves about 30 MB of memory on every request.
* Improved: the setup wizard state, the Bulk abilities and the menu icon no longer cross module borders, so the architecture check passes.
* Fixed: a rule that was saved with "Replace the original" showed an empty Result box in its editor.

= 2.2.0 =

* New: Widgets. A QR code, a chart, an AI image and a PDF button for the block editor, Elementor and Bricks (and the shortcodes [davix_qr], [davix_chart], [davix_ai_image], [davix_pdf]). A picture is made once, when you press Generate, and kept in your Media Library: visitors never cause a call. Change a setting and the widget says it is out of date until you press Regenerate; you choose whether to replace the earlier picture or keep it.
* New: PDF button, two ways. Stored: you press Generate and the button always downloads that file. Live: the PDF is made when a visitor presses the button (signed, rate limited, and reused until the page changes, for 24 hours, or never).
* New: Posts, Pages and Products lists get two bulk actions: write alt text for the images of the ticked items, and make those images smaller. They run in the background.
* New: a Davix H2I button on the toolbar of Image, Cover and Media & Text blocks opens the sidebar for that picture.
* New: Bricks and Elementor get the Davix H2I button in their own bars, with the same sidebar as the block editor: SEO title and description, summary, title ideas, social post, fix grammar, translate, the page's images and Create. The words are read from the page the builder made.
* New: Automatic rules can run every action that takes a file, with the same settings as in the Media Library sidebar: all the image actions (optimize, convert, resize, effects, watermark, remove background, responsive sizes, site icons), the AI picture actions (product photo, new background, upscale), PDF split, extract and protect, and HTML to image or PDF with the uploaded file as {selected_image_url}. The screen has a tab for each kind of work: Images, AI, PDF and documents, Render.
* Changed: the block editor's Davix H2I button sits just before the preview button; a product has one Davix H2I button (in its own box) and the buttons with words use the black logo; an action list with only one action is no longer shown; the table editor and the variable fields have proper spacing and width.
* New: the editor's SEO suggestion can be saved straight into Yoast SEO, Rank Math or Davix SEO.
* New: WooCommerce product screen: the AI looks at the product photo and suggests a short and a long description; you choose what to use.
* New: More image tools now has every setting of Optimize, Convert, Resize and Crop/rotate/effects.
* New: "Generate" next to "Add Media File" and in the Media Library window opens the sidebar with a tab for AI images, one for QR codes and one for Render (chart, HTML to image, HTML to PDF).
* New: every result is shown first. The sidebar hides the options and shows the result (zoom, open in full view, edit a text, compare with the original), with Save or Retry. Nothing is replaced, added to the Media Library or written to History before Save; Retry leaves the original exactly as it was.
* New: presets and templates from your account on every action's form. A preset fills in the options; a template loads its HTML and CSS. Every {{variable}} (from a template or typed by hand) gets a field that appears and disappears as you edit the text.
* New: site variables ({site_name}, {post_title}, {product_name} ...) for HTML to image and HTML to PDF, inserted from a small menu beside the HTML field. The plugin fills them in; you only fill in your own {{variables}}.
* New: Metadata for images, PDFs and documents. The file is read first, you see every tag, change or remove tags or whole groups, or pick a ready-made clean-up, and only then is the file made and shown for review.
* New: the Image tab has two ways to work: One action (all of its settings) or Several steps (the chips, or one of your saved pipelines as a preset). More chip settings: encoder options, resize anchor, every effect and filter, padding per side, auto-rotate, trim, color space.
* New: the Davix H2I button in the post editor (and on products) opens the same sidebar with the tools for the post: Write (SEO text, summary, titles, grammar, translation; each text is put where you choose), Images, Product and Create.
* New: action forms behave like Studio's: a slider beside every number with a range, a colour swatch with the colour picker, fields that only show when another option asks for them, the red star on required options, a "reset" link beside a changed option, and a { } menu of variables for file names, PDF headers and footers.
* Fixed: every menu and popover (dropdowns, site variables, hints) opens fully inside the visible screen, below its button when it fits and above when there is more room, never under the admin bar or the plugin header.
* New: Plan & usage shows what the customer portal shows: the period (renewal date, days left), files, requests, failures and data, a bar chart per day, how the allowance is divided, the most used actions, what went wrong, the latest requests, use by API key and your plan's limits, for the period you choose. The Overview shows the last 7 days and the most used actions.
* New: Quick setup says what each setup does, and a setup that is on can be turned off (its rules are switched off, not deleted) or opened on the Automatic screen.
* Fixed: the reset link stays beside its label; Edit as code shares the row when there is room. Form rows no longer turn blue when the mouse is over them.
* Fixed: PDFs made for visitors by the live PDF button were stored in a folder the web server refuses to serve.
* New: Quick setup. One click sets up the most useful automatic rules.
* New: Bulk. Run one action on all your existing files, in the background, with a cost estimate, live progress, pause, cancel and retry. Also `wp davix bulk`.
* New: WebP and AVIF delivery. Modern copies are made for every image and size, kept next to the originals and served with a picture element. Also a rule for new uploads and a Bulk run for existing images.
* New: Notifications. A dashboard notice and an email when your plan is nearly used up, an email when the background work pauses or a bulk run finishes, and signed webhooks.
* New: tabs and sub-tabs open instantly without reloading the page; the sidebar, hamburger and phone tab bar now behave exactly like the other Davix plugins.
* Changed: all automatic rules are now on one Automatic tab (the Images, PDF and H2I Render tabs only held rules).
* Changed: the queue handles up to 20 files a minute by default (200 at most), and the plan check follows the endpoint an action uses.
* Fixed: uninstalling removes every setting and the modern copies, on every site of a network.
* Fixed: PHP 8.4 deprecation notices.

= 2.1.0 =
* New: updates. When a new version is published, WordPress shows "Update now" on the Plugins page, with the usual View details window and the automatic-updates switch. Each update is checked against its published checksum before it is installed.
* Changed: the account wording now says Dashboard.

= 2.0.0 =
* Rebuilt from the ground up on the Davix H2I PHP SDK.
* New: plan-aware screens, background queue, History, AI features, PDF tools, generators, WP-CLI.
