# Architecture

```
davix-h2i/
├─ davix-h2i.php            bootstrap only
├─ uninstall.php  readme.txt
├─ src/                     PHP, namespace DavixWP\
│  ├─ Core/                 Plugin, Context (registries), ModuleLoader, Options, Services, Installer, CoreSettings
│  ├─ Connection/           KeyStore, WpTransport, ClientFactory, ErrorMapper, ConnectionTester
│  ├─ Capabilities/         LimitsService, CapabilityGate (the plan decides what shows)
│  ├─ Operations/           Contract (reads the SDK contract), Definition, Executor
│  ├─ Jobs/                 Queue (table), Worker (cron)
│  ├─ Media/                AttachmentWriter, BackupStore, StateMarker, TextWriter, ResultFetcher, Selector, Guard
│  ├─ History/              Repository (the plugin-only history table)
│  ├─ Admin/                Shell, Assets (only place that enqueues), Drawer, Ui, Components/OpPanel
│  ├─ Rest/                 Api helper, CoreRoutes
│  ├─ Cli/                  BaseCommand, Commands
│  ├─ Support/              Logger
│  └─ Modules/<Name>/       one folder per feature (manifest + <Name>Module.php + its pages, routes, hooks)
├─ assets/
│  ├─ css/core, css/kit, css/modules/<module>
│  ├─ js/core, js/kit, js/modules/<module>, js/editor
│  └─ image/logo           the same logo files the app uses
├─ vendor/davix-h2i-sdk/    the PHP SDK, exactly as the app publishes it
├─ bin/                     update-sdk.js, check-architecture.php
├─ tests/                   integration (fake client) and e2e (live service)
└─ docs/
```

## Modules

`Dashboard, Setup (the setup wizard), Bulk (WP-CLI only), Automation, Account, Images, Delivery, Analyze, Ai, Render, Pdf, Documents, Generators, Activity, History, Library, Notify, Settings, Help`. A module extends `Core\Module` and in `register( Context $c )` adds what it owns: operations, tabs, sub-tabs, drawer tabs, settings sections, REST routes, CLI commands, assets and hooks. The core never names a module; it only reads the Context. A module may use the core services but never another module (a sub-tab can be added to another module's tab by id, through the registry).

## Where each kind of work lives

A module registers the same action in up to three places: the **Media Library sidebar** (`add_drawer_tab`, kind `ops`: the actions of the module that fit every chosen file; the Image tab is the exception, it shows the chips), the **Automatic** rules (`add_auto_action`: the actions that may run on a new upload) and, for actions that start from nothing (no file and no text to work on), a drawer tab with a `create` list: the sidebar that **Generate** opens. An action that needs a file or a text never goes in a `create` list (a test checks it); it lives in the sidebar of that file, post or element. The sidebar of a list lists only the actions that fit the number of ticked items on the plan (`Dvx.config.opBatch` and the plan's files per call).

`Core\AutoRules` is the one engine for automatic work: a single option (`davix_h2i_auto`, a list of rules), a single `wp_generate_attachment_metadata` hook, and `Rest\AutoRoutes` + `Admin\Components\AutoPanel` + `assets/js/core/auto.js` for the screen. A rule is an action id, file types, a smallest size, whether files this plugin made are included, replace-or-copy, and the action's own settings. Several image steps in one rule become one pipeline call. Rules of earlier versions (a switch per module) are moved into rules once (`AutoRules::maybe_migrate`).

## What 2.2 added

- **Automation** is the one Automatic tab: it lists every automatic action any module registered (`Context::auto_actions()`). The old Images, PDF and H2I Render tabs only held rules and now redirect to it (`davix_h2i_tab_alias`).
- **Delivery** makes WebP/AVIF copies through the service's responsive-sizes endpoint (one call per image: every size, every format), stores them next to the files (`Sidecars`, store `custom`) and serves them as `picture` elements (`Serve`, on `wp_content_img_tag`, `post_thumbnail_html`, `wp_get_attachment_image`).
- **Bulk** has no screen: working on many files or posts is the sidebar of the Media Library and of the post lists. What remains is `wp davix bulk`, which walks the library in id order with one indexed query (`Scope`), keeps a plan per run (`Plans`: what, which files, how far) and feeds the queue in chunks with a cap on what waits; the queue's minute tick keeps plans moving.
- **Results wait for the person.** `Operations\ResultCheck` checks every result (not an error, a readable file, a text with words), then the sidebar shows it (text: what is there now next to the suggestion) and saving reads every field back (`TextWriter::snapshot/changes`, `Posts\Fields`). Only the automatic rules (`Executor::UNATTENDED`) apply on their own, and only into empty fields. The rules of an upload run as a chain (`Jobs\Chain`): the result of a step is the file the next one works on, a failed step is skipped with the last good result, and History, the log and a notice report every step.
- **Presets** apply ready-made rule lists through `AutoRules::save`. **Notify** listens to `davix_h2i_queue_paused`, `davix_h2i_limits_loaded`, `davix_h2i_bulk_done` and `davix_h2i_operation_finished` and sends email, a notice and signed webhooks.

## The shell: the same in every Davix plugin, and no page loads between screens

- **Sidebar and sub-tabs** use the shared stylesheets `assets/css/core/davix-shell.css` and `davix-subtabs.css`, copied byte for byte from the Davix AI Engine (the reference; change them in every plugin or in none). Wide screens: full sidebar or icon rail with the hamburger (remembered). 783-960 px: icon rail, the hamburger opens the full sidebar. 782 px and below: a horizontal, scrollable tab bar whose active tab is brought to the middle, as in the sub-tab strips (`core/tabs.js`). The Work / Manage / Account labels are this plugin's own addition (`core/data.css`).
- **Opening a tab or sub-tab does not reload the page** (`core/spa.js`). The next screen is fetched (and fetched ahead: when the pointer or a finger comes near a link, and, once the page is quiet, every screen of the sidebar one at a time), its content replaces the current one, the address and history are updated, and the CSS and JS files that screen needs are loaded the first time. Back and forward work. Anything unexpected falls back to a normal page load.
- **Scripts need no code for this.** Every function given to `Dvx.ready` is kept and runs again after each swap, on the new content; what it attached outside the content (document, window, shell) is removed first, so nothing is attached twice. A script that must run once uses `Dvx.boot`. A polling loop compares `Dvx.gen()` with the value it started with and stops when it changed. Saving or running anything (`Dvx.api` with a non-GET method) empties the cache of fetched screens.

## Brand colours

The brand blue and pink are swapped on purpose: `--dvs-blue` (and its light, dark, shadow and border shades) holds the pink, `--dvs-pink` holds the blue, in `core/tokens.css` and `kit/tokens.css`, and the colours spelled out in the stylesheets follow. The two shared shell files (`davix-shell.css`, `davix-subtabs.css`) stay byte-identical to the other Davix plugins, so `core/davix-brand-swap.css` repeats only their blue and pink declarations, swapped. Do not run the swap twice.

## One request, end to end

1. A screen, the drawer, an upload hook, a bulk run or WP-CLI asks `Operations\Executor` to run an operation for an attachment.
2. `CapabilityGate` checks the plan (data from `GET /v1/limits` and `/v1/ai/capabilities`, cached). A locked operation never reaches the network.
3. The call goes through the SDK client (`ClientFactory`, with `WpTransport`), with an idempotency key so a retry is never charged twice.
4. The result becomes WordPress content: replace (with backup), copy, new media, or text written by policy (`Media/*`). Optimization never keeps a larger file.
5. One row is written to History (`History\Repository`). Only the Executor writes it, which is why History shows only what the plugin did.

Uploads only add a row to the queue (`Jobs\Queue`). `Jobs\Worker` runs from WP-Cron, honours rate limits, pauses on a used-up allowance, and can hand large jobs to the service (`async`) and poll them.

## Rules that are checked

`php bin/check-architecture.php` fails when: CSS or JS is outside `assets/css` or `assets/js`; a logo is outside `assets/image/logo`; a module uses another module; the core names a module; inline `<style>` or `<script>` is in PHP; a module lists an operation that is not in the SDK contract; or the set of operations differs from the agreed 43.

## Data

| Where | What |
|---|---|
| Options `davix_h2i_<section>` | connection, runtime, auto (the rules), images and pdf (what happens to a replaced file), ai, render (never autoloaded) |
| Option `davix_h2i_key` | the encrypted key (libsodium) |
| Table `davix_h2i_jobs` | the queue |
| Table `davix_h2i_history` | the plugin-only history |
| Post meta `_davix_h2i_state`, `_backup`, `_generated`, `_source`, `_tags`, `_seo`, `_flags` | what was done to an attachment |
| Uploads `davix-h2i/` | backups and the debug log (protected) |
| Transients | plan data, usage, library counts |

## What 2.3 added

- **Where a file came from**: `Core\UploadOrigin` reads the request while a file is added (`add_attachment`) and keeps `_davix_h2i_origin` (source, post id and type, builder, role, user). `of()` follows `_davix_h2i_source` so a copy has the origin of its original. The filter `davix_h2i_upload_origin` changes it, `davix_h2i_upload_sources` adds sources.
- **Conditions**: `Core\AutoConditions` holds the "where from" and "only if" part of a rule (`from`, `from_types`, `only`, `stop`, `recipe`, `name`): `sanitize()`, `check()` (true, or the reason as a sentence) and `describe()`. `AutoRules::plan_for()` calls it at each rule's turn, `AutoRules::upload_rule_ids()` uses `stop`, and `AutoRules::explain()` is the test box (the same decisions, nothing queued).
- **Recipes and starters**: `Core\Recipes` (option `davix_h2i_recipes`, ids `rcp_...` so they never collide with a rule id) and `Core\Starters` (ordinary rules marked with the origin `starter-<id>`). `Modules/Recipes` has the Library sub-tab and the sidebar tab; `Modules/Automation` has the Starters sub-tab.
- **More tools**: `Modules/Tools/catalog.php` lists the tools, one line each; the file field, the settings and the options come from the contract, so the module needs no code for a new tool. The architecture check reads the same catalog.
- **Other plugins**: `Support\Compat` (optimizers, CDNs, cloud storage), `Support\Privacy` (policy text), the setting `runtime.visitor_uploads`.
- **The contract is read one endpoint at a time** (`Operations\Contract`): positions in `contract.json` are found once and kept in the option `davix_h2i_contract_idx`.
- **Agents**: `Support\AgentCapabilities` merges the actions of the filter `davix_h2i_agent_actions` (the Bulk module adds its own); the recipe, starter and test abilities are in the class.
