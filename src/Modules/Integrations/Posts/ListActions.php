<?php

namespace DavixWP\Modules\Integrations\Posts;

use DavixWP\Admin\Shell;
use DavixWP\Connection\KeyStore;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The bulk action of the Posts, Pages and Products lists: opens the Davix H2I sidebar on the ticked items (post-list.js does it, nothing is sent from the server). */
final class ListActions {
    const OPEN = 'davix_h2i_open';

    public static function hooks() {
        add_action( 'admin_init', array( __CLASS__, 'attach' ) );
    }

    public static function attach() {
        if ( ! KeyStore::has() || ! current_user_can( Shell::use_capability() ) ) {
            return;
        }
        foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
            if ( in_array( $type, array( 'attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles' ), true ) ) {
                continue;
            }
            add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'offer' ) );
        }
    }

    public static function offer( $actions ) {
        $actions[ self::OPEN ] = __( 'Davix H2I', 'davix-h2i' );
        return $actions;
    }
}
