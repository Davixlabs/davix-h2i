<?php

namespace DavixWP\Modules\Delivery;

use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shows the modern copies on the site. An image becomes <picture><source type="image/avif" ...><source type="image/webp" ...><img ...></picture>:
 * the browser takes the first format it can show, every other visitor still gets the original image from the same page. Nothing depends on
 * the visitor's browser on the server, so page caches and CDNs keep working.
 */
final class Serve {

    public static function hooks() {
        add_filter( 'wp_content_img_tag', array( __CLASS__, 'filter_html' ), 20 );
        add_filter( 'post_thumbnail_html', array( __CLASS__, 'filter_html' ), 20 );
        add_filter( 'wp_get_attachment_image', array( __CLASS__, 'filter_html' ), 20 );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'style' ) );
        add_filter( 'wp_delete_file', array( __CLASS__, 'delete_copies' ) );
    }

    /** Only on the public site: never in the admin, a feed, an AJAX or REST answer (where the markup would be saved or sent on). */
    public static function active() {
        if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! Options::get( 'delivery.serve', true ) ) {
            return false;
        }
        return (bool) apply_filters( 'davix_h2i_serve_modern', true );
    }

    /** The wrapper takes no space of its own, so a theme's rules for the image keep working. */
    public static function style() {
        if ( self::active() ) {
            wp_register_style( 'davix-h2i-picture', false, array(), DAVIX_H2I_VERSION );
            wp_enqueue_style( 'davix-h2i-picture' );
            wp_add_inline_style( 'davix-h2i-picture', 'picture.davix-h2i-picture{display:contents}' );
            // For lazy-loaded images (see mark_lazy): in the head, so it runs before the lazy loader does.
            if ( in_array( 'webp', (array) Options::get( 'delivery.formats', array( 'webp' ) ), true ) ) {
                wp_enqueue_script( 'davix-h2i-lazy', DAVIX_H2I_URL . 'assets/js/modules/delivery/lazy.js', array(), DAVIX_H2I_VERSION, false );
            }
        }
    }

    public static function filter_html( $html ) {
        if ( ! is_string( $html ) || false === strpos( $html, '<img' ) || false !== strpos( $html, '<picture' ) || ! self::active() ) {
            return $html;
        }
        return preg_replace_callback( '/<img\b[^>]*>/i', array( __CLASS__, 'wrap' ), $html );
    }

    /** A file is deleted by WordPress: its modern copies go with it. */
    public static function delete_copies( $file ) {
        if ( is_string( $file ) && '' !== $file && ! preg_match( '/\.(webp|avif)$/i', $file ) ) {
            Sidecars::remove_for( $file );
        }
        return $file;
    }

    private static function attr( $tag, $name ) {
        return preg_match( '/\s' . $name . '=("|\')(.*?)\1/is', $tag, $m ) ? $m[2] : '';
    }

    /**
     * An image that a theme or plugin lazy-loads (its src is a placeholder, the real address is in data-src / data-srcset): it cannot be wrapped, because the
     * lazy loader only looks at the img. When every file it will load has a WebP copy, it is marked, and assets/js/modules/delivery/lazy.js points it at the copies.
     */
    private static function mark_lazy( $tag ) {
        if ( ! in_array( 'webp', (array) Options::get( 'delivery.formats', array( 'webp' ) ), true ) || false !== strpos( $tag, 'data-davix-webp' ) ) {
            return $tag;
        }
        $set  = self::attr( $tag, 'data-srcset' );
        $urls = array();
        if ( '' !== $set ) {
            foreach ( preg_split( '/,\s+/', trim( $set ) ) as $part ) {
                $bits   = preg_split( '/\s+/', trim( $part ), 2 );
                $urls[] = $bits[0];
            }
        } elseif ( '' !== self::attr( $tag, 'data-src' ) ) {
            $urls[] = self::attr( $tag, 'data-src' );
        }
        if ( ! $urls ) {
            return $tag;
        }
        foreach ( $urls as $url ) {
            $path = false === strpbrk( $url, '?#' ) ? Sidecars::path_of_url( html_entity_decode( $url ) ) : '';
            if ( '' === $path || ! preg_match( '/\.(jpe?g|png)$/i', $path ) || ! Sidecars::usable( $path, 'webp' ) ) {
                return $tag;
            }
        }
        return preg_replace( '/<img/i', '<img data-davix-webp="1"', $tag, 1 );
    }

    /** One <img> tag, wrapped when at least one of its files has a modern copy. */
    public static function wrap( array $match ) {
        $tag    = $match[0];
        $src    = self::attr( $tag, 'src' );
        $srcset = self::attr( $tag, 'srcset' );
        $sizes  = self::attr( $tag, 'sizes' );
        if ( '' === $src ) {
            return $tag;
        }
        if ( 0 === strpos( $src, 'data:' ) ) {
            return self::mark_lazy( $tag );
        }
        $candidates = array();
        if ( '' !== $srcset ) {
            foreach ( preg_split( '/,\s+/', trim( $srcset ) ) as $part ) {
                $bits         = preg_split( '/\s+/', trim( $part ), 2 );
                $candidates[] = array( $bits[0], isset( $bits[1] ) ? $bits[1] : '' );
            }
        } else {
            $candidates[] = array( $src, '' );
        }
        $sources = '';
        foreach ( Settings::formats() as $format ) {
            $any  = false;
            $list = array();
            foreach ( $candidates as $c ) {
                $url  = $c[0];
                $path = false === strpbrk( $url, '?#' ) ? Sidecars::path_of_url( html_entity_decode( $url ) ) : '';
                if ( '' !== $path && Sidecars::usable( $path, $format ) ) {
                    $url = $url . '.' . $format;
                    $any = true;
                }
                $list[] = trim( $url . ' ' . $c[1] );
            }
            if ( $any ) {
                $sources .= '<source type="' . esc_attr( Sidecars::MIME[ $format ] ) . '" srcset="' . esc_attr( html_entity_decode( implode( ', ', $list ) ) ) . '"' . ( '' !== $sizes ? ' sizes="' . esc_attr( html_entity_decode( $sizes ) ) . '"' : '' ) . '>';
            }
        }
        return '' === $sources ? $tag : '<picture class="davix-h2i-picture">' . $sources . $tag . '</picture>';
    }
}
