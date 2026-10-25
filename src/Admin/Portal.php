<?php

namespace DavixWP\Admin;

use DavixWP\Connection\ClientFactory;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Links to the pages of the customer portal (the Dashboard of the connected server), where the full figures of an account are. */
final class Portal {

    const PAGES = array(
        'usage'        => 'usage',
        'subscription' => 'subscription',
        'keys'         => 'keys',
    );

    public static function url( $page = 'overview' ) {
        return ClientFactory::base_url() . '/dashboard/#' . ( isset( self::PAGES[ $page ] ) ? self::PAGES[ $page ] : 'overview' );
    }

    /** The buttons that lead there. */
    public static function buttons() {
        return '<a class="dvs-btn" href="' . esc_url( self::url( 'usage' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Full usage in your portal', 'davix-h2i' ) . '</a>'
            . '<a class="dvs-btn" href="' . esc_url( self::url( 'subscription' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Manage your subscription', 'davix-h2i' ) . '</a>';
    }
}
