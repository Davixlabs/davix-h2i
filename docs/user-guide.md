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
| **Overview** | Your plan and what is left, library health, recent activity, warnings, shortcuts |
| **Quick setup** | One click sets up what most sites want: faster pages, better SEO, social cards, privacy, an online store |
| **Bulk** | Do one thing to every file you already have, with a cost estimate, live progress, pause and cancel |
| **Automatic** | Every rule that runs by itself (on a new upload, when a post is published), in one list |
| **Create** | Make something new: **Write** (SEO text, summaries, titles, translations ...), **AI images**, **Page to image or PDF**, **Chart**, **QR code** |
| **AI** | **Settings** (language, tone, what happens to the text) and **Status** |
| **History** | Everything you did through this plugin |
| **Activity** | Background jobs, and AI suggestions waiting for your approval |
| **Library** | Presets and templates saved in your account |
| **Account / Settings / Help** | Connection and plan; performance, **Modern formats**, **Notifications**, privacy and data; about, support, debug log |

## The Media Library sidebar

In **Media > Library** (list view) each file has a **Davix H2I** link, and the file details have an **Optimize and edit…** button. To work on several files, tick them and choose the bulk action **Open in Davix H2I**.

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
| **History** | one file | What was done to this file, with **Restore original** |

Every action shows its own options and, under **More options**, everything else the service supports. Only the options you change are sent. Where an action can replace or copy the file, you choose **Replace the original (a backup is kept)** or **Save as a new copy**.

## Automatic rules

A rule says: *when a new file of this kind is uploaded, do this*. Press **New rule** on the Automatic tab, choose what to do, which file types, the smallest file, and whether the result replaces the file or is saved as a copy. Click a rule to change it. Rules run in the background after the upload is saved; an upload never waits.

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

- **Posts, Pages, Products lists**: tick items and choose *Write alt text for the images* or *Make the images smaller* in Bulk actions. The images of each item (featured, attached, in the text, a product gallery) are queued in the background; ones already done are skipped. Follow it in Activity.
- **Image blocks**: select an Image, Cover or Media & Text block and press the Davix H2I button on its toolbar to open the sidebar for that picture.
- **SEO**: in the editor's Davix H2I panel, *SEO title and description* has a button that saves the suggestion into Yoast SEO, Rank Math or Davix SEO (reload the page to see it there).
- **WooCommerce**: on a product, the Davix H2I box reads the product photo and name and suggests the short and long descriptions. *Use* puts the text in the product's fields; nothing is saved until you update the product.

## Create with AI

On the Media Library page, **Create with AI** sits next to **Add Media File** (and in the Media Library window). It opens the AI tab with no file chosen: pick **Create an image**, **QR code** or **Chart** from the list, fill its fields and press Run. The result is added to your Media Library.

## Quick setup

Open **Quick setup** and press **Set it up** on what you want. Each setup is a few ordinary automatic rules (you see them on the Automatic tab and can change or remove them). Applying a setup never changes a rule you made yourself, and applying it twice adds nothing.

| Setup | What it does for every new file |
|---|---|
| Faster pages | Smart optimization, plus WebP copies that browsers use automatically |
| Better SEO and accessibility | The AI writes alt text; each suggestion waits for your OK in Activity > Review |
| Social cards for new posts | A card image for sharing, used as the featured image when the post has none |
| Privacy for photos | Removes the GPS location from JPEG photos |
| Online store | Needs WooCommerce. Product photos are resized (at most 2000 px), optimized, get WebP copies and AI alt text for your review |

## Bulk

**Bulk** works on the files you already have: make images smaller, make WebP and AVIF copies, write alt text, remove location data, compress PDFs. Choose the action and which files (not done yet, all, the last 30 days, WooCommerce product images), see how many files it is and what it costs against what your plan has left, and press **Start**.

A run is put in the queue in small steps (never more than a few hundred waiting at a time), so a library of any size is fine, and it goes on if you close the page. You can **Pause everything**, **Cancel** a run (files already done stay done) and **Retry failed**. From the command line: `wp davix bulk modern --dry-run`, `wp davix bulk optimize --scope=all`.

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

History lists what *this plugin* did: action, file, result, size change, who, when. Click a row to see the settings that were used in plain words, to open the file, or to **Restore original** when a backup exists. Actions made in Studio or with the API directly are never shown here (the Dashboard History shows them, with the app that made each one). Export to CSV; set how long to keep it under Settings > Privacy & data.

## Undo

The original is kept as a backup when a file is replaced. Restore it from History or from the sidebar's History tab.
