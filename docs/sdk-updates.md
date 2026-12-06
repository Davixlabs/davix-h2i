# Updating the SDK

The plugin uses the Davix H2I PHP SDK **exactly as the app publishes it**. Nothing is copied by hand, scoped or edited, and it does not matter that the SDK covers more endpoints than the plugin uses.

```bash
node bin/update-sdk.js            # copies ../Davix-h2i-app/sdk/php into vendor/davix-h2i-sdk
node bin/update-sdk.js /path/to/sdk/php   # or from another folder
```

That replaces `vendor/davix-h2i-sdk` (source, bundled contract, resources) and writes its version into `vendor/davix-h2i-sdk/VERSION`. Then:

```bash
php bin/check-architecture.php    # fails if the new contract dropped an operation the plugin uses
wp eval-file wp-content/plugins/davix-h2i/tests/integration/run.php
```

What picks up the new SDK automatically: the plan-aware screens (they read `/v1/limits`), the option forms of every operation (built from the contract's field list), and the operation checks. New endpoints do not appear in the plugin until a module adds an operation for them (see developer.md).

If another plugin on the same site already loaded the Davix H2I SDK, that copy is used instead.

## The contract is read one endpoint at a time
`contract.json` is several megabytes (388 endpoints in contract 3.0.0). Decoding all of it costs about 30 MB of PHP memory on every request, which is too much on a 128 MB host. `Operations\Contract` therefore finds the position of every endpoint inside the file once (and keeps the list in the option `davix_h2i_contract_idx`, not autoloaded) and decodes only the endpoints it is asked for. Replacing the SDK folder changes the file, so the positions are found again by themselves. If the file is ever written in a shape the finder does not know, it falls back to reading everything, as before. The SDK client decodes its own copy of the contract only when it makes a call.

## Where the SDK comes from in this workspace
`node bin/update-sdk.js "../../Davix H2I App/Davix-h2i-app/sdk/php"` (the default path assumes the app is next to the plugin). Last update: SDK 1.3.0, contract 3.0.0, 388 endpoints (it was 210).
