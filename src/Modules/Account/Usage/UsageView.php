<?php

namespace DavixWP\Modules\Account\Usage;

use DavixWP\Admin\Ui;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The pieces of the usage screens (stats, activity chart, tables). Each prints one block from the figures UsageData fetched. */
final class UsageView {

    public static function num( $n ) {
        $n = (float) $n;
        return floor( $n ) === $n ? number_format_i18n( $n ) : number_format_i18n( $n, 2 );
    }

    public static function bytes( $n ) {
        return size_format( (float) $n, 1 ) ?: '0 B';
    }

    private static function date( $iso, $format = '' ) {
        $t = strtotime( $iso );
        return $t ? wp_date( $format ? $format : get_option( 'date_format' ), $t ) : '';
    }

    private static function ago( $iso ) {
        $t = strtotime( $iso );
        /* translators: %s: a time span such as "5 minutes" */
        return $t ? sprintf( __( '%s ago', 'davix-h2i' ), human_time_diff( $t, time() ) ) : '';
    }

    /** The range switch: links, so the page stays plain. */
    public static function range_switch( $current, $url_for ) {
        echo '<nav class="dvx-urange" aria-label="' . esc_attr__( 'Period', 'davix-h2i' ) . '">';
        foreach ( UsageData::ranges() as $id => $label ) {
            echo '<a class="' . ( $id === $current ? 'is-active' : '' ) . '" href="' . esc_url( call_user_func( $url_for, $id ) ) . '"' . ( $id === $current ? ' aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';
    }

    /** Days left in the plan period, as text. */
    public static function renews( array $current ) {
        if ( empty( $current['period_end'] ) ) {
            return array( '', '' );
        }
        $end  = strtotime( $current['period_end'] );
        $days = max( 0, (int) ceil( ( $end - time() ) / DAY_IN_SECONDS ) );
        /* translators: %d: days */
        return array( self::date( $current['period_end'] ), sprintf( _n( 'in %d day', 'in %d days', $days, 'davix-h2i' ), $days ) );
    }

    /** One row of figures for the chosen range. */
    public static function totals( array $b ) {
        $t = isset( $b['totals'] ) ? $b['totals'] : array();
        $p = isset( $b['previous'] ) ? $b['previous'] : array();
        $delta = function ( $now, $before ) {
            if ( ! $before ) {
                return '';
            }
            $pct = round( 100 * ( $now - $before ) / $before );
            /* translators: %s: signed percent */
            return sprintf( __( '%s than before', 'davix-h2i' ), ( $pct >= 0 ? '+' : '' ) . $pct . '%' );
        };
        echo '<div class="dvx-stats">';
        Ui::stat( __( 'Files processed', 'davix-h2i' ), self::num( isset( $t['files'] ) ? $t['files'] : 0 ), $delta( isset( $t['files'] ) ? $t['files'] : 0, isset( $p['files'] ) ? $p['files'] : 0 ) );
        Ui::stat( __( 'Requests', 'davix-h2i' ), self::num( isset( $t['requests'] ) ? $t['requests'] : 0 ), $delta( isset( $t['requests'] ) ? $t['requests'] : 0, isset( $p['requests'] ) ? $p['requests'] : 0 ) );
        Ui::stat( __( 'Failed', 'davix-h2i' ), self::num( isset( $t['errors'] ) ? $t['errors'] : 0 ) );
        Ui::stat( __( 'Sent', 'davix-h2i' ), self::bytes( isset( $t['bytes_in'] ) ? $t['bytes_in'] : 0 ) );
        Ui::stat( __( 'Received', 'davix-h2i' ), self::bytes( isset( $t['bytes_out'] ) ? $t['bytes_out'] : 0 ) );
        echo '</div>';
    }

    /** Activity over time: one bar a day; hover or focus a bar for that day's figures. */
    public static function chart( array $days ) {
        if ( ! $days ) {
            Ui::empty_state( __( 'No activity in this period yet.', 'davix-h2i' ), 'dashicons-chart-bar' );
            return;
        }
        $max = 1;
        foreach ( $days as $d ) {
            $max = max( $max, (int) $d['files'] );
        }
        echo '<div class="dvx-uchart" role="img" aria-label="' . esc_attr__( 'Files processed per day', 'davix-h2i' ) . '">';
        $n    = count( $days );
        $step = $n > 20 ? 5 : ( $n > 10 ? 2 : 1 );
        foreach ( $days as $i => $d ) {
            $h = $d['files'] ? max( 4, round( 100 * $d['files'] / $max ) ) : 0;
            /* translators: 1: date, 2: files, 3: requests, 4: failed */
            $tip = sprintf( __( '%1$s: %2$s files, %3$s requests, %4$s failed', 'davix-h2i' ), self::date( $d['date'], 'M j' ), self::num( $d['files'] ), self::num( $d['requests'] ), self::num( $d['errors'] ) );
            echo '<div class="dvx-uchart__col' . ( ! empty( $d['errors'] ) ? ' has-errors' : '' ) . '" tabindex="0" title="' . esc_attr( $tip ) . '" aria-label="' . esc_attr( $tip ) . '"><span class="dvx-uchart__bar" style="height:' . esc_attr( $h ) . '%"></span><em>' . ( 0 === $i % $step ? esc_html( self::date( $d['date'], 'j' ) ) : '&nbsp;' ) . '</em></div>';
        }
        echo '</div>';
    }

    /** How the allowance is divided, by kind of work, each with its own bar. */
    public static function allowance( array $allowance ) {
        if ( empty( $allowance['operations'] ) ) {
            return;
        }
        echo '<div class="dvx-ukinds">';
        foreach ( $allowance['operations'] as $op ) {
            $usd   = isset( $op['unit'] ) && 'usd' === $op['unit'];
            $used  = isset( $op['used'] ) ? (float) $op['used'] : 0;
            $limit = isset( $op['limit'] ) && null !== $op['limit'] ? (float) $op['limit'] : null;
            $fmt   = function ( $v ) use ( $usd ) {
                return ( $usd ? '$' : '' ) . self::num( $v );
            };
            $mode  = isset( $op['mode'] ) ? $op['mode'] : '';
            $note  = 'shared' === $mode ? __( 'Counts against the shared pool', 'davix-h2i' ) : ( 'capped' === $mode ? __( 'Has its own cap', 'davix-h2i' ) : ( 'own' === $mode ? __( 'Has its own allowance', 'davix-h2i' ) : '' ) );
            echo '<div class="dvx-ukind"><div class="dvx-ukind__head"><strong>' . esc_html( isset( $op['label'] ) ? $op['label'] : $op['id'] ) . '</strong><span>' . esc_html( $fmt( $used ) . ( null !== $limit ? ' / ' . $fmt( $limit ) : '' ) ) . '</span></div>';
            if ( null !== $limit && $limit > 0 ) {
                echo Ui::bar( 100 * $used / $limit ); // phpcs:ignore WordPress.Security.EscapeOutput
            }
            if ( empty( $op['enabled'] ) && isset( $op['enabled'] ) ) {
                echo '<div class="dvx-muted">' . esc_html__( 'Not included in your plan', 'davix-h2i' ) . '</div>';
            } elseif ( $note ) {
                echo '<div class="dvx-muted">' . esc_html( $note ) . '</div>';
            }
            echo '</div>';
        }
        echo '</div>';
        if ( ! empty( $allowance['shared'] ) ) {
            $s = $allowance['shared'];
            /* translators: 1: used, 2: pool size, 3: reserved */
            echo '<p class="dvx-muted">' . esc_html( sprintf( __( 'Shared pool: %1$s of %2$s used, %3$s kept for the kinds with their own allowance.', 'davix-h2i' ), self::num( isset( $s['used'] ) ? $s['used'] : 0 ), self::num( isset( $s['limit'] ) ? $s['limit'] : 0 ), self::num( isset( $s['reserved'] ) ? $s['reserved'] : 0 ) ) ) . '</p>';
        }
    }

    /** The most used actions. */
    public static function operations( array $ops, $limit = 8 ) {
        if ( ! $ops ) {
            Ui::empty_state( __( 'Nothing used yet.', 'davix-h2i' ), 'dashicons-list-view' );
            return;
        }
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'Action', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Files', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Requests', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Failed', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Last used', 'davix-h2i' ) . '</th></tr></thead><tbody>';
        foreach ( array_slice( $ops, 0, $limit ) as $o ) {
            echo '<tr><td>' . esc_html( $o['label'] ) . '<div class="dvx-muted">' . esc_html( isset( $o['category_label'] ) ? $o['category_label'] : '' ) . '</div></td><td class="dvx-num">' . esc_html( self::num( $o['files'] ) ) . '</td><td class="dvx-num">' . esc_html( self::num( $o['requests'] ) ) . '</td><td class="dvx-num">' . esc_html( self::num( $o['errors'] ) ) . '</td><td class="dvx-muted">' . esc_html( ! empty( $o['last_used'] ) ? self::ago( $o['last_used'] ) : '-' ) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }

    /** The latest requests, newest first. */
    public static function calls( array $calls ) {
        if ( ! $calls ) {
            Ui::empty_state( __( 'No requests yet.', 'davix-h2i' ), 'dashicons-backup' );
            return;
        }
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'When', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Action', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Result', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Files', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Size out', 'davix-h2i' ) . '</th><th>' . esc_html__( 'From', 'davix-h2i' ) . '</th></tr></thead><tbody>';
        foreach ( $calls as $c ) {
            $ok = isset( $c['status'] ) && 'success' === $c['status'];
            echo '<tr><td class="dvx-muted">' . esc_html( self::ago( $c['at'] ) ) . '</td><td>' . esc_html( isset( $c['operation']['label'] ) ? $c['operation']['label'] : '' ) . '</td><td>' . Ui::badge( $ok ? __( 'Done', 'davix-h2i' ) : __( 'Failed', 'davix-h2i' ), $ok ? 'success' : 'danger' ) . '</td><td class="dvx-num">' . esc_html( self::num( isset( $c['files'] ) ? $c['files'] : 0 ) ) . '</td><td class="dvx-num">' . esc_html( self::bytes( isset( $c['bytes_out'] ) ? $c['bytes_out'] : 0 ) ) . '</td><td class="dvx-muted">' . esc_html( isset( $c['app'] ) ? $c['app'] : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
        }
        echo '</tbody></table></div>';
    }

    /** Use by API key. */
    public static function keys( array $keys ) {
        if ( ! $keys ) {
            return;
        }
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'Key', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Files', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Failed', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Last used', 'davix-h2i' ) . '</th><th></th></tr></thead><tbody>';
        foreach ( $keys as $k ) {
            echo '<tr><td>' . esc_html( ! empty( $k['label'] ) ? $k['label'] : '#' . $k['api_key_id'] ) . '</td><td class="dvx-num">' . esc_html( self::num( $k['files'] ) ) . '</td><td class="dvx-num">' . esc_html( self::num( $k['errors'] ) ) . '</td><td class="dvx-muted">' . esc_html( ! empty( $k['last_used'] ) ? self::ago( $k['last_used'] ) : '-' ) . '</td><td>' . ( ! empty( $k['expired'] ) ? Ui::badge( __( 'Expired', 'davix-h2i' ), 'warning' ) : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
        }
        echo '</tbody></table></div>';
    }

    /** The rules of the plan, as short rows. */
    public static function limits( array $plan ) {
        $rows = array();
        if ( isset( $plan['max_api_keys'] ) ) {
            $rows[] = array( __( 'API keys', 'davix-h2i' ), sprintf( /* translators: 1: in use, 2: allowed */ __( '%1$s of %2$s in use', 'davix-h2i' ), self::num( isset( $plan['keys_in_use'] ) ? $plan['keys_in_use'] : 0 ), self::num( $plan['max_api_keys'] ) ) );
        }
        if ( isset( $plan['detail_retention_days'] ) ) {
            $rows[] = array( __( 'Request details are kept', 'davix-h2i' ), sprintf( /* translators: %s: days */ _n( '%s day', '%s days', (int) $plan['detail_retention_days'], 'davix-h2i' ), self::num( $plan['detail_retention_days'] ) ) );
        }
        if ( ! empty( $plan['allowance']['retention'] ) ) {
            $r      = $plan['allowance']['retention'];
            $rows[] = array( __( 'Result files are kept', 'davix-h2i' ), self::num( $r['value'] ) . ' ' . ( isset( $r['unit'] ) ? $r['unit'] : '' ) );
        }
        if ( ! empty( $plan['jobs'] ) ) {
            $j      = $plan['jobs'];
            $rows[] = array( __( 'Background jobs', 'davix-h2i' ), ! empty( $j['allowed'] ) ? sprintf( /* translators: %s: number running */ __( 'Allowed (%s running now)', 'davix-h2i' ), self::num( isset( $j['active_now'] ) ? $j['active_now'] : 0 ) ) : __( 'Not included', 'davix-h2i' ) );
        }
        if ( isset( $plan['allowance']['overage'] ) ) {
            $rows[] = array( __( 'When the allowance is used up', 'davix-h2i' ), 'allow' === $plan['allowance']['overage'] ? __( 'You can continue; extra use is billed', 'davix-h2i' ) : __( 'New requests wait until the period renews', 'davix-h2i' ) );
        }
        foreach ( isset( $plan['rate_limits'] ) ? (array) $plan['rate_limits'] : array() as $rl ) {
            $rows[] = array( isset( $rl['label'] ) ? $rl['label'] : __( 'Rate limit', 'davix-h2i' ), isset( $rl['limit'] ) ? self::num( $rl['limit'] ) . ( isset( $rl['per'] ) ? ' / ' . $rl['per'] : '' ) : '' );
        }
        if ( ! $rows ) {
            return;
        }
        echo '<dl class="dvx-ulimits">';
        foreach ( $rows as $r ) {
            echo '<div><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
        }
        echo '</dl>';
    }

    /** Failed requests grouped by what went wrong, with the hint. */
    public static function errors( array $errors, $limit = 5 ) {
        if ( ! $errors ) {
            return;
        }
        echo '<ul class="dvx-uerrors">';
        foreach ( array_slice( $errors, 0, $limit ) as $e ) {
            echo '<li><strong>' . esc_html( $e['title'] ) . '</strong> <span class="dvx-muted">' . esc_html( sprintf( /* translators: %s: count */ _n( '%s time', '%s times', (int) $e['count'], 'davix-h2i' ), self::num( $e['count'] ) ) ) . '</span><div class="dvx-muted">' . esc_html( isset( $e['hint'] ) ? $e['hint'] : '' ) . '</div></li>';
        }
        echo '</ul>';
    }
}
