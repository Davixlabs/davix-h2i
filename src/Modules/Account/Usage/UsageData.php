<?php

namespace DavixWP\Modules\Account\Usage;

use DavixWP\Connection\ClientFactory;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What the account page and the Overview show about use: the same figures as the customer portal's Usage page
 * (GET /v1/usage, /v1/usage/breakdown and /v1/usage/calls), each cached for a minute so opening the screens never hammers the service.
 */
final class UsageData {

    const RANGES = array( 'period', '7d', '30d', 'month' );

    /** @return string[] range => label */
    public static function ranges() {
        return array(
            'period' => __( 'This plan period', 'davix-h2i' ),
            '7d'     => __( 'Last 7 days', 'davix-h2i' ),
            '30d'    => __( 'Last 30 days', 'davix-h2i' ),
            'month'  => __( 'This month', 'davix-h2i' ),
        );
    }

    public static function range( $wanted ) {
        return in_array( $wanted, self::RANGES, true ) ? $wanted : 'period';
    }

    /** The current plan period (dates, used, quota, bytes, errors). @return array */
    public static function current() {
        $data = self::cached( 'usage', array( 'months' => 1 ), 'usage' );
        return isset( $data['current'] ) && is_array( $data['current'] ) ? $data : array();
    }

    /** Days, totals, operations, keys, errors, jobs and plan for a range. @return array */
    public static function breakdown( $range = 'period' ) {
        $range = self::range( $range );
        return self::cached( 'usage.breakdown', array( 'range' => $range ), 'breakdown_' . $range );
    }

    /** The latest requests. @return array[] */
    public static function calls( $limit = 10 ) {
        $data = self::cached( 'usage.calls', array( 'limit' => (int) $limit ), 'calls_' . (int) $limit );
        return isset( $data['calls'] ) && is_array( $data['calls'] ) ? $data['calls'] : array();
    }

    /** Forget what is cached (the Refresh button). */
    public static function forget() {
        foreach ( array_merge( array( 'usage', 'calls_10', 'calls_5' ), array_map( function ( $r ) {
            return 'breakdown_' . $r;
        }, self::RANGES ) ) as $key ) {
            delete_transient( 'davix_h2i_u_' . $key );
        }
    }

    private static function cached( $endpoint, array $query, $key ) {
        $key    = 'davix_h2i_u_' . $key;
        $cached = get_transient( $key );
        if ( is_array( $cached ) ) {
            return $cached;
        }
        try {
            $out = (array) ClientFactory::make()->call( $endpoint, $query )->data;
        } catch ( \Throwable $e ) {
            return array();
        }
        set_transient( $key, $out, 60 );
        return $out;
    }
}
