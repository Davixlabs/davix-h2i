<?php

namespace DavixWP\Modules\Delivery\Admin;

use DavixWP\Admin\Shell;
use DavixWP\Admin\Ui;
use DavixWP\Modules\Delivery\Sidecars;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Images > Modern formats: the switches, and how many images already have their copies. */
final class ModernPage {

    private static function counts() {
        $cached = get_transient( 'davix_h2i_modern_counts' );
        if ( is_array( $cached ) ) {
            return $cached;
        }
        $count = function ( array $args ) {
            $q = new \WP_Query( array_merge( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false ), $args ) );
            return (int) $q->found_posts;
        };
        $counts = array(
            'eligible' => $count( array( 'post_mime_type' => array( 'image/jpeg', 'image/png' ) ) ),
            'done'     => $count( array( 'post_mime_type' => array( 'image/jpeg', 'image/png' ), 'meta_query' => array( array( 'key' => Sidecars::META, 'compare' => 'EXISTS' ) ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
        );
        set_transient( 'davix_h2i_modern_counts', $counts, 300 );
        return $counts;
    }

    public static function render() {
        $counts = self::counts();
        Ui::form_open( 'delivery' );
        Ui::panel_open( __( 'Modern formats', 'davix-h2i' ), array( 'save' => true, 'lead' => __( 'WebP and AVIF are much smaller than JPEG and PNG. The plugin keeps a modern copy next to every image and shows it only to browsers that can use it. Your originals are never changed.', 'davix-h2i' ) ) );

        Ui::card_open( __( 'Your images', 'davix-h2i' ) );
        echo '<div class="dvx-stats">';
        Ui::stat( __( 'JPEG and PNG images', 'davix-h2i' ), number_format_i18n( $counts['eligible'] ) );
        Ui::stat( __( 'With modern copies', 'davix-h2i' ), number_format_i18n( $counts['done'] ) );
        Ui::stat( __( 'Still to do', 'davix-h2i' ), number_format_i18n( max( 0, $counts['eligible'] - $counts['done'] ) ) );
        echo '</div>';
        echo '<div class="dvx-toolbar" style="margin-top:12px"><a class="dvs-btn" href="' . esc_url( admin_url( 'upload.php?mode=list' ) ) . '">' . esc_html__( 'Make copies for the images I already have (tick them, then choose Davix H2I)', 'davix-h2i' ) . '</a>';
        echo '<a class="dvs-btn" href="' . esc_url( Shell::url( 'automatic' ) ) . '">' . esc_html__( 'Make copies for every new upload', 'davix-h2i' ) . '</a></div>';
        Ui::card_close();

        Ui::card_open( __( 'How it works', 'davix-h2i' ) );
        Ui::rows(
            array(
                array( 'name' => 'delivery.serve', 'type' => 'switch', 'label' => __( 'Show modern copies on my site', 'davix-h2i' ), 'help' => __( 'Turn off to stop using the copies without deleting them.', 'davix-h2i' ) ),
                array( 'name' => 'delivery.formats', 'type' => 'checkboxes', 'label' => __( 'Formats', 'davix-h2i' ), 'options' => array( 'webp' => __( 'WebP (every current browser)', 'davix-h2i' ), 'avif' => __( 'AVIF (smallest, newest browsers)', 'davix-h2i' ) ), 'help' => __( 'Each format you add is one more copy of every size, so it costs more of your plan.', 'davix-h2i' ) ),
                array( 'name' => 'delivery.quality', 'type' => 'number', 'min' => 40, 'max' => 95, 'label' => __( 'Quality', 'davix-h2i' ), 'help' => __( '80 is a good balance. Lower is smaller.', 'davix-h2i' ) ),
            )
        );
        Ui::card_close();
        Ui::panel_close();
        Ui::form_close();
    }
}
