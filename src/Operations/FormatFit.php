<?php
/**
 * Does an action read this exact kind of file? "image/" is not enough: a HEIC photo is an image, and so is an SVG, and the service reads different ones with
 * different actions. The answer comes from three places, strictest first:
 *   1. formats.php: what the service itself answered when each action was asked about a sample of each kind of file (bin/probe-formats.php builds it);
 *   2. the service's contract: the kinds of file the action's file field lists, when it lists any;
 *   3. the plugin's own broad rule (the "accepts" prefixes of the action), which Definition applies before this class is asked.
 * A kind nobody knows is allowed (the service has the last word and its answer is explained), so a new file type never makes an action disappear for no reason.
 *
 * @package DavixWP
 */

namespace DavixWP\Operations;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class FormatFit {

    /** extension => kind, for the kinds the table knows. */
    const EXT = array(
        'jpg' => 'jpeg', 'jpeg' => 'jpeg', 'jpe' => 'jpeg', 'jfif' => 'jpeg', 'png' => 'png', 'gif' => 'gif', 'webp' => 'webp', 'avif' => 'avif',
        'tif' => 'tiff', 'tiff' => 'tiff', 'bmp' => 'bmp', 'ico' => 'ico', 'heic' => 'heic', 'heif' => 'heic', 'svg' => 'svg', 'svgz' => 'svg',
        'pdf' => 'pdf', 'doc' => 'doc', 'docx' => 'docx', 'xls' => 'xls', 'xlsx' => 'xlsx', 'ppt' => 'ppt', 'pptx' => 'pptx', 'odt' => 'odt', 'ods' => 'ods',
        'odp' => 'odp', 'rtf' => 'rtf', 'txt' => 'txt', 'csv' => 'csv', 'jxl' => 'jxl', 'psd' => 'psd', 'tga' => 'tga', 'apng' => 'png',
    );

    /** mime => kind, for a file whose name has no usable extension. */
    const MIME = array(
        'image/jpeg' => 'jpeg', 'image/jpg' => 'jpeg', 'image/pjpeg' => 'jpeg', 'image/png' => 'png', 'image/apng' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
        'image/avif' => 'avif', 'image/tiff' => 'tiff', 'image/bmp' => 'bmp', 'image/x-ms-bmp' => 'bmp', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico',
        'image/heic' => 'heic', 'image/heif' => 'heic', 'image/svg+xml' => 'svg', 'application/pdf' => 'pdf', 'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx', 'application/vnd.oasis.opendocument.text' => 'odt',
        'application/vnd.oasis.opendocument.spreadsheet' => 'ods', 'application/vnd.oasis.opendocument.presentation' => 'odp', 'application/rtf' => 'rtf',
        'text/rtf' => 'rtf', 'text/plain' => 'txt', 'text/csv' => 'csv', 'image/jxl' => 'jxl', 'image/vnd.adobe.photoshop' => 'psd',
    );

    const LABEL = array(
        'jpeg' => 'JPEG', 'png' => 'PNG', 'gif' => 'GIF', 'webp' => 'WebP', 'avif' => 'AVIF', 'tiff' => 'TIFF', 'bmp' => 'BMP', 'ico' => 'ICO', 'heic' => 'HEIC',
        'svg' => 'SVG', 'pdf' => 'PDF', 'doc' => 'Word', 'docx' => 'Word', 'xls' => 'Excel', 'xlsx' => 'Excel', 'ppt' => 'PowerPoint', 'pptx' => 'PowerPoint',
        'odt' => 'OpenDocument text', 'ods' => 'OpenDocument sheet', 'odp' => 'OpenDocument slides', 'rtf' => 'RTF', 'txt' => 'text', 'csv' => 'CSV',
        'jxl' => 'JPEG XL', 'psd' => 'Photoshop', 'tga' => 'TGA',
    );

    /** @var array|null */
    private static $table = null;
    /** @var array */
    private static $lists = array();

    /** The kind of a file: from its extension, else from its mime type, else the subtype of the mime type. */
    public static function key( $mime, $filename = '' ) {
        $ext = strtolower( (string) pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
        if ( '' !== $ext && isset( self::EXT[ $ext ] ) ) {
            return self::EXT[ $ext ];
        }
        $mime = strtolower( (string) $mime );
        if ( isset( self::MIME[ $mime ] ) ) {
            return self::MIME[ $mime ];
        }
        $sub = (string) substr( strrchr( '/' . $mime, '/' ), 1 );
        return '' !== $sub ? preg_replace( '/[^a-z0-9]+/', '', $sub ) : '';
    }

    /** The name of the kind in plain words ("HEIC"). */
    public static function label( $mime, $filename = '' ) {
        $key = self::key( $mime, $filename );
        return isset( self::LABEL[ $key ] ) ? self::LABEL[ $key ] : strtoupper( $key );
    }

    /**
     * Does the action read this kind of file (after the broad rule said yes)? true = yes or unknown.
     */
    public static function refine( array $def, $mime, $filename = '' ) {
        $key = self::key( $mime, $filename );
        if ( '' === $key ) {
            return true;
        }
        $table = self::table();
        if ( isset( $table[ $def['id'] ] ) ) {
            $row = $table[ $def['id'] ];
            if ( in_array( $key, $row['no'], true ) ) {
                return false;
            }
            if ( in_array( $key, $row['ok'], true ) ) {
                return true;
            }
        }
        // a kind the table was not asked about: the contract's own list, when the action's file field has one
        $list = self::contract_list( $def );
        if ( $list ) {
            $mime = strtolower( (string) $mime );
            $ext  = strtolower( (string) pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
            return in_array( $mime, $list['mimes'], true ) || ( '' !== $ext && in_array( $ext, $list['exts'], true ) ) || in_array( $key, $list['keys'], true );
        }
        return true;
    }

    /** Why the action cannot read a file, in plain words, with a way forward. */
    public static function why( array $def, $mime, $filename = '' ) {
        $label = self::label( $mime, $filename );
        $key   = self::key( $mime, $filename );
        $name  = isset( $def['label'] ) && '' !== $def['label'] ? $def['label'] : $def['id'];
        $hint  = in_array( $key, array( 'heic', 'tiff', 'bmp', 'psd', 'tga', 'jxl', 'avif', 'webp', 'ico' ), true )
            ? __( 'Convert it to JPEG or PNG first (the Convert action does it), then use this action on the copy.', 'davix-h2i' )
            : __( 'Choose a file of a kind this action reads.', 'davix-h2i' );
        /* translators: 1: action name, 2: kind of file, for example HEIC */
        return sprintf( __( '%1$s cannot read %2$s files. %3$s', 'davix-h2i' ), $name, '' !== $label ? $label : __( 'this kind of', 'davix-h2i' ), $hint );
    }

    /** What the service answered for each action and each kind of sample: op => { ok: kinds, no: kinds }. */
    public static function table() {
        if ( null === self::$table ) {
            $file        = __DIR__ . '/formats.php';
            $data        = is_file( $file ) ? include $file : array();
            self::$table = isset( $data['ops'] ) && is_array( $data['ops'] ) ? $data['ops'] : array();
        }
        return self::$table;
    }

    /** The kinds the contract lists for the action's file field, or null. */
    private static function contract_list( array $def ) {
        $id = isset( $def['endpoint'] ) ? (string) $def['endpoint'] : '';
        if ( '' === $id ) {
            return null;
        }
        $field = isset( $def['file_field'] ) ? (string) $def['file_field'] : '';
        $key   = $id . ':' . $field;
        if ( array_key_exists( $key, self::$lists ) ) {
            return self::$lists[ $key ];
        }
        $out      = null;
        $endpoint = Contract::endpoint( $id );
        if ( $endpoint && isset( $endpoint['request']['fields'] ) ) {
            foreach ( $endpoint['request']['fields'] as $f ) {
                if ( isset( $f['name'], $f['type'] ) && $f['name'] === $field && 'file' === $f['type'] && ! empty( $f['file']['mimeTypes'] ) ) {
                    $mimes = array_map( 'strtolower', (array) $f['file']['mimeTypes'] );
                    $exts  = isset( $f['file']['extensions'] ) ? array_map( function ( $e ) { return strtolower( ltrim( (string) $e, '.' ) ); }, (array) $f['file']['extensions'] ) : array();
                    $keys  = array();
                    foreach ( $mimes as $m ) {
                        if ( isset( self::MIME[ $m ] ) ) {
                            $keys[] = self::MIME[ $m ];
                        }
                    }
                    foreach ( $exts as $e ) {
                        if ( isset( self::EXT[ $e ] ) ) {
                            $keys[] = self::EXT[ $e ];
                        }
                    }
                    $out = array( 'mimes' => $mimes, 'exts' => $exts, 'keys' => array_values( array_unique( $keys ) ) );
                }
            }
        }
        self::$lists[ $key ] = $out;
        return $out;
    }
}
