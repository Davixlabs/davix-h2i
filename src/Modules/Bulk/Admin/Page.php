<?php

namespace DavixWP\Modules\Bulk\Admin;

use DavixWP\Admin\Ui;
use DavixWP\Modules\Bulk\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The Bulk screen: choose what to do and to which files, see the cost, start, watch the progress. The script (assets/js/modules/bulk/bulk.js) does the rest. */
final class Page {

    public static function render() {
        $actions = Catalog::all();
        $picked  = isset( $_GET['do'] ) ? sanitize_text_field( wp_unslash( $_GET['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        $data    = array();
        foreach ( $actions as $id => $a ) {
            $data[ $id ] = array(
                'description' => $a['description'],
                'scopes'      => Catalog::scopes( $a ),
                'result'      => ! empty( $a['result'] ),
                'policy'      => ! empty( $a['policy'] ),
                'operation'   => $a['operation'],
            );
        }
        Ui::panel_open( __( 'Bulk', 'davix-h2i' ), array( 'lead' => __( 'Work on the files you already have. You see what it will cost before you start, and it runs in the background, so you can close this page.', 'davix-h2i' ) ) );
        if ( ! $actions ) {
            Ui::empty_state( __( 'No bulk action is available with your plan right now.', 'davix-h2i' ), 'dashicons-lock' );
            Ui::panel_close();
            return;
        }
        echo '<div data-bk-root data-actions="' . esc_attr( wp_json_encode( $data ) ) . '" data-pick="' . esc_attr( $picked ) . '">';

        Ui::card_open( __( 'New run', 'davix-h2i' ) );
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="bk-action">' . esc_html__( 'What to do', 'davix-h2i' ) . '</label><select id="bk-action" class="davix-h2i-select" data-bk-action>';
        foreach ( $actions as $id => $a ) {
            echo '<option value="' . esc_attr( $id ) . '"' . selected( $picked, $id, false ) . '>' . esc_html( $a['label'] ) . '</option>';
        }
        echo '</select><p class="description" data-bk-desc></p></div>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="bk-scope">' . esc_html__( 'Which files', 'davix-h2i' ) . '</label><select id="bk-scope" class="davix-h2i-select" data-bk-scope></select></div>';
        echo '<div class="davix-h2i-field-group" data-bk-resultbox><label class="davix-h2i-label" for="bk-result">' . esc_html__( 'Result', 'davix-h2i' ) . '</label><select id="bk-result" class="davix-h2i-select" data-bk-result><option value="">' . esc_html__( 'Use my settings (a backup is kept)', 'davix-h2i' ) . '</option><option value="replace">' . esc_html__( 'Replace the original (a backup is kept)', 'davix-h2i' ) . '</option><option value="copy">' . esc_html__( 'Save as a new copy', 'davix-h2i' ) . '</option></select></div>';
        echo '<div class="davix-h2i-field-group" data-bk-policybox><label class="davix-h2i-label" for="bk-policy">' . esc_html__( 'When the AI writes', 'davix-h2i' ) . '</label><select id="bk-policy" class="davix-h2i-select" data-bk-policy><option value="review">' . esc_html__( 'Hold each suggestion for my review (recommended)', 'davix-h2i' ) . '</option><option value="empty">' . esc_html__( 'Fill empty fields only', 'davix-h2i' ) . '</option><option value="auto">' . esc_html__( 'Replace existing text too', 'davix-h2i' ) . '</option></select><p class="description">' . esc_html__( 'Suggestions on hold wait in Activity > Review.', 'davix-h2i' ) . '</p></div>';
        echo '<div class="dvx-callout" data-bk-estimate><p>' . esc_html__( 'Counting…', 'davix-h2i' ) . '</p></div>';
        echo '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-bk-start disabled>' . esc_html__( 'Start', 'davix-h2i' ) . '</button></div>';
        Ui::card_close();

        Ui::card_open( __( 'Runs', 'davix-h2i' ), __( 'The latest runs and how far they have got.', 'davix-h2i' ) );
        echo '<div data-bk-runs><p class="dvx-muted">' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div>';
        Ui::card_close();
        echo '</div>';
        Ui::panel_close();
    }
}
