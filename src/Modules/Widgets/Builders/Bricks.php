<?php

namespace DavixWP\Modules\Widgets\Builders;

use DavixWP\Modules\Widgets\Data;
use DavixWP\Modules\Widgets\Registry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Bricks: one element per kind, built from the same field list. Registered only when the Bricks theme is the active one. */
final class Bricks {

    public static function hooks() {
        add_action( 'init', array( __CLASS__, 'register' ), 11 );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'builder_assets' ), 20 );
    }

    public static function register() {
        if ( ! class_exists( '\Bricks\Elements' ) ) {
            return;
        }
        $dir = __DIR__ . '/Bricks/';
        foreach ( array( 'qr' => 'QrElement', 'chart' => 'ChartElement', 'ai-image' => 'AiImageElement', 'pdf' => 'PdfElement' ) as $id => $class ) {
            if ( Registry::get( $id ) ) {
                \Bricks\Elements::register_element( $dir . $class . '.php', 'davix-h2i-' . $id, __NAMESPACE__ . '\\Bricks\\' . $class );
            }
        }
    }

    /** The Generate panel is only needed inside the builder. */
    public static function builder_assets() {
        if ( ! function_exists( 'bricks_is_builder_main' ) || ! bricks_is_builder_main() ) {
            return;
        }
        wp_enqueue_style( 'davix-h2i-widgets-editor', DAVIX_H2I_URL . 'assets/css/widgets/editor.css', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/css/widgets/editor.css' ) );
        wp_enqueue_script( 'davix-h2i-widgets-core', DAVIX_H2I_URL . 'assets/js/widgets/widgets-core.js', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/widgets-core.js' ), true );
        wp_add_inline_script( 'davix-h2i-widgets-core', 'window.DavixWidgetsData = ' . wp_json_encode( Data::localized() ) . ';', 'before' );
        wp_enqueue_script( 'davix-h2i-bricks', DAVIX_H2I_URL . 'assets/js/widgets/bricks.js', array( 'davix-h2i-widgets-core', 'bricks-builder' ), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/bricks.js' ), true );
    }

    /** What Bricks stores for a setting, turned into what the widget code expects. */
    public static function settings( $type, array $raw ) {
        $out = array();
        foreach ( $type->fields() as $f ) {
            $n = $f['name'];
            if ( ! array_key_exists( $n, $raw ) ) {
                continue;
            }
            $v = $raw[ $n ];
            if ( 'switch' === $f['type'] ) {
                $v = ! empty( $v );
            } elseif ( 'media' === $f['type'] ) {
                $v = is_array( $v ) && ! empty( $v['id'] ) ? (int) $v['id'] : 0;
            } elseif ( 'color' === $f['type'] && is_array( $v ) ) {
                $v = isset( $v['hex'] ) ? $v['hex'] : ( isset( $v['raw'] ) ? $v['raw'] : '' );
            }
            $out[ $n ] = $v;
        }
        $out['image'] = isset( $raw['image'] ) ? (int) $raw['image'] : 0;
        $out['hash']  = isset( $raw['hash'] ) ? (string) $raw['hash'] : '';
        return $out;
    }
}
