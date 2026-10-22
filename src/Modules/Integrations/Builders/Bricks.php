<?php

namespace DavixWP\Modules\Integrations\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The Davix H2I button in the toolbar of the Bricks builder. */
final class Bricks {

    public static function hooks() {
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 40 );
    }

    public static function assets() {
        if ( ! function_exists( 'bricks_is_builder_main' ) || ! bricks_is_builder_main() || ! Host::allowed() ) {
            return;
        }
        Host::enqueue( 'builder-bricks', array( 'bricks-builder' ) );
    }
}
