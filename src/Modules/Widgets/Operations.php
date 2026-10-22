<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Core\Context;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The operations a widget uses. Each is a friendlier face of one service endpoint (so the plan check, the cost and the History follow that endpoint);
 * the result is kept by Store, not added to the Media Library by the generic path.
 */
final class Operations {

    public static function register( Context $c ) {
        $common = array(
            'group'         => 'widgets',
            'input'         => 'none',
            'file_field'    => 'images',
            'multiple'      => false,
            'accepts'       => array(),
            'store'         => 'custom',
            'store_handler' => array( Store::class, 'handle' ),
            'async'         => false,
            'hidden'        => true,
            'surfaces'      => array( 'widget' ),
            'release'       => '2.2',
        );
        foreach ( array(
            'widget.qr'       => array( 'images.qr', __( 'QR code', 'davix-h2i' ) ),
            'widget.chart'    => array( 'render.chart', __( 'Chart', 'davix-h2i' ) ),
            'widget.ai-image' => array( 'ai.generation.generate', __( 'AI image', 'davix-h2i' ) ),
            'widget.pdf'      => array( 'render.html-to-pdf', __( 'PDF', 'davix-h2i' ) ),
        ) as $id => $info ) {
            $c->add_operation( array_merge( $common, array( 'id' => $id, 'endpoint' => $info[0], 'label' => $info[1] ) ) );
        }
    }
}
