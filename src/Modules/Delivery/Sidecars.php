<?php

namespace DavixWP\Modules\Delivery;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The modern copies of an image. Each file keeps its copy right next to it: photo.jpg has photo.jpg.webp (and photo.jpg.avif), one for every size
 * WordPress made. A copy is used only while it is newer than the file it came from, so an image that is edited later never shows a stale copy.
 */
final class Sidecars {

    const META      = '_davix_h2i_modern';
    const MIME      = array( 'webp' => 'image/webp', 'avif' => 'image/avif' );
    const MAX_SIZES = 12;

    /** @var array<string,bool> */
    private static $seen = array();

    public static function path( $source, $format ) {
        return $source . '.' . $format;
    }

    /** Does a usable copy exist? (cached for the request) */
    public static function usable( $source, $format ) {
        $key = $format . '|' . $source;
        if ( ! isset( self::$seen[ $key ] ) ) {
            $copy               = self::path( $source, $format );
            self::$seen[ $key ] = is_file( $copy ) && is_file( $source ) && filemtime( $copy ) + 2 >= filemtime( $source ) && filesize( $copy ) > 0;
        }
        return self::$seen[ $key ];
    }

    public static function forget() {
        self::$seen = array();
        clearstatcache();
    }

    /**
     * The files of an attachment that need a copy: the original and every size WordPress made, biggest first.
     *
     * @return array<int,array{path:string,width:int,height:int}>
     */
    public static function sources( $id ) {
        $file = get_attached_file( $id );
        $meta = wp_get_attachment_metadata( $id );
        if ( ! $file || ! is_file( $file ) || ! is_array( $meta ) ) {
            return array();
        }
        $dir  = dirname( $file );
        $list = array( $file => array( 'path' => $file, 'width' => (int) ( isset( $meta['width'] ) ? $meta['width'] : 0 ), 'height' => (int) ( isset( $meta['height'] ) ? $meta['height'] : 0 ) ) );
        foreach ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() as $size ) {
            if ( empty( $size['file'] ) ) {
                continue;
            }
            $path = $dir . '/' . $size['file'];
            if ( is_file( $path ) && ! isset( $list[ $path ] ) ) {
                $list[ $path ] = array( 'path' => $path, 'width' => (int) $size['width'], 'height' => (int) $size['height'] );
            }
        }
        $list = array_values(
            array_filter(
                $list,
                function ( $s ) {
                    return $s['width'] > 0 && $s['height'] > 0;
                }
            )
        );
        usort(
            $list,
            function ( $a, $b ) {
                return $b['width'] - $a['width'];
            }
        );
        return array_slice( $list, 0, self::MAX_SIZES );
    }

    /** True when every wanted copy of the attachment exists and is fresh. */
    public static function complete( $id ) {
        $sources = self::sources( $id );
        if ( ! $sources ) {
            return false;
        }
        foreach ( $sources as $s ) {
            foreach ( Settings::formats() as $format ) {
                if ( ! self::usable( $s['path'], $format ) && ! self::declined( $id, $s['path'], $format ) ) {
                    return false;
                }
            }
        }
        return true;
    }

    /** A copy that was made but was not smaller than its source is remembered as "no benefit", so it is not asked for again. */
    private static function declined( $id, $source, $format ) {
        $meta = get_post_meta( $id, self::META, true );
        return is_array( $meta ) && ! empty( $meta['declined'][ $format ] ) && in_array( basename( $source ), $meta['declined'][ $format ], true );
    }

    public static function is_declined( $id, $source, $format ) {
        return self::declined( $id, $source, $format );
    }

    /**
     * The operation's store handler: the files the service made, in the order they were asked for, become copies next to the files they came from.
     * A copy that is not smaller than its source is dropped: it would only cost space.
     *
     * @return array[] output entries
     */
    public static function store( array $files, array $req, $info ) {
        $id      = (int) $req['object_id'];
        $asked   = Operation::asked( $id );
        $entries = array();
        $meta    = get_post_meta( $id, self::META, true );
        $meta    = is_array( $meta ) ? $meta : array();
        $copies  = isset( $meta['copies'] ) && is_array( $meta['copies'] ) ? $meta['copies'] : array();
        $no_gain = isset( $meta['declined'] ) && is_array( $meta['declined'] ) ? $meta['declined'] : array();
        foreach ( $files as $i => $file ) {
            if ( ! isset( $asked[ $i ] ) ) {
                continue;
            }
            list( $source, $format ) = $asked[ $i ];
            if ( self::MIME[ $format ] !== $file['mime'] ) {
                throw new \RuntimeException( __( 'The service did not return the format that was asked for.', 'davix-h2i' ) );
            }
            if ( $file['size'] <= 0 || $file['size'] >= filesize( $source ) ) {
                $no_gain[ $format ][] = basename( $source );
                $entries[]            = array( 'filename' => basename( $source ) . '.' . $format, 'mime' => $file['mime'], 'size' => 0, 'skipped' => true );
                continue;
            }
            $dest = self::path( $source, $format );
            if ( ! @copy( $file['path'], $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
                throw new \RuntimeException( __( 'The modern copy could not be saved in the uploads folder.', 'davix-h2i' ) );
            }
            @chmod( $dest, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
            $copies[ $format ][] = basename( $dest );
            $entries[]           = array( 'filename' => basename( $dest ), 'mime' => $file['mime'], 'size' => $file['size'] );
        }
        self::forget();
        foreach ( $copies as $format => $names ) {
            $copies[ $format ] = array_values( array_unique( $names ) );
        }
        foreach ( $no_gain as $format => $names ) {
            $no_gain[ $format ] = array_values( array_unique( $names ) );
        }
        update_post_meta( $id, self::META, array( 'at' => time(), 'copies' => $copies, 'declined' => $no_gain ) );
        return $entries;
    }

    /** Removes every modern copy of one file. */
    public static function remove_for( $source ) {
        foreach ( array_keys( self::MIME ) as $format ) {
            $copy = self::path( $source, $format );
            if ( is_file( $copy ) ) {
                wp_delete_file( $copy );
            }
        }
        self::forget();
    }

    /** The file path of an uploads URL, or '' when the URL is not in this site's uploads. */
    public static function path_of_url( $url ) {
        $base = wp_get_upload_dir();
        $url  = strtok( (string) $url, '?#' );
        if ( 0 !== strpos( $url, $base['baseurl'] . '/' ) ) {
            return '';
        }
        $relative = rawurldecode( substr( $url, strlen( $base['baseurl'] ) + 1 ) );
        if ( false !== strpos( $relative, '..' ) ) {
            return '';
        }
        return $base['basedir'] . '/' . $relative;
    }
}
