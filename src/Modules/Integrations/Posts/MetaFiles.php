<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The files a post points at from its custom fields, and from the posts that belong to it: a product's gallery and its variations' pictures, the
 * social image of an SEO plugin, fields of field plugins (ACF and others keep the id of a file, or a list of ids, next to a reference to the field),
 * and any address of a file in the uploads folder kept in any field, however deep.
 */
final class MetaFiles {

    /** Fields whose value is the id (or a list of ids) of a file. */
    const ID_KEYS = array( '_thumbnail_id', '_product_image_gallery', '_yoast_wpseo_opengraph-image-id', '_yoast_wpseo_twitter-image-id', 'rank_math_facebook_image_id', 'rank_math_twitter_image_id' );

    /** Fields that are never looked at: they hold copies of other things, not what the post shows. */
    const SKIP = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_page_template', '_dvx_original', '_dvx_history' );

    /** @return int[] ids of files (the caller keeps only attachments) */
    public static function ids( $post_id ) {
        $ids  = array();
        $urls = array();
        $all  = get_post_meta( $post_id );
        foreach ( is_array( $all ) ? $all : array() as $key => $rows ) {
            if ( in_array( $key, self::SKIP, true ) || 0 === strpos( $key, '_wp_attachment' ) ) {
                continue;
            }
            foreach ( (array) $rows as $raw ) {
                $value = maybe_unserialize( $raw );
                if ( is_string( $value ) && '' !== $value && ( '{' === $value[0] || '[' === $value[0] ) ) {
                    $json  = json_decode( $value, true );
                    $value = is_array( $json ) ? $json : $value;
                }
                $isId = in_array( $key, self::ID_KEYS, true ) || self::is_field_reference( $all, $key );
                if ( $isId ) {
                    $ids = array_merge( $ids, self::numbers( $value ) );
                }
                $urls = array_merge( $urls, self::urls( $value ) );
            }
        }
        foreach ( array_unique( $urls ) as $url ) {
            $id = attachment_url_to_postid( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url );
            if ( $id ) {
                $ids[] = (int) $id;
            }
        }
        // the pictures of a product's variations
        foreach ( get_children( array( 'post_parent' => $post_id, 'post_type' => 'product_variation', 'fields' => 'ids', 'numberposts' => 50 ) ) as $variation ) {
            $ids[] = (int) get_post_thumbnail_id( $variation );
        }
        return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
    }

    /** Whether the field has a twin ("_name" holding "field_xxx") that says a field plugin made it: then its value may be a file. */
    private static function is_field_reference( array $all, $key ) {
        if ( '' === $key || '_' === $key[0] || ! isset( $all[ '_' . $key ][0] ) ) {
            return false;
        }
        return 0 === strpos( (string) $all[ '_' . $key ][0], 'field_' );
    }

    /** @return int[] the whole numbers in a value: 12, "12", "1,2,3", [1,2], ['ID' => 5] */
    private static function numbers( $value ) {
        if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^\d+(?:\s*,\s*\d+)*$/', trim( $value ) ) ) ) {
            return array_map( 'intval', preg_split( '/\s*,\s*/', trim( (string) $value ) ) );
        }
        $out = array();
        if ( is_array( $value ) ) {
            foreach ( $value as $k => $v ) {
                $out = array_merge( $out, in_array( $k, array( 'ID', 'id' ), true ) || is_int( $k ) || is_array( $v ) ? self::numbers( $v ) : array() );
            }
        }
        return $out;
    }

    /** @return string[] addresses in the uploads folder found anywhere in a value */
    private static function urls( $value ) {
        $uploads = wp_get_upload_dir();
        $base    = isset( $uploads['baseurl'] ) ? preg_quote( preg_replace( '#^https?:#', '', (string) $uploads['baseurl'] ), '#' ) : '';
        if ( ! $base ) {
            return array();
        }
        $text = is_string( $value ) ? $value : wp_json_encode( $value );
        $text = str_replace( '\/', '/', (string) $text );
        return preg_match_all( '#(?:https?:)?' . $base . '/[^"\'\s<>\\)]+#i', $text, $m ) ? array_slice( $m[0], 0, 200 ) : array();
    }
}
