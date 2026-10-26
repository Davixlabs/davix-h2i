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
        Api::route( '/presets/(?P<id>[a-z_]+)/check', 'GET', array( $this, 'check' ), 'manage' );
    }

    public function remove( \WP_REST_Request $r ) {
        $res = Applier::remove( (string) $r->get_param( 'id' ) );
        return is_wp_error( $res ) ? $res : array_merge( array( 'ok' => true ), $res );
    }

    /** The rules that are on and are not part of the setup: the person decides what happens to them before it goes in. */
    public function check( \WP_REST_Request $r ) {
        $others = Applier::others( (string) $r->get_param( 'id' ) );
        return array( 'others' => $others, 'count' => count( $others ) );
    }

    public function apply( \WP_REST_Request $r ) {
        $mode = (string) $r->get_param( 'mode' );
        $mode = in_array( $mode, array( Applier::ADD, Applier::DISABLE, Applier::REPLACE ), true ) ? $mode : Applier::ADD;
        $res  = Applier::apply( (string) $r->get_param( 'id' ), $mode );
        return is_wp_error( $res ) ? $res : array_merge( array( 'ok' => true ), $res );
    }
}
