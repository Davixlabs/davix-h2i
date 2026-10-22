<?php

namespace DavixWP\Modules\Integrations\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The Davix H2I button in the top bar of the Elementor editor. */
final class Elementor {

    public static function hooks() {
        add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'assets' ) );
    }

    public static function assets() {
        if ( ! Host::allowed() ) {
            return;
        }
        Host::enqueue( 'builder-elementor', array( 'elementor-editor' ) );
    }
}
