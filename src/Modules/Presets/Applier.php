<?php

namespace DavixWP\Modules\Presets;

use DavixWP\Core\AutoRules;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Applier {

    /** What to do with the rules that are already there when a setup is applied. */
    const ADD     = 'add';     // keep them and add the setup's rules beside them (they may not work well together)
    const DISABLE = 'disable'; // switch them off (kept, not deleted) so the setup's rules are the only ones on
    const REPLACE = 'replace'; // delete them, so the setup's rules are the only ones

    /** Is this rule already among the saved ones? Same action, and for the chip rule the same chips. */
    private static function has( array $rules, array $want ) {
        return null !== self::find( $rules, $want, true );
    }

    /** The key of the saved rule that is the same as $want (a switched-off one too, unless $enabled_only). */
    private static function find( array $rules, array $want, $enabled_only = false ) {
        foreach ( $rules as $key => $rule ) {
            if ( $rule['action'] !== $want['action'] || ( $enabled_only && empty( $rule['enabled'] ) ) ) {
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
            return $key;
        }
        return null;
    }

    /** True when every rule of the preset is in place and on. */
    public static function active( array $preset ) {
        $rules = AutoRules::rules();
        foreach ( $preset['rules'] as $want ) {
            if ( ! self::has( $rules, $want ) ) {
                return false;
            }
        }
        return true;
    }

    /** The keys of the saved rules that are the rules of this setup (on or off). */
    private static function own_keys( array $rules, array $preset ) {
        $keys = array();
        foreach ( $preset['rules'] as $want ) {
            $key = self::find( $rules, $want );
            if ( null !== $key ) {
                $keys[ $key ] = true;
            }
        }
        return $keys;
    }

    /**
     * The rules that are on and are not part of this setup: what the person has to decide about before the setup goes in.
     *
     * @return array[] label of each
     */
    public static function others( $id ) {
        $all = Catalog::all();
        if ( ! isset( $all[ $id ] ) ) {
            return array();
        }
        $rules = AutoRules::rules();
        $own   = self::own_keys( $rules, $all[ $id ] );
        $out   = array();
        foreach ( $rules as $key => $rule ) {
            if ( ! isset( $own[ $key ] ) && ! empty( $rule['enabled'] ) ) {
                $out[] = array( 'id' => $rule['id'], 'label' => AutoRules::label( $rule ), 'when' => self::when_rule( $rule ) );
            }
        }
        return $out;
    }

    /** What starts a rule, in a few words. */
    private static function when_rule( array $rule ) {
        if ( 'file' === $rule['target'] ) {
            return 'image' === $rule['kind'] ? __( 'New images', 'davix-h2i' ) : ( 'pdf' === $rule['kind'] ? __( 'New PDFs', 'davix-h2i' ) : __( 'New files', 'davix-h2i' ) );
        }
        return in_array( 'update', $rule['on'], true ) ? __( 'Posts published or updated', 'davix-h2i' ) : __( 'Posts published', 'davix-h2i' );
    }

    /** What starts a setup, in a few words (a card says it). */
    public static function when( array $preset ) {
        $file = false;
        $post = false;
        foreach ( $preset['rules'] as $r ) {
            if ( 'file' === $r['target'] ) {
                $file = true;
            } else {
                $post = true;
            }
        }
        if ( $file && $post ) {
            return __( 'new uploads and published posts', 'davix-h2i' );
        }
        return $post ? __( 'every published post', 'davix-h2i' ) : __( 'every new upload', 'davix-h2i' );
    }

    /** Turns the setup off: the rules it put in place are switched off (not deleted, so you can switch them on again on the Automatic screen). */
    public static function remove( $id ) {
        $all = Catalog::all();
        if ( ! isset( $all[ $id ] ) ) {
            return new \WP_Error( 'davix_h2i_preset', __( 'This setup is not available on this site.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $rules = AutoRules::rules();
        $off   = 0;
        foreach ( array_keys( self::own_keys( $rules, $all[ $id ] ) ) as $i ) {
            if ( ! empty( $rules[ $i ]['enabled'] ) ) {
                $rules[ $i ]['enabled'] = false;
                $off++;
            }
        }
        if ( $off ) {
            AutoRules::save( $rules );
        }
        return array( 'off' => $off );
    }

    /**
     * @param string $id   The setup.
     * @param string $mode ADD, DISABLE or REPLACE: what to do with the rules that are already there.
     * @return array{added:int,kept:int,disabled:int,removed:int}|\WP_Error
     */
    public static function apply( $id, $mode = self::ADD ) {
        $all = Catalog::all();
        if ( ! isset( $all[ $id ] ) || ! Catalog::available( $all[ $id ] ) ) {
            return new \WP_Error( 'davix_h2i_preset', __( 'This setup is not available on this site.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        foreach ( $all[ $id ]['rules'] as $want ) {
            if ( ! AutoRules::action( $want['action'] ) && ! self::has( AutoRules::rules(), $want ) ) {
                return new \WP_Error( 'davix_h2i_preset', __( 'A part of this setup is not available with your plan.', 'davix-h2i' ), array( 'status' => 400 ) );
            }
        }
        $rules    = AutoRules::rules();
        $own      = self::own_keys( $rules, $all[ $id ] );
        $removed  = 0;
        $disabled = 0;
        if ( self::REPLACE === $mode ) {
            $kept_rules = array();
            foreach ( $rules as $key => $rule ) {
                if ( isset( $own[ $key ] ) ) {
                    $kept_rules[] = $rule;
                } else {
                    $removed++;
                }
            }
            $rules = $kept_rules;
        } elseif ( self::DISABLE === $mode ) {
            foreach ( $rules as $key => $rule ) {
                if ( ! isset( $own[ $key ] ) && ! empty( $rule['enabled'] ) ) {
                    $rules[ $key ]['enabled'] = false;
                    $disabled++;
                }
            }
        }
        $added = 0;
        $kept  = 0;
        foreach ( $all[ $id ]['rules'] as $want ) {
            if ( self::has( $rules, $want ) ) {
                $kept++;
                continue;
            }
            // a rule this setup switched off earlier is switched on again, not added a second time
            $old = self::find( $rules, $want );
            if ( null !== $old ) {
                $rules[ $old ]['enabled'] = true;
                $added++;
                continue;
            }
            $rule            = $want;
            $rule['id']      = AutoRules::new_id();
            $rule['enabled'] = true;
            $rules[]         = $rule;
            $added++;
        }
        if ( $added || $removed || $disabled ) {
            $saved = AutoRules::save( array_values( $rules ) );
            if ( count( $saved ) < count( $rules ) ) {
                return new \WP_Error( 'davix_h2i_preset', __( 'There are too many automatic rules already. Remove one first.', 'davix-h2i' ), array( 'status' => 400 ) );
            }
        }
        return array( 'added' => $added, 'kept' => $kept, 'disabled' => $disabled, 'removed' => $removed );
    }
}
