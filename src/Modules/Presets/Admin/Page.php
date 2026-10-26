<?php

namespace DavixWP\Modules\Presets\Admin;

use DavixWP\Admin\Shell;
use DavixWP\Admin\Ui;
use DavixWP\Core\AutoRules;
use DavixWP\Modules\Presets\Applier;
use DavixWP\Modules\Presets\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Quick setup: a card for each ready-made setup, with one button. */
final class Page {

    public static function render() {
        Ui::panel_open( __( 'Quick setup', 'davix-h2i' ), array( 'lead' => __( 'Pick what you want and it is set up for you. Each setup is a few automatic rules you can see and change afterwards on the Automatic screen. Nothing runs on files you already have: tick those in the Media Library and choose Davix H2I.', 'davix-h2i' ) ) );
        echo '<div class="dvx-grid-2" data-ps-root>';
        foreach ( Catalog::all() as $id => $preset ) {
            $ok     = Catalog::available( $preset );
            $active = $ok && Applier::active( $preset );
            echo '<div>';
            Ui::card_open( $preset['label'] );
            echo '<p><span class="dashicons ' . esc_attr( $preset['icon'] ) . '" aria-hidden="true"></span> ' . esc_html( $preset['description'] ) . '</p>';
            // what the setup does, rule by rule, so it is clear what "On" means
            echo '<ul class="dvx-checklist">';
            foreach ( $preset['rules'] as $rule ) {
                $action = AutoRules::action( $rule['action'] );
                echo '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> ' . esc_html( $action && ! empty( $action['label'] ) ? $action['label'] : $rule['action'] ) . '</li>';
            }
            echo '</ul>';
            echo '<div class="dvx-toolbar" data-ps-card="' . esc_attr( $id ) . '" data-ps-title="' . esc_attr( $preset['label'] ) . '">';
            if ( ! $ok ) {
                /* translators: %s: plugin name */
                echo Ui::badge( sprintf( __( 'Needs %s', 'davix-h2i' ), $preset['requires'] ), 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput
            } elseif ( $active ) {
                /* translators: %s: what starts it, for example "every new upload" */
                echo Ui::badge( sprintf( __( 'On for %s', 'davix-h2i' ), Applier::when( $preset ) ), 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput
                echo '<button type="button" class="dvs-btn" data-ps-remove="' . esc_attr( $id ) . '">' . esc_html__( 'Turn off', 'davix-h2i' ) . '</button>';
                echo '<a class="dvs-btn" href="' . esc_url( Shell::url( 'automatic' ) ) . '">' . esc_html__( 'See the rules', 'davix-h2i' ) . '</a>';
            } else {
                echo '<button type="button" class="dvs-save-button" data-ps-apply="' . esc_attr( $id ) . '">' . esc_html__( 'Set it up', 'davix-h2i' ) . '</button>';
            }
            echo '</div>';
            Ui::card_close();
            echo '</div>';
        }
        echo '</div>';
        Ui::panel_close();
    }
}
