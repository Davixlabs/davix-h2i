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

    /** @return int[] ids of the pictures the builder's data points at (the caller keeps only real images) */
    public static function image_ids( $post_id ) {
        $json = wp_json_encode( self::data( $post_id ) );
        $ids  = array();
        if ( $json && preg_match_all( '/"id":\s*"?(\d+)"?/', $json, $m ) ) {
            $ids = array_map( 'intval', $m[1] );
        }
        if ( $json && preg_match_all( '/"ids":\s*\[([\d",\s]+)\]/', $json, $m ) ) {
            foreach ( $m[1] as $list ) {
                $ids = array_merge( $ids, array_map( 'intval', preg_split( '/[^\d]+/', $list, -1, PREG_SPLIT_NO_EMPTY ) ) );
            }
        }
        return $ids;
    }
}
