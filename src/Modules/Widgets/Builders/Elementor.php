<?php

namespace DavixWP\Modules\Widgets\Builders;

use DavixWP\Modules\Widgets\Data;
use DavixWP\Modules\Widgets\Registry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Elementor: one widget per kind, built from the same field list as the blocks. The classes are only loaded once Elementor is there. */
final class Elementor {

    public static function hooks() {
        add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
        add_action( 'elementor/widgets/register', array( __CLASS__, 'register' ) );
        add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'editor_assets' ) );
        add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editor_styles' ) );
        add_action( 'elementor/preview/enqueue_styles', array( \DavixWP\Modules\Widgets\Render::class, 'assets' ) );
    }

    public static function category( $manager ) {
        $manager->add_category( 'davix-h2i', array( 'title' => 'Davix H2I', 'icon' => 'eicon-image' ) );
    }

    public static function register( $widgets ) {
        $classes = array(
            'qr'       => Elementor\QrWidget::class,
            'chart'    => Elementor\ChartWidget::class,
            'ai-image' => Elementor\AiImageWidget::class,
            'pdf'      => Elementor\PdfWidget::class,
        );
        foreach ( $classes as $id => $class ) {
            if ( Registry::get( $id ) ) {
                $widgets->register( new $class() );
            }
        }
    }

    public static function editor_styles() {
        wp_enqueue_style( 'davix-h2i-widgets-editor', DAVIX_H2I_URL . 'assets/css/widgets/editor.css', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/css/widgets/editor.css' ) );
    }

    public static function editor_assets() {
        wp_enqueue_script( 'davix-h2i-widgets-core', DAVIX_H2I_URL . 'assets/js/widgets/widgets-core.js', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/widgets-core.js' ), true );
        wp_add_inline_script( 'davix-h2i-widgets-core', 'window.DavixWidgetsData = ' . wp_json_encode( Data::localized() ) . ';', 'before' );
        wp_enqueue_script( 'davix-h2i-elementor', DAVIX_H2I_URL . 'assets/js/widgets/elementor.js', array( 'davix-h2i-widgets-core', 'jquery' ), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/elementor.js' ), true );
    }

    /** What Elementor stores for a setting, turned into what the widget code expects (switch = yes/empty, media = array with an id). */
    public static function settings( $type, array $raw ) {
        $out = array();
        foreach ( $type->fields() as $f ) {
            $n = $f['name'];
            if ( ! array_key_exists( $n, $raw ) ) {
                continue;
            }
            $v = $raw[ $n ];
            if ( 'switch' === $f['type'] ) {
                $v = 'yes' === $v || true === $v;
            } elseif ( 'media' === $f['type'] ) {
                $v = is_array( $v ) && ! empty( $v['id'] ) ? (int) $v['id'] : 0;
            }
            $out[ $n ] = $v;
        }
        $out['image'] = isset( $raw['image'] ) ? (int) $raw['image'] : 0;
        $out['hash']  = isset( $raw['hash'] ) ? (string) $raw['hash'] : '';
        return $out;
    }
}
