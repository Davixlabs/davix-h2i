<?php

namespace DavixWP\Modules\Integrations\Rest;

use DavixWP\Admin\Shell;
use DavixWP\Modules\Integrations\Posts\Images;
use DavixWP\Modules\Integrations\Seo\Seo;
use DavixWP\Operations\Executor;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/integrations/seo/apply', 'POST', array( $this, 'seo' ) );
        Api::route( '/integrations/woo/describe', 'POST', array( $this, 'describe' ) );
    }

    /** Saves the AI's SEO text into the active SEO plugin. */
    public function seo( \WP_REST_Request $r ) {
        $post_id = (int) $r->get_param( 'post_id' );
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        return Seo::apply(
            $post_id,
            array(
                'title'       => $r->get_param( 'title' ),
                'description' => $r->get_param( 'description' ),
                'keywords'    => $r->get_param( 'keywords' ),
            )
        );
    }

    /** Suggests a product's descriptions from its photos. Nothing is saved. */
    public function describe( \WP_REST_Request $r ) {
        if ( ! current_user_can( Shell::use_capability() ) || ! current_user_can( 'edit_products' ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        $ids = Images::images_only( array_map( 'intval', array_merge( array( (int) $r->get_param( 'image' ) ), (array) $r->get_param( 'gallery' ) ) ) );
        if ( ! $ids ) {
            return Api::error( __( 'Add a product photo first: the AI describes what it sees.', 'davix-h2i' ), 400 );
        }
        $out = Executor::run(
            array(
                'operation' => 'ai.content.product-description',
                'object_id' => $ids[0],
                'params'    => array_filter( array( 'product_name' => sanitize_text_field( (string) $r->get_param( 'name' ) ), 'text' => sanitize_textarea_field( (string) $r->get_param( 'text' ) ) ) ),
                'policy'    => 'off',
                'source'    => 'woo',
            )
        );
        if ( empty( $out['ok'] ) ) {
            return Api::error( $out['message'] ? $out['message'] : __( 'The AI could not write the descriptions now.', 'davix-h2i' ), 400 );
        }
        $t = isset( $out['text'] ) ? (array) $out['text'] : array();
        return array(
            'short_description' => isset( $t['short_description'] ) ? $t['short_description'] : '',
            'long_description'  => isset( $t['long_description'] ) ? $t['long_description'] : '',
            'features'          => isset( $t['features'] ) ? $t['features'] : array(),
        );
    }
}
