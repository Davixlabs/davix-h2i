<?php

namespace DavixWP\Modules\Presets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The ready-made setups. A preset is a list of automatic rules (the same rules you can make by hand in an Automatic screen) and, when needed, one
 * setting. Applying a preset adds the rules that are not there yet and never changes or removes a rule you made yourself.
 */
final class Catalog {

    const IMG = array( 'image/jpeg', 'image/png', 'image/webp' );

    /** @return array<string,array> id => label, description, icon, rules, settings, requires */
    public static function all() {
        $smart = array( 'chips' => array( 'smart' ) );
        return array(
            'speed'   => array(
                'label'       => __( 'Faster pages', 'davix-h2i' ),
                'description' => __( 'Every new image is made smaller, and gets WebP copies that browsers use automatically. Pages load faster and rank better.', 'davix-h2i' ),
                'icon'        => 'dashicons-performance',
                'rules'       => array(
                    array( 'action' => 'images.chips', 'types' => self::IMG, 'mode' => 'replace', 'params' => $smart ),
                    array( 'action' => 'delivery.modern', 'types' => array(), 'params' => array() ),
                ),
            ),
            'seo'     => array(
                'label'       => __( 'Better SEO and accessibility', 'davix-h2i' ),
                'description' => __( 'The AI writes alt text for every new image. Each suggestion waits for your OK in Activity > Review before it is saved.', 'davix-h2i' ),
                'icon'        => 'dashicons-search',
                'rules'       => array(
                    array( 'action' => 'ai.content.alt-text', 'types' => array(), 'params' => array() ),
                ),
                'settings'    => array( 'ai' => array( 'apply' => array( 'policy' => 'review' ) ) ),
            ),
            'social'  => array(
                'label'       => __( 'Social cards for new posts', 'davix-h2i' ),
                'description' => __( 'When you publish a post, a card image for sharing is made from your template and used as the featured image if the post has none.', 'davix-h2i' ),
                'icon'        => 'dashicons-share',
                'rules'       => array(
                    array( 'action' => 'render.social-card', 'types' => array( 'post' ), 'params' => array( 'set_featured' => true ) ),
                ),
            ),
            'privacy' => array(
                'label'       => __( 'Privacy for photos', 'davix-h2i' ),
                'description' => __( 'Takes the GPS location out of every new photo, so you never publish where it was taken.', 'davix-h2i' ),
                'icon'        => 'dashicons-privacy',
                'rules'       => array(
                    array( 'action' => 'images.chips', 'types' => array( 'image/jpeg' ), 'mode' => 'replace', 'params' => array( 'chips' => array( 'privacy' ), 'fields' => array( 'privacy' => array( 'strip_gps' => true ) ) ) ),
                ),
            ),
            'store'   => array(
                'label'       => __( 'Online store', 'davix-h2i' ),
                'description' => __( 'Product photos are made smaller (never wider than 2000 px), get WebP copies, and the AI writes their alt text for your review.', 'davix-h2i' ),
                'icon'        => 'dashicons-cart',
                'requires'    => 'WooCommerce',
                'rules'       => array(
                    array( 'action' => 'images.chips', 'types' => self::IMG, 'mode' => 'replace', 'params' => array( 'chips' => array( 'resize', 'smart' ), 'fields' => array( 'resize' => array( 'width' => 2000, 'height' => 2000, 'fit' => 'fit', 'enlarge' => false ) ) ) ),
                    array( 'action' => 'delivery.modern', 'types' => array(), 'params' => array() ),
                    array( 'action' => 'ai.content.alt-text', 'types' => array(), 'params' => array() ),
                ),
                'settings'    => array( 'ai' => array( 'apply' => array( 'policy' => 'review' ) ) ),
            ),
        );
    }

    /** Can it be used here? (a preset may need another plugin, and every action it uses must be known to the plugin) */
    public static function available( array $preset ) {
        return empty( $preset['requires'] ) || class_exists( $preset['requires'] );
    }
}
