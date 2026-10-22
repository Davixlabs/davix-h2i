<?php

namespace DavixWP\Modules\Bulk\Rest;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Jobs\Queue;
use DavixWP\Modules\Bulk\Catalog;
use DavixWP\Modules\Bulk\Plans;
use DavixWP\Modules\Bulk\Scope;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/bulk-plans', 'GET', array( $this, 'index' ), 'manage' );
        Api::route( '/bulk-plans', 'POST', array( $this, 'start' ), 'manage' );
        Api::route( '/bulk-plans/preview', 'POST', array( $this, 'preview' ), 'manage' );
        Api::route( '/bulk-plans/pause', 'POST', array( $this, 'pause' ), 'manage' );
        Api::route( '/bulk-plans/(?P<id>[a-z0-9]+)/advance', 'POST', array( $this, 'advance' ), 'manage' );
        Api::route( '/bulk-plans/(?P<id>[a-z0-9]+)/cancel', 'POST', array( $this, 'cancel' ), 'manage' );
    }

    public function index() {
        $plans = array();
        foreach ( Plans::all() as $plan ) {
            $plans[] = Plans::with_counts( $plan );
        }
        $paused = Queue::paused();
        return array( 'plans' => $plans, 'paused' => $paused ? $paused['reason'] : '' );
    }

    public function preview( \WP_REST_Request $r ) {
        $item = Catalog::get( (string) $r->get_param( 'action' ) );
        if ( ! $item ) {
            return Api::error( __( 'This action is not available with your plan.', 'davix-h2i' ) );
        }
        $scope = (string) $r->get_param( 'scope' );
        $scope = isset( Catalog::scopes( $item )[ $scope ] ) ? $scope : 'todo';
        $count = Scope::count( $item, $scope );
        $cost  = CapabilityGate::cost( $item['operation'] );
        $allow = CapabilityGate::allowance();
        $left  = null;
        if ( $allow && isset( $allow['total'], $allow['used'] ) && null !== $allow['total'] ) {
            $left = max( 0, (float) $allow['total'] - (float) $allow['used'] );
        }
        $units = $count * $cost;
        return array(
            'count' => $count,
            'units' => $units,
            'left'  => $left,
            'fits'  => null === $left || $units <= $left || ( isset( $allow['overage'] ) && 'allow' === $allow['overage'] ),
        );
    }

    public function start( \WP_REST_Request $r ) {
        $plan = Plans::start( (string) $r->get_param( 'action' ), array( 'scope' => (string) $r->get_param( 'scope' ), 'mode' => (string) $r->get_param( 'mode' ), 'policy' => (string) $r->get_param( 'policy' ) ) );
        if ( is_wp_error( $plan ) ) {
            return $plan;
        }
        Queue::resume();
        Queue::kick();
        return $plan;
    }

    public function advance( \WP_REST_Request $r ) {
        $plan = Plans::advance( (string) $r->get_param( 'id' ) );
        return $plan ? $plan : Api::error( __( 'This run was not found.', 'davix-h2i' ), 404 );
    }

    public function cancel( \WP_REST_Request $r ) {
        $plan = Plans::cancel( (string) $r->get_param( 'id' ) );
        return $plan ? $plan : Api::error( __( 'This run was not found.', 'davix-h2i' ), 404 );
    }

    public function pause() {
        Queue::pause( 'manual', WEEK_IN_SECONDS );
        return array( 'ok' => true );
    }
}
