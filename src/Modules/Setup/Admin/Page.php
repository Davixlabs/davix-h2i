<?php

namespace DavixWP\Modules\Setup\Admin;

use DavixWP\Admin\Assets;
use DavixWP\Admin\Shell;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\Options;
use DavixWP\Modules\Setup\Plan;
use DavixWP\Modules\Setup\State;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The wizard page: a whole page of its own (no menus, no header of the plugin), drawn by assets/js/modules/setup. This hands it what it needs to know about
 * the site. A finished wizard is never shown again: the page sends the person to Overview.
 */
final class Page {

    const PAGE   = 'davix-h2i-setup';
    const HOOK   = 'admin_page_davix-h2i-setup';
    const SCREEN = 'setup-page';

    public static function url() {
        return add_query_arg( array( 'page' => self::PAGE ), admin_url( 'admin.php' ) );
    }

    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'davix-h2i' ), '', array( 'response' => 403 ) );
        }
        if ( ! State::incomplete() ) {
            wp_safe_redirect( Shell::url( 'overview' ) );
            exit;
        }
        $state = State::get();
        $conn  = Options::section( 'connection' );
        $plan  = CapabilityGate::plan();
        $config = array(
            'state'     => array( 'status' => $state['status'], 'step' => $state['step'], 'answers' => Plan::answers( $state['answers'] ) ),
            'defaults'  => Plan::defaults(),
            'key'       => array( 'has' => KeyStore::has(), 'source' => KeyStore::source(), 'masked' => KeyStore::has() ? KeyStore::masked() : '', 'plan' => $plan && ! empty( $plan['name'] ) ? $plan['name'] : $conn['plan_name'], 'email' => $conn['email'] ),
            'site'      => array( 'woo' => class_exists( 'WooCommerce' ), 'adminEmail' => get_option( 'admin_email' ), 'language' => substr( (string) get_locale(), 0, 2 ) ),
            'languages' => Plan::languages(),
            'tones'     => Plan::tones(),
            'urls'      => array( 'overview' => Shell::url( 'overview' ), 'automatic' => Shell::url( 'automatic' ), 'media' => admin_url( 'upload.php?mode=list' ), 'dashboard' => 'https://h2i.davixlabs.io/' ),
        );
        global $hook_suffix;
        $hook_suffix = self::HOOK; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
        nocache_headers();
        header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
        ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="davix-setup-html">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php esc_html_e( 'Set up Davix H2I', 'davix-h2i' ); ?></title>
        <?php
        do_action( 'admin_enqueue_scripts', $hook_suffix );
        do_action( 'admin_print_styles' );
        do_action( 'admin_print_scripts' );
        do_action( 'admin_head' );
        ?>
</head>
<body class="wp-admin wp-core-ui davix-setup-body">
<div class="davix-admin davix-h2i-theme davix-setup-page">
    <header class="davix-setup-top">
        <span class="davix-setup-top__brand"><img src="<?php echo esc_url( Assets::url( 'image/logo/davix-h2i-logo-primary-color-transparent-128.png' ) ); ?>" alt="" width="32" height="32" /><strong>Davix <span>H2I</span></strong><em><?php esc_html_e( 'Setup', 'davix-h2i' ); ?></em></span>
        <a class="davix-setup-top__exit" href="<?php echo esc_url( Shell::url( 'overview' ) ); ?>" data-wz-exit><?php esc_html_e( 'Finish later', 'davix-h2i' ); ?></a>
    </header>
    <main class="davix-setup-main">
        <div class="dvx-wz" data-wz-root data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"><div class="dvs-empty-state"><p><?php esc_html_e( 'Loading…', 'davix-h2i' ); ?></p></div></div>
    </main>
</div>
        <?php
        do_action( 'admin_footer', '' );
        do_action( 'admin_print_footer_scripts' );
        ?>
</body>
</html>
        <?php
        exit;
    }
}
