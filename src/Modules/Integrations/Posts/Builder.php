<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** What a page builder keeps for a post: its words and its pictures live in the builder's own data, not in the post's text. */
final class Builder {

    /** The keys of the builders' settings that hold words a visitor reads. */
    const TEXT_KEYS = array( 'text', 'title', 'heading', 'content', 'editor', 'description', 'subtitle', 'caption', 'label', 'button_text', 'html' );

    /** @return string|null 'bricks', 'elementor' or null for an ordinary post */
    public static function of( $post_id ) {
        if ( get_post_meta( $post_id, '_elementor_data', true ) ) {
            return 'elementor';
        }
        if ( get_post_meta( $post_id, '_bricks_page_content_2', true ) ) {
            return 'bricks';
        }
        return null;
    }

    /** The builder's data as a PHP array (Bricks stores it serialised, Elementor as JSON). */
    public static function data( $post_id ) {
        $raw = get_post_meta( $post_id, '_elementor_data', true );
        if ( is_string( $raw ) && '' !== $raw ) {
            $d = json_decode( $raw, true );
            if ( is_array( $d ) ) {
                return $d;
            }
        }
        $raw = get_post_meta( $post_id, '_bricks_page_content_2', true );
        return is_array( $raw ) ? $raw : array();
    }

    /** The words of the page in reading order, plain, for the AI to work from. */
    public static function text( $post_id, $limit = 8000 ) {
        $out = array();
        $walk = function ( $node ) use ( &$walk, &$out ) {
            if ( ! is_array( $node ) ) {
                return;
            }
            foreach ( $node as $key => $value ) {
                if ( is_string( $value ) && in_array( $key, self::TEXT_KEYS, true ) ) {
                    $plain = trim( wp_strip_all_tags( html_entity_decode( $value ) ) );
                    if ( '' !== $plain ) {
                        $out[] = $plain;
                    }
                } elseif ( is_array( $value ) ) {
                    $walk( $value );
                }
            }
        };
        $walk( self::data( $post_id ) );
        $text = trim( implode( "\n\n", $out ) );
        if ( '' === $text ) {
            $post = get_post( $post_id );
            $text = $post ? trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) ) : '';
        }
        return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $limit ) : substr( $text, 0, $limit );
    }

    /** The meta fields in which the builders keep what they show (a Bricks header or footer template keeps it apart from the content). */
    const DATA_KEYS = array( '_elementor_data', '_bricks_page_content_2', '_bricks_page_header_2', '_bricks_page_footer_2' );

    /** @return int[] ids of the files the builder's data really uses: a file setting of a widget or element (an id with its address), never any other number */
    public static function image_ids( $post_id ) {
        $ids  = array();
        $walk = function ( $node ) use ( &$walk, &$ids ) {
            if ( ! is_array( $node ) ) {
                return;
            }
            // a file setting: { id, url ... } (Bricks, the old Elementor widgets)
            if ( isset( $node['id'] ) && is_numeric( $node['id'] ) && ( array_key_exists( 'url', $node ) || array_key_exists( 'size', $node ) || array_key_exists( 'filename', $node ) ) ) {
                $ids[] = (int) $node['id'];
            }
            // the new Elementor widgets: { $$type: image-attachment-id, value: 12 }
            if ( isset( $node['$$type'], $node['value'] ) && 'image-attachment-id' === $node['$$type'] && is_numeric( $node['value'] ) ) {
                $ids[] = (int) $node['value'];
            }
            // a list of ids kept under a gallery setting
            foreach ( array( 'ids', 'gallery_ids', 'image_ids' ) as $key ) {
                if ( isset( $node[ $key ] ) && is_string( $node[ $key ] ) && preg_match( '/^\d+(?:\s*,\s*\d+)*$/', trim( $node[ $key ] ) ) ) {
                    $ids = array_merge( $ids, array_map( 'intval', preg_split( '/\s*,\s*/', trim( $node[ $key ] ) ) ) );
                }
            }
            foreach ( $node as $child ) {
                $walk( $child );
            }
        };
        foreach ( self::DATA_KEYS as $key ) {
            $raw = get_post_meta( $post_id, $key, true );
            if ( is_string( $raw ) && '' !== $raw ) {
                $raw = json_decode( $raw, true );
            }
            $walk( $raw );
        }
        return array_values( array_unique( array_filter( $ids ) ) );
    }

    /** The whole of what the builders keep for a post, as one string to look for addresses in. */
    public static function haystack( $post_id ) {
        $all = array();
        foreach ( self::DATA_KEYS as $key ) {
            $raw = get_post_meta( $post_id, $key, true );
            if ( ! empty( $raw ) ) {
                $all[] = is_string( $raw ) ? $raw : wp_json_encode( $raw );
            }
        }
        return implode( ' ', $all );
    }
}
