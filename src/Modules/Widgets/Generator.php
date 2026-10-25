<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Modules\Widgets\Types\BaseType;
use DavixWP\Operations\Executor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Makes a widget's file, and tells whether the one a widget already has is still the right one.
 *
 * The fingerprint is a short hash of exactly what would be sent to the service. Settings that only change how the result is shown (alignment, width on
 * the page, caption ...) are never sent, so they never change it: the widget is "out of date" only when a new Generate would make a different file.
 */
final class Generator {

    /** What a Generate with these settings would send, and its fingerprint; or a WP_Error that says what is missing. */
    public static function plan( BaseType $type, array $settings, array $ctx ) {
        $s = $type->sanitize( $settings );
        $p = $type->params( $s, $ctx );
        if ( is_wp_error( $p ) ) {
            return $p;
        }
        $extra = isset( $p['_extra'] ) ? (array) $p['_extra'] : array();
        unset( $p['_extra'] );
        return array(
            'settings' => $s,
            'params'   => $p,
            'extra'    => $extra,
            'hash'     => self::hash( $type, $p, $extra, $type->version( $s, $ctx ) ),
        );
    }

    public static function hash( BaseType $type, array $params, array $extra, array $version = array() ) {
        $data = array( 'type' => $type->id(), 'params' => $params, 'extra' => $extra, 'version' => $version );
        self::sort( $data );
        return substr( sha1( (string) wp_json_encode( $data ) ), 0, 20 );
    }

    private static function sort( &$a ) {
        if ( is_array( $a ) ) {
            if ( array_keys( $a ) !== range( 0, count( $a ) - 1 ) ) {
                ksort( $a );
            }
            foreach ( $a as &$v ) {
                self::sort( $v );
            }
        }
    }

    /**
     * What the editor should see: has the widget an image, is it up to date, what would a Generate cost.
     *
     * @return array state (none|current|stale|incomplete), hash, message, cost, left, fits, image
     */
    public static function state( BaseType $type, array $settings, array $ctx, $stored_hash, $image_id ) {
        $out   = array( 'state' => 'none', 'hash' => '', 'message' => '', 'cost' => 0, 'left' => null, 'fits' => true, 'image' => null );
        $image = (int) $image_id;
        if ( $image && 'attachment' === get_post_type( $image ) ) {
            $out['image'] = self::image( $image );
        }
        $out['allowed'] = CapabilityGate::allows( $type->operation() );
        $plan           = self::plan( $type, $settings, $ctx );
        $s              = $type->sanitize( $settings );
        $cost           = CapabilityGate::cost( $type->operation() ) * $type->count( $s );
        $allow          = CapabilityGate::allowance();
        $left           = null;
        if ( $allow && isset( $allow['total'], $allow['used'] ) && null !== $allow['total'] ) {
            $left = max( 0, (float) $allow['total'] - (float) $allow['used'] );
        }
        $out['cost'] = $cost;
        $out['left'] = $left;
        $out['fits'] = null === $left || $cost <= $left || ( isset( $allow['overage'] ) && 'allow' === $allow['overage'] );
        if ( is_wp_error( $plan ) ) {
            $out['state']   = 'incomplete';
            $out['message'] = $plan->get_error_message();
            return $out;
        }
        $out['hash'] = $plan['hash'];
        if ( $out['image'] ) {
            $out['state'] = ( '' !== (string) $stored_hash && (string) $stored_hash === $plan['hash'] ) ? 'current' : 'stale';
        }
        return $out;
    }

    public static function image( $id ) {
        $id    = (int) $id;
        $thumb = wp_get_attachment_image_url( $id, 'medium' );
        $meta  = wp_get_attachment_metadata( $id );
        return array(
            'id'     => $id,
            'url'    => wp_get_attachment_url( $id ),
            'thumb'  => $thumb ? $thumb : wp_get_attachment_url( $id ),
            'width'  => is_array( $meta ) && isset( $meta['width'] ) ? (int) $meta['width'] : 0,
            'height' => is_array( $meta ) && isset( $meta['height'] ) ? (int) $meta['height'] : 0,
        );
    }

    /**
     * Makes a PDF for a visitor (live mode) and returns its address. It is not added to the Media Library.
     *
     * @return string|\WP_Error
     */
    public static function live( BaseType $type, array $settings, array $ctx, $key ) {
        $plan = self::plan( $type, $settings, $ctx );
        if ( is_wp_error( $plan ) ) {
            return $plan;
        }
        $out = Executor::run(
            array(
                'operation' => $type->operation(),
                'object_id' => 0,
                'params'    => $plan['params'],
                'source'    => 'widget',
                'user_id'   => 0,
                'widget'    => array( 'type' => $type->id(), 'settings' => $plan['settings'], 'hash' => $plan['hash'], 'live' => $key ),
            )
        );
        if ( empty( $out['ok'] ) || empty( $out['outputs'][0]['url'] ) ) {
            return new \WP_Error( 'davix_h2i_widget', $out['message'] ? $out['message'] : __( 'It could not be made now.', 'davix-h2i' ) );
        }
        return (string) $out['outputs'][0]['url'];
    }

    /**
     * Makes the file (or files) and keeps them aside for the editor to look at. The only place a widget calls the service. Nothing is added to the
     * Media Library, and no earlier picture is touched, until commit().
     *
     * @param array $opts replace_id (rewrite this image in place when the result is used), post_id
     * @return array|\WP_Error preview (token and files) and hash
     */
    public static function generate( BaseType $type, array $settings, array $ctx, array $opts = array() ) {
        $plan = self::plan( $type, $settings, $ctx );
        if ( is_wp_error( $plan ) ) {
            return $plan;
        }
        if ( ! CapabilityGate::allows( $type->operation() ) ) {
            return new \WP_Error( 'davix_h2i_widget', __( 'Your plan does not include this feature.', 'davix-h2i' ), array( 'status' => 403 ) );
        }
        $replace = isset( $opts['replace_id'] ) ? (int) $opts['replace_id'] : 0;
        $out     = Executor::run(
            array(
                'operation' => $type->operation(),
                'object_id' => 0,
                'params'    => $plan['params'],
                'extra'     => $plan['extra'],
                'source'    => 'widget',
                'preview'   => true,
                'widget'    => array(
                    'type'       => $type->id(),
                    'settings'   => $plan['settings'],
                    'hash'       => $plan['hash'],
                    'replace_id' => $replace,
                    'post_id'    => isset( $ctx['post_id'] ) ? (int) $ctx['post_id'] : 0,
                ),
            )
        );
        if ( empty( $out['ok'] ) || empty( $out['preview']['token'] ) ) {
            return new \WP_Error( 'davix_h2i_widget', $out['message'] ? $out['message'] : __( 'It could not be made now.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        return array( 'preview' => $out['preview'], 'hash' => $plan['hash'] );
    }

    /**
     * The editor looked at what generate() made and chose to use it: it is added to the Media Library (or rewrites the earlier picture).
     *
     * @return array|\WP_Error image, variants, hash
     */
    public static function commit( BaseType $type, $token, $hash ) {
        $out = Executor::commit( (string) $token );
        if ( empty( $out['ok'] ) ) {
            return new \WP_Error( 'davix_h2i_widget', $out['message'] ? $out['message'] : __( 'It could not be saved now.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $ids = array();
        foreach ( (array) $out['outputs'] as $o ) {
            if ( ! empty( $o['attachment_id'] ) ) {
                $ids[] = (int) $o['attachment_id'];
            }
        }
        if ( ! $ids ) {
            return new \WP_Error( 'davix_h2i_widget', __( 'The service did not return an image.', 'davix-h2i' ), array( 'status' => 502 ) );
        }
        return array(
            'image'    => self::image( $ids[0] ),
            'variants' => array_map( array( __CLASS__, 'image' ), $ids ),
            'hash'     => (string) $hash,
        );
    }
}
