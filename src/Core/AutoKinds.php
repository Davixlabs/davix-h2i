<?php
/**
 * The three kinds of file the Automatic rules tell apart (pictures, PDFs, every other file), and which automatic actions can work on which kind. An action
 * says what it accepts (file type prefixes); a kind is "fit" for it when one of the kind's usual file types is accepted.
 */

namespace DavixWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoKinds {

    const IMAGE = 'image';
    const PDF   = 'pdf';
    const OTHER = 'other';

    /** @return string[] */
    public static function all() {
        return array( self::IMAGE, self::PDF, self::OTHER );
    }

    public static function label( $kind ) {
        $labels = array(
            self::IMAGE => __( 'Images', 'davix-h2i' ),
            self::PDF   => __( 'PDFs', 'davix-h2i' ),
            self::OTHER => __( 'Other files', 'davix-h2i' ),
        );
        return isset( $labels[ $kind ] ) ? $labels[ $kind ] : $kind;
    }

    /** The name of the main tab of the Media Library sidebar for a kind of file. */
    public static function main_label( $kind ) {
        $labels = array(
            self::IMAGE => __( 'Image', 'davix-h2i' ),
            self::PDF   => __( 'PDF', 'davix-h2i' ),
            self::OTHER => __( 'File', 'davix-h2i' ),
        );
        return isset( $labels[ $kind ] ) ? $labels[ $kind ] : $kind;
    }

    /** The kind of a file type. */
    public static function of_mime( $mime ) {
        $mime = (string) $mime;
        if ( 0 === strpos( $mime, 'image/' ) ) {
            return self::IMAGE;
        }
        return 'application/pdf' === $mime ? self::PDF : self::OTHER;
    }

    /** Usual file types of a kind: what an action has to accept to be offered for it. */
    public static function samples( $kind ) {
        if ( self::IMAGE === $kind ) {
            return array( 'image/jpeg' );
        }
        if ( self::PDF === $kind ) {
            return array( 'application/pdf' );
        }
        return array(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/msword',
            'text/plain',
            'text/csv',
            'audio/mpeg',
            'video/mp4',
        );
    }

    /** Whether an automatic action (one that works on a file) can work on files of this kind. */
    public static function fits( array $action, $kind ) {
        if ( isset( $action['trigger'] ) && 'upload' !== $action['trigger'] ) {
            return false;
        }
        $accepts = array_filter( (array) $action['accepts'], 'strlen' );
        $hit     = false;
        foreach ( self::samples( $kind ) as $mime ) {
            foreach ( $accepts as $prefix ) {
                if ( 0 === strpos( $mime, $prefix ) ) {
                    $hit = true;
                }
            }
        }
        if ( ! $hit ) {
            return false;
        }
        // an action that lists the file types it is made for must list one of this kind
        $listed = isset( $action['types'] ) && is_callable( $action['types'] ) ? (array) call_user_func( $action['types'] ) : ( isset( $action['types'] ) ? $action['types'] : array() );
        $types  = is_array( $listed ) ? array_keys( $listed ) : array();
        if ( $types ) {
            foreach ( $types as $mime ) {
                if ( self::of_mime( $mime ) === $kind ) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }

    /** The first kind an action fits (for a rule saved before rules had a kind). */
    public static function of_action( array $action ) {
        foreach ( self::all() as $kind ) {
            if ( self::fits( $action, $kind ) ) {
                return $kind;
            }
        }
        return self::IMAGE;
    }
}
