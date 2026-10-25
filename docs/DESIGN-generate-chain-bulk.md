# Design: Generate, chained Automatic rules, Bulk sidebar

> **Status: built.** Differences from this plan, decided while building: the command line (`wp davix optimize`, `alt-text`) shows each result and asks before saving (`--yes` skips it); `wp davix bulk` and `--queue` ask once because they work without a look; a run of the sidebar keeps at most 50 results to review; the widgets (QR code, chart, AI image) keep a new picture aside until the editor uses it; a product's sidebar is one list of its fields instead of Write, Images, Product and Create; "New background" is in the sidebar of a chosen image, not in Generate. See `user-guide.md` for how it works.

Decisions from the owner (already made):
- A failed automatic step does **not** stop the chain: the next step uses the output of the **last successful** step. At the end the user is told which steps failed, why, and what the output was. It is also written to History and the logs.
- Post lists: **review first**, then ask "apply?". After applying, **verify** that every change really happened and show a before/after result.
- The **Create** and **Bulk** tabs are removed. Their features live in the Generate sidebar, the post editor / builders (per element), and a Bulk sidebar on every list.
- The user must see, at the place where they work, exactly which operations work there. No guessing.

Companion: `ANALYSIS-create-automatic-bulk.md` (how it works today).

---

## 1. Parity check: what Create has that is missing elsewhere

| Create feature | Where it is also available today | Gap to close |
|---|---|---|
| Write > SEO (`ai.content.seo`) | Post editor Write tab | Generate (no post) |
| Write > Summary (`ai.documents.summarize`) | Post editor Write | Generate |
| Write > Title ideas (`ai.content.title`) | Post editor Write | Generate |
| Write > Social post (`ai.content.social-post`) | Post editor Write | Generate |
| Write > Correct (`ai.documents.correct`) | Post editor Write | Generate |
| Write > Translate (`ai.documents.translate`) | Post editor Write | Generate |
| Write > **Product description** (`ai.content.product-description`) | Product tab (WooCommerce) only | Post editor Write; Generate |
| Write: **paste a text or choose a file** as input | nowhere else | Generate: text box + file picker |
| AI images > Generate (`ai.generation.generate`) | Generate (AI tab) | none |
| AI images > **Background** (`ai.generation.background`) | only as an Automatic action | Generate; Media sidebar with a file selected |
| AI images > **Social image** (`ai.generation.social`) | nowhere | Generate; post editor Create tab |
| AI images > **Thumbnail** (`ai.generation.thumbnail`) | nowhere | Generate; post editor Create tab |
| QR code | Generate, post editor | none |
| Render (chart, HTML to image, HTML to PDF) | Generate (Render tab), post editor | none |
| "Result preview before it is added to the Media Library" | the sidebar has its own preview | verify the sidebar shows it for every creating operation |

So the real gaps are small: **Background, Social image, Thumbnail, Product description, the paste-text/choose-file input, and the six writing operations in Generate**.

### Generate sidebar: final tabs (no file needed)

1. **AI image**: generate, background, social image, thumbnail (one tab, the operation is chosen at the top).
2. **Write**: all 7 writing operations, with "Paste text" and "Choose a file" inputs.
3. **QR code**
4. **Render**: chart, HTML to image, HTML to PDF
5. **Site icon** (with a file)

Every tab lists operations as a single dropdown, and each shows a **Where it works** line (section 4).

---

## 2. Automatic rules: ordered chain with failure tolerance

### Data
- Each rule keeps its stable `id` (`r` + 8 hex). New field `position` (1..N) per trigger list (upload, publish). The UI shows the number, drag to reorder, and saves `position`.
- Optional per-rule: nothing new; **all** steps continue after a failure (owner's decision), so no "optional" flag is needed.

### Run
1. Upload: build the ordered list of matching rules (by `position`). Create one **chain** record (`chain_id`) holding: file id, list of step rule ids, `current_file_id`, results per step.
2. Enqueue **step 1** only. Queue job carries `_chain = {id, index}`.
3. When a job ends (`Worker::process`), whether it succeeded or finally failed, the worker asks `Chain::next()`:
   - Success: `current_file_id = output attachment id` (the same id in replace mode, the new id in copy mode). Record `{step, rule, status: done, output_id, history_id}`.
   - Final failure (after retries): record `{step, status: failed, error_code, error_message, input_id}` and **keep `current_file_id` unchanged** (the last good output).
   - Then enqueue the next step on `current_file_id`.
4. Conditions (type, minimum size, "skip if already done") are evaluated **when the step starts**, on `current_file_id`. A step whose condition does not match is recorded as `skipped` with the reason (for example "file is no longer PNG after step 1").
5. Mode: only step 1 may use `copy`; later steps act on the previous result with `replace`. The UI says it.
6. Chain limit: 10 steps. Backup of the original is taken once, before step 1.

### End of chain: report
When the last step ends, `Chain::finish()`:
- Writes one **History** row per chain ("Photo.jpg: 5 steps, 4 done, 1 failed") with a detail list: step number, action, status, input file, output file, error code and message. Failed and skipped steps are marked clearly.
- Writes the same to the **log** (one structured line, same fields), so Activity > History and the log viewer both show it.
- Sends a **notification** (the existing notification center) only when something failed or was skipped: "Step 3 (Watermark) failed on Photo.jpg: <message>. The result of step 2 was kept."
- If all steps succeeded: a quiet History row, no notification.

### Where the code goes
`src/Core/AutoRules.php` (position, build chain), new `src/Jobs/Chain.php` (state, next, finish: small file), `src/Jobs/Worker.php` (call `Chain::next()` on every end; the old `_then` becomes a chain of two), `src/History/Repository.php` (chain row type), UI in `AutoPanel.php` + `assets/js/core/auto.js` (numbers, drag, "will use the result of step N-1"). Rules saved before this change get `position` from today's effective order, so nothing changes until a user reorders.

---

## 3. Bulk sidebar on every list (Bulk tab removed)

### Entry points
- Media Library (list and grid select), Posts, Pages, Products and other post types: bulk action **"Davix H2I"**. It opens the same sidebar as the Media Library. (Today the post lists only have two fixed actions; the Bulk tab and its `Catalog` are retired.)
- The sidebar receives `{items: [ids], kind: attachments | posts}`.

### Which operations are shown (computed, not hard-coded)
For N selected items, an operation is **listed only if all of these hold**:
1. It exists and `CapabilityGate::allows()` (plan includes it). Locked operations are hidden, never greyed.
2. Every selected item has a file type or text it accepts. A mixed selection shows what fits all and says "3 PDFs left out. Run for images only?"
3. The count fits:
   - `batch = each` (one job per item): any N. Queued as a batch.
   - several files in one request (`multiple = true`): N <= `CapabilityGate::batch_size()` (the plan's `files.per_request`). If N is larger, it is still allowed, run in several requests of that size, and the sidebar shows "will run in 3 requests".
   - one file only (`multiple = false`, not usable per item): shown only when N = 1.
   - operations with a minimum (for example merge needs 2+): N inside min..max.
4. The plan's remaining quota covers the job: the sidebar shows the cost ("12 images x 1 credit") before it starts, as the Bulk tab did.

Implementation: one pure function `Bulk\Eligibility::for( $items, $context )` returning the list with `reason` for the ones excluded (used for tests and for the "why is it not here?" help link). Replaces `Bulk\Catalog` (the five old actions are ordinary operations: `images.auto-optimize`, `delivery.modern`, `ai.content.alt-text`, `images.metadata-edit` with strip GPS, `pdfs.optimize`).

### "Whole library" without the Bulk tab
The Bulk tab also did "all files not done yet". Removing it loses that. Proposal: in the Media Library bulk action, a link **"Select every file that matches (not done yet / all / last 30 days)"** which fills the selection from the same `Scope` query and runs through `Plans` (chunked queue). `Scope.php` and `Plans.php` stay; only the screen goes.

### Posts list: review first, apply, verify
1. Choose an AI writing operation (SEO, summary, title, excerpt...) for N posts. A job per post runs in the background and **writes nothing** (policy `review`).
2. A **Review** screen (in the sidebar, also in Activity > Review) lists each post: current value | suggested value, checkbox per row, "Apply selected", "Reject".
3. On **Apply**: for each post, read the stored value first (`before`), write (SEO plugin meta, title, excerpt), then **read it again** and compare (`after`). Anything not equal is marked failed with the reason (post locked, plugin missing, capability, value cut by a filter).
4. Result screen: counts (done / failed), and per post: field, **before**, **after**, status. Saved to History (with before and after, so Undo can restore `before`).

---

## 4. "Where it works" (no guessing)

Every operation shows a small line and an icon row, driven by data (`accepts`, `multiple`, `batch`, `surfaces`, plan state), not hand-written text:

- Surfaces: Generate, Media Library, Post editor, Elementor, Bricks, Automatic, Bulk (each a small chip: on, or off with a reason).
- Input: "Needs an image", "Needs a PDF or text", "Needs no file".
- Count: "One file", "Any number", "Up to 20 at once on your plan".
- Plan: included, or "Pro plan" with the upgrade link.

In a builder, the Davix H2I button on an element opens the sidebar with only the operations valid for that element type (heading, rich text, text field, image), per the table:

| Element | Operations offered |
|---|---|
| Heading / title | Title ideas, rewrite shorter, translate |
| Rich text / paragraph | Rewrite (correct), summarise, translate, social post |
| Image | Alt text, caption, tags, optimise, background, upscale, QR (no) |
| Product description (Woo) | Product description, SEO, translate |
| Whole page | SEO, summary, social post, social image, thumbnail |

Results are shown first and applied only on confirmation (same rule as the post lists).

---

## 5. Removing the tabs

- **Create**: delete `Modules/Create`, move the sub-tab registrations of Ai, Generators, Render into Generate drawer tabs, keep `davix_h2i_tab_alias` so `?tab=create&sub=...` opens Generate (or the Media Library with the Generate drawer open). Dashboard link at `DashboardModule.php:119` ("Create a social card") updated.
- **Bulk**: delete `Modules/Bulk/Admin/Page.php` and `assets/js/modules/bulk/bulk.js`, keep `Plans`, `Scope`, `Rest/Routes`, `Cli/BulkCommand` (WP-CLI stays). `?tab=bulk` redirects to the Media Library. Remove the tab registration and `data-bk-*` markup.
- Docs, Help tab, `readme.txt`, and the integration tests that visit these tabs (`tests/e2e/sweep.php`, `admin-sweep.php`) are updated in the same change.

---

## 6. Build order

1. **Eligibility function + Bulk sidebar** on Media Library, then post lists (with review/apply/verify). Tests: counts, plan limits, mixed selection.
2. **Generate parity**: add Background, Social image, Thumbnail, Product description, Write tab with paste/file input. Remove the Create tab and add the redirects.
3. **Chained rules** with failure tolerance, History row, notification, log line. Tests: three-step chain in copy and replace, a failing middle step, a retry, a condition that stops matching.
4. **Per-element actions** in Gutenberg blocks, Elementor and Bricks widgets, and the "Where it works" line everywhere.
5. Remove the Bulk tab last (after step 1 proves the sidebar covers it), update docs and tests.

Each step ships on its own and can be tested live on the local Docker stack (the local app has no AI provider, so AI results can only be checked with canned responses).

---

## 7. One rule for every result: nothing is saved until the person accepts

Decision: the setting **AI > Settings > "When the AI writes text"** is removed. The behaviour is fixed: **hold, check, review, then apply**. It applies to every operation that would change or add something (AI text, a new image, a PDF, a converted file, an SEO title put into a header, a value in the Library), not only to AI.

### What exists today (reused, not rebuilt)
- `Operations/Preview.php`: the two-step run for files. The result is kept in a private staging folder; nothing is added, replaced or written to History until **Save**; **Retry** (or 24 h) removes it. This is the image review the sidebar already shows.
- `TextWriter` with policy `review`: text is held and shown in Activity > Review.
- Both are optional today (policy `empty` / `auto` / `off`, plus `_policy` passed through `Worker`, `CoreRoutes`, `ListActions`, `Bulk\Plans`, `Presets\Catalog`). That is what is hard-coded away.

### The fixed flow
1. **Run** the operation in staging (`preview = true` always). Files go to the staging folder; text is kept as a pending result with the target (post/attachment id, field).
2. **Check** (new `Operations\ResultCheck`, one small file), before anything is shown:
   - not an error response; result type is the one the operation promises (`result` = files / text / json);
   - files: exist, not empty, readable, expected mime type (and for images: real image, size > 0); a converted PDF opens;
   - text: not empty, not an echo of the prompt, length within the field's limit, language as requested when set;
   - anything failing is shown as a **failed result with the reason**, never as a normal result, and nothing is held.
3. **Review in the same sidebar**, one screen per kind:
   - Files: the existing image/PDF preview (before and after for replacements).
   - Text and fields: a **Before / After table**, one row per field (title, excerpt, SEO title, SEO description, alt text, caption, product description, header text). Each row has its own **Accept** checkbox (default on, so one click accepts all), the new value is editable, and the current value is shown beside it.
4. **Accept**: apply the ticked rows only, then **re-read** each field and compare with what was meant to be written (`after`). Show the result list: field, before, after, status. Any mismatch is marked failed with the reason. History gets the same list (so Undo can restore `before`).
5. **Reject (or Close without accepting)**: delete the staged files and pending text, and take the person **one step back**: the same operation form, with the **same parameters filled in**, so they can change something and try again. (The form state is kept with the pending result for this.)
6. Rows not accepted in a partial accept are discarded; the run is finished when every row is accepted or discarded.

### Surfaces
| Where | What happens |
|---|---|
| Generate sidebar, Media sidebar | Review in the sidebar, as above |
| Post editor / Elementor / Bricks element | Review in the sidebar; Accept writes into the editor (not stored before the person updates the post; this is already how Write works) |
| Post lists and Media list bulk | Results are collected per item in a **Review list** (rows per post and field) with Accept all / pick; then verify and show before/after |
| Automatic rules and publish rules | See the open question below |
| CLI (`wp davix ...`, `alt-text`) | No UI to review: `--yes` flag applies after the check; without it, it prints the before/after and asks |

### Removing the setting
- Delete `AiModule::settings()`'s "What happens to the text" card, the `ai.apply.policy` default and its sanitizer entry; remove `_policy` from `Worker`, `CoreRoutes`, `ListActions`, `Plans`, `Catalog`, `Presets\Catalog`; `TextWriter::apply` loses the policy argument and always holds.
- Migration: on upgrade, delete the saved `ai.apply.policy`. Presets that carried `policy: review` keep working (it is now the only mode).
- The Activity > Review screen becomes the **inbox** of everything waiting for a decision (with count badge), because background runs also end there.

### Open question (needs your decision)
Automatic rules run **without anyone present**. If every result must wait for review, a chain cannot continue on its own. Options:
- **A. Run the whole chain in staging, review once at the end.** Each step works on the staged output of the previous one; the original is untouched. The review screen lists the steps and the final result (and each step's output). Accept applies everything; Reject discards everything. Failed steps follow the rule already chosen (continue with the last good output, report at the end). **Recommended**: it keeps the order logic, never changes a file nobody approved, and is one decision per uploaded file.
- **B. Pause the chain after every step until the person accepts it.** Safe but slow: a three-rule chain needs three visits per file.
- **C. Automatic rules are the exception and apply directly** (as today). Fastest, but then "nothing is saved without review" is not true for uploads.

With A, uploading 200 photos puts 200 items in the Review inbox. So the inbox needs **"Accept all that passed the check"** with a confirmation that shows the count. Please choose A, B or C.

### What stays in AI > Settings (decision)
Only two settings remain, card "Writing":
- **Language**: the main language of the website. Today a free text code (`en`, `fr`...). Change to a dropdown of language names with the first entry **"Not set (the AI decides)"** as default, plus a one-click "Use my site language" (from the WordPress locale). The saved value is still the code, so nothing breaks.
- **Tone**: Default, Neutral, Friendly, Professional, Playful, Persuasive. "Default" sends nothing.

Behaviour (already how `AiModule::default_params` works, kept as is): the saved value is added to an AI call **only when the call does not set its own** language or tone and the operation has that field. When Language is not set or Tone is Default, nothing is sent and the service chooses by itself (normally the language of the content). A single call can still override either value (for example Translate has its own target language).
Everything else on that screen ("What happens to the text") is deleted, as in section 7.

### Decision: automatic rules are the exception (option C)
Automatic rules (upload and publish) **do not wait for review**. They run the chain and apply each result directly, as they do today. Everything else in this document about chains stays: position order, the output of step N is the input of step N+1, a failed step is skipped and the last good output is used, and the End-of-chain report goes to History, the log and a notification.

Kept even without review:
- **The result check runs on every step.** A result that fails it is not applied; the step is recorded as failed with the reason.
- **The original is backed up before step 1** (`BackupStore`), and the History row keeps before and after, so any automatic change can be undone later.
- **Text is written only into empty fields** (alt text, caption, title, SEO fields): an automatic rule never overwrites text a person wrote. This replaces the removed "When the AI writes text" setting for this case, and it is fixed, not a setting. (My assumption: say so if you want automatic rules to overwrite.)
- The Review inbox is then only for manual runs (Generate, sidebars, builders, post and media lists, CLI without `--yes`). No "accept all" for 200 uploads is needed.
