<?php

namespace DavixWP\Modules\Setup;

use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Makes what a Plan describes: the settings, and the automatic rules. The rules an earlier run of the wizard made are replaced; what happens to the rules
 * the person made by hand (or that came from elsewhere) is the person's choice.
 */
final class Applier {

    /** What to do with the rules that are already there. */
    const ADD     = 'add';     // keep them and add the new rules beside them (they may not work well together)
    const DISABLE = 'disable'; // switch them off (kept, not deleted), so the new rules are the only ones on
    const REPLACE = 'replace'; // delete them, so the new rules are the only ones

    /** The rules that are on and were not made by the wizard: what the person has to decide about. */
    public static function others() {
        $out = array();
        foreach ( AutoRules::rules() as $rule ) {
            if ( Plan::ORIGIN !== $rule['origin'] && ! empty( $rule['enabled'] ) ) {
                $out[] = array( 'id' => $rule['id'], 'label' => AutoRules::label( $rule ), 'when' => self::when( $rule ) );
            }
        }
        return $out;
    }

    /** What starts a rule, in a few words. */
    public static function when( array $rule ) {
        if ( 'file' === $rule['target'] ) {
            return 'image' === $rule['kind'] ? __( 'New images', 'davix-h2i' ) : ( 'pdf' === $rule['kind'] ? __( 'New PDFs', 'davix-h2i' ) : __( 'New files', 'davix-h2i' ) );
        }
        $types = array();
        foreach ( $rule['post_types'] as $t ) {
            $o       = get_post_type_object( $t );
            $types[] = $o ? $o->labels->name : $t;
        }
        $what = 'post' === $rule['target'] ? __( 'The post itself', 'davix-h2i' ) : ( 'files:image' === $rule['target'] ? __( 'Pictures it uses', 'davix-h2i' ) : ( 'files:pdf' === $rule['target'] ? __( 'PDFs it uses', 'davix-h2i' ) : __( 'Files it uses', 'davix-h2i' ) ) );
        $when = in_array( 'update', $rule['on'], true ) ? __( 'when published or updated', 'davix-h2i' ) : __( 'when published', 'davix-h2i' );
        /* translators: 1: what it works on, 2: kinds of post, 3: when */
        return sprintf( __( '%1$s · %2$s, %3$s', 'davix-h2i' ), $what, implode( ', ', $types ), $when );
    }

    /** The label and a short line for each rule of a plan: what the review step shows. */
    public static function describe( array $rules ) {
        $out = array();
        foreach ( $rules as $rule ) {
            $out[] = array( 'action' => $rule['action'], 'label' => AutoRules::label( $rule ), 'when' => self::when( $rule ), 'known' => (bool) AutoRules::action( $rule['action'] ) );
        }
        return $out;
    }

    /** Saves the settings of a plan. */
    public static function settings( array $settings ) {
        foreach ( $settings as $section => $values ) {
            Options::update( $section, $values );
        }
    }

    /**
     * @param array  $plan The result of Plan::build.
     * @param string $mode ADD, DISABLE or REPLACE.
     * @return array{added:int,disabled:int,removed:int,replaced:int}|\WP_Error
     */
    public static function apply( array $plan, $mode = self::ADD ) {
        foreach ( $plan['rules'] as $rule ) {
            if ( ! AutoRules::action( $rule['action'] ) ) {
                return new \WP_Error( 'davix_h2i_setup', __( 'A part of this setup is not available with your plan.', 'davix-h2i' ), array( 'status' => 400 ) );
            }
        }
        $current  = AutoRules::rules();
        $kept     = array();
        $replaced = 0;
        $removed  = 0;
        $disabled = 0;
        foreach ( $current as $rule ) {
            if ( Plan::ORIGIN === $rule['origin'] ) {
                $replaced++; // made by an earlier run of the wizard: replaced by the new ones
                continue;
            }
            if ( self::REPLACE === $mode ) {
                $removed++;
                continue;
            }
            if ( self::DISABLE === $mode && ! empty( $rule['enabled'] ) ) {
                $rule['enabled'] = false;
                $disabled++;
            }
            $kept[] = $rule;
        }
        $new = array();
        foreach ( $plan['rules'] as $rule ) {
            $rule['id']      = AutoRules::new_id();
            $rule['enabled'] = true;
            $new[]           = $rule;
        }
        $all   = array_merge( $kept, $new );
        $saved = AutoRules::save( $all );
        if ( count( $saved ) < count( $all ) ) {
            return new \WP_Error( 'davix_h2i_setup', __( 'There are too many automatic rules already. Remove one first.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        self::settings( $plan['settings'] );
        return array( 'added' => count( $new ), 'disabled' => $disabled, 'removed' => $removed, 'replaced' => $replaced );
    }
}
