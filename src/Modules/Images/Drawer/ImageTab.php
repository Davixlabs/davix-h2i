<?php

namespace DavixWP\Modules\Images\Drawer;

use DavixWP\Admin\Ui;
use DavixWP\Core\Options;
use DavixWP\Modules\Images\Admin\ChipPicker;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The "Image" tab of the Media Library drawer: the chip picker and the output choice. */
final class ImageTab {

    public static function render() {
        echo '<div class="davix-h2i-tab-section">';
        ChipPicker::render( 'drawer-image', 'drawer', array( 'smart' ), array() );
        echo '<div class="davix-h2i-output-options"><div class="davix-h2i-field-group"><label class="davix-h2i-label">' . esc_html__( 'Output mode', 'davix-h2i' ) . '</label>';
        Ui::control( 'select', 'dvx-drawer-image-mode', 'drawer[mode]', (string) Options::get( 'images.output.mode', 'replace' ), array( 'options' => array( 'replace' => __( 'Replace original (a backup is kept)', 'davix-h2i' ), 'copy' => __( 'Save new copy', 'davix-h2i' ) ) ) );
        echo '</div>';
        echo '<div class="davix-h2i-field-group" data-dvx-copyname hidden><label class="davix-h2i-label">' . esc_html__( 'New file name (optional)', 'davix-h2i' ) . '</label><input type="text" class="davix-h2i-input" data-dvx-copyname-input placeholder="' . esc_attr__( 'Leave empty to keep the name and add 1, 2, 3', 'davix-h2i' ) . '" autocomplete="off" /><p class="description">' . esc_html__( 'The new copy gets this name. Empty: it keeps the original name with a number after it, so it is never the same as the original.', 'davix-h2i' ) . '</p></div>';
        echo '</div></div>';
    }
}
