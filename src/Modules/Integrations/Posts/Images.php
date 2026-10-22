<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The images that belong to a post: its featured image, what is attached to it, what its text shows, and a product's gallery. */
final class Images {

    const MAX_PER_POST = 60;

    /** @return int[] attachment ids of images */
    public static function of( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array();
        }
        $ids   = array();
        $ids[] = (int) get_post_thumbnail_id( $post );
        foreach ( get_children( array( 'post_parent' => $post->ID, 'post_type' => 'attachment', 'post_mime_type' => 'image', 'fields' => 'ids', 'numberposts' => self::MAX_PER_POST ) ) as $child ) {
            $ids[] = (int) $child;
        }
        $content = (string) $post->post_content;
        if ( preg_match_all( '/wp-image-(\d+)/', $content, $m ) ) {
            $ids = array_merge( $ids, array_map( 'intval', $m[1] ) );
        }
        if ( preg_match_all( '/\[gallery[^\]]*ids=["\']([\d,\s]+)["\']/', $content, $m ) ) {
            foreach ( $m[1] as $list ) {
                $ids = array_merge( $ids, array_map( 'intval', explode( ',', $list ) ) );
            }
        }
        if ( preg_match_all( '/"(?:id|ids)":\s*\[?(\d+)/', $content, $m ) ) {
            $ids = array_merge( $ids, array_map( 'intval', $m[1] ) );
        }
        $ids = array_merge( $ids, Builder::image_ids( $post->ID ) );
        $gallery = (string) get_post_meta( $post->ID, '_product_image_gallery', true );
        if ( '' !== $gallery ) {
            $ids = array_merge( $ids, array_map( 'intval', explode( ',', $gallery ) ) );
        }
        return self::images_only( $ids );
    }

    /** @param int[] $ids */
    public static function images_only( array $ids ) {
        $out = array();
        foreach ( array_unique( array_filter( $ids ) ) as $id ) {
            if ( 'attachment' === get_post_type( $id ) && 0 === strpos( (string) get_post_mime_type( $id ), 'image/' ) ) {
                $out[] = (int) $id;
            }
            if ( count( $out ) >= self::MAX_PER_POST ) {
                break;
            }
        }
        return $out;
    }
}
