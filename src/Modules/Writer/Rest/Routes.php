<?php

namespace DavixWP\Modules\Writer\Rest;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Modules\Writer\Fields;
use DavixWP\Operations\Executor;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/write/current', 'GET', array( $this, 'current' ) );
        Api::route( '/write/suggest', 'POST', array( $this, 'suggest' ) );
        Api::route( '/write/apply', 'POST', array( $this, 'apply' ) );
    }

    private function check( \WP_REST_Request $r ) {
        $id = (int) $r->get_param( 'id' );
        if ( ! $id || 'attachment' !== get_post_type( $id ) || ! Api::can_edit_attachment( $id ) ) {
            return Api::error( __( 'You are not allowed to change this file.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        return $id;
    }

    /** The saved texts of the image, to start the tab with. */
    public function current( \WP_REST_Request $r ) {
        $id = $this->check( $r );
        if ( is_wp_error( $id ) ) {
            return $id;
        }
        $out = array();
        foreach ( array_keys( Fields::all() ) as $key ) {
            $out[ $key ] = Fields::read( $id, $key );
        }
        return array( 'values' => $out );
    }

    /** Asks the AI for one text. Nothing is saved. */
    public function suggest( \WP_REST_Request $r ) {
        $id = $this->check( $r );
        if ( is_wp_error( $id ) ) {
            return $id;
        }
        $field = Fields::get( (string) $r->get_param( 'field' ) );
        if ( ! $field ) {
            return Api::error( __( 'Unknown text.', 'davix-h2i' ) );
        }
        if ( ! CapabilityGate::allows( $field['operation'] ) ) {
            return Api::error( __( 'Your plan does not include this feature.', 'davix-h2i' ), 403, 'endpoint_not_allowed' );
        }
        $out = Executor::run(
            array(
                'operation' => $field['operation'],
                'object_id' => $id,
                'params'    => array(),
                'source'    => 'drawer',
                'policy'    => 'off', // the answer comes back to be read; it is not written anywhere
            )
        );
        if ( empty( $out['ok'] ) ) {
            return Api::error( $out['message'] ? $out['message'] : __( 'The AI could not write this now.', 'davix-h2i' ), 400, 'davix_h2i_ai' );
        }
        $text  = isset( $out['text'][ $field['result'] ] ) ? (string) $out['text'][ $field['result'] ] : '';
        $extra = array();
        // One call to the service answers both the alternative text and the description: keep the second one so asking for it costs nothing more.
        if ( 'ai.content.alt-text' === $field['operation'] ) {
            $extra = array(
                'alt'         => isset( $out['text']['alt_text'] ) ? (string) $out['text']['alt_text'] : '',
                'description' => isset( $out['text']['long_description'] ) ? (string) $out['text']['long_description'] : '',
            );
        }
        if ( '' === trim( $text ) ) {
            return Api::error( __( 'The AI did not return a text. Try again.', 'davix-h2i' ) );
        }
        return array( 'ok' => true, 'value' => $text, 'extra' => $extra );
    }

    /** Saves the text the person chose to use. */
    public function apply( \WP_REST_Request $r ) {
        $id = $this->check( $r );
        if ( is_wp_error( $id ) ) {
            return $id;
        }
        $field = (string) $r->get_param( 'field' );
        if ( ! Fields::get( $field ) ) {
            return Api::error( __( 'Unknown text.', 'davix-h2i' ) );
        }
        Fields::write( $id, $field, wp_unslash( (string) $r->get_param( 'value' ) ) );
        clean_post_cache( $id );
        return array( 'ok' => true, 'saved' => Fields::read( $id, $field ), 'field' => $field );
    }
}
