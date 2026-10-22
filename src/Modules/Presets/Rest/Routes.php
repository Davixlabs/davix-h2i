<?php

namespace DavixWP\Modules\Presets\Rest;

use DavixWP\Modules\Presets\Applier;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/presets/(?P<id>[a-z_]+)/apply', 'POST', array( $this, 'apply' ), 'manage' );
        Api::route( '/presets/(?P<id>[a-z_]+)/remove', 'POST', array( $this, 'remove' ), 'manage' );
    }

    public function remove( \WP_REST_Request $r ) {
        $res = Applier::remove( (string) $r->get_param( 'id' ) );
        return is_wp_error( $res ) ? $res : array_merge( array( 'ok' => true ), $res );
    }

    public function apply( \WP_REST_Request $r ) {
        $res = Applier::apply( (string) $r->get_param( 'id' ) );
        return is_wp_error( $res ) ? $res : array_merge( array( 'ok' => true ), $res );
    }
}
