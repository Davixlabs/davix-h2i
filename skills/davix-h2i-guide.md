---
name: Davix H2I - full guide for the Agent
description: What Davix H2I is, where every setting lives, which tools exist and how to optimize media, run bulk work, set up automatic rules and fix problems.
kind: skill
type: general
modules: agent
keywords: h2i, davix h2i, image, images, optimize, compress, webp, avif, alt text, media library, pdf, watermark, resize, convert, bulk, automatic, queue, background jobs, history, restore original, plan, usage, allowance
tasks: agent
---
Davix H2I - guide for the Agent

WHAT IT IS
Davix H2I sends media files (images, PDFs, documents) and text jobs to the Davix H2I service and puts the result back in WordPress: smaller images, WebP / AVIF copies, resized or watermarked images, alt text and captions written by AI, PDF tools, social cards and more. It works on its own; you reach it through the tools named h2i.* . The screens are under Davix H2I in the admin menu. It needs an API key (Account > Connection). Every action uses the plan's allowance.

WHERE THINGS ARE (tab > sub-tab)
- Overview: status and shortcuts.
- Automatic > Images, PDFs, Other files, Posts, Pages, Products, Templates: rules that run by themselves on new uploads or published posts.
- AI > Settings (language and tone of the writing), Status.
- History: everything it did, with "put the original back".
- Activity > Background jobs (the queue), Review (results waiting for an OK).
- Library > Presets, Templates (saved in the Davix H2I account).
- Account > Connection (the API key), Plan & usage.
- Settings > Performance (timeout, retries, background work), Modern formats (WebP / AVIF for visitors), Notifications, Privacy & data (history, how long originals are kept, who can use it, clean-up), Import / Export.
- Help > Debug Logs.

TOOLS (all named h2i.<tool>)
Read: get_guide, get_status, test_connection, get_usage, list_operations, list_bulk_actions, list_queue, list_history, list_auto_rules, list_library_presets, export_settings, list_settings, preview_settings_changes, get_debug_log_status, read_debug_log.
Change (the person must Confirm): update_settings, cancel_bulk_plan, pause_queue, resume_queue, retry_failed_jobs, cancel_queued_jobs, set_auto_rule_enabled, save_library_preset, set_debug_log.
Dangerous (they change media or spend the allowance; explain first, then Confirm): run_operation, start_bulk_plan, restore_original, add_auto_rule, delete_auto_rule, delete_library_preset, clear_finished_jobs, clear_debug_log.
The API key and the webhook secret are never shown and cannot be set by the Agent: the person enters the key in Account > Connection.

TYPICAL JOBS
- "Is it working?" - h2i.get_status, then h2i.test_connection and h2i.get_usage. No key or a wrong key: tell the person to enter the key in Account > Connection.
- "Make my images smaller" - h2i.list_bulk_actions shows how many files each scope covers. Propose "optimize" with scope "todo" (files not done yet). Say the number of files and that originals are kept for a short time (see runtime.keep_originals). After their Confirm, h2i.start_bulk_plan; follow it with h2i.list_queue and h2i.list_bulk_actions (plans).
- "Do these three images" - h2i.list_operations, then h2i.run_operation with mode "copy" unless they want the original replaced.
- "Do it automatically from now on" - h2i.list_auto_rules, then h2i.add_auto_rule (action, file types, minimum size). Remind them it uses the allowance on every upload. Switch off with h2i.set_auto_rule_enabled.
- "Only for products / only from Elementor / only big photos" - h2i.add_auto_rule with from (media_library, editor, product, elementor, bricks ...), from_types (post, page, product), only (min_w, max_kb, shape, name_has, roles) and stop. Before adding it, h2i.test_auto_rules on a real file and a place says what would run and why not.
- "Set it up for me" - h2i.list_starter_automations, then h2i.add_starter_automation after the Confirm (web-ready pictures, product photos, privacy, smaller PDFs ...).
- "Do the same to these files" - h2i.list_recipes, then h2i.run_recipe (recipes and attachment ids) after the Confirm. Say how many files.
- "Undo it" - h2i.list_history (filter by file), then h2i.restore_original; it works only while the original is still kept.
- "Serve WebP / AVIF to visitors" - settings delivery.serve, delivery.formats, delivery.quality (Settings > Modern formats), then the bulk action "modern" to make the copies.
- "Write alt text" - the bulk action "alt" (or run_operation ai.content.alt-text). The language and tone are in the ai.* settings.
Every settings change: h2i.preview_settings_changes first, tell the person what changes, then h2i.update_settings and wait for the Confirm.

HOW TO FIX A PROBLEM (jobs stay waiting, jobs fail, nothing changes, limits reached)
1. h2i.get_status: connected? queue paused (and why)? failed jobs?
2. h2i.test_connection and h2i.get_usage: a wrong key, an expired plan or a used-up allowance explains most failures. When the allowance is used up the queue pauses by itself; tell the person when it renews and offer h2i.resume_queue afterwards.
3. h2i.list_queue with status "failed": the error_code and error_message say what happened. Fix the cause, then h2i.retry_failed_jobs.
4. Jobs wait forever: background work needs WordPress cron. Check runtime.background and runtime.batch (Settings > Performance); a site with cron disabled needs a real server cron job.
5. Still unclear: h2i.get_debug_log_status; if off, ask to switch it on (h2i.set_debug_log), repeat the action, h2i.read_debug_log with level "error" and "warning". Keys and signed links are never written to the log. Switch it off again afterwards.
6. Explain the cause in plain words and give the exact fix.

RULES
- Never return or ask for the API key or the webhook secret.
- Never run an action on files, start bulk work, add or delete a rule, restore an original or clear jobs unless the person asked for it and confirmed. Always say how many files and which mode (copy keeps the original).
- Use the real ids from the list tools; never guess an id or a setting key.
- After a change prove it: read the setting back, check h2i.list_queue or h2i.list_history for the result.
LIBRARY TEMPLATES
h2i.list_library_templates and h2i.get_library_template (read); h2i.save_library_template (create or replace after a Confirm: name, HTML, CSS, variables written as {name}), h2i.use_library_template (makes one the HTML and CSS of the Render settings), h2i.delete_library_template (dangerous). Presets work the same way with h2i.list_library_presets, save_library_preset and delete_library_preset. They live in the person's Davix H2I account and need a working connection.

NOTE ON ACCESS
Who may use Davix H2I is set in Settings > Privacy & data (setting runtime.access.use), which update_settings can change after a preview and the person's Confirm. Say who gains access (for example "anyone who can upload files" or "administrators only").
