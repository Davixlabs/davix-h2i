<?php

namespace DavixWP\Modules\Dashboard;

use DavixWP\Admin\Shell;
use DavixWP\Admin\Portal;
use DavixWP\Admin\Ui;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Core\Options;
use DavixWP\History\Repository;
use DavixWP\Jobs\Queue;
use DavixWP\Usage\UsageData;
use DavixWP\Usage\UsageView;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class DashboardModule extends Module {

    public function register( Context $c ) {
        $c->add_tab( array(
            'id' => 'overview', 'label' => __( 'Dashboard', 'davix-h2i' ), 'icon' => 'dashicons-dashboard', 'group' => 'work', 'order' => 5,
            'desc' => __( 'Your plan, your library and what is happening', 'davix-h2i' ), 'render' => array( $this, 'render' ),
        ) );
        // The Create and Bulk tabs are gone: making something new and working on many files happen in the sidebar of the Media Library and of the post lists.
        add_filter(
            'davix_h2i_tab_alias',
            function ( $tab ) {
                return in_array( $tab, array( 'create', 'bulk' ), true ) ? 'overview' : $tab;
            }
        );
        $c->add_assets( 'davix-h2i-dashboard', array( 'css' => array(), 'js' => array(), 'screens' => array( 'tab:overview' ) ) );
    }

    /** Counts of the library, cached for ten minutes. */
    private function health() {
        $cached = get_transient( 'davix_h2i_health' );
        if ( is_array( $cached ) ) {
            return $cached;
        }
        $count = function ( array $args ) {
            $q = new \WP_Query( array_merge( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false ), $args ) );
            return (int) $q->found_posts;
        };
        $health = array(
            'images'     => $count( array( 'post_mime_type' => 'image' ) ),
            'optimized'  => $count( array( 'post_mime_type' => 'image', 'meta_query' => array( array( 'key' => '_davix_h2i_state', 'compare' => 'EXISTS' ) ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
            'missing_alt' => $count( array( 'post_mime_type' => 'image', 'meta_query' => array( 'relation' => 'OR', array( 'key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS' ), array( 'key' => '_wp_attachment_image_alt', 'value' => '' ) ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
            'pdfs'       => $count( array( 'post_mime_type' => 'application/pdf' ) ),
        );
        set_transient( 'davix_h2i_health', $health, 600 );
        return $health;
    }

    public function render() {
        $allowance = CapabilityGate::allowance();
        $plan      = CapabilityGate::plan();
        $health    = $this->health();
        $counts    = Queue::counts();
        $paused    = Queue::paused();
        $conn      = Options::section( 'connection' );

        Ui::panel_open( __( 'Dashboard', 'davix-h2i' ), array( 'lead' => __( 'Your plan, your library and what is happening. The full figures of your account are in your portal.', 'davix-h2i' ) ) );

        // The plan is nearly used up: said here as well as in the dashboard notice.
        if ( ! $paused && $allowance && ! empty( $allowance['total'] ) ) {
            $used_pct = (int) floor( 100 * (float) ( isset( $allowance['used'] ) ? $allowance['used'] : 0 ) / (float) $allowance['total'] );
            if ( $used_pct >= (int) Options::get( 'notify.usage.threshold', 80 ) ) {
                /* translators: %d: percent */
                echo '<div class="dvx-callout ' . ( $used_pct >= 100 ? 'is-danger' : 'is-warning' ) . '"><p>' . esc_html( sprintf( __( 'You have used %d%% of your plan this period.', 'davix-h2i' ), $used_pct ) ) . '</p><div class="dvx-callout__actions"><a class="dvs-btn" href="' . esc_url( Shell::url( 'account', 'plan' ) ) . '">' . esc_html__( 'See your plan', 'davix-h2i' ) . '</a></div></div>';
            }
        }
        // what is not finished: the setup wizard says so here, for as long as it is not done
        do_action( 'davix_h2i_overview_top' );

        // The numbers as widgets: plan, library, what needs attention and what happened last.
        $cur = UsageData::current();
        $cur = isset( $cur['current'] ) ? $cur['current'] : array();
        list( $renews, $renews_in ) = UsageView::renews( $cur );
        $kpis = array( array( 'label' => __( 'Plan', 'davix-h2i' ), 'value' => $plan && ! empty( $plan['name'] ) ? $plan['name'] : ( $conn['plan_name'] ? $conn['plan_name'] : '–' ), 'sub' => $renews ? sprintf( /* translators: 1: date, 2: how long from now */ __( 'Renews on %1$s (%2$s)', 'davix-h2i' ), $renews, $renews_in ) : '' ) );
        if ( $allowance && isset( $allowance['total'] ) ) {
            $used     = (float) ( isset( $allowance['used'] ) ? $allowance['used'] : 0 );
            $pct_used = ! empty( $allowance['total'] ) ? (int) floor( 100 * $used / (float) $allowance['total'] ) : null;
            $kpis[]   = array( 'label' => __( 'Used this period', 'davix-h2i' ), 'value' => number_format_i18n( $used, floor( $used ) === $used ? 0 : 2 ), 'sub' => null === $allowance['total'] ? '' : sprintf( /* translators: %s: total */ __( 'of %s', 'davix-h2i' ), number_format_i18n( $allowance['total'] ) ) . ( null === $pct_used ? '' : ' · ' . $pct_used . '%' ), 'tone' => null !== $pct_used && $pct_used >= 100 ? 'bad' : ( null !== $pct_used && $pct_used >= 80 ? 'warn' : '' ) );
        }
        $kpis[] = array( 'label' => __( 'Images', 'davix-h2i' ), 'value' => number_format_i18n( $health['images'] ) );
        $kpis[] = array( 'label' => __( 'Processed by Davix H2I', 'davix-h2i' ), 'value' => number_format_i18n( $health['optimized'] ), 'sub' => $health['images'] ? round( 100 * $health['optimized'] / $health['images'] ) . '% ' . __( 'of images', 'davix-h2i' ) : '' );
        $kpis[] = array( 'label' => __( 'Without alternative text', 'davix-h2i' ), 'value' => number_format_i18n( $health['missing_alt'] ), 'tone' => $health['missing_alt'] > 0 ? 'warn' : '' );
        $kpis[] = array( 'label' => __( 'PDFs', 'davix-h2i' ), 'value' => number_format_i18n( $health['pdfs'] ) );

        $attention = array();
        if ( $paused ) {
            $attention[] = array( 'tone' => 'warn', 'text' => Queue::pause_text( $paused ? $paused['reason'] : '' ), 'url' => Shell::url( 'activity' ), 'cta' => __( 'Open Activity', 'davix-h2i' ) );
        }
        if ( $counts['failed'] > 0 ) {
            $attention[] = array( 'tone' => 'bad', 'text' => sprintf( /* translators: %d: count */ _n( '%d background job failed.', '%d background jobs failed.', $counts['failed'], 'davix-h2i' ), $counts['failed'] ), 'url' => Shell::url( 'activity' ), 'cta' => __( 'See what happened', 'davix-h2i' ) );
        }
        if ( $health['missing_alt'] > 0 ) {
            $attention[] = array( 'tone' => 'info', 'text' => sprintf( /* translators: %d: count */ _n( '%d image has no alternative text.', '%d images have no alternative text.', $health['missing_alt'], 'davix-h2i' ), $health['missing_alt'] ), 'url' => admin_url( 'upload.php?mode=list' ), 'cta' => __( 'Fix', 'davix-h2i' ) );
        }

        $facts  = array();
        $recent = Repository::query( Api_scope(), 1, 8 );
        if ( ! empty( $recent['items'] ) ) {
            $context = \DavixWP\Core\Services::get( 'context' );
            foreach ( $recent['items'] as $row ) {
                $def     = $context->operation( $row['operation'] );
                $facts[] = array( 'label' => ( $def ? $def['label'] : $row['operation'] ) . ( $row['object_title'] ? ' · ' . $row['object_title'] : '' ), 'value' => ucfirst( (string) $row['status'] ), 'tone' => in_array( $row['status'], array( 'done', 'completed', 'success' ), true ) ? 'ok' : ( in_array( $row['status'], array( 'failed', 'error' ), true ) ? 'warn' : 'off' ) );
            }
        }
        \Davix_Usage_UI::render_widgets( 'h2i', array(
            'label' => __( 'Davix H2I', 'davix-h2i' ),
            'color' => '#ec4899',
            'model' => array( 'kpis' => $kpis, 'attention' => $attention, 'facts' => $facts ),
        ) );
        echo '<div class="dvx-toolbar" style="margin-top:16px">' . Portal::buttons(); // phpcs:ignore WordPress.Security.EscapeOutput
        echo '<a class="dvs-btn" href="' . esc_url( admin_url( 'upload.php?mode=list' ) ) . '">' . esc_html__( 'Work on many files in the Media Library', 'davix-h2i' ) . '</a>';
        echo '<a class="dvs-btn" href="' . esc_url( admin_url( 'upload.php?mode=list&davix_h2i=create' ) ) . '">' . esc_html__( 'Generate something new', 'davix-h2i' ) . '</a>';
        echo '<a class="dvs-btn" href="' . esc_url( Shell::url( 'history' ) ) . '">' . esc_html__( 'Open History', 'davix-h2i' ) . '</a></div>';
        Ui::panel_close();
    }
}

/** People without the manage capability only see their own actions. */
function Api_scope() {
    return current_user_can( 'manage_options' ) ? array() : array( 'user_id' => get_current_user_id() );
}
