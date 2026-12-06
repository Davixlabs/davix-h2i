<?php
/**
 * Automatic rules that start from a post, page, product or template being published or updated. A rule works on
 *  - the post itself (a social card, a PDF copy ...): one queued job, or
 *  - the files the post uses (its pictures, its PDFs, its other files): each file goes through the rules of its kind as one chain, in list order,
 *    so the result of a rule is the file the next one works on, and a rule that fails leaves the last good result.
 * Which files a post uses is told by the module that knows posts (filter davix_h2i_post_file_ids): the core never names a module.
 */

namespace DavixWP\Core;

use DavixWP\Connection\KeyStore;
use DavixWP\Jobs\Chain;
use DavixWP\Jobs\Queue;
use DavixWP\Media\Guard;
use DavixWP\Media\StateMarker;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoPosts {

    /** How long a post is left alone after its rules ran, so what the rules change (a new featured image) does not start them again. */
    const QUIET = 90;

    /** @var array<int,bool> posts that were just published (their next save is "published", not "updated") */
    private static $published = array();

    public static function hooks() {
        add_action( 'transition_post_status', array( __CLASS__, 'on_transition' ), 20, 3 );
        add_action( 'save_post', array( __CLASS__, 'on_save' ), 30, 2 );
    }

    public static function on_transition( $new, $old, $post ) {
        if ( $post && 'publish' === $new && 'publish' !== $old ) {
            self::$published[ (int) $post->ID ] = true;
        }
    }

    public static function on_save( $post_id, $post ) {
        $post_id = (int) $post_id;
        if ( ! $post || 'publish' !== $post->post_status || 'attachment' === $post->post_type || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || Guard::active() ) {
            return;
        }
        $event = ! empty( self::$published[ $post_id ] ) ? 'publish' : 'update';
        unset( self::$published[ $post_id ] );
        if ( ! KeyStore::has() ) {
            return;
        }
        self::run( $post, $event );
    }

    /** Every rule that starts from this event on this kind of post. */
    public static function run( $post, $event ) {
        $mine = array();
        foreach ( AutoRules::rules() as $rule ) {
            $action = AutoRules::action( $rule['action'] );
            if ( ! $action || empty( $rule['enabled'] ) || 'file' === $rule['target'] || ! in_array( $event, $rule['on'], true ) || ! in_array( $post->post_type, $rule['post_types'], true ) ) {
                continue;
            }
            $mine[] = array( 'rule' => $rule, 'action' => $action );
        }
        if ( ! $mine ) {
            return 0;
        }
        $key = 'davix_h2i_auto_post_' . $post->ID;
        if ( get_transient( $key ) ) {
            return 0;
        }
        set_transient( $key, 1, self::QUIET );
        $queued = 0;
        // the post itself
        foreach ( $mine as $m ) {
            if ( 'post' !== $m['rule']['target'] || ! is_callable( $m['action']['plan'] ) ) {
                continue;
            }
            $plan = call_user_func( $m['action']['plan'], $m['rule']['params'], (int) $post->ID );
            if ( ! $plan || empty( $plan['operation'] ) ) {
                continue;
            }
            $queued += Queue::enqueue(
                array(
                    'operation' => $plan['operation'],
                    'object_id' => isset( $plan['object_id'] ) ? (int) $plan['object_id'] : 0,
                    'params'    => isset( $plan['params'] ) ? (array) $plan['params'] : array(),
                    'source'    => 'publish',
                    'user_id'   => (int) $post->post_author,
                )
            ) ? 1 : 0;
        }
        // the files it uses, each through the rules of its kind
        $by_kind = array();
        foreach ( $mine as $m ) {
            if ( 0 === strpos( $m['rule']['target'], 'files:' ) ) {
                $by_kind[ $m['rule']['kind'] ][] = $m['rule']['id'];
            }
        }
        if ( $by_kind ) {
            foreach ( array_unique( array_map( 'intval', (array) apply_filters( 'davix_h2i_post_file_ids', array(), (int) $post->ID ) ) ) as $file ) {
                $kind = AutoKinds::of_mime( (string) get_post_mime_type( $file ) );
                if ( empty( $by_kind[ $kind ] ) ) {
                    continue;
                }
                $touched = StateMarker::is_touched( $file ); // already made or changed by Davix H2I (for example by the rules of its own upload)
                $ids       = array();
                foreach ( $by_kind[ $kind ] as $id ) {
                    $rule = AutoRules::find( $id );
                    if ( $rule && ( ! $touched || ! empty( $rule['generated'] ) ) ) {
                        $ids[] = $id;
                        $mime  = (string) get_post_mime_type( $file );
                        $act   = AutoRules::action( $rule['action'] );
                        if ( ! empty( $rule['stop'] ) && $act && AutoRules::mime_matches( $rule, $act, $mime ) && true === AutoConditions::check( $rule, $file ) ) {
                            break; // "stop after this rule": the ones after it are not for this file
                        }
                    }
                }
                if ( $ids ) {
                    Chain::start( $file, $ids, (int) $post->post_author );
                    $queued++;
                }
            }
        }
        return $queued;
    }
}
