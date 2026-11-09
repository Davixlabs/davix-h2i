<?php
/**
 * One sub-tab of the "Automatic" screen: the rules that start from one thing (a kind of file that is uploaded, or a kind of post that is published or
 * updated), in the order they run, with a "New rule" button that already knows what starts the rule. Rows are dragged by their handle to change the order.
 * The script (assets/js/core/auto.js) loads and saves the rules through the REST API and does the filtering and the dragging.
 */

namespace DavixWP\Admin\Components;

use DavixWP\Admin\Ui;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoPanel {

    /**
     * @param array[] $triggers Everything that can start a rule (id, tab, short, label, group, kind or post_types, noun, lead).
     * @param string  $scope    The id of the one that starts the rules of this sub-tab.
     */
    public static function render( array $triggers, $scope ) {
        $current = array();
        foreach ( $triggers as $t ) {
            if ( $t['id'] === $scope ) {
                $current = $t;
            }
        }
        if ( ! $current ) {
            return;
        }
        $is_post = ! empty( $current['post_types'] );
        $new     = '<button type="button" class="dvs-save-button" data-auto-new>' . esc_html__( 'New rule', 'davix-h2i' ) . '</button>';
        Ui::panel_open( $current['short'], array( 'actions' => $new, 'lead' => $current['lead'] ) );
        echo '<div data-auto-root data-scope="' . esc_attr( $scope ) . '" data-triggers="' . esc_attr( wp_json_encode( array_values( $triggers ) ) ) . '">';

        $fields = array();
        if ( $is_post ) {
            $fields[] = array( 'label' => __( 'Works on', 'davix-h2i' ), 'attr' => 'data-auto-filter="target"', 'options' => array( '' => __( 'Anything', 'davix-h2i' ), 'post' => __( 'The content itself', 'davix-h2i' ), 'files:image' => __( 'Its pictures', 'davix-h2i' ), 'files:pdf' => __( 'Its PDFs', 'davix-h2i' ), 'files:other' => __( 'Its other files', 'davix-h2i' ) ) );
            $fields[] = array( 'label' => __( 'It happens on', 'davix-h2i' ), 'attr' => 'data-auto-filter="event"', 'options' => array( '' => __( 'Any moment', 'davix-h2i' ), 'publish' => __( 'Publish', 'davix-h2i' ), 'update' => __( 'Update', 'davix-h2i' ) ) );
        }
        $fields[] = array( 'label' => __( 'Kind of work', 'davix-h2i' ), 'attr' => 'data-auto-filter="group"', 'options' => array( '' => __( 'All kinds', 'davix-h2i' ), 'images' => __( 'Images', 'davix-h2i' ), 'ai' => __( 'AI', 'davix-h2i' ), 'text' => __( 'Text of a post', 'davix-h2i' ), 'pdf' => __( 'PDF', 'davix-h2i' ), 'documents' => __( 'Documents', 'davix-h2i' ), 'render' => __( 'Render', 'davix-h2i' ) ) );
        $fields[] = array( 'label' => __( 'Status', 'davix-h2i' ), 'attr' => 'data-auto-filter="state"', 'options' => array( '' => __( 'On and off', 'davix-h2i' ), 'on' => __( 'On', 'davix-h2i' ), 'off' => __( 'Off', 'davix-h2i' ) ) );
        FilterBar::render(
            array(
                'id'     => 'automatic-' . $current['tab'],
                'search' => array( 'attr' => 'data-auto-filter="search"', 'placeholder' => __( 'Search a rule', 'davix-h2i' ) ),
                'fields' => $fields,
                'extra'  => '<span class="dvx-muted dvx-fbar__total" data-auto-total></span>',
            )
        );

        echo '<div class="dvx-table-wrap"><table class="dvx-table dvx-auto-table"><thead><tr><th class="dvx-auto-table__grip"><span class="screen-reader-text">' . esc_html__( 'Move', 'davix-h2i' ) . '</span></th><th>#</th><th>' . esc_html__( 'What it does', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Options', 'davix-h2i' ) . '</th></tr></thead>';
        echo '<tbody data-auto-body><tr><td colspan="4"><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></td></tr></tbody></table></div>';
        echo '<p class="dvx-auto-swipe">' . esc_html__( '← Swipe the table sideways to see everything →', 'davix-h2i' ) . '</p>';
        echo '<p class="description dvx-auto-how">' . esc_html__( 'The rules run from the first number to the last. Each one works on the result of the one before it. If a rule fails, the next one carries on with the last good result. Drag a row by its handle to change the order. Open a rule to change it, switch it on or off, or delete it.', 'davix-h2i' ) . '</p>';

        echo '<div class="dvs-drawer-backdrop" data-auto-backdrop hidden></div>';
        echo '<aside class="dvs-drawer dvx-side-drawer dvx-side-drawer--wide davix-admin davix-h2i-theme" data-auto-editor data-davix-doc="davix-h2i/drawer/automatic-rule" hidden role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Automatic rule', 'davix-h2i' ) . '">';
        echo '<div class="dvs-drawer-header"><div class="dvs-drawer-brand"><h2 class="dvs-drawer-title" data-auto-title></h2></div>';
        echo '<button type="button" class="dvs-drawer-close" data-auto-close aria-label="' . esc_attr__( 'Close', 'davix-h2i' ) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>';
        echo '<div class="dvs-drawer-body dvx-side-drawer__body">';

        // what starts the rule is the sub-tab it is made in: nothing to choose
        echo '<input type="hidden" data-auto-trigger value="" />';
        // for a post: when, and what it works on
        echo '<div data-auto-postbox hidden>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-when">' . esc_html__( 'It happens when', 'davix-h2i' ) . '</label><select id="dvx-auto-when" class="davix-h2i-select" data-auto-when></select></div>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-target">' . esc_html__( 'What to work on', 'davix-h2i' ) . '</label><select id="dvx-auto-target" class="davix-h2i-select" data-auto-target></select><p class="description" data-auto-targetnote></p></div>';
        echo '</div>';
        // what to do
        echo '<div class="davix-h2i-field-group" data-auto-actionbox hidden><label class="davix-h2i-label" for="dvx-auto-action">' . esc_html__( 'What to do', 'davix-h2i' ) . '</label><select id="dvx-auto-action" class="davix-h2i-select" data-auto-action></select><p class="description" data-auto-desc></p><p class="description dvx-cost-line" data-auto-cost></p></div>';
        // its settings, the same form as in the sidebars
        echo '<div data-auto-settings hidden><h3 class="dvx-auto-subtitle">' . esc_html__( 'Settings', 'davix-h2i' ) . '</h3><div data-auto-form></div></div>';
        // which files
        echo '<div data-auto-filters hidden><h3 class="dvx-auto-subtitle">' . esc_html__( 'Which files', 'davix-h2i' ) . '</h3>';
        echo '<div class="davix-h2i-field-group" data-auto-typesbox><label class="davix-h2i-label">' . esc_html__( 'Only these types', 'davix-h2i' ) . '</label><div class="davix-h2i-checkbox-list" data-auto-types></div><p class="description">' . esc_html__( 'Leave all unticked to use every type this action supports.', 'davix-h2i' ) . '</p></div>';
        echo '<div class="davix-h2i-field-group"><label class="davix-h2i-label" for="dvx-auto-min">' . esc_html__( 'Smallest file (KB)', 'davix-h2i' ) . '</label><input type="number" min="0" id="dvx-auto-min" class="davix-h2i-input" data-auto-min placeholder="0" /><p class="description">' . esc_html__( 'Skip files smaller than this. 0 means every file.', 'davix-h2i' ) . '</p></div>';
        echo '<div class="davix-h2i-field-group dvx-auto-row"><label class="davix-h2i-label" for="dvx-auto-generated">' . esc_html__( 'Also files Davix H2I already changed', 'davix-h2i' ) . '</label>';
        Ui::control( 'switch', 'dvx-auto-generated', 'auto_generated', 0, array( 'attrs' => 'data-auto-generated' ) );
        echo '</div><p class="description">' . esc_html__( 'Off: the rule only works on files that no rule or action of Davix H2I has changed yet, so a picture that was already optimized when it was uploaded is not changed a second time. On: it also works on files that were already changed.', 'davix-h2i' ) . '</p>';
        echo '<div class="davix-h2i-field-group" data-auto-modebox><label class="davix-h2i-label" for="dvx-auto-mode">' . esc_html__( 'Result', 'davix-h2i' ) . '</label><select id="dvx-auto-mode" class="davix-h2i-select" data-auto-mode><option value="">' . esc_html__( 'Replace the original (a backup is kept)', 'davix-h2i' ) . '</option><option value="copy">' . esc_html__( 'Save as a new copy', 'davix-h2i' ) . '</option></select></div>';
        echo '</div>';

        echo '</div><div class="dvs-drawer-footer dvx-side-drawer__foot dvx-auto-foot">';
        echo '<button type="button" class="dvs-save-button" data-auto-save>' . esc_html__( 'Save', 'davix-h2i' ) . '</button>';
        echo '<button type="button" class="dvs-btn dvs-btn--danger" data-auto-delete hidden>' . esc_html__( 'Delete', 'davix-h2i' ) . '</button>';
        // a rule that is off never runs
        echo '<span class="dvx-auto-foot__on"><label class="dvx-auto-foot__label" for="dvx-auto-enabled">' . esc_html__( 'Rule is on', 'davix-h2i' ) . '</label>';
        Ui::control( 'switch', 'dvx-auto-enabled', 'auto_enabled', 1, array( 'attrs' => 'data-auto-enabled' ) );
        echo '</span></div></aside></div>';
        Ui::panel_close();
    }
}
