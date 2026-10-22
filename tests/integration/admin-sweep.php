<?php
/**
 * Renders every screen of the plugin as an administrator, with every PHP notice, warning and deprecation switched on, and checks that the files each
 * screen asks the browser for exist. Fails on anything the plugin (or WordPress, on the plugin's behalf) reports.
 *
 *   wp eval-file wp-content/plugins/davix-h2i/tests/integration/admin-sweep.php
 *
 * The site needs a saved key (any value works: the plan data is faked, so nothing is sent anywhere).
 */

use DavixWP\Admin\Assets;
use DavixWP\Admin\Shell;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Core\Services;

error_reporting( E_ALL );
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen( 'toplevel_page_davix-h2i' );

LimitsService::set_snapshot(
    array(
        'plan'      => array( 'slug' => 'test', 'name' => 'Test', 'unit' => 'files' ),
        'allowance' => array( 'unit' => 'files', 'total' => 1000, 'used' => 850, 'overage' => 'block' ),
        'endpoints' => array(),
    ),
    array( 'features_by_family' => array() )
);

$problems = array();
$handler  = function ( $no, $str, $file, $line ) use ( &$problems ) {
    $dir = str_replace( '\\', '/', DAVIX_H2I_DIR );
    $f   = str_replace( '\\', '/', (string) $file );
    if ( 0 === strpos( $f, $dir ) || false !== strpos( $str, 'davix-h2i' ) ) {
        $problems[] = $str . ' (' . substr( $f, strlen( $dir ) ) . ':' . $line . ')';
    }
    return true;
};
set_error_handler( $handler ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions

$pass     = 0;
$fail     = 0;
$context  = Services::get( 'context' );
$shell    = new Shell( $context );
$assets   = new Assets( $context );
$base_url = DAVIX_H2I_URL;
$screens  = 0;

foreach ( $context->tabs() as $tab_id => $tab ) {
    $subs  = array_keys( $context->subtabs( $tab_id ) );
    $views = $subs ? $subs : array( '' );
    foreach ( $views as $sub ) {
        $_GET = array( 'page' => 'davix-h2i', 'tab' => $tab_id );
        if ( '' !== $sub ) {
            $_GET['subtab'] = $sub;
        }
        $label = $tab_id . ( '' !== $sub ? '/' . $sub : '' );
        $before = count( $problems );
        ob_start();
        try {
            $shell->render();
            $html = ob_get_clean();
        } catch ( \Throwable $e ) {
            ob_end_clean();
            $html = '';
            $problems[] = 'EXCEPTION on ' . $label . ': ' . $e->getMessage();
        }
        $ok = strlen( $html ) > 500 && false !== strpos( $html, 'davix-admin' ) && false === stripos( $html, 'Fatal error' ) && false === stripos( $html, 'Stack trace' );

        // the files this screen asks the browser for
        wp_scripts()->queue = array();
        wp_styles()->queue  = array();
        $assets->enqueue( 'toplevel_page_davix-h2i' );
        $missing = array();
        foreach ( array_merge( wp_scripts()->queue, wp_styles()->queue ) as $handle ) {
            $reg = isset( wp_scripts()->registered[ $handle ] ) ? wp_scripts()->registered[ $handle ] : ( isset( wp_styles()->registered[ $handle ] ) ? wp_styles()->registered[ $handle ] : null );
            if ( $reg && is_string( $reg->src ) && 0 === strpos( $reg->src, $base_url ) ) {
                $path = DAVIX_H2I_DIR . ltrim( strtok( substr( $reg->src, strlen( $base_url ) ), '?' ), '/' );
                if ( ! is_file( $path ) ) {
                    $missing[] = $reg->src;
                }
            }
        }
        $screens++;
        if ( $ok && ! $missing && count( $problems ) === $before ) {
            $pass++;
        } else {
            $fail++;
            echo 'FAIL: ' . $label . ( $ok ? '' : ' (did not render)' ) . ( $missing ? ' missing files: ' . implode( ', ', $missing ) : '' ) . "\n";
        }
    }
}

// the Media Library drawer and the block editor sidebar ask for their own files
foreach ( array( 'upload.php', 'post.php' ) as $hook ) {
    wp_scripts()->queue = array();
    $assets->enqueue( $hook );
    foreach ( wp_scripts()->queue as $handle ) {
        $reg = wp_scripts()->registered[ $handle ];
        if ( is_string( $reg->src ) && 0 === strpos( $reg->src, $base_url ) && ! is_file( DAVIX_H2I_DIR . ltrim( strtok( substr( $reg->src, strlen( $base_url ) ), '?' ), '/' ) ) ) {
            $fail++;
            echo 'FAIL: missing file on ' . $hook . ': ' . $reg->src . "\n";
        }
    }
}

restore_error_handler();
foreach ( array_unique( $problems ) as $p ) {
    echo 'PROBLEM: ' . $p . "\n";
    $fail++;
}
LimitsService::flush();
echo "\n$screens screens, $pass clean, $fail problems\n";
if ( $fail ) {
    exit( 1 );
}
