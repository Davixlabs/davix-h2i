# Testing

| Layer | File | Needs | What it proves |
|---|---|---|---|
| Rules | `php bin/check-architecture.php` | PHP only | Folder rules, module isolation, the 43 agreed operations, operations exist in the contract |
| Integration | `wp eval-file .../tests/integration/run.php` | WordPress + database | Every operation and form field against the contract; chip pipelines; key store; option sanitizers; plan gate; the result pipeline (replace, backup, restore, copy, never-larger, new media, AI text policies); the queue (pause on quota, rate-limit wait, cancel, retry); uploads never call the network; History |
| Screens | `wp eval-file .../tests/integration/admin-sweep.php` | WordPress + a saved key | Renders every screen as an administrator with every PHP notice on, and checks that every CSS and JS file a screen asks for exists |
| End to end | `wp eval-file .../tests/e2e/sweep.php` | WordPress + a running Davix H2I with a customer key | Runs every operation that does not need an AI provider against the real service |

`tests/integration/v23.php` (run by `run.php`; also alone with `wp eval-file`) covers the place a file came from (every source, the filter, inheritance by copies), the conditions of a rule, "stop after this rule", the test box (also through REST), recipes (saved, used by rules, run by hand, deleted), starters, names, the files of the test box, other plugins and visitor uploads.

`tests/integration/v24.php` (run by `run.php`) also covers the exact formats (what each action reads, what Show all adds), the Render group and tokens, and the report body (no names, no site address). It covers the explained errors (what the mapper hands the card, the shared files and their loading) and the hint marks and examples (every chip setting has a hint, a row with help shows the ? mark and its example).

`tests/integration/v22.php` (run by `run.php`) covers modern formats (settings, copies, serving, stale copies, deleting), Bulk (scopes, chunks, cancel), the setup wizard, Notifications (levels, settings) and the plan gate. The integration test uses a fake client, restores your key, options and history afterwards, and can be run on any site. The end-to-end sweep creates media and History rows.

Local setup used during development: a throwaway WordPress and MariaDB in Docker, the plugin folder mounted, the plugin's hard-coded server address (`DAVIX_H2I_SERVER_URL`) pointing at the app on the host, and a customer key created with the app's own key service.

Notes for a local run: give `wp` more memory than 128 MB when other plugins are heavy (`php -d memory_limit=1024M $(which wp) eval-file ...`), and run it as a user that can write to `wp-content/uploads` (the tests create files). The architecture check needs only PHP: `php bin/check-architecture.php`.
