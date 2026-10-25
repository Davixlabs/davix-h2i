<?php

namespace DavixWP\Modules\Integrations\Rest;

use DavixWP\Admin\Shell;
use DavixWP\History\Repository;
use DavixWP\Modules\Integrations\Posts\Builder;
use DavixWP\Modules\Integrations\Posts\Fields;
use DavixWP\Modules\Integrations\Posts\Noun;
use DavixWP\Modules\Integrations\Posts\Images;
use DavixWP\Modules\Integrations\Seo\Seo;
use DavixWP\Operations\Executor;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/integrations/post/context', 'GET', array( $this, 'post_context' ) );
        Api::route( '/integrations/post/apply', 'POST', array( $this, 'post_apply' ) );
        Api::route( '/integrations/posts/context', 'GET', array( $this, 'posts_context' ) );
    }

    /** What the post sidebar shows: the post, its images, whether it is a product, and the SEO plugin that is in use. */
    public function post_context( \WP_REST_Request $r ) {
        $post_id = (int) $r->get_param( 'post_id' );
        if ( ! $post_id || ! get_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        return self::context_for( $post_id );
    }

    /** The names of the categories a product can be put in (the AI picks among these; it never makes a new one). */
    private static function categories() {
        $names = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'names', 'number' => 50, 'exclude' => array( (int) get_option( 'default_product_cat', 0 ) ) ) );
        return is_wp_error( $names ) ? array() : array_values( array_map( 'strval', $names ) );
    }

    private static function context_for( $post_id ) {
        $post   = get_post( $post_id );
        $images = array();
        foreach ( Images::of( $post_id ) as $id ) {
            $thumb    = wp_get_attachment_image_url( $id, 'thumbnail' );
            $images[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'thumb' => $thumb ? $thumb : wp_get_attachment_url( $id ), 'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ), 'featured' => (int) get_post_thumbnail_id( $post ) === $id );
        }
        $seo     = Seo::detect();
        $builder = Builder::of( $post_id );
        return array(
            'builder' => $builder,
            'text'    => Builder::text( $post_id ),
            'fields'  => Fields::read( $post_id ),
            'excerpt' => $post->post_excerpt,
            'id'      => $post_id,
            'type'    => $post->post_type,
            'noun'    => Noun::of( $post->post_type ),
            'title'   => get_the_title( $post ),
            'product' => 'product' === $post->post_type && class_exists( 'WooCommerce' ),
            'images'  => $images,
            'categories' => 'product' === $post->post_type ? self::categories() : array(),
            'seo'     => $seo ? array( 'id' => $seo['id'], 'label' => $seo['label'] ) : null,
        );
    }

    /**
     * Puts texts into the post's fields (title, excerpt, SEO plugin ...), then reads them back and answers with what each one was and is.
     * The block editor changes its own fields in the editor instead and saves them with the post.
     */
    public function post_apply( \WP_REST_Request $r ) {
        $post_id = (int) $r->get_param( 'post_id' );
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            return Api::error( __( 'You are not allowed to do this.', 'davix-h2i' ), 403, 'rest_forbidden' );
        }
        $original = Fields::read( $post_id );
        $changes  = Fields::write( $post_id, array_map( 'strval', (array) $r->get_param( 'fields' ) ) );
        if ( is_wp_error( $changes ) ) {
            return Api::error( $changes->get_error_message(), 400 );
        }
        $bad = array_filter( $changes, function ( $c ) {
            return ! $c['ok'];
        } );
        $out = array(
            'ok'      => ! $bad,
            'message' => $bad ? __( 'Some of it was not saved.', 'davix-h2i' ) : __( 'Saved.', 'davix-h2i' ),
            'changes' => $changes,
            'outputs' => array(),
        );
        $operation = (string) $r->get_param( 'operation' );
        if ( $changes && $operation && \DavixWP\Core\Services::get( 'context' )->operation( $operation ) ) {
            Repository::insert(
                array(
                    'user_id'      => get_current_user_id(),
                    'operation'    => $operation,
                    'source'       => 'editor',
                    'object_id'    => $post_id,
                    'object_title' => get_the_title( $post_id ),
                    'status'       => $bad ? 'failed' : 'success',
                    // what the fields held before goes with the row, for the time originals are kept (History can put it back)
                    'result'       => array( 'changes' => $changes, 'message' => $out['message'], 'recover' => array( 'kind' => 'post', 'fields' => array_intersect_key( $original, array_flip( wp_list_pluck( $changes, 'field' ) ) ) ) ),
                )
            );
        }
        return $out;
    }

    /** The posts ticked in a list: what the sidebar needs for each (title, text, current fields, images). */
    public function posts_context( \WP_REST_Request $r ) {
        $out = array();
        foreach ( array_slice( array_unique( array_filter( array_map( 'intval', explode( ',', (string) $r->get_param( 'ids' ) ) ) ) ), 0, 100 ) as $id ) {
            if ( get_post( $id ) && current_user_can( 'edit_post', $id ) ) {
                $out[] = self::context_for( $id );
            }
        }
        return array( 'posts' => $out );
    }
}
