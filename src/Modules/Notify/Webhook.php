<?php

namespace DavixWP\Modules\Notify;

use DavixWP\Core\Options;
use DavixWP\Support\Logger;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * One signed POST to the address you chose. The body is JSON; the header X-Davix-Signature holds "sha256=" and the HMAC of the body made with your secret,
 * so your tool can tell the call really came from this plugin. Addresses on private networks are refused (wp_safe_remote_post).
 */
final class Webhook {

    /**
     * @return true|\WP_Error
     */
    public static function send( $event, array $data ) {
        $url    = (string) Options::get( 'notify.webhook.url', '' );
        $secret = (string) Options::get( 'notify.webhook.secret', '' );
        if ( '' === $url ) {
            return new \WP_Error( 'davix_h2i_webhook', __( 'No webhook address is set.', 'davix-h2i' ) );
        }
        $body = wp_json_encode(
            array(
                'event' => $event,
                'site'  => home_url(),
                'time'  => gmdate( 'c' ),
                'data'  => $data,
            )
        );
        $res = wp_safe_remote_post(
            $url,
            array(
                'timeout'     => 6,
                'redirection' => 0,
                'headers'     => array(
                    'Content-Type'        => 'application/json',
                    'User-Agent'          => 'davix-h2i-wordpress-plugin',
                    'X-Davix-Event'       => $event,
                    'X-Davix-Signature'   => 'sha256=' . hash_hmac( 'sha256', $body, $secret ),
                ),
                'body'        => $body,
            )
        );
        if ( is_wp_error( $res ) ) {
            Logger::error( 'webhook failed', array( 'event' => $event, 'error' => $res->get_error_message() ) );
            return $res;
        }
        $code = (int) wp_remote_retrieve_response_code( $res );
        if ( $code < 200 || $code >= 300 ) {
            Logger::error( 'webhook refused', array( 'event' => $event, 'status' => $code ) );
            /* translators: %d: HTTP status */
            return new \WP_Error( 'davix_h2i_webhook', sprintf( __( 'Your address answered with status %d.', 'davix-h2i' ), $code ) );
        }
        return true;
    }
}
