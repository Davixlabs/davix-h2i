<?php

namespace DavixWP\Modules\Notify;

use DavixWP\Capabilities\LimitsService;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** A notice on the main admin screens while the allowance is above your threshold. It reads the saved plan data only, so it never slows a page down. */
final class Banner {

    public static function hooks() {
        add_action( 'admin_notices', array( __CLASS__, 'show' ) );
    }

    public static function show() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || ! KeyStore::has() || ! current_user_can( 'manage_options' ) || ! in_array( $screen->base, array( 'dashboard', 'plugins', 'upload', 'toplevel_page_davix-h2i' ), true ) ) {
            return;
        }
        $limits = get_transient( LimitsService::LIMITS_KEY );
        $pct    = is_array( $limits ) ? Events::usage_percent( $limits ) : null;
        if ( null === $pct || $pct < (int) Options::get( 'notify.usage.threshold', 80 ) ) {
            return;
        }
        $full = $pct >= 100;
        $text = $full
            ? __( 'Davix H2I: your plan\'s allowance is used up. Work that needs it is waiting.', 'davix-h2i' )
            /* translators: %d: percent */
            : sprintf( __( 'Davix H2I: you have used %d%% of your plan\'s allowance this period.', 'davix-h2i' ), $pct );
        echo '<div class="notice ' . ( $full ? 'notice-error' : 'notice-warning' ) . '"><p>' . esc_html( $text ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=davix-h2i&tab=account&subtab=plan' ) ) . '">' . esc_html__( 'See your plan', 'davix-h2i' ) . '</a></p></div>';
    }
}
