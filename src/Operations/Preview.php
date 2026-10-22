<?php
/**
 * The first step of a two-step run: the service made something, and it is kept in a private staging folder for the person to look at. Nothing is added to
 * the Media Library, nothing is replaced and nothing is written to History until they press Save; Retry (or time) removes the staged files.
 */

namespace DavixWP\Operations;

use DavixWP\Media\ResultFetcher;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Preview {

    const MAX_AGE = DAY_IN_SECONDS;

    /** @return array{path:string,url:string} */
    public static function root() {
        $u = wp_upload_dir();
        return array( 'path' => trailingslashit( $u['basedir'] ) . 'davix-h2i-files/preview', 'url' => trailingslashit( $u['baseurl'] ) . 'davix-h2i-files/preview' );
    }

    private static function folder( $token ) {
        $root = self::root();
        return trailingslashit( $root['path'] ) . $token;
    }

    public static function valid_token( $token ) {
        return is_string( $token ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $token );
    }

    /**
     * Fetches the service's result files into the staging folder.
     *
     * @param array $urls    result file arrays (url, filename ...)
     * @param array $req     the request that made them
     * @param array $details operation id, request id, source file info
     * @return array|\WP_Error token and one entry per file: name, mime, size, url, width, height
     */
    public static function stage( array $urls, array $req, array $details, callable $mime_of ) {
        if ( ! function_exists( 'wp_mkdir_p' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $token  = bin2hex( random_bytes( 16 ) );
        $folder = self::folder( $token );
        if ( ! wp_mkdir_p( $folder ) ) {
            return new \WP_Error( 'davix_h2i_preview', __( 'The result could not be kept for you to look at.', 'davix-h2i' ) );
        }
        @file_put_contents( trailingslashit( self::root()['path'] ) . 'index.html', '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
        $root  = self::root();
        $files = array();
        foreach ( array_values( $urls ) as $i => $file ) {
            $tmp = $folder . '/part-' . $i . '.tmp';
            try {
                ResultFetcher::fetch( $file, $tmp );
            } catch ( \Throwable $e ) {
                self::discard( $token );
                throw $e;
            }
            $name = isset( $file['filename'] ) ? (string) $file['filename'] : ( isset( $file['originalName'] ) ? (string) $file['originalName'] : '' );
            $mime = (string) call_user_func( $mime_of, $tmp, $file, $name );
            $ext  = \DavixWP\Media\AttachmentWriter::extension_for( $mime, $name );
            $path = $folder . '/file-' . $i . '.' . $ext;
            rename( $tmp, $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
            $dim = 0 === strpos( $mime, 'image/' ) ? @getimagesize( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
            $files[] = array(
                'path'   => $path,
                'name'   => $name ? $name : self::fallback_name( $req, $i, count( $urls ), $ext ),
                'mime'   => $mime,
                'size'   => (int) filesize( $path ),
                'url'    => trailingslashit( $root['url'] ) . $token . '/file-' . $i . '.' . $ext,
                'width'  => $dim ? (int) $dim[0] : 0,
                'height' => $dim ? (int) $dim[1] : 0,
                'file'   => array_intersect_key( $file, array_flip( array( 'file_id', 'filename', 'originalName', 'mimeType', 'format' ) ) ),
            );
        }
        $manifest = array( 'token' => $token, 'time' => time(), 'user_id' => get_current_user_id(), 'req' => self::clean_req( $req ), 'details' => $details, 'files' => $files );
        file_put_contents( $folder . '/manifest.json', wp_json_encode( $manifest ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        return $manifest;
    }

    /** A readable name for a result the service did not name: "html-to-pdf-2026-10-22.pdf" (with -2, -3 when there are several). */
    private static function fallback_name( array $req, $i, $count, $ext ) {
        $op   = isset( $req['operation'] ) ? (string) $req['operation'] : 'file';
        $base = sanitize_file_name( substr( $op, (int) strrpos( $op, '.' ) + ( false === strrpos( $op, '.' ) ? 0 : 1 ) ) );
        return ( '' === $base ? 'file' : $base ) . '-' . gmdate( 'Y-m-d' ) . ( $count > 1 ? '-' . ( $i + 1 ) : '' ) . '.' . $ext;
    }

    /** The request, without anything that must not be replayed (the queue's private keys, job ids). */
    private static function clean_req( array $req ) {
        return array_intersect_key( $req, array_flip( array( 'operation', 'object_id', 'object_ids', 'extra', 'params', 'source', 'mode', 'policy', 'name', 'post_id', 'featured', 'then' ) ) );
    }

    /** @return array|null */
    public static function load( $token ) {
        if ( ! self::valid_token( $token ) ) {
            return null;
        }
        $file = self::folder( $token ) . '/manifest.json';
        if ( ! is_file( $file ) ) {
            return null;
        }
        $m = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        if ( ! is_array( $m ) || (int) $m['user_id'] !== get_current_user_id() || time() - (int) $m['time'] > self::MAX_AGE ) {
            return null;
        }
        return $m;
    }

    public static function discard( $token ) {
        if ( ! self::valid_token( $token ) ) {
            return;
        }
        $folder = self::folder( $token );
        if ( ! is_dir( $folder ) ) {
            return;
        }
        foreach ( (array) glob( $folder . '/*' ) as $f ) {
            if ( is_file( $f ) ) {
                wp_delete_file( $f );
            }
        }
        @rmdir( $folder ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
    }

    /** Removes what nobody came back for. Called daily. */
    public static function prune() {
        $root = self::root();
        if ( ! is_dir( $root['path'] ) ) {
            return;
        }
        foreach ( (array) glob( $root['path'] . '/*', GLOB_ONLYDIR ) as $dir ) {
            if ( time() - (int) filemtime( $dir ) > self::MAX_AGE ) {
                self::discard( basename( $dir ) );
            }
        }
    }
}
