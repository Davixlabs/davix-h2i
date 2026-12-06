<?php

namespace DavixWP\Modules\Notify\Admin;

use DavixWP\Admin\Ui;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Settings > Notifications. */
final class Page {

    public static function render() {
        Ui::form_open( 'notify' );
        Ui::panel_open( __( 'Notifications', 'davix-h2i' ), array( 'save' => true, 'actions' => Ui::button( __( 'Send a test', 'davix-h2i' ), array( 'data-nt-test' => '1' ) ), 'lead' => __( 'Be told when something needs you: your plan is nearly used up, the background work stopped, or a bulk run finished.', 'davix-h2i' ) ) );

        Ui::card_open( __( 'Email', 'davix-h2i' ) );
        Ui::rows(
            array(
                array( 'name' => 'notify.email.on', 'type' => 'switch', 'label' => __( 'Send me an email', 'davix-h2i' ), 'help' => __( 'Only when something needs you, and never more than once for the same thing.', 'davix-h2i' ) ),
                array( 'name' => 'notify.email.to', 'type' => 'text', 'label' => __( 'Send it to', 'davix-h2i' ), 'placeholder' => get_option( 'admin_email' ), 'help' => __( 'Leave empty to use the administrator email of the site.', 'davix-h2i' ) ),
                array( 'name' => 'notify.usage.threshold', 'type' => 'number', 'min' => 50, 'max' => 99, 'label' => __( 'Warn me when my plan is this full (%)', 'davix-h2i' ), 'help' => __( 'You also see a notice in the dashboard, and again when it is used up.', 'davix-h2i' ) ),
            )
        );
        Ui::card_close();

        Ui::card_open( __( 'Webhook', 'davix-h2i' ), __( 'For your own tools (Zapier, n8n, Slack bridges). Each call is signed so you can check it came from this plugin.', 'davix-h2i' ) );
        Ui::rows(
            array(
                array( 'name' => 'notify.webhook.url', 'type' => 'text', 'label' => __( 'Address', 'davix-h2i' ), 'placeholder' => 'https://example.com/hooks/davix', 'help' => __( 'Leave empty to switch it off. Addresses on private networks are refused.', 'davix-h2i' ) ),
                array( 'name' => 'notify.webhook.events', 'type' => 'checkboxes', 'label' => __( 'Tell it about', 'davix-h2i' ), 'help' => __( 'Choose the events your tool wants to hear about. A signed message is sent to the address above when one of them happens.', 'davix-h2i' ), 'options' => array(
                    'usage'      => __( 'Plan nearly used up', 'davix-h2i' ),
                    'paused'     => __( 'Background work paused', 'davix-h2i' ),
                    'bulk_done'  => __( 'A bulk run finished', 'davix-h2i' ),
                    'job_failed' => __( 'A job failed (at most once a minute)', 'davix-h2i' ),
                ) ),
                array( 'name' => 'notify.webhook.secret', 'type' => 'text', 'readonly' => true, 'label' => __( 'Signing secret', 'davix-h2i' ), 'placeholder' => __( 'Made for you when you save an address', 'davix-h2i' ), 'help' => __( 'Your tool checks the X-Davix-Signature header: "sha256=" and the HMAC-SHA256 of the body made with this secret.', 'davix-h2i' ), 'attrs' => 'data-nt-secret' ),
            )
        );
        echo '<div class="dvx-toolbar"><button type="button" class="dvs-btn" data-nt-rotate>' . esc_html__( 'Make a new secret', 'davix-h2i' ) . '</button></div>';
        Ui::card_close();
        Ui::panel_close();
        Ui::form_close( false );
    }
}
