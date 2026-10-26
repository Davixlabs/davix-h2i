<?php
/**
 * The "Automatic" screen of one scope (a kind of file, or a kind of post): its rules as a pipeline that runs from the first card to the last, a "New rule"
 * button at the top, and a side panel to make or change a rule. The script (assets/js/core/auto.js) loads and saves the rules through the REST API.
 *
 * A scope: id, label, lead, kind (image|pdf|other, for files that are uploaded) or post_types (for posts that are published or updated), noun (what one
 * post is called here: post, page, product, template).
 */

namespace DavixWP\Admin\Components;

use DavixWP\Admin\Ui;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoPanel {

    /** @param array $scope see above */
    public static function render( array $scope ) {
        $scope = array_merge( array( 'id' => '', 'label' => '', 'lead' => '', 'kind' => '', 'post_types' => array(), 'noun' => '' ), $scope );
        $new   = '<button type="button" class="dvs-save-button" data-auto-new>' . esc_html__( 'New rule', 'davix-h2i' ) . '</button>';
        Ui::panel_open( $scope['label'], array( 'actions' => $new, 'lead' => $scope['lead'] ) );
        echo '<div data-auto-root data-scope="' . esc_attr( wp_json_encode( $scope ) ) . '">';
        echo '<div class="dvx-auto-how"><span class="dvx-auto-how__dot"></span>' . esc_html__( 'Rules run from the first to the last. Each one works on the result of the one before it. If a rule fails, the next one carries on with the last good result.', 'davix-h2i' ) . '</div>';
        echo '<div class="dvx-auto-list" data-auto-list><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></div>';

        echo '<div class="dvs-drawer-backdrop" data-auto-backdrop hidden></div>';
        echo '<aside class="dvs-drawer dvx-side-drawer dvx-side-drawer--wide davix-admin davix-h2i-theme" data-auto-editor hidden role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Automatic rule', 'davix-h2i' ) . '">';
        echo '<div class="dvs-drawer-header"><div class="dvs-drawer-brand"><h2 class="dvs-drawer-title" data-auto-title></h2></div>';
        echo '<button type="button" class="dvs-drawer-close" data-auto-close aria-label="' . esc_attr__( 'Close', 'davix-h2i' ) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>';
        echo '<div class="dvs-drawer-body dvx-side-drawer__body">';

        // 1. what starts it
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-when">' . esc_html__( 'Starts when', 'davix-h2i' ) . '</label><select id="dvx-auto-when" class="davix-h2i-select" data-auto-when></select></div>';
        // 2. for a post: what it works on
        echo '<div class="davix-h2i-field-group" data-auto-targetbox hidden><label class="davix-h2i-label" for="dvx-auto-target">' . esc_html__( 'What to work on', 'davix-h2i' ) . '</label><select id="dvx-auto-target" class="davix-h2i-select" data-auto-target></select><p class="description" data-auto-targetnote></p></div>';
        // 3. what to do
        echo '<div class="davix-h2i-field-group" data-auto-actionbox><label class="davix-h2i-label" for="dvx-auto-action">' . esc_html__( 'What to do', 'davix-h2i' ) . '</label><select id="dvx-auto-action" class="davix-h2i-select" data-auto-action></select><p class="description" data-auto-desc></p><p class="description dvx-cost-line" data-auto-cost></p></div>';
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
