<?php

namespace DavixWP\Usage;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The small pieces of the plan screens: a figure as text, and when the plan period renews. */
final class UsageView {

    public static function num( $n ) {
        $n = (float) $n;
        return floor( $n ) === $n ? number_format_i18n( $n ) : number_format_i18n( $n, 2 );
    }

    private static function date( $iso ) {
        $t = strtotime( $iso );
        return $t ? wp_date( get_option( 'date_format' ), $t ) : '';
    }

    /** The date the plan period ends, and how far away that is, as text. */
    public static function renews( array $current ) {
        if ( empty( $current['period_end'] ) ) {
            return array( '', '' );
        }
        $end  = strtotime( $current['period_end'] );
        $days = max( 0, (int) ceil( ( $end - time() ) / DAY_IN_SECONDS ) );
        /* translators: %d: days */
        return array( self::date( $current['period_end'] ), sprintf( _n( 'in %d day', 'in %d days', $days, 'davix-h2i' ), $days ) );
    }
}
