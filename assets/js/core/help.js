/* StudioHelp -- the text behind every "?" in Studio.
 *
 *   StudioHelp.opHint(op)             -> { title, body, tip }       beside each operation in the Operations panel
 *   StudioHelp.paramHint(def, label)  -> { title, body, example }   beside each parameter in the right sidebar
 *   StudioHelp.fileHint(field, op)    -> { title, body }            beside an extra upload slot
 *
 * Operations are explained by hand (what it does, what to upload, what you get). A parameter is explained from, in
 * order: a hand-written entry for its name (PARAM below), then the endpoint contract's own description -- always
 * topped up with what the contract knows for certain: allowed values, range, default, and whether it is required.
 * Nothing here ever shows a secret or a real key.
 */
(function (global) {
  'use strict';

  // ---------------------------------------------------------------------------------------------
  // Operations: [what it does, optional tip]
  // ---------------------------------------------------------------------------------------------
  const AI_NOTE = 'Uses an AI model, so wording and details can vary between runs. It counts against your plan’s AI allowance.';
  const OPS = {
    // Images
    'images.transform': ['Crop, rotate, flip, resize and colour-correct an image in one go (brightness, contrast, blur, sharpen and more). Set only what you want to change.', 'Use it instead of running several single-purpose operations one after the other.'],
    'images.auto-optimize': ['Picks the best file format and quality for you and shrinks the image without visible loss.', 'Great for web images: you get a smaller file with no settings to tune.'],
    'images.composite': ['Stacks several layers (other images, text, solid colours) on top of a base image. The first uploaded image is the base.', 'Each layer has its own position, size and opacity.'],
    'images.variants': ['Produces several named versions of one image at once, for example thumbnail, medium and large, each with its own size and format.', 'Ideal for responsive websites that need the same picture in several sizes.'],
    'images.animate': ['Turns several still images into one animated GIF. Frames play in the order you upload them.', 'Upload frames of equal size for the smoothest result.'],
    'images.pdf': ['Puts one or more images into a single PDF, one image per page.', 'Upload the images in the order you want the pages.'],
    'images.metadata': ['Shows every piece of hidden information in an image (camera, date, GPS position, author, software, thumbnails, XMP, IPTC...), marks what can reveal something about you, and lets you remove or change any of it.', 'Run it once to read the file, then use one-click “Remove everything / location / personal info”, or tick tags one by one. The picture itself is never re-compressed.'],
    'images.inspect': ['A deeper health check of an image: format details, colour, transparency, orientation and possible problems. Nothing is changed.'],
    'images.frames': ['Splits an animated GIF/WebP or a multi-page TIFF into separate still images, one per frame.'],
    'images.ocr': ['Reads the text inside a picture (OCR) and returns it as text. Works best on sharp, high-contrast images.', 'Choose the language of the text to improve accuracy.'],
    'images.slice': ['Cuts one image into a grid of equal pieces (columns × rows) and returns each piece as its own image.', 'Handy for Instagram carousels and tiled backgrounds.'],
    'images.resize': ['Changes the size of an image. Give a width, a height, or both, and choose how the image should fit.', 'Give only one of width/height to keep the original proportions.'],
    'images.watermark': ['Adds your text and/or a logo image on top of a picture to mark it as yours.', 'A semi-transparent logo in a corner is the least intrusive.'],
    'images.optimize': ['Re-saves an image in a chosen format and quality to make the file smaller.', 'Lower quality = smaller file. 75–85 is usually a good balance.'],
    'images.grid': ['Arranges several images into one picture as a neat grid.'],
    'images.contact-sheet': ['Builds a photographer-style contact sheet: a page of small thumbnails of all your images, optionally with captions.'],
    'images.sprite-sheet': ['Packs several small images into one big image (a sprite sheet) and tells you where each one sits. Used in games and CSS sprites.'],
    'images.pipeline': ['Runs a chain of image steps in order (for example resize, then watermark, then convert) in a single request.', 'Order matters: each step works on the result of the one before it.'],

    // PDFs
    'pdfs.manipulate': ['Edits the pages of a PDF: rotate, delete, reorder, resize, stamp images, add bookmarks, links and annotations.'],
    'pdfs.extract': ['Takes selected pages out of a PDF into a new PDF, or splits the document into several files.', 'Page ranges look like 1-3,5,8-10.'],
    'pdfs.to-images': ['Turns each page of a PDF into a picture (PNG or JPEG).', 'Higher DPI means sharper but bigger images.'],
    'pdfs.text': ['Copies the text that is already inside a PDF (not OCR) and returns it as plain text, Markdown or HTML.', 'For scanned PDFs without real text, use PDF OCR instead.'],
    'pdfs.images': ['Pulls out the pictures that are embedded inside a PDF.'],
    'pdfs.watermark': ['Stamps text or a logo on every page of a PDF, or lays another PDF over or under each page.'],
    'pdfs.forms': ['Works with fillable PDF forms: list the fields, fill them in, flatten them (make them permanent) or create new fields.'],
    'pdfs.attachments': ['Lists, adds, extracts or removes files that are embedded inside a PDF.'],
    'pdfs.compare': ['Compares two PDFs and shows the differences, either as a text diff or page by page visually.', 'Upload the original first and the revised version second.'],
    'pdfs.redact': ['Permanently blacks out parts of a PDF. The covered pages are flattened to pictures, so the hidden text cannot be recovered.', 'Always check the result before sharing it.'],
    'pdfs.ocr': ['Reads scanned PDFs and returns their text and/or a searchable copy of the PDF.', 'Pick the language(s) in the document for best accuracy.'],
    'pdfs.sign': ['Adds a real digital signature to a PDF using a certificate you provide.'],
    'pdfs.security': ['Locks a PDF with a password (encrypt) or removes the password protection (decrypt).'],
    'pdfs.metadata': ['Shows every piece of hidden information in a PDF (title, author, software, dates, XMP, ids...), and lets you remove or change any of it.', 'Run it once to read the file, then use one-click removal or edit tags one by one. The pages and text are never touched; the old values do not stay hidden inside the file.'],
    'documents.metadata': ['Shows the properties of a Word, Excel, PowerPoint or OpenDocument file (author, company, dates, custom properties, thumbnail, names of people who commented) and lets you remove or change any of them.', 'Works on DOCX, XLSX, PPTX, ODT, ODS and ODP. Older .doc, .xls, .ppt and RTF files can be read but not changed. The text, tables and slides are never touched.'],
    'pdfs.inspect': ['Analyses a PDF’s structure: pages, fonts, signatures and security settings. Nothing is changed.'],
    'pdfs.merge': ['Joins two or more PDFs into one document, in the order you upload them.', 'Upload at least two files.'],
    'pdfs.optimize': ['Makes a PDF smaller and repairs minor structure problems.'],

    // Render / documents / data
    'render.html-to-pdf': ['Turns HTML (and CSS) into a PDF using a real browser engine, so it looks like it does in Chrome.', 'Set the page size and margins to match your design.'],
    'render.html-to-image': ['Takes a screenshot of HTML (and CSS) as a PNG or JPEG image.', 'Use device scale factor 2 for sharp images on high-resolution screens.'],
    'documents.convert': ['Converts documents between formats such as PDF, Word, ODF, RTF, EPUB, HTML, text and Markdown.'],
    'data.convert': ['Converts structured data between CSV, Excel (XLSX), JSON and XML.'],

    // AI documents
    'ai.documents.summarize': ['Reads your document(s) and writes a short summary with the key points. ' + AI_NOTE, 'Tell it the length and style you want.'],
    'ai.documents.qa': ['Ask a question about one or more documents and get an answer with citations from the text. ' + AI_NOTE],
    'ai.documents.classify': ['Decides which category a document belongs to, using your own labels or generic ones. ' + AI_NOTE],
    'ai.documents.detect-type': ['Detects the real file format and what kind of document it is (invoice, contract, letter, …). ' + AI_NOTE],
    'ai.documents.extract': ['Pulls named details out of a document: fields, names, dates, amounts and addresses, each with evidence from the text. ' + AI_NOTE, 'List the fields you want in the Fields parameter.'],
    'ai.documents.analyze-contract': ['Highlights the parties, dates, obligations, clauses and red flags in a contract. For review only; it is not legal advice. ' + AI_NOTE],
    'ai.documents.analyze-table': ['Finds tables in a document and explains what they contain. ' + AI_NOTE],
    'ai.documents.analyze-form': ['Reads form fields from a PDF form and interprets scanned or filled-in forms. ' + AI_NOTE],
    'ai.documents.translate': ['Translates the text of a document into another language. ' + AI_NOTE, 'Set the target language first.'],
    'ai.documents.rewrite': ['Rewrites text in a different style (formal, friendly, shorter…) without adding new facts. ' + AI_NOTE],
    'ai.documents.rewrite': ['Says a text again the way you ask (friendlier, shorter, for beginners) without adding facts. ' + AI_NOTE],
    'ai.documents.keywords': ['The key terms of a text, most important first. Used to suggest tags. ' + AI_NOTE],
    'ai.documents.extract': ['Finds named details in a text, such as the material or size of a product. ' + AI_NOTE],
    'ai.content.document-description': ['Writes a description and a one-line caption for a PDF or a text document. ' + AI_NOTE],
    'ai.ocr.text': ['Reads the words that are written in a picture and puts them in the description of the file. ' + AI_NOTE],
    'ai.generation.edit': ['Changes a picture the way you say (a new background, remove or replace an object, another colour). The AI draws the new picture, so it can differ from the original in places you did not ask about; you see it before it is saved, and it is saved as a new copy. ' + AI_NOTE],
    'ai.generation.remove-background': ['Cuts the subject out of a picture with AI. The result keeps a transparent background unless you choose a colour. ' + AI_NOTE],
    'ai.generation.expand': ['Extends a picture past its edges to a new shape; the original pixels stay exactly as they were. ' + AI_NOTE],
    'ai.generation.variations': ['Makes new versions of a picture. The AI draws them, so they will differ from the original. ' + AI_NOTE],
    'ai.documents.correct': ['Proofreads text and fixes spelling and grammar, showing exactly what changed. ' + AI_NOTE],
    'ai.documents.metadata': ['Suggests a title, subject and keywords for a document and shows its existing PDF information. ' + AI_NOTE],
    'ai.documents.keywords': ['Lists the most important terms of a document, ranked by relevance. ' + AI_NOTE],
    'ai.documents.title': ['Proposes a clear title for a document, with alternatives. ' + AI_NOTE],
    'ai.documents.action-items': ['Finds tasks in a document, with owners, due dates and priority when they are mentioned. ' + AI_NOTE],
    'ai.documents.analyze-risks': ['Points out risks, inconsistencies and gaps in a document, ranked by severity. For review only. ' + AI_NOTE],

    // AI extraction
    'ai.extraction.invoice': ['Reads an invoice and returns vendor, customer, dates, line items and totals as structured data. Totals are checked arithmetically. ' + AI_NOTE],
    'ai.extraction.receipt': ['Reads a receipt and returns merchant, items, totals and payment details as structured data. ' + AI_NOTE],
    'ai.extraction.resume': ['Reads a résumé / CV and returns contact details, experience, education and skills as structured data. ' + AI_NOTE],
    'ai.extraction.id-document': ['Reads a passport, ID card or licence and returns its fields; the machine readable zone is checked with its official check digits. ' + AI_NOTE],
    'ai.extraction.bank-statement': ['Reads a bank statement: account, period, balances and every transaction; the IBAN checksum and the balance arithmetic are verified. ' + AI_NOTE],
    'ai.extraction.business-card': ['Reads a business card into name, title, company, e-mails, phones, websites and address. ' + AI_NOTE],
    'ai.extraction.purchase-order': ['Reads a purchase order: PO number, dates, buyer, supplier and line items; the totals are checked. ' + AI_NOTE],
    'ai.extraction.custom': ['Extracts data into the JSON Schema you provide and validates the result against it. ' + AI_NOTE],

    // AI OCR
    'ai.ocr.text': ['Reads the text in an image or scanned page and reports how confident it is. ' + AI_NOTE],
    'ai.ocr.extract': ['Reads an image or scan and extracts the fields you ask for (names, dates, amounts…) with evidence. ' + AI_NOTE],
    'ai.ocr.understand': ['Explains a scanned document: what it is, its language, a summary and the key information. ' + AI_NOTE],
    'ai.ocr.handwriting': ['Transcribes handwriting and tells you how legible it was and which parts are uncertain. ' + AI_NOTE],
    'ai.ocr.layout': ['Finds the blocks of a page (headings, paragraphs, tables) with their positions and reading order. ' + AI_NOTE],
    'ai.ocr.chart': ['Describes a chart: type, axes, data series and insights. Values are estimates unless printed on the chart. ' + AI_NOTE],
    'ai.ocr.screenshot': ['Describes a screenshot: the app, visible buttons and text, and any issues. ' + AI_NOTE],
    'ai.ocr.qa': ['Answer a question about a scanned page or picture. ' + AI_NOTE],
    'ai.ocr.detect-language': ['Detects which language the text in an image or scan is written in. ' + AI_NOTE],
    'ai.ocr.correct': ['Fixes recognition mistakes in OCR text and shows what was changed. ' + AI_NOTE],

    // AI images
    'ai.images.caption': ['Writes a one-sentence caption for an image. ' + AI_NOTE],
    'ai.images.describe': ['Describes an image in detail: subjects, setting, colours and mood. ' + AI_NOTE],
    'ai.images.classify': ['Puts an image into a category, from your own list or a generic one. ' + AI_NOTE],
    'ai.images.tags': ['Suggests ranked descriptive tags for an image. ' + AI_NOTE],
    'ai.images.objects': ['Lists the objects in an image with counts and rough positions. ' + AI_NOTE],
    'ai.images.scene': ['Describes the scene: where it is, what is happening and the mood. ' + AI_NOTE],
    'ai.images.qa': ['Answer a question about an image. ' + AI_NOTE],
    'ai.images.extract': ['Extracts the details you ask for (fields, dates, amounts, addresses) from an image. ' + AI_NOTE],
    'ai.images.moderate': ['Checks an image for sensitive content by category and returns a verdict. ' + AI_NOTE],
    'ai.images.translate': ['Reads the text in an image and translates it into another language. ' + AI_NOTE],

    // AI generation
    'ai.generation.generate': ['Creates a new image from a text description. Add a reference image to create a variation of it instead. ' + AI_NOTE, 'Be specific: subject, style, lighting and mood.'],
    'ai.generation.variations': ['Creates new versions of an image you upload. ' + AI_NOTE],
    'ai.generation.edit': ['Edits an image from a description (replace the background, remove or replace objects, fill areas). A region keeps everything outside it untouched. ' + AI_NOTE],
    'ai.generation.background': ['Creates a new background scene, or places your subject into a newly generated background. ' + AI_NOTE],
    'ai.generation.expand': ['Extends an image beyond its edges with AI-generated content. The original pixels stay exactly as they were. ' + AI_NOTE],
    'ai.generation.product': ['Places a product photo into a studio or lifestyle scene. ' + AI_NOTE],
    'ai.generation.thumbnail': ['Creates a thumbnail: an AI background plus crisp, exactly-typed text. ' + AI_NOTE],
    'ai.generation.social': ['Creates a social-media image at the right size for the platform, with AI background and exact text. ' + AI_NOTE],
    'ai.generation.poster': ['Creates a poster: AI artwork plus sharp title and detail text at poster size. ' + AI_NOTE],

    // AI enhancement (not available yet)
    'ai.enhancement.upscale': ['Increases an image’s resolution. Currently unavailable: no image-enhancement model is configured on this server.'],
    'ai.enhancement.restore': ['Restores damaged or old photos. Currently unavailable: no image-enhancement model is configured on this server.'],
    'ai.enhancement.denoise': ['Removes noise from an image. Currently unavailable: no image-enhancement model is configured on this server.'],
    'ai.enhancement.deblur': ['Reduces blur in an image. Currently unavailable: no image-enhancement model is configured on this server.'],
    'ai.enhancement.colorize': ['Adds colour to black-and-white photos. Currently unavailable: no image-enhancement model is configured on this server.'],
    'ai.enhancement.face': ['Improves face clarity without changing who the person is. Currently unavailable: no image-enhancement model is configured on this server.'],

    // AI content
    'ai.content.document-description': ['Writes a description and a one-line summary for a document. ' + AI_NOTE],
    'ai.content.alt-text': ['Writes accessible alternative text for an image so screen readers can describe it. ' + AI_NOTE, 'Keep it short and describe what matters, not “image of”.'],
    'ai.content.seo': ['Writes a page title, meta description, keywords, URL slug and social-sharing fields within the length limits search engines use. ' + AI_NOTE],
    'ai.content.caption': ['Writes a caption and hashtags for an image, document or text. ' + AI_NOTE],
    'ai.content.title': ['Writes product or content titles, with alternatives. ' + AI_NOTE],
    'ai.content.tags': ['Suggests ranked tags for your content. ' + AI_NOTE],
    'ai.content.product-description': ['Writes a product description based on what is actually visible; unknown details are listed instead of invented. ' + AI_NOTE],
    'ai.content.social-post': ['Writes a social-media post within the platform’s length limit, with hashtags. ' + AI_NOTE],

    // AI top-level
    'ai.chat': ['A plain text chat with an AI model. It cannot open files or browse the web. ' + AI_NOTE],
    'ai.analyze': ['Runs any analysis task by its id through one universal request. For advanced use. ' + AI_NOTE],
    'ai.generate': ['Generic prompt-to-image (or image-to-image) generation with an automatic or chosen model. ' + AI_NOTE],
  };

  // ---------------------------------------------------------------------------------------------
  // Parameters shared by many operations, explained once by name.
  // ---------------------------------------------------------------------------------------------
  const PARAM = {
    presetId: ['Apply a preset', 'Use a set of saved values. Anything you leave empty is taken from the preset; anything you fill in here still wins.'],
    model: ['AI model', 'Which AI model does the work. `auto` lets Davix H2I pick the best available one for the task. Choose a specific model only if you need a particular one.'],
    on_unsupported: ['If the model can’t do it', 'What to do when the chosen model cannot handle this request: stop with an error, or switch to a model that can.'],
    fallback: ['Allow a backup model', 'If the first model fails, automatically try another suitable one so you still get an answer. Turn off for strictly reproducible runs.'],
    instructions: ['Extra instructions', 'Tell the AI in your own words what you want or how to do it. Example: “Keep it under 100 words and use simple language.”'],
    generation: ['Advanced model settings', 'Technical AI settings as JSON, such as `temperature` (creativity), `max_tokens` (length) and `seed` (repeatable results). Leave empty unless you know you need it.'],
    quality: ['Quality', 'Higher quality gives better results but takes longer and may cost more. For image formats it is the compression level (higher = sharper and bigger).'],
    language: ['Language', 'The language of the text, or the language you want the result in. Use a code such as `en`, `fr` or `de`.'],
    pages: ['Pages', 'Which pages to use. Write ranges like `1-3,5` or leave empty for all pages.'],
    strategy: ['Reading strategy', 'How the text is read from your file: use the text already in it, read it with OCR, or let Davix H2I choose.'],
    grounding: ['Stay true to the document', 'How strictly the answer must stick to what is written in the document. Stricter means fewer invented details.'],
    text: ['Text', 'The text to use. You can type it here instead of uploading a file.'],
    output_format: ['Output format', 'The file type of the result.'],
    output: ['Output', 'With several files: process each file on its own (separate results) or treat them as one document (combined).'],
    output_bundle: ['Download as one ZIP', 'When the result is many files, bundle them into one ZIP instead of a list of separate downloads. Billing is the same.'],
    n: ['How many', 'How many results to produce.'],
    tone: ['Tone', 'The voice of the writing, for example formal, friendly or professional.'],
    max_length: ['Maximum length', 'The longest the result may be.'],
    deskew: ['Straighten pages', 'Automatically straighten pages that were scanned at a slight angle before reading them. Improves OCR on crooked scans.'],
    denoise: ['Clean up noise', 'Remove speckles and noise from scanned pages before reading them. Can help on poor scans.'],
    format: ['Format', 'The file type of the result, for example `jpeg`, `png`, `webp` or `avif`. WebP/AVIF are smallest; PNG keeps transparency; JPEG suits photos.'],
    width: ['Width', 'Width in pixels. Leave the height empty to keep the picture’s proportions.'],
    height: ['Height', 'Height in pixels. Leave the width empty to keep the picture’s proportions.'],
    resizeMode: ['How to fit', 'What happens when the new size has a different shape: `cover` fills the box and crops the extra, `contain` fits inside and leaves bars, `fill` stretches, `inside`/`outside` keep the shape within/over the size.'],
    gravity: ['Focus point', 'Where to keep the focus when cropping or padding: a direction like `north` or `centre`, or `attention` / `entropy` to keep the most interesting part.'],
    enlarge: ['Allow enlarging', 'Allow making the picture bigger than the original. Enlarged pictures look softer, so it is off unless you ask for it.'],
    trim: ['Trim borders', 'Cut away plain borders around the picture before resizing.'],
    aspectRatio: ['Aspect ratio', 'The shape as W:H, for example `16:9` or `1:1`. Used to work out the missing width or height.'],
    background: ['Background', 'The colour behind the image or around it, such as `#ffffff` for white.'],
    dpi: ['Resolution (DPI)', 'Dots per inch. 72–96 for screens, 150 for reading, 300 for print. Higher means a sharper but larger file.'],
    mode: ['Mode', 'Chooses how the operation behaves. Each option is listed in the list below.'],
    strength: ['Strength', 'How strong the effect is. Start low and increase.'],
    size: ['Size', 'The size of the output.'],
    style: ['Style', 'The look or writing style of the result.'],
    aspect_ratio: ['Aspect ratio', 'The shape of the picture, for example `1:1` (square), `16:9` (wide) or `9:16` (tall).'],
    password: ['Password', 'The password to use. It is only used for this request and is never saved.'],
    userPassword: ['Open password', 'The password people must enter to open the PDF. It is only used for this request and is never saved.'],
    ownerPassword: ['Permissions password', 'The password that controls what people may do with the PDF (print, copy, edit). Only used for this request; never saved.'],
    question: ['Your question', 'Ask in plain words. The answer is based on what is in the uploaded file(s).'],
    fields: ['Fields to find', 'The details you want pulled out, one per line, for example `invoice number`, `due date`, `total`.'],
    labels: ['Allowed labels', 'The categories the AI may choose from, one per line. Empty means it picks a general category.'],
    html: ['HTML', 'The HTML to render. Paste the full markup of your page or snippet.'],
    css: ['CSS', 'Extra styles added to the HTML.'],
    deviceScaleFactor: ['Pixel density', 'Use 2 for sharp results on high-resolution screens (the image will have twice the pixels).'],
    waitForSelector: ['Wait for element', 'Wait until an element matching this CSS selector appears before taking the result. Useful for pages that load content with JavaScript.'],
    waitForMilliseconds: ['Extra wait (ms)', 'Wait this many milliseconds before capturing, so animations and late content can finish.'],
    waitUntil: ['Wait until', 'When the page counts as loaded: `load`, `domcontentloaded`, or `networkidle` (no more network activity).'],
    mediaType: ['Style media', 'Render using the screen or print style rules of the page.'],
    colorScheme: ['Light or dark', 'Render the page as if the visitor uses light or dark mode.'],
    timezone: ['Time zone', 'The time zone the page should see, for example `Europe/Paris`.'],
    margin: ['Margin', 'Space around the content.'],
    scale: ['Scale', 'How much to enlarge or shrink the content (1 = normal).'],
    cols: ['Columns', 'How many columns.'],
    rows: ['Rows', 'How many rows.'],
    spacing: ['Spacing', 'The gap between items, in pixels.'],
    keepMetadata: ['Keep metadata', 'Keep the hidden information (EXIF, colour profile) of the original picture. Off removes it, which also makes files smaller and more private.'],
    operation: ['Operation', 'Which action to perform. The available actions are listed below.'],
    include: ['Include', 'Which extra information to include in the result.'],
    from: ['From', 'The first item or page of the range.'],
    to: ['To', 'The last item or page of the range.'],
    hashtags: ['Hashtags', 'Whether to add hashtags, and how many.'],
    alternatives: ['Alternatives', 'How many alternative versions to also return.'],
    platform: ['Platform', 'The network the result is made for, which sets size and length limits.'],
    negative_prompt: ['Avoid', 'Things the AI should keep out of the picture, for example `text, watermark, blurry`.'],
    psm: ['Page layout mode', 'How the OCR engine should expect the text to be laid out (single line, single block, whole page…). Change only if the default misreads your layout.'],
    languages: ['Languages', 'The language(s) of the text in the document, to improve reading accuracy.'],
    // --- AI ---
    temperature: ['Creativity', 'How adventurous the AI is. Low values (0\u20130.3) give focused, repeatable answers; high values give more varied, creative ones.'],
    max_tokens: ['Maximum answer length', 'The most text the AI may write, counted in tokens (roughly three quarters of a word each).'],
    top_p: ['Word variety (top-p)', 'An alternative way to control randomness. Leave it as it is unless you know you need to change it.'],
    seed: ['Seed', 'A number that makes the result repeatable: the same input and the same seed give (nearly) the same output.'],
    messages: ['Conversation', 'The messages of the chat so far, as a list of `role` and `content` pairs.'],
    target_language: ['Translate into', 'The language the text should be translated into, for example `French` or `fr`.'],
    source_language: ['Original language', 'The language the text is written in. Leave empty to let the AI detect it.'],
    glossary: ['Glossary', 'Fixed translations for terms that must always be translated the same way, as a list of term pairs.'],
    focus: ['Focus on', 'What the AI should concentrate on, for example \u201cdeadlines and payment terms\u201d.'],
    length: ['Length', 'How long the result should be (short, medium or long).'],
    target_length: ['Length', 'How long the result should be.'],
    answer_style: ['Answer style', 'How the answer is written: short and direct, or detailed with explanation.'],
    min_confidence: ['Minimum confidence', 'Ignore text the reader is less sure about than this (0\u20131). Higher means fewer wrong words but also fewer found words.'],
    product_name: ['Product name', 'The name of the product the text is about.'],
    target_keyword: ['Main keyword', 'The search phrase the text should be written to rank for.'],
    call_to_action: ['Call to action', 'What you want the reader to do, for example \u201cShop now\u201d.'],
    perspective: ['Point of view', 'From whose point of view to write, for example the brand or the customer.'],
    domain: ['Subject area', 'The field the text belongs to (legal, medical, finance\u2026) so terms are understood correctly.'],
    table_hint: ['Table hint', 'A short description of the table you are interested in, for example \u201cquarterly revenue\u201d.'],
    keep_subject: ['Keep the subject', 'Keep the main subject of your picture unchanged and only change what surrounds it.'],
    target: ['Target', 'What the operation should work on or aim for.'],
    region: ['Region', 'The part of the image to change, as an area (x, y, width, height). Everything outside it stays exactly as it is.'],
    target_aspect_ratio: ['New shape', 'The shape the canvas should have after expanding, for example `16:9`.'],
    title: ['Title', 'The main title text. Keep it short so it stays readable.'],
    subtitle: ['Subtitle', 'A smaller line of text under the title.'],
    headline: ['Headline', 'The main line of text.'],
    subheadline: ['Subheadline', 'A smaller line of text under the headline.'],
    details: ['Details', 'Extra lines of smaller text, such as date and place.'],
    scene: ['Scene', 'Describe the setting you want around the product, for example \u201con a marble kitchen counter, morning light\u201d.'],
    text_color: ['Text colour', 'The colour of the text, for example `#ffffff`.'],
    text_position: ['Text position', 'Where the text sits on the picture.'],
    detail: ['Level of detail', 'How much detail the answer should contain.'],
    max: ['Maximum', 'The largest number of items to return.'],
    // --- Image look & encoding ---
    colorSpace: ['Colour space', 'How colours are stored. `srgb` suits screens and the web; `cmyk` suits professional printing; `b-w` is black and white.'],
    colorDepth: ['Colour depth', 'Bits used per colour. Fewer bits means fewer colours and a smaller file.'],
    paletteSize: ['Palette size', 'The maximum number of colours the picture may use (GIF/PNG palettes). Fewer colours = smaller file.'],
    loopCount: ['Repeat', 'How many times the animation repeats. `0` repeats forever.'],
    progressive: ['Progressive loading', 'Lets the picture appear blurry first and sharpen as it loads, which feels faster on slow connections.'],
    chromaSubsampling: ['Colour detail (JPEG)', '`4:4:4` keeps full colour detail (bigger file); `4:2:0` shares colour between pixels (smaller file, usually unnoticeable).'],
    lossless: ['Lossless', 'Keep every pixel exactly as it was (bigger file) instead of compressing with small quality loss.'],
    jpegQuality: ['JPEG quality', 'Compression level for JPEG output, 1\u2013100. Higher is sharper and bigger. 75\u201385 is a good balance.'],
    embedQuality: ['Image quality in the PDF', 'Compression level (1\u2013100) for images placed into the PDF. Lower makes a smaller PDF.'],
    imageQuality: ['Image quality', 'Compression level (1\u2013100) for images inside the PDF when it is re-compressed. Lower makes a smaller file.'],
    qualitySample: ['Quality check sample', 'How many pixels to sample when estimating the picture\u2019s JPEG quality.'],
    transparencySample: ['Transparency check sample', 'How many pixels to sample when checking whether the picture uses transparency.'],
    includeRawExif: ['Include raw EXIF', 'Also return the complete, unprocessed camera data.'],
    stripGps: ['Remove location', 'Leave out the GPS location stored in the picture. Recommended before sharing photos.'],
    hashType: ['Fingerprint type', 'Which kind of fingerprint (hash) to calculate for the file, used to detect duplicates.'],
    thumbSize: ['Thumbnail size', 'Width and height of each square thumbnail in pixels.'],
    cellWidth: ['Cell width', 'Width of each cell in pixels.'],
    cellHeight: ['Cell height', 'Height of each cell in pixels.'],
    grayscale: ['Black & white', 'Remove all colour.'],
    sepia: ['Sepia tone', 'Give the picture a warm, old-photo brown tone.'],
    gamma: ['Gamma', 'Brightens or darkens the mid-tones without touching pure black and white. 1 = no change.'],
    threshold: ['Black/white threshold', 'Turn the picture into pure black and white. Pixels brighter than this value become white, darker ones black.'],
    tint: ['Tint colour', 'Wash the whole picture with a colour, for example `#ff6600`.'],
    negate: ['Invert colours', 'Swap every colour for its opposite, like a photo negative.'],
    median: ['Smoothing (median)', 'Removes small specks by replacing each pixel with the median of its neighbours. A larger window smooths more.'],
    maxSlope: ['Contrast limit', 'Limits how much local contrast is boosted when sharpening shadows and highlights.'],
    hue: ['Hue shift', 'Rotate all colours around the colour wheel by this many degrees.'],
    emboss: ['Emboss', 'Give the picture a raised, relief-like look.'],
    edgeDetect: ['Edge detection', 'Keep only the outlines of shapes in the picture.'],
    vignetteColor: ['Vignette colour', 'The colour of the darkened corners.'],
    pixelate: ['Pixelate', 'Turn the picture into large blocks. The number is the block size in pixels.'],
    posterize: ['Posterize', 'Reduce the number of colour levels for a flat, poster-like look.'],
    convolve: ['Custom filter', 'Advanced: apply your own matrix filter (kernel) to the picture.'],
    kernel: ['Kernel values', 'The numbers of the filter matrix, listed row by row. Must contain width \u00d7 height numbers.'],
    offset: ['Offset', 'A number added to every result of the filter. Usually 0.'],
    affine: ['Affine transform', 'Advanced: stretch, shear or rotate the picture with a 2\u00d72 matrix.'],
    interpolator: ['Smoothing method', 'How new pixels are calculated when the picture is stretched. `bicubic` is a good default; `nearest` keeps hard pixel edges.'],
    autoOrient: ['Fix rotation automatically', 'Rotate the picture upright using the orientation stored by the camera (EXIF).'],
    crop: ['Crop', 'Cut away the outside of the picture. Give the left, top, width and height of the part to keep.'],
    rotate: ['Rotate', 'Turn the picture clockwise by this many degrees.'],
    flip: ['Flip', 'Mirror the picture vertically or horizontally.'],
    x: ['Left offset', 'Distance from the left edge, in pixels.'],
    y: ['Top offset', 'Distance from the top edge, in pixels.'],
    top: ['Top', 'Space added at the top, in pixels.'],
    right: ['Right', 'Space added on the right, in pixels.'],
    bottom: ['Bottom', 'Space added at the bottom, in pixels.'],
    left: ['Left', 'Space added on the left, in pixels.'],
    // --- Watermark & PDF ---
    position: ['Position', 'Where the watermark sits on the page or picture: a corner, an edge or the centre.'],
    opacity: ['Opacity', 'How see-through the watermark is. 0 is invisible, 1 is solid. Around 0.2\u20130.4 reads well without hiding the picture.'],
    fontSize: ['Text size', 'Size of the text in pixels (or points in PDFs).'],
    tile: ['Repeat as a pattern', 'Repeat the watermark over the whole picture instead of placing it once.'],
    tileSpacing: ['Pattern spacing', 'The gap between repeated watermarks, in pixels.'],
    orientation: ['Page orientation', '`portrait` is upright, `landscape` is sideways.'],
    pageSize: ['Page size', 'The paper size, such as A4 or Letter. `auto` fits the content.'],
    landscape: ['Landscape', 'Print the page sideways instead of upright.'],
    printBackground: ['Print backgrounds', 'Include background colours and images in the PDF. Turn on if your design has coloured backgrounds.'],
    headerTemplate: ['Page header', 'HTML shown at the top of every page. You can use `<span class=\u201cpageNumber\u201d></span>` for the page number.'],
    footerTemplate: ['Page footer', 'HTML shown at the bottom of every page. You can use `<span class=\u201cpageNumber\u201d></span>` for the page number.'],
    pdfaLevel: ['PDF/A level', 'Create an archive-grade PDF/A file (for long-term storage). Pick the level your archive requires.'],
    keyLength: ['Encryption strength', 'The strength of the password lock in bits. 256 is the strongest; use 128 only for very old PDF readers.'],
    print: ['Printing', 'Whether people may print the PDF: not at all, low resolution, or fully.'],
    allowAnnotations: ['Allow comments', 'Let people add comments and highlights to the PDF.'],
    allowAssembly: ['Allow page changes', 'Let people insert, delete or rotate pages.'],
    reason: ['Reason for signing', 'Why you are signing, shown in the signature details (for example \u201cI approve this document\u201d).'],
    signerName: ['Signer name', 'The name shown in the signature details.'],
    contactInfo: ['Contact information', 'How to reach the signer, shown in the signature details.'],
    location: ['Location', 'Where the document was signed, shown in the signature details.'],
    modificationDate: ['Modified date', 'The last-changed date stored in the PDF information.'],
    description: ['Description', 'A short text describing the item.'],
    rootName: ['Root element name', 'The name of the outermost XML element when converting data to XML.'],
    locale: ['Locale', 'The language and region the page should assume, such as `en-US` or `fr-FR`. It affects dates, numbers and language-specific styling.'],
    clean: ['Pre-clean the scan', 'Apply automatic clean-up (contrast, noise removal) before reading the text. Helps on poor scans.'],
  };

  const humanize = s => String(s || '').split('.').pop().replace(/\[\]/g, '').replace(/[_-]+/g, ' ').replace(/([a-z0-9])([A-Z])/g, '$1 $2').replace(/^./, c => c.toUpperCase());
  const clean = s => String(s || '').replace(/\s*\(JSON-encoded (object|array)\)\.?/i, '').replace(/\s+/g, ' ').trim();
  const typeWord = def => ({ integer: 'a whole number', number: 'a number', boolean: 'on or off', string: 'text', array: 'a list', object: 'a group of options' }[def.type] || 'a value');

  function inputPhrase(op) {
    const f = op.fileFields || [];
    if (!f.length) return 'No file is needed.';
    const types = [...new Set(f.flatMap(x => x.mimeTypes || []))];
    let what = 'a file';
    if (types.length && types.every(t => t.startsWith('image/'))) what = 'an image';
    else if (types.length === 1 && types[0] === 'application/pdf') what = 'a PDF';
    const main = f[0];
    const multi = main.multiple || (main.maxFiles && main.maxFiles > 1);
    const min = main.minFiles || 0;
    const plural = what === 'an image' ? 'images' : what === 'a PDF' ? 'PDFs' : 'files';
    return (main.required ? 'Upload ' : 'Optionally upload ') + (min > 1 ? 'at least ' + min + ' ' + plural : (multi ? what + ' (or several)' : what)) + ' on the canvas.';
  }

  function opHint(op) {
    const entry = OPS[op.id];
    const desc = entry ? entry[0] : (clean(op.description).split(/\. /)[0] || '');
    return {
      title: op.label,
      body: [desc, inputPhrase(op)].filter(Boolean).join('\n\n'),
      tip: entry && entry[1] ? entry[1] : '',
      label: op.label,
    };
  }

  function paramHint(def, label) {
    const curated = PARAM[def.name.split('.').pop()] || PARAM[def.name];
    const lines = [];
    const contract = clean(def.description);
    if (curated) lines.push(curated[1]);
    else if (contract) lines.push(contract.charAt(0).toUpperCase() + contract.slice(1));
    else lines.push('Sets “' + (label || humanize(def.name)).toLowerCase() + '” for this operation. Leave it empty to use the default.');
    const facts = [];
    if (def.enum && def.enum.length) facts.push('Choose one of: ' + def.enum.map(v => '`' + v + '`').join(', ') + '.');
    else facts.push('Expects ' + typeWord(def) + (def.type === 'string' && def.maxLength ? ' (up to ' + def.maxLength + ' characters)' : '') + '.');
    if (def.minimum !== undefined && def.maximum !== undefined) facts.push('Allowed range: ' + def.minimum + ' to ' + def.maximum + '.');
    else if (def.minimum !== undefined) facts.push('Minimum: ' + def.minimum + '.');
    else if (def.maximum !== undefined) facts.push('Maximum: ' + def.maximum + '.');
    if (def.default !== undefined && typeof def.default !== 'object') facts.push('Default: `' + def.default + '`.');
    if (def.required) facts.push('Required.');
    else if (def.requiredWhen) facts.push('Required for some options.');
    else facts.push('Optional: leave it empty to use the default.');
    return {
      title: curated ? curated[0] : (label || humanize(def.name)),
      body: lines.join('\n\n') + '\n\n' + facts.join(' '),
      example: def.example !== undefined && typeof def.example !== 'object' ? String(def.example) : '',
      label: label || humanize(def.name),
    };
  }

  const FILE_LABELS = {
    'images.watermark.watermarkImage': ['Watermark image', 'Optional logo or picture placed on top of your image. Use a PNG with a transparent background for the cleanest result. Skip it to use text only.'],
    'images.pipeline.watermarkImage': ['Watermark image', 'Optional logo or picture used by a watermark step in the pipeline. Skip it if you do not use a watermark step.'],
    'pdfs.watermark.watermarkImage': ['Watermark image', 'Optional PNG or JPEG placed on every page. A transparent PNG works best.'],
    'pdfs.watermark.overlayFile': ['Overlay / underlay PDF', 'Optional PDF whose pages are laid over or under the pages of your document, for example a letterhead.'],
    'pdfs.attachments.attachment': ['File to attach', 'The file to embed inside the PDF. Needed only when you choose the “add” action.'],
    'pdfs.manipulate.stampImages': ['Stamp images', 'Optional pictures (logos, signatures) that you place on pages using the stamp options.'],
    'pdfs.compare.fileA': ['Original (A)', 'The first PDF, used as the starting point of the comparison.'],
    'pdfs.compare.fileB': ['Revised (B)', 'The second PDF, compared against the original.'],
  };
  const fileLabel = (op, ff) => (FILE_LABELS[op.id + '.' + ff.name] || [humanize(ff.name)])[0];
  function fileHint(ff, op) {
    const e = FILE_LABELS[op.id + '.' + ff.name];
    const accept = ff.mimeTypes && ff.mimeTypes.length ? 'Accepted: ' + ff.mimeTypes.map(m => m.split('/')[1].replace('svg+xml', 'svg').toUpperCase()).join(', ') + '.' : '';
    return { title: e ? e[0] : humanize(ff.name), body: [e ? e[1] : clean(ff.description), accept, ff.required ? 'Required.' : 'Optional.'].filter(Boolean).join('\n\n'), label: e ? e[0] : humanize(ff.name) };
  }

  global.StudioHelp = { opHint, paramHint, fileHint, fileLabel, humanize };
})(window);
