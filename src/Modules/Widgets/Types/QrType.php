<?php

namespace DavixWP\Modules\Widgets\Types;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** A QR code: for this page, a link, text, a Wi-Fi network, an email, a phone number or a text message. */
final class QrType extends BaseType {

    public function id() {
        return 'qr';
    }

    public function label() {
        return __( 'QR code', 'davix-h2i' );
    }

    public function description() {
        return __( 'A QR code that opens this page, a link, a Wi-Fi network or a contact.', 'davix-h2i' );
    }

    public function icon() {
        return 'dashicons-screenoptions';
    }

    public function operation() {
        return 'widget.qr';
    }

    public function fields() {
        $c = __( 'Content', 'davix-h2i' );
        $l = __( 'Look', 'davix-h2i' );
        $d = __( 'Display', 'davix-h2i' );
        return array(
            array( 'name' => 'source', 'label' => __( 'What the code opens', 'davix-h2i' ), 'type' => 'select', 'default' => 'page', 'group' => $c, 'options' => array(
                'page'  => __( 'This page', 'davix-h2i' ),
                'url'   => __( 'A link', 'davix-h2i' ),
                'text'  => __( 'Some text', 'davix-h2i' ),
                'wifi'  => __( 'A Wi-Fi network', 'davix-h2i' ),
                'email' => __( 'An email', 'davix-h2i' ),
                'phone' => __( 'A phone number', 'davix-h2i' ),
                'sms'   => __( 'A text message', 'davix-h2i' ),
            ) ),
            array( 'name' => 'url', 'label' => __( 'Link', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'placeholder' => 'https://example.com', 'requires' => array( 'source' => array( 'url' ) ) ),
            array( 'name' => 'text', 'label' => __( 'Text', 'davix-h2i' ), 'type' => 'textarea', 'default' => '', 'group' => $c, 'rows' => 3, 'max_length' => 1500, 'requires' => array( 'source' => array( 'text' ) ) ),
            array( 'name' => 'wifi_ssid', 'label' => __( 'Network name', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'requires' => array( 'source' => array( 'wifi' ) ) ),
            array( 'name' => 'wifi_password', 'label' => __( 'Password', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'requires' => array( 'source' => array( 'wifi' ) ) ),
            array( 'name' => 'wifi_security', 'label' => __( 'Security', 'davix-h2i' ), 'type' => 'select', 'default' => 'WPA', 'group' => $c, 'options' => array( 'WPA' => 'WPA / WPA2 / WPA3', 'WEP' => 'WEP', 'nopass' => __( 'Open network (no password)', 'davix-h2i' ) ), 'requires' => array( 'source' => array( 'wifi' ) ) ),
            array( 'name' => 'email', 'label' => __( 'Email address', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'requires' => array( 'source' => array( 'email' ) ) ),
            array( 'name' => 'email_subject', 'label' => __( 'Subject', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'requires' => array( 'source' => array( 'email' ) ) ),
            array( 'name' => 'email_body', 'label' => __( 'Message', 'davix-h2i' ), 'type' => 'textarea', 'default' => '', 'group' => $c, 'rows' => 3, 'max_length' => 500, 'requires' => array( 'source' => array( 'email' ) ) ),
            array( 'name' => 'phone', 'label' => __( 'Phone number', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'placeholder' => '+15551234567', 'requires' => array( 'source' => array( 'phone', 'sms' ) ) ),
            array( 'name' => 'sms_message', 'label' => __( 'Message', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'requires' => array( 'source' => array( 'sms' ) ) ),

            array( 'name' => 'format', 'label' => __( 'File type', 'davix-h2i' ), 'type' => 'select', 'default' => 'png', 'group' => $l, 'options' => array( 'png' => 'PNG', 'svg' => 'SVG (sharp at any size)' ), 'help' => __( 'SVG stays sharp when printed large.', 'davix-h2i' ) ),
            array( 'name' => 'size', 'label' => __( 'Size of the file (px)', 'davix-h2i' ), 'type' => 'number', 'default' => 512, 'min' => 64, 'max' => 4096, 'group' => $l ),
            array( 'name' => 'color', 'label' => __( 'Code colour', 'davix-h2i' ), 'type' => 'color', 'default' => '#000000', 'group' => $l ),
            array( 'name' => 'background', 'label' => __( 'Background colour', 'davix-h2i' ), 'type' => 'color', 'default' => '#ffffff', 'group' => $l ),
            array( 'name' => 'transparent', 'label' => __( 'Transparent background', 'davix-h2i' ), 'type' => 'switch', 'default' => false, 'group' => $l ),
            array( 'name' => 'margin', 'label' => __( 'Quiet border', 'davix-h2i' ), 'type' => 'number', 'default' => 4, 'min' => 0, 'max' => 16, 'group' => $l, 'help' => __( 'The empty border around the code. Scanners need some.', 'davix-h2i' ) ),
            array( 'name' => 'error_correction', 'label' => __( 'Damage protection', 'davix-h2i' ), 'type' => 'select', 'default' => 'M', 'group' => $l, 'options' => array( 'L' => __( 'Low (7%)', 'davix-h2i' ), 'M' => __( 'Medium (15%)', 'davix-h2i' ), 'Q' => __( 'High (25%)', 'davix-h2i' ), 'H' => __( 'Highest (30%), best with a logo', 'davix-h2i' ) ) ),
            array( 'name' => 'logo', 'label' => __( 'Logo in the middle', 'davix-h2i' ), 'type' => 'media', 'default' => 0, 'group' => $l, 'help' => __( 'Choose "Highest" protection when you add a logo.', 'davix-h2i' ) ),

            array( 'name' => 'align', 'label' => __( 'Alignment', 'davix-h2i' ), 'type' => 'select', 'default' => 'center', 'group' => $d, 'gen' => false, 'options' => array( 'left' => __( 'Left', 'davix-h2i' ), 'center' => __( 'Centre', 'davix-h2i' ), 'right' => __( 'Right', 'davix-h2i' ) ) ),
            array( 'name' => 'display_width', 'label' => __( 'Width on the page (px)', 'davix-h2i' ), 'type' => 'number', 'default' => 200, 'min' => 40, 'max' => 2000, 'group' => $d, 'gen' => false ),
            array( 'name' => 'link', 'label' => __( 'Make the code a link', 'davix-h2i' ), 'type' => 'switch', 'default' => false, 'group' => $d, 'gen' => false, 'help' => __( 'Visitors on a computer can click it. Only for a page or a link.', 'davix-h2i' ), 'requires' => array( 'source' => array( 'page', 'url' ) ) ),
            array( 'name' => 'caption', 'label' => __( 'Caption', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $d, 'gen' => false ),
            array( 'name' => 'alt', 'label' => __( 'Alternative text', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $d, 'gen' => false, 'placeholder' => __( 'QR code', 'davix-h2i' ) ),
        );
    }

    /** What the code holds, as the text the service puts in it. */
    public static function content( array $s, array $ctx ) {
        switch ( $s['source'] ) {
            case 'page':
                $url = ! empty( $ctx['post_id'] ) ? get_permalink( (int) $ctx['post_id'] ) : '';
                if ( ! $url ) {
                    return new \WP_Error( 'davix_h2i_widget', __( 'Save the page first, so it has an address the code can open.', 'davix-h2i' ) );
                }
                return $url;
            case 'url':
                $url = esc_url_raw( $s['url'] );
                return '' !== $url ? $url : new \WP_Error( 'davix_h2i_widget', __( 'Type the link the code should open.', 'davix-h2i' ) );
            case 'text':
                return '' !== trim( $s['text'] ) ? $s['text'] : new \WP_Error( 'davix_h2i_widget', __( 'Type the text the code should hold.', 'davix-h2i' ) );
            case 'wifi':
                if ( '' === $s['wifi_ssid'] ) {
                    return new \WP_Error( 'davix_h2i_widget', __( 'Type the name of the Wi-Fi network.', 'davix-h2i' ) );
                }
                $esc = function ( $v ) {
                    return preg_replace( '/([\\\\;,:"])/', '\\\\$1', (string) $v );
                };
                $open = 'nopass' === $s['wifi_security'];
                return 'WIFI:T:' . ( $open ? 'nopass' : $s['wifi_security'] ) . ';S:' . $esc( $s['wifi_ssid'] ) . ';' . ( $open ? '' : 'P:' . $esc( $s['wifi_password'] ) . ';' ) . ';';
            case 'email':
                if ( ! is_email( $s['email'] ) ) {
                    return new \WP_Error( 'davix_h2i_widget', __( 'Type a valid email address.', 'davix-h2i' ) );
                }
                $q = array();
                if ( '' !== $s['email_subject'] ) {
                    $q[] = 'subject=' . rawurlencode( $s['email_subject'] );
                }
                if ( '' !== $s['email_body'] ) {
                    $q[] = 'body=' . rawurlencode( $s['email_body'] );
                }
                return 'mailto:' . $s['email'] . ( $q ? '?' . implode( '&', $q ) : '' );
            case 'phone':
            case 'sms':
                $number = preg_replace( '/[^0-9+]/', '', $s['phone'] );
                if ( strlen( $number ) < 5 ) {
                    return new \WP_Error( 'davix_h2i_widget', __( 'Type the phone number.', 'davix-h2i' ) );
                }
                return 'phone' === $s['source'] ? 'tel:' . $number : 'SMSTO:' . $number . ':' . $s['sms_message'];
        }
        return new \WP_Error( 'davix_h2i_widget', __( 'Choose what the code should open.', 'davix-h2i' ) );
    }

    public function params( array $s, array $ctx ) {
        $text = self::content( $s, $ctx );
        if ( is_wp_error( $text ) ) {
            return $text;
        }
        $p = array(
            'text'             => $text,
            'file_type'        => $s['format'],
            'size'             => $s['size'],
            'color'            => $s['color'],
            'background'       => $s['background'],
            'margin'           => $s['margin'],
            'error_correction' => $s['error_correction'],
        );
        if ( $s['transparent'] ) {
            $p['transparent'] = true;
        }
        if ( $s['logo'] ) {
            $p['_extra'] = array( 'logo' => (int) $s['logo'] );
        }
        return $p;
    }

    public function filename( array $s ) {
        return 'qr-code-' . $s['source'];
    }

    public function default_alt( array $s ) {
        return __( 'QR code', 'davix-h2i' );
    }
}
