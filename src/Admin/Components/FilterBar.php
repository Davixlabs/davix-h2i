<?php
/**
 * The one way every list in the plugin is filtered: a button with a filter icon, and nothing else on the page. The button opens one container below it with the
 * search box and every other filter of that list (it grows downward; nothing floats over the page). The filters are applied when the person presses Apply. The script (assets/js/core/filter-bar.js) does
 * the opening, the count and "Clear all"; the lists read the controls themselves, through the attributes given here.
 */

namespace DavixWP\Admin\Components;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class FilterBar {

    const ICON = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8z"/></svg>';

    /**
     * @param array $args search: { attr, placeholder } or empty for none; fields: list of { label, attr, type (select|date|text), options (value => label), placeholder }
     *                    id: a name for the bar; extra: html placed after the filter button (a count, a button)
     */
    public static function render( array $args ) {
        $args = array_merge( array( 'id' => 'filters', 'search' => array(), 'fields' => array(), 'extra' => '' ), $args );
        $id = esc_attr( $args['id'] );
        echo '<div class="dvx-fbar" data-dvx-fbar="' . $id . '"><div class="dvx-fbar__top">';
        echo '<button type="button" class="dvx-fbar__btn" data-fbar-toggle aria-expanded="false" aria-controls="dvx-fpanel-' . $id . '">' . self::ICON . '<span>' . esc_html__( 'Filter', 'davix-h2i' ) . '</span><span class="dvx-fbar__count" data-fbar-count hidden></span><svg class="dvx-fbar__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>'; // phpcs:ignore WordPress.Security.EscapeOutput
        echo $args['extra']; // phpcs:ignore WordPress.Security.EscapeOutput
        echo '</div>';
        echo '<div class="dvx-fpanel" id="dvx-fpanel-' . $id . '" data-fbar-panel hidden>';
        if ( $args['search'] ) {
            echo '<label class="dvx-fpanel__field dvx-fpanel__field--wide"><span class="dvx-fpanel__label">' . esc_html__( 'Search', 'davix-h2i' ) . '</span><input type="search" class="davix-h2i-input" ' . $args['search']['attr'] . ' placeholder="' . esc_attr( $args['search']['placeholder'] ) . '" /></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
        }
        echo '<div class="dvx-fpanel__grid">';
        foreach ( $args['fields'] as $f ) {
            $f = array_merge( array( 'type' => 'select', 'options' => array(), 'placeholder' => '', 'label' => '', 'attr' => '' ), $f );
            echo '<label class="dvx-fpanel__field"><span class="dvx-fpanel__label">' . esc_html( $f['label'] ) . '</span>';
            if ( 'select' === $f['type'] ) {
                echo '<select class="davix-h2i-select" ' . $f['attr'] . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
                foreach ( $f['options'] as $value => $label ) {
                    echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
                }
                echo '</select>';
            } else {
                echo '<input type="' . esc_attr( $f['type'] ) . '" class="davix-h2i-input" ' . $f['attr'] . ' placeholder="' . esc_attr( $f['placeholder'] ) . '" />'; // phpcs:ignore WordPress.Security.EscapeOutput
            }
            echo '</label>';
        }
        echo '</div><div class="dvx-fpanel__foot"><button type="button" class="dvs-btn" data-fbar-clear>' . esc_html__( 'Clear all', 'davix-h2i' ) . '</button><button type="button" class="dvs-save-button" data-fbar-apply>' . esc_html__( 'Apply', 'davix-h2i' ) . '</button></div></div>';
        echo '</div>';
    }
}
