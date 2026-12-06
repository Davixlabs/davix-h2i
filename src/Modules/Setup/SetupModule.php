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
 * The setup wizard. It is a full page of its own, not a tab: the first screen after the plugin is installed, and from then on a button in the header and
 * a notice on Overview for as long as it is not finished. Once finished it is never shown again (until the plugin is removed together with its data).
 */
final class SetupModule extends Module {

    public function register( Context $c ) {
        State::register();
        // the Help page asks where the wizard is and whether it is finished, without knowing this module
        add_filter( 'davix_h2i_setup_state', function () {
            return array( 'url' => Page::url(), 'done' => ! State::incomplete() );
        } );
        $c->add_assets(
            'davix-h2i-setup',
            array(
                'css'     => array( 'modules/setup/wizard' ),
                'js'      => array( 'modules/setup/steps', 'modules/setup/wizard' ),
                'screens' => array( Page::SCREEN, 'tab:overview' ),
            )
        );
        $c->add_rest( array( new Routes(), 'register' ) );
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'load-' . Page::HOOK, array( Page::class, 'render' ) );
        add_action( 'admin_init', array( $this, 'after_activation' ) );
        add_filter( 'davix_h2i_screens_for_hook', array( $this, 'screens' ), 10, 2 );
        // the button in the header and the notice on Overview, for as long as the wizard is not finished
        add_action( 'davix_h2i_header_actions', array( $this, 'header_button' ) );
        // the same reminder as the other Davix plugins: a notice on other screens until the setup is finished or refused
        if ( class_exists( 'Davix_Wizard_Kit' ) ) {
            \Davix_Wizard_Kit::reminder(
                array(
                    'slug'     => 'davix-h2i',
                    'name'     => 'Davix H2I',
                    'logo_url' => defined( 'DAVIX_H2I_URL' ) ? DAVIX_H2I_URL . 'assets/image/logo/davix-h2i-logo-primary-color-transparent-128.png' : '',
                    'complete' => static function () {
                        return ! State::incomplete();
                    },
                    'url'      => array( Page::class, 'url' ),
                )
            );
        }
        add_action( 'davix_h2i_overview_top', array( $this, 'overview_notice' ) );
    }

    /** A page that is not in the menu: only the header button, the notice and the first screen after activation lead to it. */
    public function menu() {
        add_submenu_page( '', __( 'Setup', 'davix-h2i' ), '', 'manage_options', Page::PAGE, '__return_null' );
    }

    public function screens( $screens, $hook ) {
        if ( Page::HOOK === $hook ) {
            $screens[] = Page::SCREEN;
        }
        return $screens;
    }

    /** The first admin screen after the plugin is activated is the wizard, while it is not finished. */
    public function after_activation() {
        if ( ! get_transient( 'davix_h2i_activated' ) ) {
            return;
        }
        delete_transient( 'davix_h2i_activated' );
        if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) || ! State::incomplete() ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        wp_safe_redirect( Page::url() );
        exit;
    }

    /** The header button: always shown (also on a phone) until the person has finished the wizard. */
    public function header_button() {
        if ( ! current_user_can( 'manage_options' ) || ! State::incomplete() || ( class_exists( 'Davix_Wizard_Kit' ) && ! \Davix_Wizard_Kit::reminder_wanted( 'davix-h2i' ) ) ) {
            return;
        }
        $state   = State::get();
        $started = State::STARTED === $state['status'];
        echo '<a class="davix-admin-header-setup' . ( $started ? ' is-started' : '' ) . '" href="' . esc_url( Page::url() ) . '" title="' . esc_attr( $started ? __( 'You have not finished the setup', 'davix-h2i' ) : __( 'Set up Davix H2I in a few minutes', 'davix-h2i' ) ) . '">';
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
        echo '<div class="dvx-callout__actions"><a class="dvs-save-button" href="' . esc_url( Page::url() ) . '">' . esc_html( $started ? __( 'Continue setup', 'davix-h2i' ) : __( 'Start setup', 'davix-h2i' ) ) . '</a>';
        echo '<button type="button" class="dvs-btn" data-setup-skip>' . esc_html__( 'I do not need it', 'davix-h2i' ) . '</button></div></div>';
    }
}
