# Analysis: Create tab, Automatic rules, Bulk

> **Status: done.** This is how the plugin worked before the Create and Bulk tabs were removed; `DESIGN-generate-chain-bulk.md` and `user-guide.md` describe what replaced them.

Based on reading the plugin source (nothing was changed). Three questions: (1) is the Create tab still needed, (2) should Automatic rules run as a chain, (3) should Bulk move into the post and media lists with a sidebar.

## 1. Create tab vs. the Generate button

### What exists today

| Place | What it holds |
|---|---|
| **Create tab > Write** | SEO, summary, title, social post, product description, translate, correct. Works on pasted text or a chosen file. |
| **Create tab > AI images** | `ai.generation.generate`, background, social, thumbnail. |
| **Create tab > QR code, Render, Charts...** | Other "make something new" tools. |
| **Media Library > Generate button** | Opens the same sidebar with nothing chosen. The AI tab (`AiModule`, `'create' => ai.generation.generate`) and the QR tab (`GeneratorsModule`) are its "new thing" tabs. |
| **Post / page editor button** (Gutenberg, classic, Elementor, Bricks) | Sidebar with tabs **Write**, **Images**, **Product**, **Create** (`IntegrationsModule`). Write already puts the title, excerpt and SEO plugin fields (Yoast, Rank Math, Davix SEO) in place, only after the user presses Save. |

### The answer

The Create tab and the Generate button run **the same operations through the same sidebar engine**. Create is a second, full-page door to the same room. The page copy was written first; the sidebar came later and now covers it. That is why it feels duplicated.

The two are not equal, though:
- **Generate (Media Library)** only makes *images* (AI image, QR). It has no writing tools without a file.
- **Create > Write** is the only place to write text from nothing, outside a post.
- Writing tools have a natural home: **the post editor already has Write**. Text without any post or file is a rare need.

### Recommendation: yes, move it, in two steps

1. **Make the sidebar the only door.** The Generate button becomes "the place to make anything new". Its tabs: AI image, QR code, Render (HTML to image/PDF), Chart. No file needed.
2. **Writing moves to where text lives:**
   - Post editor sidebar > Write (exists). Add: per-block action ("Rewrite / Shorten / Translate") in Gutenberg's block toolbar (`toolbar.js` already does this for image blocks), and the same for Elementor/Bricks text, heading and rich-text widgets. Rule per element type: heading -> title ideas, rich text -> rewrite/summarise/translate, text field -> SEO description.
   - Keep one small **"Write"** tab in Generate for the rare "no post, no file" case (paste text, get a summary). This avoids losing it.
3. **Remove the Create tab** from the menu. Old links (`tab=create`, subtabs) are redirected with the same `davix_h2i_tab_alias` filter the Automatic tab already uses for Images/PDF/Render. No dead bookmarks.

This is mostly **re-registering** (each module already adds its own subtab/drawer tab by id), plus one new "Generate" entry in the admin bar / Media screen. Estimated risk: low. Biggest piece of real work is the per-block text toolbar for builders.

Open decisions for you:
- Should Generate also appear in the post editor? (It does already as the "Create" tab there: keep it.)
- Where does the AI **settings/status** tab stay? Stays on the AI tab. Not part of this change.

## 2. Automatic rules as an ordered chain

### How it works today

- Every rule has an id (`r` + 8 hex characters, `AutoRules::new_id`) and a list position. Good: the identity exists.
- On upload, `AutoRules::on_metadata` collects every matching rule, sorts them by **the action's fixed `order` x 100 + list position**, and puts **all of them in the queue at once**, each on the **original** attachment.
- The queue (`Jobs/Queue.php`) hands jobs out oldest-first, one run at a time (`id ASC`).
- Only one chain exists: `_then` (a second step, used for "strip GPS after the first step"), and only on the result of the first step.

### The problem (your concern is real)

| Situation | What happens now |
|---|---|
| Rule 1 "make smaller" in **copy** mode, rule 2 "add watermark" | Rule 2 still works on the *original* file, not on the smaller copy. The two results are different files. |
| Rule 1 and 2 both **replace** | They happen to run one after the other on the same file, so it mostly works by accident of queue order. If a job is retried or delayed (`run_after`, rate limits), order breaks. |
| Rule order | The user cannot choose it. Order comes from the action type, not from the list. Dragging rules in the list does nothing. |
| AI text after an image change | AI alt text may describe the old file. Minor. |
| Dependent skip checks | `skip` and `StateMarker::is_done` look at the original, not at the step before. |

### Proposed design: "the result of rule N is the input of rule N+1"

1. **Order = the rule's position number** (1..N, drag to change in the UI). Stored as an explicit `position`; the id stays the stable name.
2. **One chain per uploaded file.** Instead of N independent jobs, enqueue **one job for step 1** carrying `_chain: [step 2..N]` (the rule ids, not the full parameters). This extends the existing `_then` mechanism, which already enqueues the follow-up using the first job's output attachment id.
3. When step *k* finishes OK, the worker takes the **output attachment id** (new file in copy mode, same id in replace mode) and enqueues step *k+1* on it. Nothing runs in parallel for the same file, so nothing collides.
4. **Failure policy** (needs your decision): by default *stop the chain and show it in Activity*; for rules marked "optional" (AI text) *skip and continue*.
5. **Per-rule conditions are evaluated at its turn**, on the current file: mime type, minimum size. Example: rule 1 converts PNG to WebP, rule 2 "only WebP, over 100 KB" now matches correctly. Today it is evaluated once, on the upload.
6. **Mode rule:** in a chain only the first step may be `copy`; later steps always work on the previous result (`replace` on the new file). Otherwise a chain would create N files. The UI shows this plainly.
7. **Different triggers stay separate.** Rules on *publish* (social card) are not mixed with *upload* rules. Each trigger has its own numbered list.
8. **Safety:** the originals backup (`BackupStore`) is taken before step 1 only; every later step reuses it. Chain limited to 10 steps (already `MAX = 40` rules in total).
9. **Activity** shows one entry per chain ("Photo.jpg: 4 steps, step 3 failed") with the batch id.

Files touched: `AutoRules.php` (build chain, `position`), `Jobs/Worker.php` (follow-up from the output id, generalised `_then`), `Admin/Components/AutoPanel.php` and the `auto.js` UI (numbers, drag order, optional toggle). The existing rules migrate with `position` set from today's effective order, so behaviour does not change until a user reorders.

Size: medium. It is the part with the most care needed, because it changes how upload jobs run.

## 3. Bulk: from a separate page to a sidebar on the lists

### How it works today

- **Bulk tab** walks the **whole library** with five fixed actions (`Catalog.php`: optimize, WebP/AVIF, alt text, remove GPS, compress PDFs) and scopes "not done yet / all / last 30 days / products". It is not selection-based.
- **Media Library list**: a bulk action (`Drawer.php`, `bulk_actions-upload`) already opens the sidebar for the *selected* files. Selection works here.
- **Posts / Pages / Products list** (`ListActions.php`): only two hard-coded bulk actions (alt text, smaller images), done on the images of the ticked posts, with a result notice. No sidebar.
- **Plan check** exists: `CapabilityGate::allows()`, and the number of files one request may carry is `CapabilityGate::batch_size()` ("files.per_request", from the plan, never a constant). Each operation also says `multiple` (true/false) and `batch` (`each` = run once per file).

### Your proposal, checked against this

> Select items, choose "Davix H2I" in the Bulk menu, a sidebar opens, show only operations that work with exactly that many inputs and are in the plan.

It fits the existing parts well. Needed rule per operation, for N selected items:

| Operation type | Test | Shown in the sidebar? |
|---|---|---|
| Runs once per file (`batch = each`) | in plan, accepts the file types of every selected item | Yes, for any N (queued, one job per item) |
| Takes several files in one request (`multiple = true`) | in plan **and** N <= `files.per_request` | Yes if N fits the plan limit |
| Takes exactly one file (`multiple = false`, `batch` not usable) | n/a | Only when N = 1, or in "per file" mode |
| Needs a different input kind (for example "merge PDFs" needs >= 2) | N inside the operation's min..max | Yes/no on the count |
| Operation locked by plan | `CapabilityGate::state = locked` | **Hidden**, not greyed (as you said) |
| Mixed selection (images + PDFs) | Intersection of accepted types | Only operations valid for *all*; a note says "3 PDFs were left out" with a "run for images only" option |

So the sidebar list is computed, not hard-coded: *all registered operations* filtered by plan, file types and count. The five-item `Catalog` can then be retired (or kept as presets for the full-library "Run on everything" use case).

### Where it plugs in

1. **Media Library (list + grid)**: already exists. Add the count/plan filter above, and the "exact N" rule.
2. **Posts / Pages / Products lists**: one bulk action "Davix H2I" that opens the *same* sidebar. Two kinds of target:
   - *The images of the selected posts* (what exists today, via `Posts\Images::of`);
   - *The posts' text* (SEO title and description, summary, excerpt) for AI writing operations. Results go through the existing "show first, apply on Save" step; with N posts it becomes a review list ("apply to all / pick").
3. **Other tables** (Users, WooCommerce orders...): not needed now. The sidebar takes a list of "items + what kind of input they are", so it can be added later without a redesign.
4. **Bulk tab stays**, renamed "Whole library". It is the only place for "everything not done yet", since that is not a selection.

### Size

Medium. Reuses: sidebar, `OpPanel`, queue, batches, plan gate, Activity. New: the count/type filter function (one pure function, easy to test), the post list bulk entry, and "text of posts" as an input kind.

## 4. Suggested order of work

1. **Bulk sidebar filter (plan + type + count)** and the post-list entry. Safe, visible, and small tests.
2. **Move Create into Generate + redirect old links.** Pure re-registering.
3. **Chained Automatic rules.** Most delicate; do it with tests that run a three-rule chain in copy and replace modes, a failure in step 2, and a retry.
4. **Per-block text actions** in Gutenberg / Elementor / Bricks (the Write tab per element type).

## 5. Decisions needed from you

1. Remove the **Create** tab completely, or keep it hidden as an alias? (Recommended: remove, with redirects.)
2. Keep a small **Write** tab in Generate for text with no post or file? (Recommended: yes.)
3. In an automatic chain, when a step fails: stop the chain, or skip and go on? (Recommended: stop; AI text steps are "optional" and skip.)
4. Should only the **first** chain step be allowed to create a copy? (Recommended: yes.)
5. In the post list: apply AI text to many posts automatically, or always show a review list first? (Recommended: review list, with "apply all".)
6. Keep the old **Bulk** tab for "whole library" runs? (Recommended: yes, renamed.)
