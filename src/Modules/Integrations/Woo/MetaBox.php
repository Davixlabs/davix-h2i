<?php

namespace DavixWP\Modules\Integrations\Woo;

use DavixWP\Admin\Shell;
use DavixWP\Capabilities\CapabilityGate;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** On the product screen: the AI reads the product photos and suggests a short and a long description. You choose what to use. */
final class MetaBox {

    public static function hooks() {
        add_action( 'add_meta_boxes_product', array( __CLASS__, 'add' ) );
    }

    public static function add() {
        if ( ! current_user_can( Shell::use_capability() ) || ! CapabilityGate::allows( 'ai.content.product-description' ) ) {
            return;
        }
        add_meta_box( 'davix-h2i-woo', 'Davix H2I', array( __CLASS__, 'render' ), 'product', 'side', 'default' );
    }

    public static function render() {
        ?>
        <div class="dvw-woo">
            <p class="description"><?php esc_html_e( 'Everything Davix H2I can do for this product: descriptions from the photos, alt text and smaller photos, a card image, SEO text.', 'davix-h2i' ); ?></p>
            <p><button type="button" class="button dvx-brand-btn" data-dvx-open-post="post-product"><span><?php esc_html_e( 'Open the Davix H2I sidebar', 'davix-h2i' ); ?></span></button></p>
        </div>
        <?php
    }
}
