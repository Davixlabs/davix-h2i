# User guide

## Connect

1. Open **Davix H2I > Account**.
2. Paste the API key from your Dashboard, choose **Test Connection**, then **Save connection**.
3. Optional: put `define( 'DAVIX_H2I_API_KEY', '...' );` in `wp-config.php` so the key never sits in the database.

The key is stored encrypted, shown only as its last four characters, and never written to the log.

## Where things are

The work on files you already have happens in the **Media Library**. The plugin's own screens hold only what is not tied to one file: rules for new uploads, things you create from nothing, and your account.

| Tab | What it does |
|---|---|
| **Overview** | Your plan and what is left (with buttons to the full usage and your subscription in the customer portal), library health, recent activity, warnings, shortcuts |
| **Automatic** | Every rule that runs by itself, in a tab for images, PDFs, other files, posts, pages, products and templates |
| **AI** | **Settings** (language and tone) and **Status** |
| **History** | Everything you did through this plugin |
| **Activity** | Background jobs, and AI suggestions waiting for your approval |
| **Library** | Presets and templates saved in your account |
| **Account / Settings / Help** | Connection and plan; performance, **Modern formats**, **Notifications**, privacy and data; about, support, debug log |

## The Media Library sidebar

In **Media > Library** (list view) each file has a **Davix H2I** link, and the file details have an **Optimize and edit…** button. To work on several files, tick them and choose the bulk action **Davix H2I**.

The sidebar shows a tab for each kind of work that fits what you picked:

| Tab | For | What it does |
|---|---|---|
| **Image** | pictures | Choose steps (Smart Optimization, Format, Resize, Crop, Transform, Effects, Padding, Frame, Background, Watermark) and run them. Several steps become one call |
| **Analyze** | pictures | Quality and savings check, find look-alikes (several files in one go), compare two images (pick two files) |
| **AI** | pictures, documents | Alt text, captions, tags, safety check, summaries, translation, upscale ... |
| **PDF** | PDFs | Compress, page images, merge (several PDFs), split, extract pages, watermark, password |
| **Convert** | documents | Word, Excel, PowerPoint, PDF and more to another format |
| **Render** | pictures | Use the picture inside your template (`{selected_image_url}`) |
| **Site icon** | pictures | All the icon sizes for browsers and phones |
| **History** | one file | What was done to this file, with **Recover the original** |

Every action shows its own options and, under **More options**, everything else the service supports. Only the options you change are sent. Where an action can replace or copy the file, you choose **Replace the original (a backup is kept)** or **Save as a new copy**.

## Automatic rules

The Automatic tab has one sub-tab for each thing that can start a rule: **Images**, **PDFs** and **Other files** (a new file is uploaded) and **Posts**, **Pages**, **Products** and **Templates** (one is published or updated). Each sub-tab shows only its own rules, in the order they run, with a **New rule** button that already knows what starts the rule.

In a sub-tab, **drag a row by its handle** (the three lines on the left) to change the order: the rules run from the first to the last, each on the result of the one before it. The numbers follow. The order cannot be changed while a filter is on. The funnel button next to the search opens the filters (what the rule works on, when it happens, the kind of work, on or off).

Press **New rule** (or click a rule) and choose:

1. For posts, pages, products and templates: **when** (published, updated, or both) and **what to work on**: the *post itself* (write or fix its title, excerpt, body text or search engine texts; make a social card or a PDF copy), or *its pictures*, *its PDFs*, *its other files* (each file the post uses goes through the rules of its kind).
2. **What to do**: only actions that fit, organized like the tabs of the Media Library sidebar: *Image* (or *PDF*, or *File*), *Write*, *Analyze* and *Render*. For pictures, *Several steps* comes first: choose it to combine as many image steps as you like, which run one after the other. For the post's own text: write a missing text, fix grammar and spelling, rewrite, make shorter or longer, summarize the page into a field, or translate. A text that is there is never replaced by *write* or *summarize*; the others change it in place, keep the old text in History, and never redo a text they already did.
3. **Settings**, and for files: the types, the smallest file, whether the result replaces the original (a backup is kept) or is saved as a copy, and **Also files Davix H2I already changed**. Leave that off and the rule only works on files that no rule or action of Davix H2I has changed yet: a picture that was already optimized when it was uploaded is not changed a second time by the rule of a post. Switch it on to work on every file.

At the bottom of the panel: **Save**, **Delete**, and the **Rule is on** switch. A rule that is off never runs, wherever it would start; it is kept, so you can switch it on again. Rules run in the background; an upload or a save never waits for them.

**The filter button everywhere.** History, Background jobs, Presets and Templates all have a search box and the same Filter button. On a phone the filters open as a sheet at the bottom of the screen. Background jobs can be filtered by status, kind of work, where the job started, and dates; presets by kind of work, action and date; templates by whether they have variables, and by date.

## Where a file comes from, and what it must be like

Every new file is marked with the place it was added from, the moment it arrives: **the Media Library**, **a post or page editor** (with the kind of content), **a WooCommerce product**, **Elementor**, **Bricks**, **another builder** (Divi, Beaver, Oxygen, Breakdance), **the Customizer or site icon**, **a visitor or a form**, **an app or the REST API**, **an import** or **WP-CLI**. A copy that the plugin makes keeps the place of the file it came from. Files from before this version count as "Somewhere else".

In the rule editor, under **Which files**:
- **Only files that come from**: tick the places the rule is for. Leave all unticked for files from anywhere. When you tick an editor, a builder or a product page, **Only for this content** lets you choose the kinds of content (for example only products).
- **Only if the file**: at least or at most this wide or high, at most this big, the shape (landscape, portrait, square), text in its name or not in it, and the roles of the people who uploaded it.
- **Stop after this rule**: when the rule applies to a file, the rules below it do not run for that file. Put the rule of one place first with "stop" on, and let the general rules below take care of everything else.
- **Name**: an optional name of your own, shown in the list and in the test.

The conditions are checked at each rule's turn, on the file as it is then (a PNG that an earlier rule turned into WebP is a WebP for the next rule).

## Test your rules

Above the table of the Images, PDFs and Other files tabs, **Test your rules** opens a small form: choose one of your files, say where it would be uploaded from (or "the place it really came from"), the kind of content and the role of the uploader, and press **Test**. You see every rule in order with **Runs**, **Skipped** (and the reason) or **Not reached** (an earlier rule stops the list). Nothing is queued and nothing is sent to the service.

## Starters

**Automatic > Starters** has ready-made automations: Web-ready pictures, Product photos (only for files that come from a product page), Pictures for posts and pages (editors and builders), Watermark pictures from the Media Library (only), Shrink very large photos, Remove location from photos, Alternative text for every picture, and Smaller PDFs. **Add** turns one into ordinary rules (with their own names) that you can change, switch off and re-order in the Images, PDFs and Posts tabs. Adding one again replaces its rules instead of doubling them; **Remove** takes them away.

## Recipes

A recipe is a named piece of work: an action with its settings (for example "Small and WebP"). Make one in the rule editor with **Save these settings as a recipe**. Then:
- **By hand**: in the Media Library sidebar, the **Recipes** tab lists them; tick one or more and press **Run** to run them, in order and in the background, on the files you picked. In **Library > Recipes** you can rename and delete them and run one on files you choose.
- **In rules**: **Use a saved recipe** makes the rule do what the recipe says. When you change the recipe, every rule that uses it changes too. If you delete the recipe, the rules keep working with what it said last.

## More tools

The sidebar has a **More tools** tab (and **AI tools** for the AI ones) next to Image, PDF and File, for the tools that WordPress sites use now and then: SVG (optimize, trace a picture), picture edits (invisible watermark, blur parts or the background, hide text, change a colour, artistic filters, make it look better, scan clean-up, cut out photos, social media sizes, print size, sticker, profile picture, main colours), PDFs (clean, remove blank pages, straighten pages, remove repeated pages, page numbers and headers, cover page, delete pages by their text, one long picture, a PDF check), documents (preview picture, make smaller, protect, accessibility check, get the text) and AI (erase an object, change the style, find personal data). The safe ones that can run on every new upload are also offered to the automatic rules. Every tool has its own settings, and **More options** shows everything else the service supports.

## Other plugins on your site

If another image optimizer is active (Smush, ShortPixel, Imagify, EWWW, TinyPNG, reSmush.it, WebP Express and similar), a note on **Overview**, **Automatic** and **Starters** says that two optimizers working on every upload repeat or undo each other and you pay twice: switch off the automatic optimization of one of them. If a cloud storage plugin keeps your files away from the server (WP Offload Media, WP-Stateless, Media Cloud, Cloudinary), the note says to keep a copy of the files on the server or to use "Save as a new copy". Developers can add plugins to the list with the filter `davix_h2i_known_plugins`.

## Files from visitors

A file that a visitor uploads through a form or a front-end uploader is **not** processed by automatic rules and is never sent to Davix H2I, unless you turn on **Process files uploaded by visitors** in **Settings > Privacy & data**. Suggested wording for your privacy policy is added to **Settings > Privacy** of WordPress. A rule that asks for files from visitors says so in its editor while the setting is off.

## When something goes wrong

The plugin explains a problem the way the Davix H2I app does. A notice says what happened in plain words; **What can I do?** opens a card with why it happened, the steps to fix it, and buttons for the likely fix (add or renew a key, upgrade, open the docs, contact support). **Technical details** holds the request id to give to support. The same card appears in the sidebar, the editors, the connection test, Activity and History. A paused queue in Activity has its own explanation and a button to resume.

## Hints and examples

Every setting has a **?** mark beside its label: it says what the setting does and what to type. Every empty box shows a grey example (never sent unless you type it). Leave a box empty to use the default.

## Report a problem

The small flag button in the header (and in the sidebar) opens a box: write a few words about what went wrong and press **Send report**. The team gets the screen, tab and action you were on, the kind and size of the chosen files (never the files or their names) and the versions of the plugin, WordPress and PHP. A report is also offered on errors that are ours to fix.

## Only the actions that fit your file

In the sidebar, the actions shown are the ones that can read the exact format of the file you chose. If some are hidden (for example a HEIC photo), a line says so, with **Show all**. **No file needed** holds the actions that do not use your file (Render): there, one click inserts your picture into the HTML.

## Moving around

Tabs and sub-tabs open instantly, without reloading the page, and the browser's back and forward buttons work. On a phone the tabs are a bar you scroll sideways: the tab you are on is kept in the middle. On a tablet the sidebar is a narrow rail that the menu button opens; on a computer the menu button folds and unfolds the sidebar, and it remembers your choice.

## A new copy and its name

When the result is **Save as a new copy**, a field **New file name (optional)** appears for one file. Type a name and the copy gets it (for the file and the title). Leave it empty and the copy keeps the original name with a number after it (`photo-1`, `photo-2`, `photo-3` ...), so it is never the same as the original. For several files at once, and for automatic rules and Bulk runs, the numbers are always used.

## Widgets (QR code, chart, AI image, PDF button)

Add them from the block inserter (Davix H2I), the Elementor panel (Davix H2I) or the Bricks elements (Media). Each one has a **Generate** section in its settings.

- **Generate** makes the picture once and stores it in your Media Library. Before you press it, it shows what it uses of your plan and what you have left. Visitors only ever see the stored file; nothing is made when a page is viewed.
- When you change what the picture is made from (the link, the colours, the data, the prompt) the widget says **out of date** until you press **Regenerate**. Changing only how it is shown (alignment, width, caption, alternative text) never does.
- **Regenerate** asks whether to replace the earlier picture (it keeps its place everywhere it is used) or to make a new file and keep the old one.
- **PDF button** has two modes. *Stored*: you press Generate and the button always downloads that file. *Live*: the PDF is made when a visitor presses the button; each visitor and the site as a whole can only ask so often, and a PDF already made is reused (until the page changes, for 24 hours, or never, as you choose).
- Shortcodes: `[davix_qr]`, `[davix_chart]`, `[davix_ai_image]`, `[davix_pdf]` show what a builder stored; the builder is where you press Generate.

## In your editors and lists

- **Posts, Pages, Products lists**: tick items and choose *Davix H2I* in the bulk actions (see *Working on many files or posts*).
- **Text and headings**: select a Paragraph or Heading block (Gutenberg) or a Heading or Text Editor widget (Elementor) and press the Davix H2I button: the sidebar shows only the actions that suit that element (a heading: title ideas, grammar, translation; a text: grammar, summary, translation, social post), works on that element's text and puts the result back into it (replace it, or add a paragraph below), then reads it back to confirm.
- **Image blocks and image widgets**: select an Image, Cover or Media & Text block (Gutenberg), an Image widget (Elementor) or an Image element (Bricks) and press the Davix H2I button. A picture that is there is edited in the Media Library sidebar (in place, so every place that shows it shows the change); an empty one is where a new image is made, and it is put in when you save it.
- **SEO**: in the editor's Davix H2I panel, *SEO title and description* has a button that saves the suggestion into Yoast SEO, Rank Math or Davix SEO (reload the page to see it there).
- **WooCommerce**: a product's sidebar is one list of everything that can be written: the name, short description and description; the SEO title, description and keywords of your SEO plugin; the product tags (from the main photo) and the categories (chosen only from the categories you already have); and the alt text and caption of each photo. Tick what you want and press *Write the ticked fields*. Every suggestion is shown next to what the field holds now and goes into that field only when you accept it; the sidebar then reads the field back to confirm. Tags and categories are added to what the product has. *Also* makes a card image and opens the Media Library tools for the photos themselves (resize, background). The text fields are put in the editor, so nothing of them is saved until you update the product.

## Generate

On the Media Library page, **Generate** sits next to **Add Media File**. It opens the sidebar with no file chosen and three tabs: **AI** (create an image), **QR code**, and **Render** (a chart, HTML to image, HTML to PDF). Fill the fields and press Run; you see the result before anything is added to your Media Library.

## Looking at a result first

Whenever an action makes something, the sidebar hides the options and shows the result. Images can be zoomed (buttons or Ctrl and the mouse wheel), compared with the original, and opened in full view; PDFs show in a viewer; texts can be edited. Then press **Save**, which does what you chose (replace the original, which keeps a backup, or add a new copy; the new file name field only shows for a new copy), or **Retry**, which throws the result away and takes you back to the options. Until Save, the original is untouched and History has nothing.

## Presets, templates and variables

If your Davix H2I account has presets for an action, a **Preset** list appears on its form: choosing one fills in the options. For HTML to image and HTML to PDF a **Template** list loads the saved HTML and CSS.

- A variable written as `{{name}}` in the HTML or CSS gets a field of its own under it, whether it came from a template or you typed it. Add or remove one in the text and its field appears or disappears. A variable a template marks as required must be filled in.
- Site variables are written with single braces, like `{site_name}` or `{post_title}`. Open the small `{ }` menu beside the HTML field and pick one to insert it. The plugin fills these in itself (the chosen image, the post you are editing, a WooCommerce product, or just the site); you type nothing for them.
- The small eye button beside the `{ }` menu opens a **Preview**: the code exactly as it is sent, with every site variable replaced by its data and every `{{name}}` by the value you typed in its field (a variable you left empty stays as written). A second tab, *How it looks*, shows the result.

## Metadata

In the Image tab choose **One action**, then **Metadata** (PDFs and documents have it too). The file is read, and you see every tag by group. Change a value, tick **Remove** on a tag or **Remove the whole group**, or use a ready-made clean-up (location, personal data, everything). Press Run: the changed file is shown for review, and saved when you press Save.

## The Image tab

**One action** gives one dropdown with every image action and all of its settings (and your presets for it). **Several steps** is the chip picker: add steps and they run together; a preset saved in your account as a pipeline fills the chips for you.

## In the post editor

On the edit screen of a post, page or product there is a **Davix H2I** box (in the sidebar; in the block editor it is among the boxes under the text). Its button opens the sidebar of that post, with one tab for each kind of work: **Text** (the title and excerpt; for a product the name, short description and description), **Search engines** (the title, description and keywords of Yoast, Rank Math or Davix SEO), **Tags and categories** (products), **Images** and **Make**. In Text and Search engines every field is a row with the actions that can write it (title ideas, summarize, fix grammar, translate, write from the product ...): choose one, press Write, and the suggestion is shown next to what the field holds now; it goes into that field only when you accept it, and is read back. **Images** lists the images with *Alt text* and *Caption* for each one (and one button for all that have no alt text), *Edit the image* (the Media Library tools), a new image and, for a product, a card image. **Make** is for what needs nothing to start from: an image from a description, a QR code, HTML to image or PDF. The page builders (Elementor, Bricks) have no such box: there every heading, text and image has its own Davix H2I button.

## Setup wizard

The **Setup wizard** is a full page of its own, not a tab. It opens by itself the first time after the plugin is activated. Until you finish it, a **Finish setup** button in the header and a notice on Overview lead back to it. Once finished it is never shown again (unless the plugin is removed with all its data and installed again). It takes you from the API key to a plugin that works by itself, in steps. Nothing on your site changes until you press **Finish** on the last step, and your answers are saved at every step, so you can leave (**Save and leave**) and come back to the same place.

1. **Welcome**: what you will get.
2. **Connect**: paste the API key from your Dashboard and press **Test**. You can only go on once it works. A key that is already saved is shown as connected, and you can test it again or use another one.
3. **Your files**: change the original (a backup is kept for as long as you choose) or make a new copy.
4. **Pictures**: optimize every new picture (and never wider than a width you set), remove the location from photos, and make WebP (and AVIF) copies for browsers.
5. **Alt text**: the AI writes alt text for new pictures (in the language and tone you choose), and optionally a caption and a title. Only pictures that have none are written.
6. **Posts**: write a missing excerpt when a post is published, make a social card, and check the pictures of posts, pages and products when they are published or updated.
7. **PDFs**: compress new PDFs (and make a picture of the first page).
8. **Alerts**: an email when something needs you, and the share of your plan at which you are warned.
9. **Review**: the rules and settings that will be made, before anything changes. If you already have automatic rules on, you choose what happens to them: **switch them off** (they are kept), **delete them**, or **keep them and add the new ones beside them** (some rules may not work well together, so check the Automatic page).

The rules the wizard makes are ordinary rules on the Automatic page, marked as made by the wizard: you can open, change, reorder, switch off or delete each one. Running the wizard again replaces the rules it made before and never touches the ones you made by hand. Until you finish, a **Finish setup** button shows in the header (beside the plan and the docs, at every screen size), and Overview has a notice at the top; **I do not need it** dismisses both. The wizard stays in the menu as **Setup wizard**.

## Working on many files or posts

There is no Bulk tab: tick the files in **Media > Library** (list view), or the items in **Posts, Pages or Products**, choose **Davix H2I** in the bulk actions and press Apply. The sidebar opens on everything you ticked and lists only what works for that many items on your plan: actions your plan does not include are hidden, actions that take several files in one call are shown only when the number fits the plan's limit, comparing needs exactly two files, and an action that runs once per file works for any number. Every result waits in the sidebar for your OK before anything is saved (see *Review before saving* below).

In a list of posts, **Write** runs the chosen action for each post with its own text and shows, for each field (title, excerpt, SEO title, SEO description ...), what is there now next to the suggestion. After you save, each field is read back from the site and the sidebar shows what it was, what it is now, and whether it was really saved; History keeps the same list. **Images** opens the tools for the images of all the ticked posts.

From the command line, `wp davix optimize` and `wp davix alt-text` show each result first and ask before saving (`--yes` skips the question). `wp davix bulk` works on the whole library in the background without a look: it asks once, the originals are backed up, and alt text waits in Activity > Review.

In the post editor's Images tab and on a product's Product tab, the tools for the photos open the same sidebar: choose up to 50 files at a time, since every result waits for your OK.

## Making something new

The **Generate** button (only on the Media Library page) opens the sidebar with nothing chosen, and lists only what can start from nothing: **AI** (an image from your description, a social image, a thumbnail), **QR code** and **Render** (HTML to image, HTML to PDF, chart). Everything that works on something you already have (SEO text, summaries, titles, translations and grammar for a text; a new background or alt text for an image) is in the sidebar of that file, post, heading or text block.

## Review before saving

Whatever you run yourself waits for you: the result is checked first (an error, an empty answer or a file that does not open is shown as a failure, never as a result), then shown in the sidebar. Images and PDFs show the preview; written text shows the current value next to the suggestion, with a tick for each field. **Save** applies only what is ticked and then verifies it; **Retry** throws the result away and takes you back to the same options. The only exception is the automatic rules, which run with nobody watching: they only write into empty fields, never over a text you wrote, and keep the original so you can restore it.

## Automatic rules run as a chain

The rules run in the order of the numbers on the Automatic tab (the arrows move a rule). The result of a rule is the file the next rule works on, so two rules never work on the same file at once, and only the first rule can make a copy. A rule that does not fit the file at its turn (another type, too small, already done) is skipped. If a step fails, the next one carries on with the last good result; when the chain ends, History has one row with every step (worked, did not work, skipped, and why), and a notice tells you which step failed.

## Modern formats (WebP and AVIF)

WebP and AVIF files are much smaller than JPEG and PNG. The plugin keeps a modern copy **next to every image and every size WordPress made** (`photo.jpg` gets `photo.jpg.webp`) and changes nothing else: your originals stay as they are, and nothing is added to the Media Library.

On the site, an image becomes a `picture` element with a `source` for each format, so a browser that can show WebP or AVIF takes it and every other visitor still gets the original from the same page. Nothing depends on the visitor's browser on the server, so page caches and CDNs keep working. A copy is used only while it is newer than its original; when you edit an image, its copies are made again in the background. A copy that would not be smaller is not kept.

Settings > **Modern formats**: switch serving on or off, choose WebP, AVIF or both (each format is one more copy of every size and costs more of your plan), and the quality. **Make copies for every new upload** is an automatic rule; **the images I already have** is a Bulk run. Images that a theme or plugin lazy-loads with its own placeholder (`data:` addresses) are left alone.

## Notifications

Settings > **Notifications**: an email (to the site's administrator or an address you choose) when your plan is nearly used up (you choose how full), when it is used up, when the background work is paused, and when a bulk run finishes; each kind at most once for the same thing. A notice also appears on the dashboard while the allowance is above your threshold.

A **webhook** can tell your own tools (Zapier, n8n, a Slack bridge). Each call is a POST with a JSON body `{ event, site, time, data }` and the header `X-Davix-Signature: sha256=<HMAC-SHA256 of the body with your secret>`; `X-Davix-Event` holds the event (`usage`, `paused`, `bulk_done`, `job_failed`, `test`). Addresses on private networks are refused. **Send a test** checks both.

## Plan awareness

Everything comes from your plan. An action your plan does not include is greyed with an **Upgrade** badge (this can be switched off in Settings). A feature the service marks as not fully ready shows **Beta**; one that is unavailable is hidden. Each action shows its cost before you run it.

## Background work

Uploads and bulk runs never wait for the service: they add rows to a queue that WP-Cron works through every minute (or **Run now**). If your allowance runs out the queue pauses and keeps the rest; resume it from Activity or Bulk when you are ready.

## History

**Categories, tags and details.** In the sidebar of a post, a page type that has them, a product or a template, the *Categories and tags* tab has a row for each taxonomy the item can be filed under (the names are WordPress's own: Categories, Tags, Product categories, Template categories ...). **Choose from the ones you have** reads the item and picks among the terms that already exist; the optional box tells it what to look at. It never makes a category; for tags (a plain list) **Suggest from the text** can also make new ones. With several items ticked in a list, the same tab files all of them at once, each read on its own, and you see every choice before it is saved. Products also get **Attributes**: **Fill from the description** looks for the details you name (for example Material, Size) and adds them to the product's own attributes. **Rewrite...** (any text field) says the text again the way you ask, and on an image **Read the text in the image** puts the words in the picture into its description. Every change can be undone from History for the time set in Settings.

**The Make tab of a post.** It has HTML to image, HTML to PDF, QR code and Create an image. For the two templates the `{ }` menu above the HTML and CSS fields lists the variables that hold the addresses of this post's images: a product's main image (`{product_image_url}`) and one variable for each gallery image (`{product_gallery_1_url}`, `{product_gallery_2_url}` ...), or a post's featured image (`{featured_image_url}`). The plugin fills them in, so you never type a value for them. When you save such a template to your account, they become `{{variables}}` of the template that Studio and the API ask for, because nothing there can fill them in; here they stay out of the way. **Create an image** has *Put the new image in*: only the Media Library, the product image (it replaces the main image) or the product gallery (it is added), or the featured image of a post.

**The sidebar of a file in the Media Library.** Its tabs follow what you want to do. The first tab is named for the file (**Image**, **PDF**, or **File** for a Word, Excel or text file) and holds every action that needs the file and makes a new file: for a picture the image tools (optimize, resize, crop, watermark, convert format ...), the AI picture edits (**Edit with AI**, **Remove the background (AI)**, **Expand the picture**, **Variations**, **New background**, **Product photo**), the **Site icon pack** and **Convert the file**; for a PDF its tools and **Convert the file**; for other files **Convert the file**. The AI edits are saved as new copies, because the AI draws the new picture. *Several steps* (the chips) runs pipeline steps together and offers no AI. **Analyze** holds what reads a file and answers in text (analyze, compare, safety check) and what reads first and then makes a file (**Metadata**, for pictures, PDFs and documents). **Write** has a row for each field the file has (title, alternative text, caption, description for a picture; title, caption and description for a PDF or a text document; any lists a media plugin files media under), each with its own actions and a Write button, as on a product. **Render** and **History** are separate. The same sidebar opens when you press *Edit selected images* in a post or a product. Enhancing (upscale, restore, denoise, deblur, colorize, face) is not available yet: the service has no model that enhances without redrawing.

**Several items at once.** Tick posts, pages, products or templates and choose *Davix H2I*: the sidebar shows the same rows as for one item (Title, Excerpt, the descriptions of a product, the search engine text when a plugin has it, and a row for each category or tag list the items can be filed under). Which rows there are depends on what the ticked items have: a page type without an excerpt has no Excerpt row. Each row has its own actions; the action runs for every ticked item that has the field, and you look at all the suggestions together before saving. The variables a template offers also depend on what is open: a page offers the page's details, a product also its product details, a file from the Media Library its own address (`{selected_image_url}` for an image, `{selected_file_url}` for an image or a PDF) and nothing about products. A product's gallery has one variable for each image (`{product_gallery_1_url}`, `{product_gallery_2_url}` ...), listed in the same menu as the others, under the `{ }` button above the HTML and CSS fields.

**Several results.** When an action makes several files (for example *Responsive sizes*, or several files at once), each result has a box. Choose which ones to keep, or use **Select all** and **Deselect all**; the line above them says how many will be saved, and **Save** keeps only the ticked ones. The others are thrown away. **Open** on a result is a link to that result file, so you can look at it in its own tab before deciding.

**Metadata of an image, a PDF or a document.** Choose *Metadata* in the Image (or PDF) tab and it works in the steps Studio has. First the file is shown with the options of the reading (for a picture: include the raw EXIF data, report the size after its EXIF turn); press **Read the metadata** and nothing else happens, so you can read the answer and use the arrow to go back. The answer lists every tag by group, with what each can reveal: change a value, remove a tag or a whole group, choose a quick clean-up (location, personal data, everything), or start from a preset. Then **Run** makes the new file and shows it, with what changed, before anything is saved: **Save** replaces the original (a backup is kept) or saves a copy, and the arrow goes back to the tags.

History lists what *this plugin* did: action, file, result, size change, who, when. Click a row to see the settings that were used in plain words, to open the file, or to **Recover the original** while it is kept. Actions made in Studio or with the API directly are never shown here (the Dashboard History shows them, with the app that made each one). Export to CSV; set how long to keep it under Settings > Privacy & data.

**Recovering the original.** When Davix H2I replaces a file, or writes text on it (alt text, caption, title, tags...), the original is kept: the file itself and the text as it was. In the History tab of the sidebar and in the History page (click a row) the row has a **Recover the original** button; it puts the original back and the row becomes *Restored*. The original is kept for the time set in **Settings > Privacy & data > Keep the original of a changed file for** (minutes or hours, 3 hours by default). While a later change is made, the original that is kept is not replaced. The kept original is never an item of the Media Library: it sits in a closed folder, so you never see the original and the new version side by side. It is also kept when you save a copy and then delete the original file from the Media Library: **Recover the original** brings it back as a new item. When that time has passed the original is deleted and the button reads **Not recoverable**.

## Undo

The original is kept as a backup when a file is replaced. Restore it from History or from the sidebar's History tab.

**What the Text tab can write.** The tab lists the fields the item has, so it differs by kind:

| Kind | Fields in the Text tab | Actions |
| --- | --- | --- |
| Post | Title, Address (slug), Excerpt, Categories, Tags (and any other list of terms) | Suggest titles, Fix grammar and spelling, Rewrite, Translate, Summarize (excerpt), Suggest from the text (tags), Choose from the ones you have (categories) |
| Page | Title, Address (slug), Excerpt (when the site's pages have one) | The same text actions |
| Product | Product name, Address (slug), Short description, Description, Attributes, Categories, Tags | Suggest a name or a description from the product, the text actions, fill the attributes from the description |
| Anything with a search engine plugin | Title, Description and Keywords in the *Search engines* tab | Write it |

**Body text.** A post or page written with blocks or the classic editor has a *Body text* row: it fixes, rewrites or translates the words of every paragraph and heading in one go. Pictures, columns, buttons and the rest of the layout stay as they are, and each new paragraph goes back into the same place. Links, bold, italics and line breaks inside a paragraph are shown as marks like `[[1]]our shop[[/1]]`; the service is told to keep them, and they go back to the words they were around (even when the words move). If a mark is missing in the answer, that paragraph is written as plain words, never with a half mark.

**Files of a page.** The *Files* tab lists every file the post, page, product or template really uses: the featured image, what is attached to it, what its text and its page builder (Gutenberg, Bricks, Elementor, old and new widgets) show or link to, a product's gallery and variations, SEO plugin images, and files kept in custom fields (field plugins such as ACF, or any field holding an address in the uploads folder). A page built with Bricks or Elementor keeps its content in builder data, not in the text, so its text can be empty while the files are all listed.

**Several pages at once.** When you tick several posts, pages, products or templates, the *Files* tab shows the files of each one apart under its own name, and marks a file that more than one of them uses. In the *Text* tab, *Apply to* lists every ticked item: untick the ones a writing is not for. Press Write and every chosen item is written on its own; the review shows one card for each item, with its name, what it holds now and the new text (which you can edit). Tick the cards to save, or use *Select all* / *Deselect all*; the ones left unticked are forgotten and stay as they are. With a single item there is no tick box: *Save* saves it and *Back* does not. Nothing is saved before you press Save.

**Replacing a file everywhere.** In the *Make* tab, *Put the new image in* offers *Only add it to the Media Library*, the places of the page (featured image, product gallery, social image) and *Replace “name” everywhere on this page* for every picture the page uses. With the last one the new picture takes the place of the old one in the text, the builder data, the featured image, galleries and custom fields at once, so nothing breaks. The old file stays untouched in the Media Library, and you can swap back the same way. To change a file in place or to keep a copy, use *Edit* on the file in the *Files* tab: *Replace the original* keeps the same file everywhere, *Save as a new copy* adds a separate file and changes nothing else.

**Writing with our own prompts.** Every row of fields (a title, an excerpt, the body text, a search engine text, a block's or widget's text, the name, caption or description of a file) offers the same set of actions, also where the service has no action made for that field: *Write a new one…* (optionally tell it what it should say), *Fix grammar and spelling*, *Rewrite…*, *Make it shorter*, *Make it longer*, *Summarize* (for descriptions and excerpts) and *Translate*. They use prompts of the plugin through the service's chat endpoint, with a limit on how long the answer may be for each kind of field, and the suggestion is shown next to what is there now before anything is saved. The chat endpoint reads text only: what a picture shows (alternative text, caption, text in a picture) is written by the picture actions, which look at the file.
