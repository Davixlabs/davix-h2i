<?php

namespace DavixWP\Modules\Setup;

use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Where the person is in the setup wizard: not started, started (with the step and the answers given so far, saved at every step), or done. The wizard is
 * done only when the person presses Finish (or says they do not need it). A site that already has automatic rules is not asked to set up again.
 */
final class State {

    const NEW     = 'new';
    const STARTED = 'started';
    const DONE    = 'done';

    public static function register() {
        Options::register(
            'wizard',
            array(
                'status'      => self::NEW,
                'step'        => 0,
                'answers'     => array(),
                'finished_at' => 0,
                'skipped'     => false,
            ),
            array( __CLASS__, 'sanitize' )
        );
    }

    public static function sanitize( array $v, array $d ) {
        $status = isset( $v['status'] ) && in_array( $v['status'], array( self::NEW, self::STARTED, self::DONE ), true ) ? $v['status'] : self::NEW;
        return array(
            'status'      => $status,
            'step'        => max( 0, min( 20, (int) ( isset( $v['step'] ) ? $v['step'] : 0 ) ) ),
            'answers'     => self::clean( isset( $v['answers'] ) && is_array( $v['answers'] ) ? $v['answers'] : array() ),
            'finished_at' => max( 0, (int) ( isset( $v['finished_at'] ) ? $v['finished_at'] : 0 ) ),
            'skipped'     => ! empty( $v['skipped'] ),
        );
    }

    /** Answers are plain values: text, numbers, yes/no and short lists of them. */
    public static function clean( array $in, $depth = 0 ) {
        $out = array();
        foreach ( $in as $k => $v ) {
            $key = is_int( $k ) ? $k : preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $k );
            if ( '' === (string) $key ) {
                continue;
            }
            if ( is_array( $v ) ) {
                if ( $depth < 3 ) {
                    $out[ $key ] = self::clean( $v, $depth + 1 );
                }
            } elseif ( is_bool( $v ) || is_int( $v ) || is_float( $v ) ) {
                $out[ $key ] = $v;
            } elseif ( is_scalar( $v ) ) {
                $out[ $key ] = mb_substr( sanitize_text_field( (string) $v ), 0, 200 );
            }
        }
        return $out;
    }

    /** @return array{status:string,step:int,answers:array,finished_at:int,skipped:bool} */
    public static function get() {
        $s = Options::section( 'wizard' );
        // a site that already has automatic rules was set up by hand: it is not nagged
        if ( self::NEW === $s['status'] && AutoRules::rules() ) {
            $s['status'] = self::DONE;
        }
        return $s;
    }

    public static function status() {
        $s = self::get();
        return $s['status'];
    }

    /** Is there something left to finish? (what the header button and the notice on Overview are for) */
    public static function incomplete() {
        return self::DONE !== self::status();
    }

    /** Remembers the step and the answers so far. */
    public static function save( $step, array $answers ) {
        $now = self::get();
        if ( self::DONE === $now['status'] ) {
            return $now;
        }
        return Options::update( 'wizard', array( 'status' => self::STARTED, 'step' => (int) $step, 'answers' => self::clean( $answers ) ) );
    }

    public static function finish( array $answers, $skipped = false ) {
        return Options::update( 'wizard', array( 'status' => self::DONE, 'answers' => self::clean( $answers ), 'finished_at' => time(), 'skipped' => (bool) $skipped ) );
    }

    public static function reopen() {
        return Options::update( 'wizard', array( 'status' => self::STARTED, 'step' => 0, 'skipped' => false ) );
    }
}
