<?php

namespace DavixWP\Modules\Bulk;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Bulk\Admin\Page;
use DavixWP\Modules\Bulk\Rest\Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class BulkModule extends Module {

    public function register( Context $c ) {
        $c->add_tab(
            array(
                'id'         => 'bulk',
                'label'      => __( 'Bulk', 'davix-h2i' ),
                'icon'       => 'dashicons-images-alt2',
                'group'      => 'work',
                'order'      => 7,
                'capability' => 'manage_options',
                'desc'       => __( 'Do one thing to all the files you already have', 'davix-h2i' ),
                'render'     => array( Page::class, 'render' ),
            )
        );
        $c->add_assets(
            'davix-h2i-bulk',
            array(
                'css'     => array( 'modules/bulk/bulk' ),
                'js'      => array( 'modules/bulk/bulk' ),
                'screens' => array( 'tab:bulk' ),
            )
        );
        $c->add_rest( array( new Routes(), 'register' ) );
        $c->add_cli( 'bulk', Cli\BulkCommand::class );
        add_action( 'davix_h2i_run_queue', array( Plans::class, 'tick' ), 20 );
    }
}
