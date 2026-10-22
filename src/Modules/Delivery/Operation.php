<?php

namespace DavixWP\Modules\Delivery;

use DavixWP\Core\Context;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * "Modern formats": one call to the service's responsive-sizes endpoint that makes every size of an image in every wanted format.
 * The result is not added to the Media Library; it is kept next to the files (see Sidecars).
 */
final class Operation {

    const ID = 'delivery.modern';

    public static function register( Context $c ) {
        $c->add_operation(
            array(
                'id'            => self::ID,
                'endpoint'      => 'images.variants',
                'label'         => __( 'Modern formats', 'davix-h2i' ),
                'description'   => __( 'Make WebP and AVIF copies for faster pages. The originals stay as they are.', 'davix-h2i' ),
                'group'         => 'images',
                'file_field'    => 'images',
                'multiple'      => false,
                'accepts'       => array( 'image/jpeg', 'image/png' ),
                'store'         => 'custom',
                'store_handler' => array( Sidecars::class, 'store' ),
                'translate'     => array( __CLASS__, 'params' ),
                'async'         => false,
                'hidden'        => true,
                'surfaces'      => array( 'bulk', 'cli' ),
                'release'       => '2.2',
            )
        );
    }

    /**
     * What is asked for an attachment: one entry per size and format that has no fresh copy yet, in order. [ source path, format, width, height ]
     *
     * @return array<int,array>
     */
    private static function plan( $id ) {
        $out = array();
        foreach ( Sidecars::sources( $id ) as $s ) {
            foreach ( Settings::formats() as $format ) {
                if ( ! Sidecars::usable( $s['path'], $format ) && ! Sidecars::is_declined( $id, $s['path'], $format ) ) {
                    $out[] = array( $s['path'], $format, $s['width'], $s['height'] );
                }
            }
        }
        return $out;
    }

    /** The source and format of each file the service was asked for, in the same order. */
    public static function asked( $id ) {
        return array_map(
            function ( $p ) {
                return array( $p[0], $p[1] );
            },
            self::plan( $id )
        );
    }

    public static function params( array $params, array $req = array() ) {
        $id      = isset( $req['object_id'] ) ? (int) $req['object_id'] : 0;
        $quality = (int) Options::get( 'delivery.quality', 80 );
        $rows    = array();
        foreach ( self::plan( $id ) as $i => $p ) {
            $rows[] = array( 'name' => 'm' . $i, 'width' => $p[2], 'height' => $p[3], 'fit' => 'cover', 'format' => $p[1], 'quality' => $quality );
        }
        return array( 'variants' => $rows );
    }
}
