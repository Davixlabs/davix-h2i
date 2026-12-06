<?php

namespace DavixWP\Modules\Report;

use DavixWP\Connection\ClientFactory;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Rest\Api;
use DavixWP\Support\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * "Report a problem": the same quick note the Studio and the Customer Portal have. One box, one button. The service adds who sent it, their plan and the
 * failed request; this module adds what only WordPress knows: the plugin, WordPress and PHP versions and the names of the page builders and other plugins that
 * touch the same files. Never the address or content of the site, never a file or its name.
 */
final class ReportModule extends Module {

    public function register( Context $c ) {
        $c->add_rest( array( $this, 'routes' ) );
        add_action( 'davix_h2i_header_actions', array( __CLASS__, 'header_button' ), 5 );
        add_action( 'davix_h2i_drawer_header_actions', array( __CLASS__, 'drawer_button' ) );
    }

    public function routes() {
        Api::route( '/report', 'POST', array( __CLASS__, 'send' ), 'use' );
    }

    /** The round button in the header of every plugin screen. */
    public static function header_button() {
        if ( ! KeyStore::has() ) {
            return;
        }
        echo self::button( 'davix-admin-header-link davix-admin-header-link--icon-only' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built here, escaped inside
    }

    /** The same button in the header of the sidebar. */
    public static function drawer_button() {
        if ( KeyStore::has() ) {
            echo self::button( 'dvx-report-btn--drawer' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built here, escaped inside
        }
    }

    /** The markup of a report button (the script opens the box). */
    public static function button( $class = '' ) {
        $label = __( 'Report a problem', 'davix-h2i' );
        return '<button type="button" class="dvx-report-btn ' . esc_attr( $class ) . '" data-dvx-report title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">'
            . '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V4m0 0h12l-2 4 2 4H4"/></svg></button>';
    }

    /** The versions and the names of the plugins that matter (no address, no content). */
    public static function environment() {
        global $wp_version;
        $builders = array();
        if ( defined( 'ELEMENTOR_VERSION' ) ) {
            $builders[] = 'Elementor ' . ELEMENTOR_VERSION;
        }
        if ( defined( 'BRICKS_VERSION' ) ) {
            $builders[] = 'Bricks ' . BRICKS_VERSION;
        }
        if ( class_exists( 'WooCommerce' ) ) {
            $builders[] = 'WooCommerce';
        }
        $others = array();
        foreach ( Compat::detected() as $row ) {
            $others[] = (string) $row['label'];
        }
        return array(
            'plugin'        => defined( 'DAVIX_H2I_VERSION' ) ? DAVIX_H2I_VERSION : '',
            'wordpress'     => (string) $wp_version,
            'php'           => PHP_VERSION,
            'builders'      => array_slice( $builders, 0, 10 ),
            'other_plugins' => array_slice( $others, 0, 10 ),
            'multisite'     => function_exists( 'is_multisite' ) && is_multisite(),
        );
    }

    /** Keeps only what the service takes, shortened: the service cleans it again. */
    public static function body( array $in ) {
        $text = function ( $v, $n ) {
            return mb_substr( trim( wp_strip_all_tags( (string) $v ) ), 0, $n );
        };
        $out = array(
            'message' => $text( isset( $in['message'] ) ? $in['message'] : '', 2000 ),
            'area'    => 'plugin',
            'kind'    => ( isset( $in['kind'] ) && 'error' === $in['kind'] ) ? 'error' : 'manual',
            'env'     => self::environment(),
        );
        if ( ! empty( $in['tool'] ) ) {
            $out['tool'] = $text( $in['tool'], 128 );
        }
        if ( ! empty( $in['request_id'] ) ) {
            $out['request_id'] = $text( $in['request_id'], 128 );
        }
        if ( ! empty( $in['hp'] ) ) {
            $out['hp'] = $text( $in['hp'], 40 );
        }
        if ( ! empty( $in['where'] ) && is_array( $in['where'] ) ) {
            $tabs = isset( $in['where']['tabs'] ) && is_array( $in['where']['tabs'] ) ? array_slice( array_map( $text, $in['where']['tabs'], array_fill( 0, count( $in['where']['tabs'] ), 60 ) ), 0, 5 ) : array();
            $out['where'] = array( 'title' => $text( isset( $in['where']['title'] ) ? $in['where']['title'] : '', 60 ), 'tabs' => $tabs );
        }
        if ( ! empty( $in['error'] ) && is_array( $in['error'] ) ) {
            $e = $in['error'];
            $out['error'] = array_filter( array( 'code' => $text( isset( $e['code'] ) ? $e['code'] : '', 64 ), 'status' => isset( $e['status'] ) ? (int) $e['status'] : null, 'message' => $text( isset( $e['message'] ) ? $e['message'] : '', 300 ), 'request_id' => $text( isset( $e['request_id'] ) ? $e['request_id'] : '', 128 ) ), function ( $v ) {
                return null !== $v && '' !== $v && 0 !== $v;
            } );
        }
        if ( ! empty( $in['settings'] ) && is_array( $in['settings'] ) ) {
            $out['settings'] = self::shorten( $in['settings'], 0 );
        }
        if ( ! empty( $in['files'] ) && is_array( $in['files'] ) ) {
            $files = array();
            foreach ( array_slice( $in['files'], 0, 20 ) as $f ) {
                if ( is_array( $f ) ) { // the kind and the size only: never a name
                    $files[] = array( 'ext' => $text( isset( $f['ext'] ) ? $f['ext'] : '', 8 ), 'type' => $text( isset( $f['type'] ) ? $f['type'] : '', 60 ), 'size' => isset( $f['size'] ) ? max( 0, (int) $f['size'] ) : 0 );
                }
            }
            $out['files'] = $files;
        }
        if ( ! empty( $in['view'] ) && is_array( $in['view'] ) ) {
            $v = $in['view'];
            $out['view'] = array_filter( array( 'language' => $text( isset( $v['language'] ) ? $v['language'] : '', 16 ), 'viewport' => preg_match( '/^\d{2,5}x\d{2,5}$/', (string) ( isset( $v['viewport'] ) ? $v['viewport'] : '' ) ) ? (string) $v['viewport'] : '', 'touch' => ! empty( $v['touch'] ), 'page' => $text( isset( $v['page'] ) ? $v['page'] : '', 160 ) ) );
        }
        if ( defined( 'DAVIX_H2I_VERSION' ) ) {
            $out['release'] = DAVIX_H2I_VERSION;
        }
        return $out;
    }

    /** A typed text never leaves the site in full: a long text becomes its length. */
    private static function shorten( $v, $depth ) {
        if ( is_string( $v ) ) {
            return mb_strlen( $v ) > 40 ? '[' . mb_strlen( $v ) . ' characters]' : $v;
        }
        if ( $depth > 4 || ! is_array( $v ) ) {
            return is_scalar( $v ) || null === $v ? $v : null;
        }
        $out = array();
        foreach ( array_slice( $v, 0, 60, true ) as $k => $x ) {
            $out[ $k ] = self::shorten( $x, $depth + 1 );
        }
        return $out;
    }

    public static function send( \WP_REST_Request $r ) {
        $in = $r->get_json_params();
        $in = is_array( $in ) ? $in : array();
        if ( mb_strlen( trim( isset( $in['message'] ) ? (string) $in['message'] : '' ) ) < 5 ) {
            return Api::error( __( 'Please write a few words about what went wrong.', 'davix-h2i' ), 400 );
        }
        $res  = ClientFactory::make()->call( 'reports', self::body( $in ) );
        $data = is_array( $res->data ) ? $res->data : array();
        return array(
            'ok'        => true,
            'duplicate' => ! empty( $data['duplicate'] ),
            'message'   => ! empty( $data['duplicate'] ) ? __( 'You already reported this. Thank you, we have it.', 'davix-h2i' ) : __( 'Thank you. Your report was sent to the team.', 'davix-h2i' ),
        );
    }
}
