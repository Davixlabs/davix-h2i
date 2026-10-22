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
        <div class="dvw-woo" data-dvw-woo>
            <p class="description"><?php esc_html_e( 'The AI looks at the product photo and the name and suggests the descriptions. Nothing changes until you press "Use".', 'davix-h2i' ); ?></p>
            <p><button type="button" class="button button-primary" data-dvw-woo-write><?php esc_html_e( 'Write the descriptions', 'davix-h2i' ); ?></button> <span class="spinner" data-dvw-woo-spin></span></p>
            <p class="dvw-woo__note" data-dvw-woo-note aria-live="polite"></p>
            <div data-dvw-woo-result hidden>
                <label><strong><?php esc_html_e( 'Short description', 'davix-h2i' ); ?></strong></label>
                <textarea rows="4" class="widefat" data-dvw-woo-short></textarea>
                <p><button type="button" class="button" data-dvw-woo-use="short"><?php esc_html_e( 'Use as short description', 'davix-h2i' ); ?></button></p>
                <label><strong><?php esc_html_e( 'Long description', 'davix-h2i' ); ?></strong></label>
                <textarea rows="8" class="widefat" data-dvw-woo-long></textarea>
                <p><button type="button" class="button" data-dvw-woo-use="long"><?php esc_html_e( 'Use as description', 'davix-h2i' ); ?></button></p>
            </div>
        </div>
        <?php
    }
}
