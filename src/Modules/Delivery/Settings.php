<?php

namespace DavixWP\Modules\Delivery;

use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** How modern copies are made and shown: serve (on/off), which formats, how much quality to keep. */
final class Settings {

    public static function register() {
        Options::register(
            'delivery',
            array(
                'serve'   => true,
                'formats' => array( 'webp' ),
                'quality' => 80,
            ),
            array( __CLASS__, 'sanitize' )
        );
    }

    public static function sanitize( array $v, array $d ) {
        $formats = array();
        foreach ( (array) ( isset( $v['formats'] ) ? $v['formats'] : array() ) as $f ) {
            if ( in_array( $f, array( 'webp', 'avif' ), true ) ) {
                $formats[] = $f;
            }
        }
        $formats = array_values( array_unique( $formats ) );
        return array(
            'serve'   => ! isset( $v['serve'] ) || ! empty( $v['serve'] ),
            'formats' => $formats ? $formats : array( 'webp' ),
            'quality' => max( 40, min( 95, (int) ( isset( $v['quality'] ) ? $v['quality'] : 80 ) ) ),
        );
    }

    /** Formats to make and to offer, best first (AVIF is smaller than WebP). */
    public static function formats() {
        $on = (array) Options::get( 'delivery.formats', array( 'webp' ) );
        return array_values( array_intersect( array( 'avif', 'webp' ), $on ) );
    }
}
