<?php
/**
 * The one way every list in the plugin is filtered: a search box (when the list has one) and a button with a filter icon. The button opens a panel with
 * every other filter, shows how many are on, and the panel is a sheet at the bottom of the screen on a phone. The script (assets/js/core/filter-bar.js) does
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
        echo '<div class="dvx-fbar" data-dvx-fbar="' . esc_attr( $args['id'] ) . '">';
        if ( $args['search'] ) {
            echo '<input type="search" class="davix-h2i-input dvx-fbar__search" ' . $args['search']['attr'] . ' placeholder="' . esc_attr( $args['search']['placeholder'] ) . '" aria-label="' . esc_attr( $args['search']['placeholder'] ) . '" />'; // phpcs:ignore WordPress.Security.EscapeOutput
        }
        if ( $args['fields'] ) {
            echo '<div class="dvx-fbar__wrap">';
            echo '<button type="button" class="dvs-btn dvx-fbar__btn" data-fbar-toggle aria-expanded="false" aria-haspopup="dialog">' . self::ICON . '<span>' . esc_html__( 'Filter', 'davix-h2i' ) . '</span><span class="dvx-fbar__count" data-fbar-count hidden></span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput
            echo '<div class="dvx-fpanel" data-fbar-panel hidden role="dialog" aria-label="' . esc_attr__( 'Filter', 'davix-h2i' ) . '"><div class="dvx-fpanel__grid">';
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
            echo '</div><div class="dvx-fpanel__foot"><button type="button" class="dvs-btn" data-fbar-clear>' . esc_html__( 'Clear all', 'davix-h2i' ) . '</button><button type="button" class="dvs-save-button" data-fbar-done>' . esc_html__( 'Done', 'davix-h2i' ) . '</button></div></div>';
            echo '</div>';
        }
        echo $args['extra']; // phpcs:ignore WordPress.Security.EscapeOutput
        echo '</div>';
    }
}
