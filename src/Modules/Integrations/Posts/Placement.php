<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Where a new image made from a post's sidebar can be put: the main image of a product, its gallery, the featured image of a post or page. */
final class Placement {

    public static function hooks() {
        add_action( 'davix_h2i_operation_finished', array( __CLASS__, 'apply' ), 10, 2 );
    }

    private static function is_product( $post ) {
        return 'product' === $post->post_type && class_exists( 'WooCommerce' );
    }

    /** @return array[] id, label: what this post can have a new image put in. */
    public static function places( $post ) {
        $out = array();
        if ( self::is_product( $post ) ) {
            $out[] = array( 'id' => 'featured', 'label' => __( 'Product image (replaces the main image)', 'davix-h2i' ) );
            $out[] = array( 'id' => 'gallery', 'label' => __( 'Product gallery (added to it)', 'davix-h2i' ) );
        } elseif ( post_type_supports( $post->post_type, 'thumbnail' ) ) {
            $out[] = array( 'id' => 'featured', 'label' => __( 'Featured image (replaces the current one)', 'davix-h2i' ) );
        }
        return $out;
    }

    /** A new image was saved: it goes where the person said. */
    public static function apply( $outcome, $req ) {
        $post = ! empty( $req['post_id'] ) ? get_post( (int) $req['post_id'] ) : null;
        $ids  = ! empty( $outcome['attachment_ids'] ) ? array_map( 'intval', (array) $outcome['attachment_ids'] ) : array();
        if ( ! $post || ! $ids || empty( $req['place'] ) || ! current_user_can( 'edit_post', $post->ID ) ) {
            return;
        }
        $allowed = wp_list_pluck( self::places( $post ), 'id' );
        if ( ! in_array( $req['place'], $allowed, true ) ) {
            return;
        }
        if ( 'featured' === $req['place'] ) {
            set_post_thumbnail( $post->ID, $ids[0] );
        } elseif ( 'gallery' === $req['place'] ) {
            $product = wc_get_product( $post->ID );
            if ( $product ) {
                $product->set_gallery_image_ids( array_values( array_unique( array_merge( $product->get_gallery_image_ids(), $ids ) ) ) );
                $product->save();
            }
        }
    }
}
