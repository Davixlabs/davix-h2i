<?php

namespace DavixWP\Usage;

use DavixWP\Connection\ClientFactory;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What the plan screens show about use: the current plan period (GET /v1/usage), cached for a minute so opening the screens never hammers the
 * service. The full figures (charts, requests, keys) are in the customer portal.
 */
final class UsageData {

    const KEY = 'davix_h2i_u_usage';

    /** The current plan period (dates, used, quota, bytes, errors). @return array */
    public static function current() {
        $cached = get_transient( self::KEY );
        if ( is_array( $cached ) ) {
            return self::period( $cached );
        }
        try {
            $out = (array) ClientFactory::make()->call( 'usage', array( 'months' => 1 ) )->data;
        } catch ( \Throwable $e ) {
            return array();
        }
        set_transient( self::KEY, $out, 60 );
        return self::period( $out );
    }

    private static function period( array $data ) {
        return isset( $data['current'] ) && is_array( $data['current'] ) ? $data : array();
    }

    /** Forget what is cached (the Refresh button). */
    public static function forget() {
        delete_transient( self::KEY );
    }
}
