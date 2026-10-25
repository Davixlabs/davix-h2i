<?php

namespace DavixWP\Modules\Widgets\Rest;

use DavixWP\Modules\Widgets\Generator;
use DavixWP\Modules\Widgets\Registry;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The editor's side of the widgets: describe them, say how a widget stands (no image, up to date, out of date) and generate. Visitors never reach these:
 * they need a signed-in person who can edit posts.
 */
final class Routes {

    public function register() {
        Api::route( '/widgets', 'GET', array( $this, 'types' ) );
        Api::route( '/widgets/state', 'POST', array( $this, 'state' ) );
        Api::route( '/widgets/generate', 'POST', array( $this, 'generate' ) );
        Api::route( '/widgets/commit', 'POST', array( $this, 'commit' ) );
    }

    private function allowed() {
        return current_user_can( 'edit_posts' ) ? true : Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
    }

    private function type( \WP_REST_Request $r ) {
        $type = Registry::get( (string) $r->get_param( 'type' ) );
        return $type ? $type : Api::error( __( 'This kind of widget is not known.', 'davix-h2i' ), 404 );
    }

    private function settings( \WP_REST_Request $r ) {
        $s = $r->get_param( 'settings' );
        return is_array( $s ) ? $s : array();
    }

    private function context( \WP_REST_Request $r ) {
        $post = (int) $r->get_param( 'post_id' );
        return array( 'post_id' => $post && current_user_can( 'edit_post', $post ) ? $post : 0 );
    }

    public function types() {
        $ok = $this->allowed();
        if ( is_wp_error( $ok ) ) {
            return $ok;
        }
        $out = array();
        foreach ( Registry::all() as $id => $t ) {
            $out[ $id ] = $t->describe();
        }
        return array( 'types' => $out );
    }

    /** How a widget stands now. Asks nothing of the service. */
    public function state( \WP_REST_Request $r ) {
        $ok = $this->allowed();
        if ( is_wp_error( $ok ) ) {
            return $ok;
        }
        $type = $this->type( $r );
        if ( is_wp_error( $type ) ) {
            return $type;
        }
        return Generator::state( $type, $this->settings( $r ), $this->context( $r ), (string) $r->get_param( 'hash' ), (int) $r->get_param( 'image' ) );
    }

    /** Makes the widget's file and keeps it aside to look at. The one place a widget calls the service, and only when an editor asks. */
    public function generate( \WP_REST_Request $r ) {
        $ok = $this->allowed();
        if ( is_wp_error( $ok ) ) {
            return $ok;
        }
        $type = $this->type( $r );
        if ( is_wp_error( $type ) ) {
            return $type;
        }
        $opts = array( 'replace_id' => $r->get_param( 'replace' ) ? (int) $r->get_param( 'image' ) : 0, 'post_id' => (int) $r->get_param( 'post_id' ) );
        $res  = Generator::generate( $type, $this->settings( $r ), $this->context( $r ), $opts );
        return $this->answer( $res );
    }

    /** The editor chose to use what generate() made: it is stored, and the widget stands "up to date". */
    public function commit( \WP_REST_Request $r ) {
        $ok = $this->allowed();
        if ( is_wp_error( $ok ) ) {
            return $ok;
        }
        $type = $this->type( $r );
        if ( is_wp_error( $type ) ) {
            return $type;
        }
        $res = Generator::commit( $type, (string) $r->get_param( 'token' ), (string) $r->get_param( 'hash' ) );
        if ( ! is_wp_error( $res ) ) {
            $res['state'] = Generator::state( $type, $this->settings( $r ), $this->context( $r ), $res['hash'], $res['image']['id'] );
        }
        return $this->answer( $res );
    }

    private function answer( $res ) {
        if ( is_wp_error( $res ) ) {
            $status = $res->get_error_data();
            return Api::error( $res->get_error_message(), isset( $status['status'] ) ? (int) $status['status'] : 400, $res->get_error_code() );
        }
        return array_merge( array( 'ok' => true ), $res );
    }
}
