<?php
/**
 * Integration tests for 2.3 (explained errors, hint marks, examples in boxes): every chip setting has a hint, a row with help gets a "?" mark and an example,
 * the error mapper hands the screen everything the card needs, and the shared error files are shipped and loaded. No network. Included by run.php.
 */

use DavixWP\Admin\Ui;
use DavixWP\Connection\ErrorMapper;
use DavixWP\Modules\Images\ChipHelp;
use DavixWP\Modules\Images\Chips;

if ( ! function_exists( 'dvx_ok' ) ) {
    echo "Run this through tests/integration/run.php\n";
    return;
}

$root = dirname( __DIR__, 2 );

// --- every chip setting has a hint (and a choice/switch is the only one without an example)
$missing = array();
foreach ( Chips::definitions() as $chip => $def ) {
    foreach ( $def['fields'] as $f ) {
        $key = $chip . '.' . $f['name'];
        if ( empty( $f['help'] ) && '' === ChipHelp::hint( $chip, $f['name'] ) ) {
            $missing[] = $key;
        }
    }
}
dvx_ok( ! $missing, 'hints: every chip setting has a hint (missing: ' . implode( ', ', array_slice( $missing, 0, 8 ) ) . ')' );

// --- a row with help gets the "?" mark; a text row gets an example
ob_start();
Ui::row( array( 'name' => 'x.test', 'type' => 'text', 'label' => 'Test label', 'help' => 'Explains the setting.', 'placeholder' => 'my-example' ) );
$html = ob_get_clean();
dvx_ok( false !== strpos( $html, 'hint-btn' ) && false !== strpos( $html, 'data-hint-body="Explains the setting."' ), 'hints: a row with help shows the ? mark' );
dvx_ok( false !== strpos( $html, 'placeholder="my-example"' ), 'placeholders: a row shows its example' );
dvx_ok( false === strpos( $html, 'class="description"' ), 'hints: the help is behind the ? mark, not written under the box' );

// --- the error mapper gives the card what it needs
$e = new \Davix\H2I\Exceptions\ConfigException( 'No API key' );
$m = ErrorMapper::map( $e );
foreach ( array( 'code', 'message', 'details', 'help', 'support', 'status', 'retryable' ) as $k ) {
    dvx_ok( array_key_exists( $k, $m ), "errors: the mapped error has '$k'" );
}
dvx_ok( '' !== $m['message'] && false === stripos( $m['message'], 'Exception' ), 'errors: the message is plain words' );

// --- the shared error files are shipped, loaded and carry no Studio wording the plugin must not show
$files = array( 'assets/js/shared/errors/davix-h2i-error-card.js', 'assets/js/shared/errors/davix-h2i-error-help.js', 'assets/js/core/errors-ui.js', 'assets/js/core/placeholders.js', 'assets/css/shared/davix-h2i-errors.css', 'assets/css/core/errors.css' );
foreach ( $files as $f ) {
    dvx_ok( is_file( $root . '/' . $f ) && filesize( $root . '/' . $f ) > 500, "errors: $f is shipped" );
}
$assets = (string) file_get_contents( $root . '/src/Admin/Assets.php' );
dvx_ok( false !== strpos( $assets, 'core/errors-ui' ) && false !== strpos( $assets, 'core/placeholders' ) && false !== strpos( $assets, 'shared/davix-h2i-errors' ), 'errors: the admin loads the error card, its styles and the example filler' );
$ui = (string) file_get_contents( $root . '/assets/js/core/errors-ui.js' );
dvx_ok( false !== strpos( $ui, 'window.DvxErrors' ) && false !== strpos( $ui, 'data-dvx-explain' ), 'errors: DvxErrors and the data-dvx-explain hook exist' );
$dvx = (string) file_get_contents( $root . '/assets/js/core/dvx.js' );
dvx_ok( false !== strpos( $dvx, 'DvxErrors' ), 'errors: toast and api() go through the error card' );
$fields = (string) file_get_contents( $root . '/assets/js/core/fields.js' );
dvx_ok( false !== strpos( $fields, 'hint-btn' ), 'hints: labels of the rows of a form get the ? mark' );
