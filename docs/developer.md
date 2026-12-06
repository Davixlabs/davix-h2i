# Developer guide

## Constants (wp-config.php)

| Constant | Meaning |
|---|---|
| `DAVIX_H2I_API_KEY` | The key, so it is not stored in the database |
| `DAVIX_H2I_SERVER_URL` | The service address. Hard-coded in `davix-h2i.php` (local Docker app for now; the live address at release) |

## Filters and actions

| Hook | Purpose |
|---|---|
| `davix_h2i_modules` (filter) | Return the module ids to load |
| `davix_h2i_operation_params` (filter) | Change the parameters of a call: `( $params, $operation_id, $request )` |
| `davix_h2i_base_url` (filter) | Change the service address |
| `davix_h2i_http_args` (filter) | Change the `wp_remote_request` arguments |
| `davix_h2i_operation_finished` (action) | After every operation: `( $outcome, $request )` |
| `davix_h2i_options_updated` (action) | After a settings section is saved |
| `davix_h2i_queue_paused` (action) | The queue was paused: `( $reason )` (`quota`, `auth`, `manual`) |
| `davix_h2i_limits_loaded` (action) | The plan data was read from the service: `( $limits )` |
| `davix_h2i_bulk_done` (action) | A bulk run finished: `( $plan )` |
| `davix_h2i_serve_modern` (filter) | Return false to stop showing WebP/AVIF copies on a page |
| `davix_h2i_tab_alias` (filter) | Map an old tab id to the tab that replaced it |

## REST (namespace `davix-h2i/v2`)

Every route checks a capability (default `upload_files`; settings, connection and clearing need `manage_options`) and the REST nonce. Main routes: `run`, `estimate`, `integrations/posts/context` and `integrations/post/apply` (lists of posts), `presets/{id}/apply`, `notify/*`, `media/info`, `jobs*`, `history*`, `settings/{section}`, `connection/*`, `limits`, `library/*`, `drawer/form`, `images/run-chips`, `render/social-card`, `logs`.

## WP-CLI

```
wp davix verify | limits | queue [run|retry|resume|clear] | history
wp davix optimize <ids|all> [--queue] [--yes]
wp davix alt-text <ids|all> [--queue] [--yes]
wp davix bulk [<action>] [--scope=todo|all|recent|products] [--result=replace|copy] [--dry-run] [--background] [--yes]
```

Like the sidebar, `optimize` and `alt-text` show every result first (a suggestion next to what is there now, or the file that came back) and ask before saving; `--yes` answers for you. Saved text is read back and reported. `--queue` and `bulk` work in the background without a look (the originals are backed up; alt text waits in Activity > Review), so they ask once first.

## Add an operation

1. Make sure the endpoint is in the SDK contract.
2. In the owning module's `module.php` add its id to `operations`.
3. In the module's `register()` call `$c->add_operation( array( 'id' => ..., 'label' => ..., 'group' => ..., 'input' => 'file|optional|none', 'file_field' => ..., 'accepts' => array( 'image/' ), 'store' => 'replace|copy|new|text|none', 'result' => 'files|text|json', 'fields' => array( 'name', ... ) ) )`. Field names are looked up in the contract, so labels, types, enums, limits and defaults come for free.
4. Show it: add its id to the `operations` of a `add_drawer_tab` (the Media Library sidebar; add it to the tab's `create` list only if it needs no file and no text) and, if it may run on new uploads, register it with `add_auto_action`. The form, plan gate, cost line, review, queue, result handling and History all work without more code.
5. Add it to the agreed list in `bin/check-architecture.php` if it is a deliberate addition.

## Operations that keep their result somewhere of their own

An operation with `'store' => 'custom'` and a `store_handler` callable( `$files`, `$request`, `$info` ) gets the files the service returned (fetched to temporary paths; each has `path`, `name`, `mime`, `size`) and keeps them itself, returning the output entries. Nothing is added to the Media Library. `Delivery` uses it to put WebP/AVIF copies next to the images. An operation may also be a friendlier face of another endpoint (`endpoint`, `translate( $params, $request )`); the plan gate then follows that endpoint's entry.

## Add a module

Create `src/Modules/<Name>/module.php` (manifest) and `<Name>Module.php` extending `DavixWP\Core\Module`; put its CSS in `assets/css/modules/<name>/` and JS in `assets/js/modules/<name>/` and register them with `$c->add_assets()`. Run `php bin/check-architecture.php`.

## Add a tool to More tools

Add one line to `src/Modules/Tools/catalog.php`: the contract id, `kind` (image, pdf, doc, ai), `store` (replace, copy, new, none), `label` and `description` in plain words, and optionally `auto => true` (it may run on every upload), `accepts`, `multiple`, `result`. Then add the two words to `strings.php` so they can be translated. The settings come from the contract. A tool whose endpoint is not in the SDK in use is simply not offered. The architecture check and the operation count in `run.php` read the catalog.

## Errors, hints and examples in the interface

- `bin/update-studio.js` copies the app's error files (card, help entries, styles) and the example table from the app into `assets/*/shared/`. Run it after the app changes; never edit those copies.
- `assets/js/core/errors-ui.js` (`window.DvxErrors`) adds the plugin's own help entries and buttons and shows toasts and modals. A server error reaches it through `ErrorMapper::map()` (`WP_Error` data `h2i`). Put `data-dvx-explain="<error code>"` on any element to make it open the card.
- Hints: `Ui::tip()` / `Ui::label_html()` print the ? mark; `Ui::row()` turns `help` into one. Chip settings are explained in `Modules/Images/ChipHelp.php` (the test fails when one is missing).
- Examples: the contract's `placeholder`/`example`, `Options::default_of()`, then `assets/js/core/placeholders.js` fills every empty box left.

## Exact formats, and the probe

`Operations\FormatFit` decides whether an action reads a file's exact format: `src/Operations/formats.php` (what the service answered), then the contract's own list for the action's file field, then the broad kind (`accepts`). `bin/probe-formats.php` builds the table: put sample files in `/tmp/fmt`, run it with `wp eval-file` on a site with a key, and turn `probe.json` into `formats.php` (an action with no usable answer, or one that accepts everything, is left out). `Selector::operations_for()` is what the sidebar shows; `near_operations_for()` is what Show all adds.

## Report a problem

`Modules/Report` sends `POST /v1/reports` through the SDK with `area: plugin` and an `env` block (plugin, WordPress, PHP, builder and optimizer names). `assets/js/core/report.js` builds the box and the place (`DvxDrawer.reportContext()` gives the action and the files' kind and size). Never add a file name, a URL or a typed text.

## Hooks

| Hook | What it does |
|---|---|
| `davix_h2i_upload_origin` (filter) | change the origin read for a new file: `( array $origin, int $attachment_id, array $request )` |
| `davix_h2i_upload_sources` (filter) | add a place to the list a rule can choose from |
| `davix_h2i_known_plugins` (filter) | add a plugin file to the list of optimizers and cloud storage plugins the notes look for: `'dir/plugin.php' => array( 'Name', 'optimizer|cdn|offload' )` |
| `davix_h2i_starter_automations` (filter) | add or change a starter automation |
| `davix_h2i_agent_actions` (filter) | add actions to the abilities of the plugin for AI agents |
| `davix_h2i_setup_state` (filter) | the setup wizard says where it is and whether it is finished (the Help page asks; the Setup module answers) |
