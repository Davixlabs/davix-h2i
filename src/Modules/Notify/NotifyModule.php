<?php

namespace DavixWP\Modules\Notify;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Notify\Admin\Page;
use DavixWP\Modules\Notify\Rest\Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class NotifyModule extends Module {

    public function register( Context $c ) {
        Settings::register();
        $c->add_subtab(
            'settings',
            array(
                'id'     => 'notifications',
                'label'  => __( 'Notifications', 'davix-h2i' ),
                'order'  => 15,
                'render' => array( Page::class, 'render' ),
            )
        );
        $c->add_assets(
            'davix-h2i-notify',
            array(
                'css'     => array(),
                'js'      => array( 'modules/notify/notify' ),
                'screens' => array( 'tab:settings' ),
            )
        );
        $c->add_rest( array( new Routes(), 'register' ) );
        Events::hooks();
        Banner::hooks();
    }
}
