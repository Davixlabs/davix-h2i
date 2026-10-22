<?php

namespace DavixWP\Modules\Presets;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Presets\Admin\Page;
use DavixWP\Modules\Presets\Rest\Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PresetsModule extends Module {

    public function register( Context $c ) {
        $c->add_tab(
            array(
                'id'         => 'setup',
                'label'      => __( 'Quick setup', 'davix-h2i' ),
                'icon'       => 'dashicons-superhero',
                'group'      => 'work',
                'order'      => 6,
                'capability' => 'manage_options',
                'desc'       => __( 'Set up the most useful automatic rules with one click', 'davix-h2i' ),
                'render'     => array( Page::class, 'render' ),
            )
        );
        $c->add_assets(
            'davix-h2i-presets',
            array(
                'css'     => array(),
                'js'      => array( 'modules/presets/presets' ),
                'screens' => array( 'tab:setup' ),
            )
        );
        $c->add_rest( array( new Routes(), 'register' ) );
    }
}
