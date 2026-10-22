<?php

namespace DavixWP\Modules\Integrations\Rest;

use DavixWP\Admin\Shell;
use DavixWP\Modules\Integrations\Posts\Builder;
use DavixWP\Modules\Integrations\Posts\Images;
use DavixWP\Modules\Integrations\Posts\ListActions;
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
        Api::route( '/integrations/post/context', 'GET', array( $this, 'post_context' ) );
        Api::route( '/integrations/post/bulk', 'POST', array( $this, 'post_bulk' ) );
        Api::route( '/integrations/post/apply', 'POST', array( $this, 'post_apply' ) );
    }

    /** What the post sidebar shows: the post, its images, whether it is a product, and the SEO plugin that is in use. */
    public function post_context( \WP_REST_Request $r ) {
        $post_id = (int) $r->get_param( 'post_id' );
        $post    = $post_id ? get_post( $post_id ) : null;
        if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        $images = array();
        foreach ( Images::of( $post_id ) as $id ) {
            $thumb    = wp_get_attachment_image_url( $id, 'thumbnail' );
            $images[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'thumb' => $thumb ? $thumb : wp_get_attachment_url( $id ), 'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ), 'featured' => (int) get_post_thumbnail_id( $post ) === $id );
        }
        $seo     = Seo::detect();
        $builder = Builder::of( $post_id );
        return array(
            'builder' => $builder,
            'text'    => $builder ? Builder::text( $post_id ) : '',
            'excerpt' => $post->post_excerpt,
            'id'      => $post_id,
            'type'    => $post->post_type,
            'title'   => get_the_title( $post ),
            'product' => 'product' === $post->post_type && class_exists( 'WooCommerce' ),
            'images'  => $images,
            'seo'     => $seo ? array( 'id' => $seo['id'], 'label' => $seo['label'] ) : null,
        );
    }

    /** Puts texts into the post's own fields, for the page builders (the block editor changes them in the editor and saves them with the post). */
    public function post_apply( \WP_REST_Request $r ) {
        $post_id = (int) $r->get_param( 'post_id' );
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        $fields = (array) $r->get_param( 'fields' );
        $update = array( 'ID' => $post_id );
        if ( isset( $fields['title'] ) ) {
            $update['post_title'] = sanitize_text_field( (string) $fields['title'] );
        }
        if ( isset( $fields['excerpt'] ) || isset( $fields['short_description'] ) ) {
            $update['post_excerpt'] = wp_kses_post( (string) ( isset( $fields['excerpt'] ) ? $fields['excerpt'] : $fields['short_description'] ) );
        }
        if ( isset( $fields['slug'] ) ) {
            $update['post_name'] = sanitize_title( (string) $fields['slug'] );
        }
        if ( isset( $fields['description'] ) && 'product' === get_post_type( $post_id ) ) {
            $update['post_content'] = wp_kses_post( (string) $fields['description'] );
        }
        if ( count( $update ) < 2 ) {
            return array( 'ok' => true );
        }
        $done = wp_update_post( $update, true );
        if ( is_wp_error( $done ) ) {
            return Api::error( $done->get_error_message(), 400 );
        }
        return array( 'ok' => true );
    }

    /** Alt text or smaller files for the images of this post, in the background. */
    public function post_bulk( \WP_REST_Request $r ) {
        $post_id = (int) $r->get_param( 'post_id' );
        $action  = (string) $r->get_param( 'action' );
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! in_array( $action, array( ListActions::ALT, ListActions::OPTIMIZE ), true ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        return ListActions::queue( $action, array( $post_id ) );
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
