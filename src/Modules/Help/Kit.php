<?php

namespace DavixWP\Modules\Help;

use DavixWP\Admin\Assets;
use DavixWP\Modules\Setup\Admin\Page as SetupPage;
use DavixWP\Modules\Setup\State as SetupState;
use DavixWP\Support\Links;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The Help page and the guided tours, from the kits every Davix plugin shares (includes/shared/help, includes/shared/tour). The page is the same
 * one the other plugins show; the tours are made from the "?" hints of the screen that is open, the first time it is opened. The guided setup of
 * this plugin is its own full-page wizard (Modules/Setup): the Help page opens it.
 */
final class Kit {

    const SLUG = 'davix-h2i';

    public static function hooks() {
        add_action( 'admin_init', array( '\Davix_Tour_Kit', 'boot' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_tours' ) );
    }

    public static function logo_url( $size = 128 ) {
        return Assets::url( 'image/logo/davix-h2i-logo-primary-color-transparent-' . (int) $size . '.png' );
    }

    /** Page copy: an intro plus cards (title, ul|ol, items as array( name, text )). */
    public static function content() {
        return array(
            'title' => __( 'Davix H2I', 'davix-h2i' ),
            'intro' => __( 'Optimize and edit images, make social cards, add alt text and SEO with AI, and work with PDFs, all from your Davix H2I account inside WordPress.', 'davix-h2i' ),
            'links' => array(
                array( __( 'Documentation', 'davix-h2i' ), Links::get( 'plugin_docs_url' ) ),
                array( __( 'Davix website', 'davix-h2i' ), 'https://h2i.davixlabs.io/' ),
            ),
            'cards' => array(
                array(
                    'title' => __( 'What it does', 'davix-h2i' ),
                    'type'  => 'ul',
                    'items' => array(
                        __( 'Makes your images smaller and sharper without you opening another program.', 'davix-h2i' ),
                        __( 'Writes alt text, titles and descriptions for your pictures and pages.', 'davix-h2i' ),
                        __( 'Works on a file in the Media Library or on the page you are writing.', 'davix-h2i' ),
                        __( 'Runs by itself on new uploads when you make an automatic rule.', 'davix-h2i' ),
                        __( 'Keeps a history of everything it did, so you can see it and undo it.', 'davix-h2i' ),
                    ),
                ),
                array(
                    'title' => __( 'Where to find things', 'davix-h2i' ),
                    'type'  => 'ul',
                    'items' => array(
                        array( __( 'Overview', 'davix-h2i' ), __( 'Your plan, what you used, and what to do next.', 'davix-h2i' ) ),
                        array( __( 'Automatic', 'davix-h2i' ), __( 'Rules that work on new uploads and posts by themselves.', 'davix-h2i' ) ),
                        array( __( 'AI', 'davix-h2i' ), __( 'The AI settings: language, tone and what to write.', 'davix-h2i' ) ),
                        array( __( 'History and Activity', 'davix-h2i' ), __( 'Everything that was done, and the jobs running now.', 'davix-h2i' ) ),
                        array( __( 'Library', 'davix-h2i' ), __( 'Your saved presets and pipelines.', 'davix-h2i' ) ),
                        array( __( 'Account', 'davix-h2i' ), __( 'Your connection and your plan.', 'davix-h2i' ) ),
                        array( __( 'Settings', 'davix-h2i' ), __( 'Performance, output and safety options.', 'davix-h2i' ) ),
                    ),
                ),
                array(
                    'title' => __( 'Quick start', 'davix-h2i' ),
                    'type'  => 'ol',
                    'items' => array(
                        array( __( 'Connect your account', 'davix-h2i' ), __( 'Account, Connection: paste your Davix H2I API key and press Test.', 'davix-h2i' ) ),
                        array( __( 'Try it on one picture', 'davix-h2i' ), __( 'Open the Media Library, choose a picture and press Edit with Davix H2I.', 'davix-h2i' ) ),
                        array( __( 'Make it automatic', 'davix-h2i' ), __( 'Automatic, add a rule so new uploads are made smaller by themselves.', 'davix-h2i' ) ),
                    ),
                ),
                array(
                    'title' => __( 'Trouble', 'davix-h2i' ),
                    'type'  => 'ul',
                    'items' => array(
                        array( __( 'The key does not work', 'davix-h2i' ), __( 'Create a new key in your Davix H2I account and paste it again in Account, Connection.', 'davix-h2i' ) ),
                        array( __( 'Nothing happens to new uploads', 'davix-h2i' ), __( 'Check that an automatic rule is on and that your plan still has units left.', 'davix-h2i' ) ),
                        array( __( 'A picture looks too soft', 'davix-h2i' ), __( 'Raise the quality in the rule or in Settings, then run it again from History.', 'davix-h2i' ) ),
                    ),
                ),
            ),
        );
    }

    /** Short explanation of each screen, for the tours. */
    public static function panel_descriptions() {
        return array(
            'davix-h2i-overview'  => __( 'Your plan, what you used, and what to do next.', 'davix-h2i' ),
            'davix-h2i-activity'  => __( 'The jobs running now and the ones that just finished.', 'davix-h2i' ),
            'davix-h2i-history'   => __( 'Everything Davix H2I did, with the choice to undo it.', 'davix-h2i' ),
            'davix-h2i-library'   => __( 'Your saved presets and pipelines.', 'davix-h2i' ),
            'davix-h2i-account'   => __( 'Your connection and your plan.', 'davix-h2i' ),
            'davix-h2i-help'      => __( 'Search the help, start the guided setup or a tour, and reach support.', 'davix-h2i' ),
        );
    }

    /** Tours on this plugin's screens only. */
    public static function enqueue_tours() {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 'davix-h2i' !== $page || ! class_exists( '\Davix_Tour_Kit' ) ) {
            return;
        }
        \Davix_Tour_Kit::enqueue( array(
            'slug'       => self::SLUG,
            'name'       => 'Davix H2I',
            'base_url'   => DAVIX_H2I_URL,
            'base_dir'   => DAVIX_H2I_DIR,
            'asset_ver'  => DAVIX_H2I_VERSION,
            'hint_tours' => true,
        ) );
        $map = self::panel_descriptions();
        wp_add_inline_script( 'davix-tour-kit', 'window.DavixPanelDesc = ' . wp_json_encode( array( 'map' => $map ) ) . ';', 'before' );
    }

    /** Prints the Help page. */
    public static function render( array $report_lines = array() ) {
        if ( ! class_exists( '\Davix_Help_Kit' ) ) {
            return;
        }
        $state = class_exists( '\Davix_Tour_Kit' ) ? \Davix_Tour_Kit::state( self::SLUG ) : array( 'auto' => true, 'seen' => array() );
        \Davix_Help_Kit::render( \Davix_Help_Kit::from_legacy( self::content(), array(
            'slug'      => self::SLUG,
            'name'      => 'Davix H2I',
            'version'   => DAVIX_H2I_VERSION,
            'logo_url'  => self::logo_url( 128 ),
            'base_url'  => DAVIX_H2I_URL,
            'base_dir'  => DAVIX_H2I_DIR,
            'asset_ver' => DAVIX_H2I_VERSION,
            'tour'      => array( 'available' => true, 'seen' => false ),
            'tours'     => array( 'slug' => self::SLUG, 'auto' => $state['auto'], 'items' => array() ),
            'support'   => array( 'contact' => Links::get( 'support_url' ) ),
            'setup'     => array( 'url' => SetupPage::url(), 'done' => ! SetupState::incomplete() ),
            'report_lines' => $report_lines,
        ) ) );
    }
}
