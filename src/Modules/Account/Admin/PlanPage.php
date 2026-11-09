<?php

namespace DavixWP\Modules\Account\Admin;

use DavixWP\Admin\Portal;
use DavixWP\Admin\Ui;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Usage\UsageData;
use DavixWP\Usage\UsageView as V;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Plan & usage: where you are in the plan period and what the plan includes; the full figures are in the customer portal. */
final class PlanPage {

    public function render() {
        $snap   = LimitsService::snapshot();
        $limits = $snap['limits'];

        $refresh = '<button type="button" class="dvs-btn" data-dvx-refresh-limits>' . esc_html__( 'Refresh', 'davix-h2i' ) . '</button>';
        $plans = \DavixWP\Support\Links::get( 'get_it.plans' );
        if ( '' !== $plans ) { // left out until the page of the website is filled in (assets/links.json)
            $refresh .= ' <a class="dvs-btn" href="' . esc_url( $plans ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'See plans', 'davix-h2i' ) . '</a>';
        }
        Ui::panel_open( __( 'Plan & usage', 'davix-h2i' ), array( 'actions' => $refresh, 'lead' => __( 'Your plan, how much of it you have used, and what it includes. The full figures are in your portal.', 'davix-h2i' ) ) );

        if ( ! $limits ) {
            Ui::empty_state( $snap['error'] ? $snap['error'] : __( 'Plan details are not available yet. Test your connection first.', 'davix-h2i' ), 'dashicons-warning' );
            Ui::panel_close();
            return;
        }

        $plan      = CapabilityGate::plan();
        $allowance = CapabilityGate::allowance();
        $current   = UsageData::current();
        $current   = isset( $current['current'] ) ? $current['current'] : array();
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

        echo '<div class="dvx-toolbar" style="margin:16px 0">' . Portal::buttons() . '<a class="dvs-btn" href="' . esc_url( Portal::url( 'keys' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'API keys', 'davix-h2i' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput

        // what the plan has is the long list; only what it does not have needs a place here
        $all      = \DavixWP\Core\Services::get( 'context' )->operations();
        $missing  = array();
        foreach ( $all as $def ) {
            if ( CapabilityGate::allows( $def['id'] ) ) {
                continue;
            }
            $missing[] = array( 'label' => $def['label'], 'state' => CapabilityGate::state( $def['id'] ) );
        }
        Ui::card_open( __( 'What your plan includes', 'davix-h2i' ) );
        /* translators: 1: number of actions the plan has, 2: number of actions of the plugin */
        echo '<p>' . esc_html( sprintf( __( 'Your plan includes %1$d of the %2$d actions of this plugin.', 'davix-h2i' ), count( $all ) - count( $missing ), count( $all ) ) ) . '</p>';
        if ( $missing ) {
            echo '<div class="dvx-table-wrap"><table class="dvx-table"><tbody>';
            foreach ( $missing as $m ) {
                echo '<tr><td>' . esc_html( $m['label'] ) . '</td><td>' . ( CapabilityGate::UNAVAILABLE === $m['state'] ? Ui::badge( __( 'Unavailable', 'davix-h2i' ), 'danger' ) : Ui::badge( __( 'Not included', 'davix-h2i' ), 'warning' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
            }
            echo '</tbody></table></div>';
        }
        Ui::card_close();
        Ui::panel_close();
    }
}
