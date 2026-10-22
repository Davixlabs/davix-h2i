<?php

namespace DavixWP\Modules\Notify;

use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Listens to what the plugin announces (the queue was paused, the plan allowance was read, a bulk run finished, a job failed for good) and tells you:
 * an email, a webhook, or both. Every kind is limited, so a problem that repeats never floods your inbox.
 */
final class Events {

    public static function hooks() {
        add_action( 'davix_h2i_queue_paused', array( __CLASS__, 'on_paused' ) );
        add_action( 'davix_h2i_limits_loaded', array( __CLASS__, 'on_limits' ) );
        add_action( 'davix_h2i_bulk_done', array( __CLASS__, 'on_bulk_done' ) );
        add_action( 'davix_h2i_operation_finished', array( __CLASS__, 'on_finished' ), 10, 2 );
    }

    /** Is this kind quiet for now? (and starts the quiet time when it is not) */
    private static function limited( $key, $seconds ) {
        if ( get_transient( 'davix_h2i_nt_' . $key ) ) {
            return true;
        }
        set_transient( 'davix_h2i_nt_' . $key, 1, $seconds );
        return false;
    }

    private static function tell( $event, $subject, $message, array $data ) {
        if ( Options::get( 'notify.email.on', true ) && in_array( $event, array( 'usage', 'paused', 'bulk_done' ), true ) ) {
            wp_mail( Settings::recipient(), '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $subject, $message . "\n\n" . admin_url( 'admin.php?page=davix-h2i' ) );
        }
        if ( '' !== (string) Options::get( 'notify.webhook.url', '' ) && in_array( $event, (array) Options::get( 'notify.webhook.events', array() ), true ) ) {
            Webhook::send( $event, array_merge( array( 'message' => $message ), $data ) );
        }
    }

    public static function on_paused( $reason ) {
        if ( 'manual' === $reason || self::limited( 'paused_' . $reason, 6 * HOUR_IN_SECONDS ) ) {
            return;
        }
        $message = 'quota' === $reason
            ? __( 'The background work of Davix H2I is paused because your plan\'s allowance is used up. Nothing is lost: it continues when the allowance renews or you upgrade.', 'davix-h2i' )
            : __( 'The background work of Davix H2I is paused because your API key was refused. Open the plugin and check the key.', 'davix-h2i' );
        self::tell( 'paused', __( 'Davix H2I paused its background work', 'davix-h2i' ), $message, array( 'reason' => $reason ) );
    }

    /** The percentage of the allowance used, or null when the plan has no limit. */
    public static function usage_percent( $limits ) {
        $a = isset( $limits['allowance'] ) && is_array( $limits['allowance'] ) ? $limits['allowance'] : array();
        if ( empty( $a['total'] ) || ! isset( $a['used'] ) ) {
            return null;
        }
        return (int) floor( 100 * (float) $a['used'] / (float) $a['total'] );
    }

    /** The plan data was read: tells once when the usage first passes your threshold, and once more at 100%. */
    public static function on_limits( $limits ) {
        $pct = self::usage_percent( $limits );
        if ( null === $pct ) {
            return;
        }
        $threshold = (int) Options::get( 'notify.usage.threshold', 80 );
        $level     = $pct >= 100 ? 100 : ( $pct >= $threshold ? $threshold : 0 );
        $told      = (int) get_option( 'davix_h2i_usage_told', 0 );
        if ( $level === $told ) {
            return;
        }
        update_option( 'davix_h2i_usage_told', $level, false );
        if ( $level <= $told ) {
            return; // the allowance renewed (the level went down): nothing to say
        }
        $plan = isset( $limits['plan']['name'] ) ? (string) $limits['plan']['name'] : '';
        /* translators: 1: percent, 2: plan name */
        $message = 100 === $level
            ? sprintf( __( 'You have used all of your %2$s allowance (%1$d%%). Work that needs it waits until it renews or you upgrade.', 'davix-h2i' ), $pct, $plan )
            : sprintf( __( 'You have used %1$d%% of your %2$s allowance this period.', 'davix-h2i' ), $pct, $plan );
        self::tell( 'usage', __( 'Your Davix H2I allowance is running low', 'davix-h2i' ), $message, array( 'percent' => $pct, 'plan' => $plan ) );
    }

    public static function on_bulk_done( array $plan ) {
        $c = \DavixWP\Jobs\Queue::counts( $plan['id'] );
        /* translators: 1: action, 2: files done, 3: files failed */
        $message = sprintf( __( 'The run "%1$s" has finished: %2$d done, %3$d failed.', 'davix-h2i' ), $plan['label'], $c['done'], $c['failed'] );
        self::tell( 'bulk_done', __( 'A Davix H2I bulk run finished', 'davix-h2i' ), $message, array( 'run' => $plan['label'], 'done' => $c['done'], 'failed' => $c['failed'], 'total' => $plan['total'] ) );
    }

    /** A job that failed for good (not one that will be retried): told to the webhook, at most once a minute with the count since the last. */
    public static function on_finished( $outcome, $req ) {
        if ( ! empty( $outcome['ok'] ) || empty( $outcome['history_id'] ) || '' === (string) Options::get( 'notify.webhook.url', '' ) ) {
            return;
        }
        $count = (int) get_transient( 'davix_h2i_nt_failed_count' ) + 1;
        if ( get_transient( 'davix_h2i_nt_failed' ) ) {
            set_transient( 'davix_h2i_nt_failed_count', $count, HOUR_IN_SECONDS );
            return;
        }
        set_transient( 'davix_h2i_nt_failed', 1, MINUTE_IN_SECONDS );
        delete_transient( 'davix_h2i_nt_failed_count' );
        $error = isset( $outcome['error']['message'] ) ? (string) $outcome['error']['message'] : '';
        self::tell( 'job_failed', '', $error, array( 'operation' => $req['operation'], 'object_id' => (int) $req['object_id'], 'failures' => $count ) );
    }
}
