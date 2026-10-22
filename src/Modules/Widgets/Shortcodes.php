<?php

namespace DavixWP\Modules\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * One shortcode per widget: [davix_qr image="123"], [davix_chart image="123"], [davix_ai_image image="123"], [davix_pdf ...]. A shortcode only shows the
 * image the widget already has (its id is "image"); making it is done by pressing Generate in a builder or in Studio. Any setting of the widget can
 * be given as an attribute (align="left", width, caption ...).
 */
final class Shortcodes {

    public static function register() {
        foreach ( Registry::all() as $id => $type ) {
            add_shortcode(
                Registry::shortcode( $id ),
                function ( $atts ) use ( $id ) {
                    $type = Registry::get( $id );
                    $atts = shortcode_atts( array_merge( array( 'image' => 0, 'id' => 0 ), $type->defaults() ), (array) $atts, Registry::shortcode( $id ) );
                    if ( 'pdf' === $id ) {
                        return Pdf::button( $atts );
                    }
                    if ( ! $atts['image'] && $atts['id'] ) {
                        $atts['image'] = $atts['id'];
                    }
                    return Render::image( $id, $atts );
                }
            );
        }
    }
}
