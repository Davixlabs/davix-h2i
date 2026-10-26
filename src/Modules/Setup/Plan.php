<?php

namespace DavixWP\Modules\Setup;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What the answers of the wizard turn into: the automatic rules to make and the settings to save. Nothing is made here; the review step shows it and
 * Applier makes it. Every rule is written out completely and marked as made by the wizard, so a later run of the wizard replaces its own rules and never
 * touches the ones the person made by hand.
 */
final class Plan {

    const ORIGIN = 'wizard';
    const IMG    = array( 'image/jpeg', 'image/png', 'image/webp' );

    /** The answers a person starts with: what suits most sites. */
    public static function defaults() {
        return array(
            'output'  => array( 'mode' => 'replace', 'backup' => true, 'keep' => 24 ),
            'images'  => array( 'optimize' => true, 'max_width' => 2000, 'strip_gps' => true, 'modern' => true, 'avif' => false, 'quality' => 80 ),
            'alt'     => array( 'enabled' => true, 'language' => '', 'tone' => '', 'caption' => false, 'title' => false ),
            'posts'   => array( 'excerpt' => false, 'social' => false, 'pictures' => false, 'pages' => false, 'products' => false ),
            'pdf'     => array( 'compress' => false, 'profile' => 'ebook', 'cover' => false ),
            'alerts'  => array( 'email' => true, 'to' => '', 'threshold' => 80 ),
        );
    }

    /** The answers given, over the defaults, each one made safe. */
    public static function answers( array $given ) {
        $d = self::defaults();
        $a = array();
        foreach ( $d as $group => $defaults ) {
            $in = isset( $given[ $group ] ) && is_array( $given[ $group ] ) ? $given[ $group ] : array();
            foreach ( $defaults as $key => $default ) {
                $a[ $group ][ $key ] = array_key_exists( $key, $in ) ? self::cast( $in[ $key ], $default ) : $default;
            }
        }
        $a['output']['mode']       = 'copy' === $a['output']['mode'] ? 'copy' : 'replace';
        $a['output']['keep']       = max( 1, min( 720, (int) $a['output']['keep'] ) );
        $a['images']['max_width']  = max( 0, min( 10000, (int) $a['images']['max_width'] ) );
        $a['images']['quality']    = max( 40, min( 95, (int) $a['images']['quality'] ) );
        $a['alt']['language']      = isset( self::languages()[ $a['alt']['language'] ] ) ? $a['alt']['language'] : '';
        $a['alt']['tone']          = isset( self::tones()[ $a['alt']['tone'] ] ) ? $a['alt']['tone'] : '';
        $a['pdf']['profile']       = in_array( $a['pdf']['profile'], array( 'screen', 'ebook', 'printer', 'prepress' ), true ) ? $a['pdf']['profile'] : 'ebook';
        $a['alerts']['to']         = sanitize_email( (string) $a['alerts']['to'] );
        $a['alerts']['threshold']  = max( 50, min( 99, (int) $a['alerts']['threshold'] ) );
        return $a;
    }

    /** The languages and the tones the AI can write in, as the module that owns them says. */
    public static function languages() {
        return (array) apply_filters( 'davix_h2i_ai_languages', array() );
    }

    public static function tones() {
        return (array) apply_filters( 'davix_h2i_ai_tones', array() );
    }

    private static function cast( $value, $default ) {
        if ( is_bool( $default ) ) {
            return in_array( $value, array( true, 1, '1', 'true', 'on', 'yes' ), true );
        }
        if ( is_int( $default ) ) {
            return (int) $value;
        }
        return is_scalar( $value ) ? (string) $value : (string) $default;
    }

    /** An upload rule for pictures or PDFs. */
    private static function file( $action, $kind, array $more = array() ) {
        return array_merge( array( 'action' => $action, 'target' => 'file', 'kind' => $kind, 'on' => array( 'upload' ), 'post_types' => array(), 'types' => array(), 'enabled' => true, 'origin' => self::ORIGIN, 'params' => array() ), $more );
    }

    /** A rule that starts from a post. */
    private static function post( $action, $target, array $on, array $types, array $params ) {
        return array( 'action' => $action, 'target' => $target, 'kind' => 0 === strpos( $target, 'files:' ) ? substr( $target, 6 ) : '', 'on' => $on, 'post_types' => $types, 'types' => array(), 'enabled' => true, 'origin' => self::ORIGIN, 'params' => $params );
    }

    /**
     * @param array $given The answers.
     * @return array{rules:array[],settings:array<string,array>,answers:array}
     */
    public static function build( array $given ) {
        $a     = self::answers( $given );
        $mode  = $a['output']['mode'];
        $rules = array();

        // pictures: smaller, location removed, modern formats
        $chips  = array();
        $fields = array();
        if ( $a['images']['strip_gps'] ) {
            $chips[]           = 'privacy';
            $fields['privacy'] = array( 'strip_gps' => true );
        }
        if ( $a['images']['optimize'] && $a['images']['max_width'] > 0 ) {
            $chips[]          = 'resize';
            $fields['resize'] = array( 'width' => $a['images']['max_width'], 'height' => $a['images']['max_width'], 'fit' => 'fit', 'enlarge' => false );
        }
        if ( $a['images']['optimize'] ) {
            $chips[] = 'smart';
        }
        if ( $chips ) {
            $rules[] = self::file( 'images.chips', 'image', array( 'types' => $a['images']['optimize'] ? self::IMG : array( 'image/jpeg' ), 'mode' => $mode, 'params' => array( 'chips' => $chips, 'fields' => $fields ) ) );
        }
        if ( $a['images']['modern'] ) {
            $rules[] = self::file( 'delivery.modern', 'image', array( 'types' => array( 'image/jpeg', 'image/png' ) ) );
        }

        // pictures: what the AI writes about them
        if ( $a['alt']['enabled'] ) {
            $rules[] = self::file( 'ai.content.alt-text', 'image' );
        }
        if ( $a['alt']['caption'] ) {
            $rules[] = self::file( 'ai.content.caption', 'image' );
        }
        if ( $a['alt']['title'] ) {
            $rules[] = self::file( 'ai.content.title', 'image' );
        }

        // posts
        if ( $a['posts']['excerpt'] ) {
            $rules[] = self::post( 'posts.text.write', 'post', array( 'publish' ), array( 'post' ), array( 'field' => 'excerpt', 'instructions' => '', 'language' => '' ) );
        }
        if ( $a['posts']['social'] ) {
            $rules[] = self::post( 'render.social-card', 'post', array( 'publish' ), array( 'post' ), array( 'set_featured' => true ) );
        }
        if ( $a['posts']['pictures'] ) {
            $types = array( 'post' );
            if ( $a['posts']['pages'] ) {
                $types[] = 'page';
            }
            if ( $a['posts']['products'] ) {
                $types[] = 'product';
            }
            $rules[] = self::post( 'ai.content.alt-text', 'files:image', array( 'publish', 'update' ), $types, array() );
        }

        // PDFs
        if ( $a['pdf']['compress'] ) {
            $rules[] = self::file( 'pdfs.optimize', 'pdf', array( 'types' => array( 'application/pdf' ), 'mode' => $mode, 'params' => array( 'profile' => $a['pdf']['profile'] ) ) );
        }
        if ( $a['pdf']['cover'] ) {
            $rules[] = self::file( 'pdfs.to-images', 'pdf', array( 'types' => array( 'application/pdf' ), 'params' => array( 'pages' => '1', 'format' => 'jpeg', 'width' => 800 ) ) );
        }

        // settings
        $settings = array(
            'images'   => array( 'output' => array( 'mode' => $mode, 'backup' => (bool) $a['output']['backup'] ) ),
            'pdf'      => array( 'output' => array( 'mode' => $mode, 'backup' => (bool) $a['output']['backup'] ) ),
            'runtime'  => array( 'keep_originals' => $a['output']['keep'], 'keep_originals_unit' => 'hours' ),
            'delivery' => array( 'serve' => true, 'formats' => $a['images']['avif'] ? array( 'webp', 'avif' ) : array( 'webp' ), 'quality' => $a['images']['quality'] ),
            'ai'       => array( 'language' => $a['alt']['language'], 'tone' => $a['alt']['tone'] ),
            'notify'   => array( 'email' => array( 'on' => (bool) $a['alerts']['email'], 'to' => $a['alerts']['to'] ), 'usage' => array( 'threshold' => $a['alerts']['threshold'] ) ),
        );
        if ( ! $a['images']['modern'] ) {
            unset( $settings['delivery'] );
        }
        return array( 'rules' => $rules, 'settings' => $settings, 'answers' => $a );
    }
}
