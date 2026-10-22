<?php

namespace DavixWP\Modules\Account\Admin;

use DavixWP\Admin\Shell;
use DavixWP\Admin\Ui;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Modules\Account\Usage\UsageData;
use DavixWP\Modules\Account\Usage\UsageView as V;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Plan & usage: the same figures as the customer portal's Overview and Usage pages, for the period you choose. */
final class PlanPage {

    public function render() {
        $snap   = LimitsService::snapshot();
        $limits = $snap['limits'];

        $refresh = '<button type="button" class="dvs-btn" data-dvx-refresh-limits>' . esc_html__( 'Refresh', 'davix-h2i' ) . '</button>';
        Ui::panel_open( __( 'Plan & usage', 'davix-h2i' ), array( 'actions' => $refresh, 'lead' => __( 'What your plan includes, how much of it you have used, and what used it.', 'davix-h2i' ) ) );

        if ( ! $limits ) {
            Ui::empty_state( $snap['error'] ? $snap['error'] : __( 'Plan details are not available yet. Test your connection first.', 'davix-h2i' ), 'dashicons-warning' );
            Ui::panel_close();
            return;
        }

        $range     = UsageData::range( isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
        $plan      = CapabilityGate::plan();
        $allowance = CapabilityGate::allowance();
        $current   = UsageData::current();
        $current   = isset( $current['current'] ) ? $current['current'] : array();
        $b         = UsageData::breakdown( $range );
        $unit      = $allowance && isset( $allowance['unit'] ) ? $allowance['unit'] : 'files';
        list( $renews, $renews_in ) = V::renews( $current );

        // the plan: where you are in the period
        echo '<div class="dvx-stats">';
        Ui::stat( __( 'Plan', 'davix-h2i' ), $plan && ! empty( $plan['name'] ) ? $plan['name'] : '-' );
        if ( $allowance && isset( $allowance['total'] ) ) {
            $used = isset( $allowance['used'] ) ? $allowance['used'] : 0;
            Ui::stat( __( 'Used this period', 'davix-h2i' ), V::num( $used ), null === $allowance['total'] ? $unit : sprintf( /* translators: 1: total, 2: unit */ __( 'of %1$s %2$s', 'davix-h2i' ), V::num( $allowance['total'] ), $unit ) );
            if ( null !== $allowance['total'] ) {
                Ui::stat( __( 'Left', 'davix-h2i' ), V::num( max( 0, (float) $allowance['total'] - (float) $used ) ), isset( $allowance['overage'] ) && 'allow' === $allowance['overage'] ? __( 'You can continue past it', 'davix-h2i' ) : '' );
            }
        }
        if ( $renews ) {
            Ui::stat( __( 'Renews', 'davix-h2i' ), $renews, $renews_in );
        }
        echo '</div>';
        if ( $allowance && ! empty( $allowance['total'] ) ) {
            $pct = 100 * (float) ( isset( $allowance['used'] ) ? $allowance['used'] : 0 ) / (float) $allowance['total'];
            echo '<div class="dvx-usebar">' . Ui::bar( $pct, sprintf( /* translators: %d: percent */ __( '%d%% used', 'davix-h2i' ), round( $pct ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
        }

        if ( $allowance && ! empty( $allowance['operations'] ) ) {
            Ui::card_open( __( 'How your allowance is divided', 'davix-h2i' ), __( 'Your plan has one shared pool; some kinds of work also have a cap or an allowance of their own.', 'davix-h2i' ) );
            V::allowance( $allowance );
            Ui::card_close();
        }

        // what happened, for the chosen period
        $url_for = function ( $r ) {
            return Shell::url( 'account', 'plan', array( 'range' => $r ) );
        };
        echo '<div class="dvx-usehead"><h3>' . esc_html__( 'Activity', 'davix-h2i' ) . '</h3>';
        V::range_switch( $range, $url_for );
        echo '</div>';
        if ( ! $b ) {
            Ui::empty_state( __( 'The activity figures are not available right now. Try Refresh in a moment.', 'davix-h2i' ), 'dashicons-warning' );
        } else {
            V::totals( $b );
            Ui::card_open( __( 'Activity over time', 'davix-h2i' ), __( 'Files processed each day. Point at a bar for that day. A red tip means some requests failed.', 'davix-h2i' ) );
            V::chart( isset( $b['days'] ) ? (array) $b['days'] : array() );
            Ui::card_close();

            echo '<div class="dvx-grid-2"><div>';
            Ui::card_open( __( 'Most used actions', 'davix-h2i' ) );
            V::operations( isset( $b['operations'] ) ? (array) $b['operations'] : array() );
            Ui::card_close();
            echo '</div><div>';
            Ui::card_open( __( 'What went wrong', 'davix-h2i' ), __( 'Failed requests, grouped by the reason.', 'davix-h2i' ) );
            if ( ! empty( $b['errors'] ) ) {
                V::errors( (array) $b['errors'] );
            } else {
                Ui::empty_state( __( 'No failed requests. Good.', 'davix-h2i' ), 'dashicons-yes-alt' );
            }
            Ui::card_close();
            echo '</div></div>';

            Ui::card_open( __( 'Latest requests', 'davix-h2i' ) );
            V::calls( UsageData::calls( 10 ) );
            Ui::card_close();

            if ( ! empty( $b['keys'] ) ) {
                Ui::card_open( __( 'Use by API key', 'davix-h2i' ) );
                V::keys( (array) $b['keys'] );
                Ui::card_close();
            }
            if ( ! empty( $b['plan'] ) ) {
                Ui::card_open( __( 'Your plan limits', 'davix-h2i' ) );
                V::limits( (array) $b['plan'] );
                Ui::card_close();
            }
        }

        Ui::card_open( __( 'What this plugin can use', 'davix-h2i' ), __( 'Each action and what one call costs on your plan.', 'davix-h2i' ) );
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'Action', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Cost per call', 'davix-h2i' ) . '</th><th class="dvx-num">' . esc_html__( 'Files per request', 'davix-h2i' ) . '</th><th></th></tr></thead><tbody>';
        $context = \DavixWP\Core\Services::get( 'context' );
        foreach ( $context->operations() as $def ) {
            $state = CapabilityGate::state( $def['id'] );
            echo '<tr><td>' . esc_html( $def['label'] ) . ' <span class="dvx-muted">' . esc_html( $def['id'] ) . '</span></td>';
            echo '<td class="dvx-num">' . esc_html( V::num( CapabilityGate::cost( $def['id'] ) ) ) . '</td>';
            $pr = CapabilityGate::limit( $def['id'], 'files.per_request' );
            echo '<td class="dvx-num">' . esc_html( null === $pr ? '-' : $pr ) . '</td><td>';
            echo CapabilityGate::LOCKED === $state ? Ui::badge( __( 'Not included', 'davix-h2i' ), 'warning' ) : ( CapabilityGate::UNAVAILABLE === $state ? Ui::badge( __( 'Unavailable', 'davix-h2i' ), 'danger' ) : ( CapabilityGate::BETA === $state ? Ui::badge( __( 'Beta', 'davix-h2i' ), 'info' ) : Ui::badge( __( 'Included', 'davix-h2i' ), 'success' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        Ui::card_close();
        Ui::panel_close();
    }
}
