<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Modules\Widgets\Types\PdfType;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The PDF button, as visitors meet it.
 *
 * Stored: the button is a plain download link to the PDF the editor generated. It never calls the service.
 * Live: the button asks the site for a PDF when pressed. What may be asked is fixed by the editor (the settings travel with the button, signed, so a
 * visitor cannot ask for anything else), the answer is kept so the same PDF is not paid for again and again, and a visitor can only ask a few times a
 * minute.
 */
final class Pdf {

    const FOLDER   = 'davix-h2i-files/pdf'; // not under davix-h2i: that folder is closed to the web (backups, log)
    const PER_MIN  = 4;     // asks per visitor address per minute
    const PER_HOUR = 120;   // new PDFs per hour for the whole site, so a crowd can never use up the plan

    /** The settings a visitor's request may carry (what the editor wrote), as a signed bundle. */
    private static function bundle( array $s, $post_id ) {
        $keep    = array( 'source', 'url', 'paper', 'landscape', 'margin', 'background', 'bookmarks' );
        $payload = array_intersect_key( $s, array_flip( $keep ) );
        $json    = (string) wp_json_encode( $payload );
        return array( 'payload' => base64_encode( $json ), 'sig' => hash_hmac( 'sha256', $json . '|' . (int) $post_id . '|' . ( isset( $s['keep'] ) ? $s['keep'] : 'update' ), wp_salt( 'auth' ) ) );
    }

    /** The button. */
    public static function button( array $a ) {
        $type = Registry::get( 'pdf' );
        if ( ! $type || PdfType::$making ) {
            return '';
        }
        $s       = $type->sanitize( $a );
        $post_id = (int) get_the_ID();
        $class   = 'davix-pdf davix-pdf--' . $s['style'] . ' davix-pdf--align-' . $s['align'];
        $style   = '--davix-pdf-color:' . $s['color'] . ';--davix-pdf-text:' . $s['text_color'] . ';';
        $icon    = $s['icon'] ? '<span class="dashicons dashicons-download" aria-hidden="true"></span>' : '';
        Render::assets();
        if ( $s['icon'] ) {
            wp_enqueue_style( 'dashicons' );
        }
        $name = '' !== $s['filename'] ? sanitize_file_name( $s['filename'] ) : sanitize_file_name( get_the_title( $post_id ) );
        $name = ( '' !== $name ? $name : 'page' ) . '.pdf';
        if ( 'live' === $s['mode'] ) {
            wp_enqueue_script( 'davix-h2i-pdf', DAVIX_H2I_URL . 'assets/js/widgets/pdf-front.js', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/pdf-front.js' ), true );
            wp_localize_script( 'davix-h2i-pdf', 'DavixPdf', array( 'rest' => esc_url_raw( rest_url( 'davix-h2i/v2/widgets/pdf-live' ) ), 'error' => __( 'The PDF could not be made now. Please try again later.', 'davix-h2i' ), 'making' => __( 'Making your PDF…', 'davix-h2i' ) ) );
            $b = self::bundle( $s, $post_id );
            return '<div class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '"><button type="button" class="davix-pdf__button" data-davix-pdf data-post="' . (int) $post_id . '" data-keep="' . esc_attr( $s['keep'] ) . '" data-name="' . esc_attr( $name ) . '" data-payload="' . esc_attr( $b['payload'] ) . '" data-sig="' . esc_attr( $b['sig'] ) . '">' . $icon . '<span>' . esc_html( $s['label'] ) . '</span></button><span class="davix-pdf__status" role="status" aria-live="polite"></span></div>';
        }
        $id = isset( $a['image'] ) ? (int) $a['image'] : 0;
        if ( ! $id || 'application/pdf' !== get_post_mime_type( $id ) ) {
            if ( current_user_can( 'edit_posts' ) ) {
                return '<div class="davix-widget davix-widget--empty">' . esc_html__( 'PDF button: open the editor and press Generate.', 'davix-h2i' ) . '</div>';
            }
            return '';
        }
        return '<div class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '"><a class="davix-pdf__button" href="' . esc_url( wp_get_attachment_url( $id ) ) . '" download="' . esc_attr( $name ) . '" rel="noopener">' . $icon . '<span>' . esc_html( $s['label'] ) . '</span></a></div>';
    }

    // ------------------------------------------------------------------ live
    public static function register_routes() {
        register_rest_route(
            'davix-h2i/v2',
            '/widgets/pdf-live',
            array(
                'methods'             => 'POST',
                'callback'            => array( __CLASS__, 'live' ),
                'permission_callback' => '__return_true', // visitors; what may be asked is fixed by the signature, and the rate is limited
            )
        );
    }

    private static function dir() {
        $u = wp_get_upload_dir();
        return array( 'path' => trailingslashit( $u['basedir'] ) . self::FOLDER, 'url' => trailingslashit( $u['baseurl'] ) . self::FOLDER );
    }

    private static function limited( $key, $max, $seconds ) {
        $name = 'davix_h2i_pdf_rl_' . md5( $key );
        $n    = (int) get_transient( $name );
        if ( $n >= $max ) {
            return true;
        }
        set_transient( $name, $n + 1, $seconds );
        return false;
    }

    private static function fail( $message, $status ) {
        return new \WP_REST_Response( array( 'ok' => false, 'message' => $message ), $status );
    }

    public static function live( \WP_REST_Request $r ) {
        $generic = __( 'The PDF could not be made now. Please try again later.', 'davix-h2i' );
        $post_id = (int) $r->get_param( 'post' );
        $post    = $post_id ? get_post( $post_id ) : null;
        $json    = base64_decode( (string) $r->get_param( 'payload' ), true );
        $keep    = in_array( $r->get_param( 'keep' ), array( 'update', 'day', 'never' ), true ) ? (string) $r->get_param( 'keep' ) : 'update';
        $sig     = hash_hmac( 'sha256', (string) $json . '|' . $post_id . '|' . $keep, wp_salt( 'auth' ) );
        if ( ! $post || false === $json || ! hash_equals( $sig, (string) $r->get_param( 'sig' ) ) ) {
            return self::fail( $generic, 403 );
        }
        $public = 'publish' === $post->post_status && '' === $post->post_password;
        $data   = json_decode( $json, true );
        $type   = Registry::get( 'pdf' );
        if ( ! $public || ! is_array( $data ) || ! $type ) {
            return self::fail( $generic, 403 );
        }
        $s = $type->sanitize( $data );
        $s['keep'] = $keep;
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $plan = Generator::plan( $type, $s, array( 'post_id' => $post_id ) );
        if ( is_wp_error( $plan ) ) {
            return self::fail( $generic, 400 );
        }
        $key  = $plan['hash'] . ( 'day' === $keep ? '-' . floor( time() / DAY_IN_SECONDS ) : '' );
        $dir  = self::dir();
        $file = trailingslashit( $dir['path'] ) . $key . '.pdf';
        if ( 'never' !== $keep && is_file( $file ) ) {
            return array( 'ok' => true, 'url' => trailingslashit( $dir['url'] ) . $key . '.pdf', 'cached' => true );
        }
        // a new PDF costs a call: each visitor, and the site as a whole, may only ask so often (a file already made costs nothing and is not counted)
        if ( self::limited( 'ip|' . $ip, self::PER_MIN, MINUTE_IN_SECONDS ) ) {
            return self::fail( __( 'Please wait a moment before asking again.', 'davix-h2i' ), 429 );
        }
        if ( ! CapabilityGate::allows( $type->operation() ) || CapabilityGate::exhausted() || self::limited( 'site', self::PER_HOUR, HOUR_IN_SECONDS ) ) {
            return self::fail( $generic, 503 );
        }
        $res = Generator::live( $type, $s, array( 'post_id' => $post_id ), 'never' === $keep ? $key . '-' . wp_generate_password( 8, false ) : $key );
        if ( is_wp_error( $res ) ) {
            return self::fail( $generic, 502 );
        }
        return array( 'ok' => true, 'url' => $res, 'cached' => false );
    }

    /** Removes live PDFs nobody can still need (a month old). Called daily. */
    public static function prune() {
        $dir = self::dir();
        if ( ! is_dir( $dir['path'] ) ) {
            return;
        }
        foreach ( (array) glob( trailingslashit( $dir['path'] ) . '*.pdf' ) as $f ) {
            if ( is_file( $f ) && filemtime( $f ) < time() - 30 * DAY_IN_SECONDS ) {
                wp_delete_file( $f );
            }
        }
    }
}
