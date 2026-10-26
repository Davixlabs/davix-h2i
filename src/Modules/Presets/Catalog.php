<?php

namespace DavixWP\Modules\Presets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The ready-made setups. A setup is a list of automatic rules (the same rules you can make by hand on the Automatic screen). Applying a setup adds the
 * rules that are not there yet; what happens to the rules that are already there is the person's choice (see Applier).
 *
 * Every rule here is written out completely (what starts it, what it works on, which post types), so a setup never depends on a default.
 */
final class Catalog {

    const IMG = array( 'image/jpeg', 'image/png', 'image/webp' );

    /** An upload rule for pictures. */
    private static function image( $action, array $more = array() ) {
        return array_merge( array( 'action' => $action, 'target' => 'file', 'kind' => 'image', 'on' => array( 'upload' ), 'post_types' => array(), 'types' => array(), 'enabled' => true, 'params' => array() ), $more );
    }

    /** @return array<string,array> id => label, description, icon, rules, requires */
    public static function all() {
        $smart = array( 'chips' => array( 'smart' ) );
        return array(
            'speed'   => array(
                'label'       => __( 'Faster pages', 'davix-h2i' ),
                'description' => __( 'Every new image is made smaller, and gets WebP copies that browsers use automatically. Pages load faster and rank better.', 'davix-h2i' ),
                'icon'        => 'dashicons-performance',
                'rules'       => array(
                    self::image( 'images.chips', array( 'types' => self::IMG, 'mode' => 'replace', 'params' => $smart ) ),
                    self::image( 'delivery.modern', array( 'types' => array( 'image/jpeg', 'image/png' ) ) ),
                ),
            ),
            'seo'     => array(
                'label'       => __( 'Better SEO and accessibility', 'davix-h2i' ),
                'description' => __( 'The AI writes alt text for every new image. It is only written into images that have none.', 'davix-h2i' ),
                'icon'        => 'dashicons-search',
                'rules'       => array(
                    self::image( 'ai.content.alt-text' ),
                ),
            ),
            'content' => array(
                'label'       => __( 'Complete new posts', 'davix-h2i' ),
                'description' => __( 'When you publish a post that has no excerpt, the AI writes one from what the post says. An excerpt that is there is never replaced.', 'davix-h2i' ),
                'icon'        => 'dashicons-edit-page',
                'rules'       => array(
                    array( 'action' => 'posts.text.write', 'target' => 'post', 'kind' => '', 'on' => array( 'publish' ), 'post_types' => array( 'post' ), 'types' => array(), 'enabled' => true, 'params' => array( 'field' => 'excerpt', 'instructions' => '', 'language' => '' ) ),
                ),
            ),
            'social'  => array(
                'label'       => __( 'Social cards for new posts', 'davix-h2i' ),
                'description' => __( 'When you publish a post, a card image for sharing is made from your template and used as the featured image if the post has none.', 'davix-h2i' ),
                'icon'        => 'dashicons-share',
                'rules'       => array(
                    array( 'action' => 'render.social-card', 'target' => 'post', 'kind' => '', 'on' => array( 'publish' ), 'post_types' => array( 'post' ), 'types' => array(), 'enabled' => true, 'params' => array( 'set_featured' => true ) ),
                ),
            ),
            'privacy' => array(
                'label'       => __( 'Privacy for photos', 'davix-h2i' ),
                'description' => __( 'Takes the GPS location out of every new photo, so you never publish where it was taken.', 'davix-h2i' ),
                'icon'        => 'dashicons-privacy',
                'rules'       => array(
                    self::image( 'images.chips', array( 'types' => array( 'image/jpeg' ), 'mode' => 'replace', 'params' => array( 'chips' => array( 'privacy' ), 'fields' => array( 'privacy' => array( 'strip_gps' => true ) ) ) ) ),
                ),
            ),
            'store'   => array(
                'label'       => __( 'Online store', 'davix-h2i' ),
                'description' => __( 'Product photos are made smaller (never wider than 2000 px), get WebP copies, and the AI writes their alt text.', 'davix-h2i' ),
                'icon'        => 'dashicons-cart',
                'requires'    => 'WooCommerce',
                'rules'       => array(
                    self::image( 'images.chips', array( 'types' => self::IMG, 'mode' => 'replace', 'params' => array( 'chips' => array( 'resize', 'smart' ), 'fields' => array( 'resize' => array( 'width' => 2000, 'height' => 2000, 'fit' => 'fit', 'enlarge' => false ) ) ) ) ),
                    self::image( 'delivery.modern', array( 'types' => array( 'image/jpeg', 'image/png' ) ) ),
                    self::image( 'ai.content.alt-text' ),
                ),
            ),
        );
    }

    /** Can it be used here? (a preset may need another plugin, and every action it uses must be known to the plugin) */
    public static function available( array $preset ) {
        return empty( $preset['requires'] ) || class_exists( $preset['requires'] );
    }
}
