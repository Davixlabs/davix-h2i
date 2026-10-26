<?php

namespace DavixWP\Modules\Setup\Admin;

use DavixWP\Admin\Shell;
use DavixWP\Admin\Ui;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\Options;
use DavixWP\Modules\Setup\Plan;
use DavixWP\Modules\Setup\State;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The wizard page: the steps are drawn by assets/js/modules/setup; this hands them what they need to know about the site. */
final class Page {

    public static function render() {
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
        Ui::panel_open( __( 'Setup wizard', 'davix-h2i' ), array( 'lead' => __( 'Set up Davix H2I in a few minutes. Your answers are saved at every step, so you can leave and come back. Nothing is changed on your site until you press Finish.', 'davix-h2i' ) ) );
        echo '<div class="dvx-wz" data-wz-root data-config="' . esc_attr( wp_json_encode( $config ) ) . '"><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></div>';
        Ui::panel_close();
    }
}
