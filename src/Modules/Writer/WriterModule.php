<?php

namespace DavixWP\Modules\Writer;

use DavixWP\Admin\Ui;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Writer\Rest\Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WriterModule extends Module {

    public function register( Context $c ) {
        $c->add_drawer_tab(
            array(
                'id'         => 'write',
                'label'      => __( 'Write', 'davix-h2i' ),
                'order'      => 12,
                'mimes'      => array( 'image/' ),
                'operations' => array( 'ai.content.alt-text', 'ai.content.caption', 'ai.content.title' ),
                'single'     => true,  // one image at a time: each text is about that image
                'norun'      => true,  // the buttons are in the tab, not the footer
                'render'     => array( $this, 'render' ),
            )
        );
        $c->add_assets( 'davix-h2i-writer', array( 'css' => array(), 'js' => array( 'modules/writer/writer' ), 'screens' => array( 'drawer' ) ) );
        $c->add_rest( array( new Routes(), 'register' ) );
    }

    public function render() {
        echo '<div class="davix-h2i-tab-section" data-wr-root>';
        echo '<p class="description">' . esc_html__( 'The AI reads the image and suggests a text. Change it if you like, then press "Use it": nothing is saved before that.', 'davix-h2i' ) . '</p>';
        foreach ( Fields::all() as $key => $f ) {
            echo '<div class="davix-h2i-field-group" data-wr-field="' . esc_attr( $key ) . '" data-wr-op="' . esc_attr( $f['operation'] ) . '">';
            echo '<label class="davix-h2i-label">' . esc_html( $f['label'] ) . '</label>';
            echo '<textarea class="davix-h2i-textarea" rows="' . (int) $f['rows'] . '" data-wr-input disabled></textarea>';
            echo '<p class="description">' . esc_html( $f['hint'] ) . '</p>';
            echo '<div class="dvx-toolbar"><button type="button" class="dvs-btn" data-wr-suggest>' . esc_html__( 'Write with AI', 'davix-h2i' ) . '</button><button type="button" class="dvs-save-button" data-wr-use disabled>' . esc_html__( 'Use it', 'davix-h2i' ) . '</button><span class="dvx-muted" data-wr-note aria-live="polite"></span></div>';
            echo '</div>';
        }
        echo '</div>';
    }
}
