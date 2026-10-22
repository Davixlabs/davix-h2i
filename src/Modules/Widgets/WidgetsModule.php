<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Widgets\Builders\Bricks;
use DavixWP\Modules\Widgets\Builders\Elementor;
use DavixWP\Modules\Widgets\Builders\Gutenberg;
use DavixWP\Modules\Widgets\Rest\Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** QR code, chart, AI image and PDF button for the block editor (and shortcodes). Made once, by pressing Generate; visitors only see the stored file. */
final class WidgetsModule extends Module {

    public function register( Context $c ) {
        Operations::register( $c );
        $c->add_rest( array( new Routes(), 'register' ) );
        $c->add_rest( array( Pdf::class, 'register_routes' ) );

        add_action( 'init', array( Shortcodes::class, 'register' ) );
        add_action( 'wp_enqueue_scripts', array( Render::class, 'assets' ) );
        add_action( 'davix_h2i_prune', array( Pdf::class, 'prune' ) );
        Gutenberg::hooks();
        Elementor::hooks();
        Bricks::hooks();
    }
}
