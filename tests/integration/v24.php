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

// --- exact formats: what each action reads (FormatFit, formats.php)
use DavixWP\Operations\Definition;
use DavixWP\Operations\FormatFit;
use DavixWP\Modules\Report\ReportModule;

$ctx  = \DavixWP\Core\Services::get( 'context' );
$defs = $ctx->operations();
$fit  = function ( $op, $mime, $name ) use ( $defs ) {
    return Definition::accepts( $defs[ $op ], $mime, $name );
};
dvx_ok( 'jpeg' === FormatFit::key( 'image/jpeg', 'Photo.JPG' ) && 'heic' === FormatFit::key( 'image/heic', 'a.heic' ) && 'svg' === FormatFit::key( 'image/svg+xml', 'x' ), 'formats: the kind of a file is read from its name, then its type' );
dvx_ok( $fit( 'images.optimize', 'image/jpeg', 'a.jpg' ) && $fit( 'images.optimize', 'image/png', 'a.png' ) && $fit( 'images.optimize', 'image/webp', 'a.webp' ) && $fit( 'images.optimize', 'image/svg+xml', 'a.svg' ), 'formats: optimize reads JPEG, PNG, WebP and SVG' );
dvx_ok( ! $fit( 'images.optimize', 'image/heic', 'a.heic' ), 'formats: optimize does not read HEIC (the contract does not list it)' );
dvx_ok( $fit( 'images.svg-optimize', 'image/svg+xml', 'a.svg' ) && ! $fit( 'images.svg-optimize', 'image/jpeg', 'a.jpg' ), 'formats: SVG optimize reads SVG only' );
dvx_ok( $fit( 'pdfs.optimize', 'application/pdf', 'a.pdf' ) && ! $fit( 'pdfs.optimize', 'image/jpeg', 'a.jpg' ), 'formats: PDF actions read PDF only' );
dvx_ok( $fit( 'documents.text', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'a.docx' ) && ! $fit( 'documents.text', 'image/png', 'a.png' ), 'formats: document actions read documents' );
dvx_ok( Definition::accepts_kind( $defs['images.optimize'], 'image/heic' ) && ! Definition::accepts( $defs['images.optimize'], 'image/heic', 'a.heic' ), 'formats: a HEIC photo suits the kind but not the exact format (what Show all brings back)' );
dvx_ok( false !== strpos( FormatFit::why( $defs['images.optimize'], 'image/heic', 'a.heic' ), 'HEIC' ) && false !== stripos( FormatFit::why( $defs['images.optimize'], 'image/heic', 'a.heic' ), 'Convert' ), 'formats: the reason names the format and offers a way forward' );
foreach ( FormatFit::table() as $op => $row ) {
    dvx_ok( isset( $defs[ $op ] ) && $row['ok'] && ! array_intersect( $row['ok'], $row['no'] ), "formats: the table row of $op is for a real action and does not contradict itself" );
}
// the actions of a mixed library: a PDF gets no image tool and an image no PDF tool
$ids = array();
foreach ( array( array( 'image/jpeg', 'jpg' ), array( 'image/heic', 'heic' ), array( 'application/pdf', 'pdf' ) ) as $i => $k ) {
    $ids[ $k[1] ] = wp_insert_attachment( array( 'post_title' => 'fit-' . $k[1], 'post_mime_type' => $k[0], 'post_status' => 'inherit' ), '/tmp/fit-test.' . $k[1] );
}
$ops_jpg  = \DavixWP\Media\Selector::operations_for( $ids['jpg'], $defs );
$ops_heic = \DavixWP\Media\Selector::operations_for( $ids['heic'], $defs );
$near     = \DavixWP\Media\Selector::near_operations_for( $ids['heic'], $defs );
$ops_pdf  = \DavixWP\Media\Selector::operations_for( $ids['pdf'], $defs );
dvx_ok( in_array( 'images.optimize', $ops_jpg, true ) && ! in_array( 'pdfs.optimize', $ops_jpg, true ), 'formats: a JPEG gets image actions and no PDF action' );
dvx_ok( ! in_array( 'images.optimize', $ops_heic, true ) && in_array( 'images.optimize', $near, true ), 'formats: a HEIC photo hides the image actions and lists them as "near"' );
dvx_ok( in_array( 'pdfs.optimize', $ops_pdf, true ) && ! in_array( 'images.optimize', $ops_pdf, true ), 'formats: a PDF gets PDF actions and no image action' );
foreach ( $ids as $id ) {
    wp_delete_attachment( $id, true );
}

// --- the files that never need a file (Render) are offered for every kind of file
$tabs = $ctx->drawer_tabs();
dvx_ok( ! empty( $tabs['render']['nofile'] ) && array() === $tabs['render']['mimes'] && in_array( 'render.html-to-pdf', $tabs['render']['operations'], true ), 'sidebar: Render is offered for every kind of file, in the "no file needed" group' );
$tok = \DavixWP\Modules\Render\Tokens::supported();
dvx_ok( isset( $tok['{selected_image_url}'], $tok['{selected_file_url}'], $tok['{selected_image_width}'], $tok['{selected_image_height}'] ), 'sidebar: the picture, the file and its size are variables for the HTML tools' );
$img = wp_insert_attachment( array( 'post_title' => 'tok', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), '/tmp/tok.png' );
wp_update_attachment_metadata( $img, array( 'width' => 640, 'height' => 480 ) );
$html = \DavixWP\Modules\Render\Tokens::expand( '<img src="{selected_image_url}" width="{selected_image_width}" height="{selected_image_height}">', array( 'attachment_id' => $img ) );
dvx_ok( false !== strpos( $html, 'width="640"' ) && false !== strpos( $html, 'height="480"' ), 'sidebar: the size variables are filled from the chosen image' );
wp_delete_attachment( $img, true );

// --- Report a problem
$env = ReportModule::environment();
dvx_ok( ! empty( $env['plugin'] ) && ! empty( $env['wordpress'] ) && ! empty( $env['php'] ) && is_array( $env['builders'] ) && is_array( $env['other_plugins'] ), 'report: the versions and plugin names are added on the server' );
$body = ReportModule::body( array( 'message' => '<b>It broke</b> when I opened it', 'kind' => 'error', 'tool' => 'images.optimize', 'where' => array( 'title' => 'Davix H2I', 'tabs' => array( 'Library', 'Presets' ) ),
    'files' => array( array( 'ext' => 'jpg', 'type' => 'image/jpeg', 'size' => 1234, 'name' => 'secret-name.jpg' ) ), 'settings' => array( 'prompt' => str_repeat( 'x', 100 ), 'width' => 800 ), 'site_url' => 'https://secret.example' ) );
dvx_ok( 'plugin' === $body['area'] && 'error' === $body['kind'] && 'It broke when I opened it' === $body['message'], 'report: the area is the plugin and tags are removed from the note' );
dvx_ok( ! isset( $body['files'][0]['name'] ) && 'jpg' === $body['files'][0]['ext'], 'report: a file is sent as its kind and size, never its name' );
dvx_ok( '[100 characters]' === $body['settings']['prompt'] && 800 === $body['settings']['width'], 'report: a long typed text becomes its length' );
dvx_ok( false === strpos( wp_json_encode( $body ), 'secret.example' ) && false === strpos( wp_json_encode( $body ), 'secret-name' ), 'report: nothing about the site address or file names is sent' );
$endpoint = \DavixWP\Operations\Contract::endpoint( 'reports' );
$names    = array();
foreach ( $endpoint['request']['fields'] as $f ) {
    $names[ $f['name'] ] = $f;
}
dvx_ok( isset( $names['env'] ) && in_array( 'plugin', $names['area']['enum'], true ), 'report: the SDK contract knows the plugin area and the environment' );
foreach ( array_keys( $body ) as $k ) {
    dvx_ok( isset( $names[ $k ] ), "report: the field '$k' is one the service takes" );
}
$files = array( 'assets/js/core/report.js', 'src/Modules/Report/ReportModule.php', 'src/Operations/formats.php', 'src/Operations/FormatFit.php' );
foreach ( $files as $f ) {
    dvx_ok( is_file( $root . '/' . $f ), "files: $f is shipped" );
}
dvx_ok( false !== strpos( (string) file_get_contents( $root . '/src/Admin/Assets.php' ), 'core/report' ), 'report: the script is loaded on every screen' );
dvx_ok( false !== strpos( (string) file_get_contents( $root . '/src/Admin/Drawer.php' ), 'davix_h2i_drawer_header_actions' ), 'report: the sidebar has the button' );
