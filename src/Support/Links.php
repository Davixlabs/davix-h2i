<?php
/**
 * The links a person can see and click in Davix H2I: documentation, support, where to get the API key.
 * They all live in assets/links.json; change an address there. Keys are written "group.name" (docs.get_api_key) or, for the
 * top-level ones, plainly (support_url). An empty address is a placeholder waiting for its page: get() returns '' and the
 * screens leave the link out. The davix_link filter can change any address.
 */

namespace DavixWP\Support;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Links {

    /** @var array|null */
    private static $data = null;

    private static function load() {
        if ( null === self::$data ) {
            self::$data = array();
            $path       = DAVIX_H2I_DIR . 'assets/links.json';
            if ( is_readable( $path ) ) {
                $json = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file of the plugin
                if ( is_array( $json ) ) {
                    self::$data = self::clean( $json );
                }
            }
        }
        return self::$data;
    }

    private static function clean( array $in ) {
        $out = array();
        foreach ( $in as $k => $v ) {
            if ( is_string( $k ) && '' !== $k && '_' === $k[0] ) {
                continue; // a note for the person editing the file
            }
            $out[ $k ] = is_array( $v ) ? self::clean( $v ) : $v;
        }
        return $out;
    }

    /** One address by its key; '' when it is a placeholder that is not filled in yet. */
    public static function get( $key ) {
        $node = self::load();
        foreach ( explode( '.', (string) $key ) as $part ) {
            if ( ! is_array( $node ) || ! array_key_exists( $part, $node ) ) {
                return '';
            }
            $node = $node[ $part ];
        }
        $url = is_string( $node ) ? $node : '';
        return (string) apply_filters( 'davix_link', $url, (string) $key );
    }
}
