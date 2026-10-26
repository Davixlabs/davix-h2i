<?php
/**
 * The "Automatic" screen: one "New rule" button, a filter button, and a table of every rule. A rule starts when a file of one kind is uploaded, or when a post,
 * page, product or template is published or updated, and works on the file, on the post itself, or on the pictures, PDFs and other files the post uses.
 * The script (assets/js/core/auto.js) loads and saves the rules through the REST API and does the filtering.
 */

namespace DavixWP\Admin\Components;

use DavixWP\Admin\Ui;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoPanel {

    /**
     * @param array[] $triggers What can start a rule: id, label, group (a heading), kind (image|pdf|other) or post_types, noun.
     */
    public static function render( array $triggers ) {
        $new = '<button type="button" class="dvs-save-button" data-auto-new>' . esc_html__( 'New rule', 'davix-h2i' ) . '</button>';
        Ui::panel_open( __( 'Automatic', 'davix-h2i' ), array( 'actions' => $new, 'lead' => __( 'Rules that run on their own, in the background: when a file is uploaded, or when a post, page, product or template is published or updated. Uploads and saves never wait for them. Your files are only sent to Davix H2I when a rule uses them. To work on what you already have, tick it in the Media Library or in a list and choose Davix H2I.', 'davix-h2i' ) ) );
        echo '<div data-auto-root data-triggers="' . esc_attr( wp_json_encode( array_values( $triggers ) ) ) . '">';

        $starts = array( '' => __( 'Anything', 'davix-h2i' ) );
        foreach ( $triggers as $t ) {
            $starts[ $t['id'] ] = $t['label'];
        }
        FilterBar::render(
            array(
                'id'     => 'automatic',
                'search' => array( 'attr' => 'data-auto-filter="search"', 'placeholder' => __( 'Search a rule', 'davix-h2i' ) ),
                'fields' => array(
                    array( 'label' => __( 'Starts when', 'davix-h2i' ), 'attr' => 'data-auto-filter="trigger"', 'options' => $starts ),
                    array( 'label' => __( 'It happens on', 'davix-h2i' ), 'attr' => 'data-auto-filter="event"', 'options' => array( '' => __( 'Any moment', 'davix-h2i' ), 'upload' => __( 'Upload', 'davix-h2i' ), 'publish' => __( 'Publish', 'davix-h2i' ), 'update' => __( 'Update', 'davix-h2i' ) ) ),
                    array( 'label' => __( 'Works on', 'davix-h2i' ), 'attr' => 'data-auto-filter="target"', 'options' => array( '' => __( 'Anything', 'davix-h2i' ), 'file' => __( 'The uploaded file', 'davix-h2i' ), 'post' => __( 'The content itself', 'davix-h2i' ), 'files:image' => __( 'Its pictures', 'davix-h2i' ), 'files:pdf' => __( 'Its PDFs', 'davix-h2i' ), 'files:other' => __( 'Its other files', 'davix-h2i' ) ) ),
                    array( 'label' => __( 'Kind of work', 'davix-h2i' ), 'attr' => 'data-auto-filter="group"', 'options' => array( '' => __( 'All kinds', 'davix-h2i' ), 'images' => __( 'Images', 'davix-h2i' ), 'ai' => __( 'AI', 'davix-h2i' ), 'text' => __( 'Text of a post', 'davix-h2i' ), 'pdf' => __( 'PDF', 'davix-h2i' ), 'documents' => __( 'Documents', 'davix-h2i' ), 'render' => __( 'Render', 'davix-h2i' ) ) ),
                ),
                'extra'  => '<span class="dvx-muted dvx-fbar__total" data-auto-total></span>',
            )
        );

        echo '<div class="dvx-table-wrap"><table class="dvx-table dvx-auto-table"><thead><tr><th>' . esc_html__( 'On', 'davix-h2i' ) . '</th><th>#</th><th>' . esc_html__( 'What it does', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Starts when', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Works on', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Options', 'davix-h2i' ) . '</th><th class="dvx-auto-table__move"><span class="screen-reader-text">' . esc_html__( 'Order', 'davix-h2i' ) . '</span></th></tr></thead>';
        echo '<tbody data-auto-body><tr><td colspan="7"><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></td></tr></tbody></table></div>';
        echo '<p class="description dvx-auto-how">' . esc_html__( 'Rules that start the same way run from the first number to the last. Each one works on the result of the one before it. If a rule fails, the next one carries on with the last good result. The arrows change the order.', 'davix-h2i' ) . '</p>';

        echo '<div class="dvs-drawer-backdrop" data-auto-backdrop hidden></div>';
        echo '<aside class="dvs-drawer dvx-side-drawer dvx-side-drawer--wide davix-admin davix-h2i-theme" data-auto-editor hidden role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Automatic rule', 'davix-h2i' ) . '">';
        echo '<div class="dvs-drawer-header"><div class="dvs-drawer-brand"><h2 class="dvs-drawer-title" data-auto-title></h2></div>';
        echo '<button type="button" class="dvs-drawer-close" data-auto-close aria-label="' . esc_attr__( 'Close', 'davix-h2i' ) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>';
        echo '<div class="dvs-drawer-body dvx-side-drawer__body">';

        // 0. on or off: a rule that is off never runs
        echo '<div class="davix-h2i-field-group dvx-auto-row"><label class="davix-h2i-label" for="dvx-auto-enabled">' . esc_html__( 'This rule is on', 'davix-h2i' ) . '</label>';
        Ui::control( 'switch', 'dvx-auto-enabled', 'auto_enabled', 1, array( 'attrs' => 'data-auto-enabled' ) );
        echo '</div>';
        // 1. what starts it
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-trigger">' . esc_html__( 'Starts when', 'davix-h2i' ) . '</label><select id="dvx-auto-trigger" class="davix-h2i-select" data-auto-trigger></select></div>';
        // 2. for a post: when, and what it works on
        echo '<div data-auto-postbox hidden>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-when">' . esc_html__( 'It happens when', 'davix-h2i' ) . '</label><select id="dvx-auto-when" class="davix-h2i-select" data-auto-when></select></div>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-target">' . esc_html__( 'What to work on', 'davix-h2i' ) . '</label><select id="dvx-auto-target" class="davix-h2i-select" data-auto-target></select><p class="description" data-auto-targetnote></p></div>';
        echo '</div>';
        // 3. what to do
        echo '<div class="davix-h2i-field-group" data-auto-actionbox hidden><label class="davix-h2i-label" for="dvx-auto-action">' . esc_html__( 'What to do', 'davix-h2i' ) . '</label><select id="dvx-auto-action" class="davix-h2i-select" data-auto-action></select><p class="description" data-auto-desc></p><p class="description dvx-cost-line" data-auto-cost></p></div>';
        // 4. its settings, the same form as in the sidebars
        echo '<div data-auto-settings hidden><h3 class="dvx-auto-subtitle">' . esc_html__( 'Settings', 'davix-h2i' ) . '</h3><div data-auto-form></div></div>';
        // 5. which files
        echo '<div data-auto-filters hidden><h3 class="dvx-auto-subtitle">' . esc_html__( 'Which files', 'davix-h2i' ) . '</h3>';
        echo '<div class="davix-h2i-field-group" data-auto-typesbox><label class="davix-h2i-label">' . esc_html__( 'Only these types', 'davix-h2i' ) . '</label><div class="davix-h2i-checkbox-list" data-auto-types></div><p class="description">' . esc_html__( 'Leave all unticked to use every type this action supports.', 'davix-h2i' ) . '</p></div>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-min">' . esc_html__( 'Smallest file (KB)', 'davix-h2i' ) . '</label><input type="number" min="0" id="dvx-auto-min" class="davix-h2i-input" data-auto-min placeholder="0" /><p class="description">' . esc_html__( 'Skip files smaller than this. 0 means every file.', 'davix-h2i' ) . '</p></div>';
        echo '<div class="davix-h2i-field-group dvx-auto-row"><label class="davix-h2i-label" for="dvx-auto-generated">' . esc_html__( 'Also files this plugin made', 'davix-h2i' ) . '</label>';
        Ui::control( 'switch', 'dvx-auto-generated', 'auto_generated', 0, array( 'attrs' => 'data-auto-generated' ) );
        echo '</div>';
        echo '<div class="davix-h2i-field-group" data-auto-modebox><label class="davix-h2i-label" for="dvx-auto-mode">' . esc_html__( 'Result', 'davix-h2i' ) . '</label><select id="dvx-auto-mode" class="davix-h2i-select" data-auto-mode><option value="">' . esc_html__( 'Replace the original (a backup is kept)', 'davix-h2i' ) . '</option><option value="copy">' . esc_html__( 'Save as a new copy', 'davix-h2i' ) . '</option></select></div>';
        echo '</div>';

        echo '</div><div class="dvs-drawer-footer dvx-side-drawer__foot">';
        echo '<button type="button" class="dvs-save-button" data-auto-save>' . esc_html__( 'Save', 'davix-h2i' ) . '</button>';
        echo '<button type="button" class="dvs-btn dvs-btn--danger" data-auto-delete hidden>' . esc_html__( 'Delete', 'davix-h2i' ) . '</button>';
        echo '</div></aside></div>';
        Ui::panel_close();
    }
}
