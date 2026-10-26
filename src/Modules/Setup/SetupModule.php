<?php

namespace DavixWP\Modules\Setup;

use DavixWP\Admin\Shell;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Setup\Admin\Page;
use DavixWP\Modules\Setup\Rest\Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The setup wizard: one tab with the steps, a button in the header while it is not finished, and a notice on Overview.
 */
final class SetupModule extends Module {

    public function register( Context $c ) {
        State::register();
        $c->add_tab(
            array(
                'id'         => 'setup',
                'label'      => __( 'Setup wizard', 'davix-h2i' ),
                'icon'       => 'dashicons-superhero',
                'group'      => 'account',
                'order'      => 5,
                'capability' => 'manage_options',
                'desc'       => __( 'Set up Davix H2I step by step', 'davix-h2i' ),
                'render'     => array( Page::class, 'render' ),
            )
        );
        $c->add_assets(
            'davix-h2i-setup',
            array(
                'css'     => array( 'modules/setup/wizard' ),
                'js'      => array( 'modules/setup/steps', 'modules/setup/wizard' ),
                'screens' => array( 'tab:setup', 'tab:overview' ),
            )
        );
        $c->add_rest( array( new Routes(), 'register' ) );
        // the button in the header and the notice on Overview, for as long as the wizard is not finished
        add_action( 'davix_h2i_header_actions', array( $this, 'header_button' ) );
        add_action( 'davix_h2i_overview_top', array( $this, 'overview_notice' ) );
    }

    /** The header button: always shown (also on a phone) until the person has finished the wizard. */
    public function header_button() {
        if ( ! current_user_can( 'manage_options' ) || ! State::incomplete() ) {
            return;
        }
        $state   = State::get();
        $started = State::STARTED === $state['status'];
        echo '<a class="davix-admin-header-setup' . ( $started ? ' is-started' : '' ) . '" href="' . esc_url( Shell::url( 'setup' ) ) . '" title="' . esc_attr( $started ? __( 'You have not finished the setup', 'davix-h2i' ) : __( 'Set up Davix H2I in a few minutes', 'davix-h2i' ) ) . '">';
        echo '<span class="davix-admin-header-setup__dot" aria-hidden="true"></span><span class="dashicons dashicons-superhero" aria-hidden="true"></span>';
        echo '<span class="davix-admin-header-setup__long">' . esc_html( $started ? __( 'Finish setup', 'davix-h2i' ) : __( 'Set up', 'davix-h2i' ) ) . '</span>';
        echo '<span class="davix-admin-header-setup__short">' . esc_html__( 'Setup', 'davix-h2i' ) . '</span></a>';
    }

    /** The notice at the top of Overview. */
    public function overview_notice() {
        if ( ! current_user_can( 'manage_options' ) || ! State::incomplete() ) {
            return;
        }
        $state   = State::get();
        $started = State::STARTED === $state['status'];
        echo '<div class="dvx-callout dvx-setup-callout"><div><strong>' . esc_html( $started ? __( 'You have not finished the setup.', 'davix-h2i' ) : __( 'Davix H2I is not set up yet.', 'davix-h2i' ) ) . '</strong>';
        echo '<p>' . esc_html( $started ? __( 'Your answers are saved. Continue where you stopped: it takes a few minutes, and nothing is changed until you press Finish.', 'davix-h2i' ) : __( 'A short guided setup connects your account and puts the automatic work in place: smaller pictures, alt text, posts and PDFs. Nothing is changed until you press Finish.', 'davix-h2i' ) ) . '</p></div>';
        echo '<div class="dvx-callout__actions"><a class="dvs-save-button" href="' . esc_url( Shell::url( 'setup' ) ) . '">' . esc_html( $started ? __( 'Continue setup', 'davix-h2i' ) : __( 'Start setup', 'davix-h2i' ) ) . '</a>';
        echo '<button type="button" class="dvs-btn" data-setup-skip>' . esc_html__( 'I do not need it', 'davix-h2i' ) . '</button></div></div>';
    }
}
