<?php

namespace DavixWP\Modules\Notify;

use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Settings {

    const EVENTS = array( 'usage', 'paused', 'bulk_done', 'job_failed' );

    public static function register() {
        Options::register(
            'notify',
            array(
                'email'     => array( 'on' => true, 'to' => '' ),
                'usage'     => array( 'threshold' => 80 ),
                'webhook'   => array( 'url' => '', 'secret' => '', 'events' => array( 'usage', 'paused', 'bulk_done', 'job_failed' ) ),
            ),
            array( __CLASS__, 'sanitize' )
        );
    }

    public static function sanitize( array $v, array $d ) {
        $email  = isset( $v['email'] ) && is_array( $v['email'] ) ? $v['email'] : array();
        $hook   = isset( $v['webhook'] ) && is_array( $v['webhook'] ) ? $v['webhook'] : array();
        $url    = isset( $hook['url'] ) ? esc_url_raw( trim( (string) $hook['url'] ), array( 'https', 'http' ) ) : '';
        $secret = isset( $hook['secret'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $hook['secret'] ) : '';
        if ( '' !== $url && '' === $secret ) {
            $secret = wp_generate_password( 40, false );
        }
        $events = array();
        foreach ( (array) ( isset( $hook['events'] ) ? $hook['events'] : array() ) as $e ) {
            if ( in_array( $e, self::EVENTS, true ) ) {
                $events[] = $e;
            }
        }
        $to = isset( $email['to'] ) ? sanitize_email( (string) $email['to'] ) : '';
        return array(
            'email'   => array( 'on' => ! isset( $email['on'] ) || ! empty( $email['on'] ), 'to' => $to ),
            'usage'   => array( 'threshold' => max( 50, min( 99, (int) ( isset( $v['usage']['threshold'] ) ? $v['usage']['threshold'] : 80 ) ) ) ),
            'webhook' => array( 'url' => $url, 'secret' => $secret, 'events' => array_values( array_unique( $events ) ) ),
        );
    }

    public static function recipient() {
        $to = (string) Options::get( 'notify.email.to', '' );
        return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
    }
}
