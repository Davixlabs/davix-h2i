<?php

namespace DavixWP\Modules\Setup\Rest;

use DavixWP\Modules\Setup\Applier;
use DavixWP\Modules\Setup\Plan;
use DavixWP\Modules\Setup\State;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/setup/state', 'GET', array( $this, 'state' ), 'manage' );
        Api::route( '/setup/state', 'POST', array( $this, 'save' ), 'manage' );
        Api::route( '/setup/review', 'POST', array( $this, 'review' ), 'manage' );
        Api::route( '/setup/finish', 'POST', array( $this, 'finish' ), 'manage' );
        Api::route( '/setup/skip', 'POST', array( $this, 'skip' ), 'manage' );
    }

    private static function answers( \WP_REST_Request $r ) {
        $given = $r->get_param( 'answers' );
        return Plan::answers( State::clean( is_array( $given ) ? $given : array() ) );
    }

    public function state() {
        $s = State::get();
        return array( 'status' => $s['status'], 'step' => $s['step'], 'answers' => Plan::answers( $s['answers'] ) );
    }

    /** Remembers the step and the answers, so the person can leave and come back. */
    public function save( \WP_REST_Request $r ) {
        $s = State::save( (int) $r->get_param( 'step' ), self::answers( $r ) );
        return array( 'ok' => true, 'status' => $s['status'] );
    }

    /** What will be made, and the rules that are already on: shown on the last step, before anything changes. */
    public function review( \WP_REST_Request $r ) {
        $plan = Plan::build( self::answers( $r ) );
        return array( 'rules' => Applier::describe( $plan['rules'] ), 'others' => Applier::others() );
    }

    public function finish( \WP_REST_Request $r ) {
        $plan = Plan::build( self::answers( $r ) );
        $mode = (string) $r->get_param( 'mode' );
        $mode = in_array( $mode, array( Applier::ADD, Applier::DISABLE, Applier::REPLACE ), true ) ? $mode : Applier::ADD;
        $res  = Applier::apply( $plan, $mode );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        State::finish( $plan['answers'] );
        return array_merge( array( 'ok' => true ), $res );
    }

    public function skip() {
        $s = State::get();
        State::finish( $s['answers'], true );
        return array( 'ok' => true );
    }
}
