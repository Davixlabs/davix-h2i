<?php

namespace DavixWP\Modules\Integrations\Posts;

use DavixWP\Admin\Assets;
use DavixWP\Admin\Shell;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Connection\KeyStore;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The box on the edit screen of a post, page or product: the one way in to the sidebar of its fields (title, excerpt, search engine text, and for a
 * product the name, descriptions, tags and categories) and of its images. A page builder has no such box: there each element has its own button.
 */
final class MetaBox {

    /** Post types that are not content a person writes. */
    const SKIP = array( 'attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles', 'wp_font_family', 'wp_font_face', 'revision', 'nav_menu_item', 'shop_order', 'shop_coupon' );

    public static function hooks() {
        add_action( 'add_meta_boxes', array( __CLASS__, 'add' ), 10, 1 );
    }

    public static function add( $post_type ) {
        if ( in_array( $post_type, self::SKIP, true ) || ! post_type_supports( $post_type, 'title' ) || ! KeyStore::has() || ! current_user_can( Shell::use_capability() ) ) {
            return;
        }
        if ( ! CapabilityGate::allows( 'ai.content.title' ) && ! CapabilityGate::allows( 'ai.content.product-description' ) ) {
            return;
        }
        // the block editor has the button in its header bar; the classic editor has this box
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
            return;
        }
        add_meta_box( 'davix-h2i-post', 'Davix H2I', array( __CLASS__, 'render' ), $post_type, 'side', 'default' );
    }

    public static function render( $post ) {
        $product = 'product' === $post->post_type;
        ?>
        <div>
            <p class="description">
                <?php
                echo esc_html(
                    $product
                        ? __( 'Write the name, the descriptions, the search engine text, the tags and the categories of this product, field by field, and work on its photos. You see every suggestion next to what is there now before it goes in.', 'davix-h2i' )
                        /* translators: %s: what this is called, such as "post" or "page" */
                        : sprintf( __( 'Write the title, the excerpt and the search engine text of this %s, field by field, and work on its images. You see every suggestion next to what is there now before it goes in.', 'davix-h2i' ), Noun::of( $post->post_type ) )
                );
                ?>
            </p>
            <p><button type="button" class="button dvx-brand-btn" data-dvx-open-post="post-text"><img src="<?php echo esc_url( Assets::url( 'image/logo/davix-h2i-logo-monochrome-black-transparent.svg' ) ); ?>" alt="" /><span>Davix H2I</span></button></p>
        </div>
        <?php
    }
}
