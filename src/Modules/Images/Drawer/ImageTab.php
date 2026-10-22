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

    /** The actions of the "One action" choice: every image action of the service with all its settings. */
    const SINGLE = array( 'images.auto-optimize', 'images.optimize', 'images.convert', 'images.resize', 'images.transform', 'images.watermark', 'images.metadata-edit', 'images.remove-background', 'images.variants' );

    public static function render() {
        echo '<div class="davix-h2i-tab-section" data-img-root data-single-ops="' . esc_attr( implode( ',', self::SINGLE ) ) . '">';
        echo '<div class="dvx-seg" role="group" aria-label="' . esc_attr__( 'How to work on the image', 'davix-h2i' ) . '">';
        echo '<button type="button" class="dvx-seg__btn" data-img-mode="single" aria-pressed="false">' . esc_html__( 'One action', 'davix-h2i' ) . '</button>';
        echo '<button type="button" class="dvx-seg__btn is-active" data-img-mode="pipeline" aria-pressed="true">' . esc_html__( 'Several steps', 'davix-h2i' ) . '</button></div>';
        echo '<p class="description" data-img-help></p>';
        echo '<div data-img-single hidden></div>';
        echo '<div data-img-pipeline>';
        echo '<div class="davix-h2i-field-group" data-img-preset hidden><label class="davix-h2i-label">' . esc_html__( 'Preset', 'davix-h2i' ) . '</label><select class="davix-h2i-select" data-img-preset-select><option value="">' . esc_html__( 'None', 'davix-h2i' ) . '</option></select><p class="description davix-h2i-helptext">' . esc_html__( 'A pipeline saved in your account: its steps are added as chips below, and you can still change them.', 'davix-h2i' ) . '</p></div>';
        ChipPicker::render( 'drawer-image', 'drawer', array( 'smart' ), array() );
        echo '<div class="davix-h2i-output-options"><div class="davix-h2i-field-group"><label class="davix-h2i-label">' . esc_html__( 'Output mode', 'davix-h2i' ) . '</label>';
        Ui::control( 'select', 'dvx-drawer-image-mode', 'drawer[mode]', (string) Options::get( 'images.output.mode', 'replace' ), array( 'options' => array( 'replace' => __( 'Replace original (a backup is kept)', 'davix-h2i' ), 'copy' => __( 'Save new copy', 'davix-h2i' ) ) ) );
        echo '</div>';
        echo '<div class="davix-h2i-field-group" data-dvx-copyname hidden><label class="davix-h2i-label">' . esc_html__( 'New file name (optional)', 'davix-h2i' ) . '</label><input type="text" class="davix-h2i-input" data-dvx-copyname-input placeholder="' . esc_attr__( 'Leave empty to keep the name and add 1, 2, 3', 'davix-h2i' ) . '" autocomplete="off" /><p class="description">' . esc_html__( 'The new copy gets this name. Empty: it keeps the original name with a number after it, so it is never the same as the original.', 'davix-h2i' ) . '</p></div>';
        echo '</div></div></div>';
    }
}
