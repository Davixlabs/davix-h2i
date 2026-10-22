<?php

namespace DavixWP\Modules\Presets;

use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Applier {

    /** Is this rule already among the saved ones? Same action, and for the chip rule the same chips. */
    private static function has( array $rules, array $want ) {
        foreach ( $rules as $rule ) {
            if ( $rule['action'] !== $want['action'] || empty( $rule['enabled'] ) ) {
                continue;
            }
            if ( 'images.chips' === $want['action'] ) {
                $a = isset( $rule['params']['chips'] ) ? (array) $rule['params']['chips'] : array();
                $b = isset( $want['params']['chips'] ) ? (array) $want['params']['chips'] : array();
                sort( $a );
                sort( $b );
                if ( $a !== $b ) {
                    continue;
                }
            }
            return true;
        }
        return false;
    }

    /** True when every rule of the preset is in place. */
    public static function active( array $preset ) {
        $rules = AutoRules::rules();
        foreach ( $preset['rules'] as $want ) {
            if ( ! self::has( $rules, $want ) ) {
                return false;
            }
        }
        return true;
    }

    /** Turns the setup off: the rules it put in place are switched off (not deleted, so you can switch them on again on the Automatic screen). */
    public static function remove( $id ) {
        $all = Catalog::all();
        if ( ! isset( $all[ $id ] ) ) {
            return new \WP_Error( 'davix_h2i_preset', __( 'This setup is not available on this site.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $rules = AutoRules::rules();
        $off   = 0;
        foreach ( $all[ $id ]['rules'] as $want ) {
            foreach ( $rules as $i => $rule ) {
                if ( self::has( array( $rule ), $want ) ) {
                    $rules[ $i ]['enabled'] = false;
                    $off++;
                }
            }
        }
        if ( $off ) {
            AutoRules::save( $rules );
        }
        return array( 'off' => $off );
    }

    /**
     * @return array{added:int,kept:int}|\WP_Error
     */
    public static function apply( $id ) {
        $all = Catalog::all();
        if ( ! isset( $all[ $id ] ) || ! Catalog::available( $all[ $id ] ) ) {
            return new \WP_Error( 'davix_h2i_preset', __( 'This setup is not available on this site.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $rules = AutoRules::rules();
        $added = 0;
        $kept  = 0;
        foreach ( $all[ $id ]['rules'] as $want ) {
            if ( self::has( $rules, $want ) ) {
                $kept++;
                continue;
            }
            if ( ! AutoRules::action( $want['action'] ) ) {
                return new \WP_Error( 'davix_h2i_preset', __( 'A part of this setup is not available with your plan.', 'davix-h2i' ), array( 'status' => 400 ) );
            }
            $rule            = $want;
            $rule['id']      = AutoRules::new_id();
            $rule['enabled'] = true;
            $rules[]         = $rule;
            $added++;
        }
        if ( $added ) {
            $saved = AutoRules::save( $rules );
            if ( count( $saved ) < count( $rules ) ) {
                return new \WP_Error( 'davix_h2i_preset', __( 'There are too many automatic rules already. Remove one first.', 'davix-h2i' ), array( 'status' => 400 ) );
            }
        }
        if ( ! empty( $all[ $id ]['settings'] ) ) {
            foreach ( $all[ $id ]['settings'] as $section => $values ) {
                Options::update( $section, $values );
            }
        }
        return array( 'added' => $added, 'kept' => $kept );
    }
}
