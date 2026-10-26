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
        // the picture search engines and social networks show when the page is shared, in the SEO plugin that is in use
        if ( self::social_keys() ) {
            $out[] = array( 'id' => 'social', 'label' => __( 'Social image (shown when shared)', 'davix-h2i' ) );
        }
        // or the place of a picture this post already uses: the new one is used everywhere that one was, and the old one stays in the Media Library
        $shown = 0;
        foreach ( Files::describe( $post->ID ) as $file ) {
            if ( 'image' === $file['kind'] && $shown < 20 ) {
                /* translators: %s: the name of a picture */
                $out[] = array( 'id' => 'replace:' . $file['id'], 'label' => sprintf( __( 'Replace “%s” everywhere on this page', 'davix-h2i' ), $file['title'] ? $file['title'] : $file['file'] ) );
                $shown++;
            }
        }
        return $out;
    }

    /** @return array|null the meta keys of the SEO plugin's social image: url, id */
    private static function social_keys() {
        if ( defined( 'WPSEO_VERSION' ) ) {
            return array( 'url' => '_yoast_wpseo_opengraph-image', 'id' => '_yoast_wpseo_opengraph-image-id' );
        }
        if ( defined( 'RANK_MATH_VERSION' ) ) {
            return array( 'url' => 'rank_math_facebook_image', 'id' => 'rank_math_facebook_image_id' );
        }
        return null;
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
        if ( 0 === strpos( (string) $req['place'], 'replace:' ) ) {
            Swap::replace( $post->ID, (int) substr( $req['place'], 8 ), $ids[0] );
            return;
        }
        if ( 'social' === $req['place'] ) {
            $keys = self::social_keys();
            $url  = wp_get_attachment_url( $ids[0] );
            if ( $keys && $url ) {
                update_post_meta( $post->ID, $keys['url'], esc_url_raw( $url ) );
                update_post_meta( $post->ID, $keys['id'], $ids[0] );
            }
        } elseif ( 'featured' === $req['place'] ) {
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
