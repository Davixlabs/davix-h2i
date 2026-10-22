<?php

namespace DavixWP\Modules\Notify\Rest;

use DavixWP\Core\Options;
use DavixWP\Modules\Notify\Settings;
use DavixWP\Modules\Notify\Webhook;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Routes {

    public function register() {
        Api::route( '/notify/test', 'POST', array( $this, 'test' ), 'manage' );
        Api::route( '/notify/rotate', 'POST', array( $this, 'rotate' ), 'manage' );
    }

    /** Sends a test email and, when an address is set, a test webhook, so the settings can be checked before they are needed. */
    public function test() {
        $out  = array( 'email' => false, 'webhook' => null, 'message' => '' );
        $sent = wp_mail( Settings::recipient(), '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . __( 'Davix H2I test message', 'davix-h2i' ), __( 'This is a test from the Davix H2I plugin. Your notifications work.', 'davix-h2i' ) );
        $out['email'] = (bool) $sent;
        if ( '' !== (string) Options::get( 'notify.webhook.url', '' ) ) {
            $res            = Webhook::send( 'test', array( 'message' => 'Test from the Davix H2I plugin.' ) );
            $out['webhook'] = true === $res ? true : $res->get_error_message();
        }
        return $out;
    }

    public function rotate() {
        Options::update( 'notify', array( 'webhook' => array( 'secret' => wp_generate_password( 40, false ) ) ) );
        return array( 'secret' => (string) Options::get( 'notify.webhook.secret', '' ) );
    }
}
