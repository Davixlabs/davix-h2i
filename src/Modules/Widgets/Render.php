<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Modules\Widgets\Types\PdfType;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What a visitor sees. Nothing here calls the service: an image widget prints the file it already has, and a widget without one prints nothing
 * (editors see a short note instead, so an empty widget is not a mystery).
 */
final class Render {

    /**
     * @param string $type_id qr | chart | ai-image
     * @param array  $a       the settings of the widget plus image (the attachment id)
     */
    public static function image( $type_id, array $a ) {
        $type = Registry::get( $type_id );
        if ( ! $type || PdfType::$making ) {
            return '';
        }
        $s     = $type->sanitize( $a );
        $id    = isset( $a['image'] ) ? (int) $a['image'] : 0;
        $class = 'davix-widget davix-widget--' . $type_id . ' davix-widget--align-' . ( isset( $s['align'] ) ? $s['align'] : 'center' );
        if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
            if ( current_user_can( 'edit_posts' ) ) {
                /* translators: %s: kind of widget */
                return '<div class="' . esc_attr( $class . ' davix-widget--empty' ) . '">' . esc_html( sprintf( __( '%s: open the editor and press Generate.', 'davix-h2i' ), $type->label() ) ) . '</div>';
            }
            return '';
        }
        self::assets();
        $url   = wp_get_attachment_url( $id );
        $alt   = isset( $s['alt'] ) && '' !== trim( $s['alt'] ) ? $s['alt'] : (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
        $meta  = wp_get_attachment_metadata( $id );
        $w     = is_array( $meta ) && ! empty( $meta['width'] ) ? (int) $meta['width'] : 0;
        $h     = is_array( $meta ) && ! empty( $meta['height'] ) ? (int) $meta['height'] : 0;
        $width = isset( $s['display_width'] ) ? (int) $s['display_width'] : 0;
        $style = $width > 0 ? 'width:' . $width . 'px;max-width:100%;' : 'max-width:100%;';
        $img   = wp_get_attachment_image( $id, 'full', false, array( 'class' => 'davix-widget__img', 'alt' => $alt, 'style' => $style . 'height:auto' ) );
        if ( '' === $img ) {
            $img = '<img class="davix-widget__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( $w && $h ? ' width="' . $w . '" height="' . $h . '"' : '' ) . ' style="' . esc_attr( $style ) . 'height:auto" />';
        }
        if ( ! empty( $s['link'] ) ) {
            $target = '';
            if ( 'qr' === $type_id ) {
                $target = 'url' === $s['source'] ? esc_url( $s['url'] ) : ( 'page' === $s['source'] ? esc_url( (string) get_permalink() ) : '' );
            }
            if ( $target ) {
                $img = '<a href="' . $target . '">' . $img . '</a>';
            }
        }
        $caption = isset( $s['caption'] ) && '' !== trim( $s['caption'] ) ? '<figcaption class="davix-widget__caption">' . esc_html( $s['caption'] ) . '</figcaption>' : '';
        return '<figure class="' . esc_attr( $class ) . '">' . $img . $caption . '</figure>';
    }

    public static function assets() {
        if ( ! wp_style_is( 'davix-h2i-widgets', 'enqueued' ) ) {
            wp_enqueue_style( 'davix-h2i-widgets', DAVIX_H2I_URL . 'assets/css/widgets/widgets.css', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/css/widgets/widgets.css' ) );
        }
    }
}
