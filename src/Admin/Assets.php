<?php
/**
 * The only place that enqueues CSS and JS. Core files load on every plugin screen; each module's files load only when
 * its tab is open (or on the Media Library / editor for the drawer).
 */

namespace DavixWP\Admin;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\Context;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Assets {

    /** Loaded in this order: the cascade of the original stylesheet depends on it. */
    const CORE_CSS = array(
        'core/tokens', 'shared/davix-h2i-errors', 'core/errors', 'core/shell', 'core/panel', 'core/controls', 'core/fullscreen-editor', 'core/drawer', 'core/buttons',
        'core/components', 'core/chips', 'core/extras', 'core/content', 'core/responsive', 'core/forms-layout', 'core/auto', 'core/filter-bar', 'core/dialog', 'core/media-library',
        'core/log-viewer', 'core/data', 'core/hints', 'core/review', 'core/fields', 'core/library-picker', 'core/code-preview', 'core/param-ui', 'core/notification-center', 'core/connection-test', 'core/dropdown-kit', 'core/menu-fit', 'kit/tokens', 'core/davix-shell', 'core/davix-subtabs', 'core/davix-brand-swap', 'core/davix-drawer-subtabs', 'core/sidebars',
    );

    const CORE_JS = array(
        'core/dvx', 'shared/errors/davix-h2i-error-help', 'shared/errors/davix-h2i-error-help-account', 'shared/errors/davix-h2i-error-help-ai', 'shared/errors/davix-h2i-error-help-files', 'shared/errors/davix-h2i-error-help-limits', 'shared/errors/davix-h2i-error-help-requests', 'shared/errors/davix-h2i-error-help-server', 'shared/errors/davix-h2i-error-card', 'core/errors-ui', 'core/report', 'shared/field-placeholders', 'core/placeholders', 'core/notification-center', 'core/tabs', 'core/forms', 'core/chips', 'core/help', 'core/hints', 'core/hint-attach', 'core/expand', 'core/plan-gate', 'core/runner', 'core/review', 'core/field-specs', 'core/fields', 'core/field-forms', 'core/param-ui', 'core/library-picker', 'core/code-preview', 'core/filter-bar', 'core/dialog', 'core/auto', 'core/auto-test', 'core/drawer', 'core/connection-test', 'core/dropdown-kit', 'core/menu-fit', 'core/dropdown', 'core/spa',
    );

    /** @var Context */
    private $context;

    public function __construct( Context $context ) {
        $this->context = $context;
    }

    public function hooks() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
    }

    public static function url( $relative ) {
        return DAVIX_H2I_URL . 'assets/' . ltrim( $relative, '/' );
    }

    /** The file's own time while debugging, or when a site asks for it with the filter davix_h2i_assets_by_file_time (so edits show at once); the plugin version otherwise. */
    private static function ver( $relative ) {
        $file = DAVIX_H2I_DIR . 'assets/' . ltrim( $relative, '/' );
        $by_time = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || (bool) apply_filters( 'davix_h2i_assets_by_file_time', false );
        return $by_time && is_file( $file ) ? DAVIX_H2I_VERSION . '.' . filemtime( $file ) : DAVIX_H2I_VERSION;
    }

    private static function exists( $relative ) {
        return is_file( DAVIX_H2I_DIR . 'assets/' . ltrim( $relative, '/' ) );
    }

    public function enqueue( $hook ) {
        $screens = array();
        $tab     = '';
        if ( 'toplevel_page_davix-h2i' === $hook ) {
            $tab       = Shell::active_tab( $this->context );
            $screens[] = 'tab:' . $tab;
            $screens[] = 'plugin';
        }
        if ( in_array( $hook, array( 'upload.php', 'post.php', 'post-new.php' ), true ) ) {
            $screens[] = 'drawer';
            if ( 'upload.php' !== $hook ) {
                $screens[] = 'editor';
            }
        }
        if ( 'edit.php' === $hook ) {
            $screens = array( 'drawer', 'posts-list' );
        }
        if ( Embed::SCREEN === $hook ) {
            $screens = array( 'drawer', 'embed' );
        }
        // a module with a page of its own (the setup wizard) says which screens that page is
        $screens = (array) apply_filters( 'davix_h2i_screens_for_hook', $screens, $hook );
        if ( ! $screens ) {
            return;
        }

        $last = $this->enqueue_core( in_array( 'plugin', $screens, true ), $screens );

        foreach ( $this->context->assets() as $handle => $asset ) {
            if ( ! array_intersect( $asset['screens'], $screens ) ) {
                continue;
            }
            $deps = array_merge( array( $last ), $asset['deps'] );
            foreach ( $asset['css'] as $i => $css ) {
                if ( self::exists( 'css/' . $css . '.css' ) ) {
                    wp_enqueue_style( $handle . '-' . $i, self::url( 'css/' . $css . '.css' ), array( 'davix-h2i-core-css' ), self::ver( 'css/' . $css . '.css' ) );
                }
            }
            foreach ( $asset['js'] as $i => $js ) {
                if ( self::exists( 'js/' . $js . '.js' ) ) {
                    wp_enqueue_script( $handle . '-' . $i, self::url( 'js/' . $js . '.js' ), $deps, self::ver( 'js/' . $js . '.js' ), true );
                    if ( 0 === $i && is_callable( $asset['data'] ) ) {
                        wp_localize_script( $handle . '-' . $i, 'DavixH2I_' . str_replace( '-', '_', $handle ), call_user_func( $asset['data'] ) );
                    }
                }
            }
        }
    }

    /** @return string Handle of the last core script (module scripts depend on it). */
    private function enqueue_core( $plugin_screen, array $screens ) {
        $prev = '';
        foreach ( self::CORE_CSS as $css ) {
            if ( ! self::exists( 'css/' . $css . '.css' ) ) {
                continue;
            }
            $handle = 'davix-h2i-' . str_replace( '/', '-', $css );
            wp_enqueue_style( $handle, self::url( 'css/' . $css . '.css' ), $prev ? array( $prev ) : array(), self::ver( 'css/' . $css . '.css' ) );
            $prev = $handle;
        }
        wp_register_style( 'davix-h2i-core-css', false, $prev ? array( $prev ) : array(), DAVIX_H2I_VERSION );
        wp_enqueue_style( 'davix-h2i-core-css' );
        wp_enqueue_style( 'dashicons' );

        wp_register_script( 'davix-h2i-core', false, array( 'jquery' ), DAVIX_H2I_VERSION, true );
        wp_enqueue_script( 'davix-h2i-core' );
        $prev = 'davix-h2i-core';
        foreach ( self::CORE_JS as $js ) {
            if ( ! self::exists( 'js/' . $js . '.js' ) ) {
                continue;
            }
            $handle = 'davix-h2i-' . str_replace( '/', '-', $js );
            wp_enqueue_script( $handle, self::url( 'js/' . $js . '.js' ), array( $prev ), self::ver( 'js/' . $js . '.js' ), true );
            $prev = $handle;
        }
        $last_js = $prev;
        if ( in_array( 'drawer', $screens, true ) || in_array( 'plugin', $screens, true ) ) {
            wp_enqueue_media();
        }

        $ops    = array_keys( $this->context->operations() );
        $labels = array();
        $hints  = array();
        $batch  = array(); // how each action takes several files: each (one call per file), all (one call for all), pair (two files)
        foreach ( $this->context->operations() as $op_id => $op_def ) {
            $labels[ $op_id ] = $op_def['label'];
            $hints[ $op_id ]  = isset( $op_def['description'] ) ? (string) $op_def['description'] : '';
            $batch[ $op_id ]  = isset( $op_def['batch'] ) ? $op_def['batch'] : 'each';
        }
        wp_localize_script(
            'davix-h2i-core',
            'DavixH2I',
            apply_filters( 'davix_h2i_js_config', array(
                'rest'      => esc_url_raw( rest_url( 'davix-h2i/v2/' ) ),
                'nonce'     => wp_create_nonce( 'wp_rest' ),
                'adminUrl'  => admin_url( 'admin.php?page=davix-h2i' ),
                'logo'      => self::url( 'image/logo/davix-h2i-logo-primary-color-transparent-128.png' ),
                'logoBlack' => self::url( 'image/logo/davix-h2i-logo-monochrome-black-transparent.svg' ),
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'ncNonce'   => wp_create_nonce( 'davix_nc_dismiss' ),
                'ncDismissed' => \davix_nc_dismissed_fingerprints(),
                'connected' => KeyStore::has(),
                'gate'      => CapabilityGate::for_js( $ops ),
                'opLabels'  => $labels,
                'opHints'   => $hints,
                'opBatch'   => $batch,
                'maxReview' => \DavixWP\Operations\Executor::MAX_TO_REVIEW,
                // where the buttons of an error explanation lead: the screens of this plugin, and the customer portal of the connected server
                'errors'    => array(
                    'links' => array(
                        'upgrade'  => \DavixWP\Admin\Portal::url( 'subscription' ),
                        'usage'    => \DavixWP\Admin\Portal::url( 'usage' ),
                        'keys'     => \DavixWP\Admin\Portal::url( 'keys' ),
                        'signin'   => \DavixWP\Admin\Portal::url( 'overview' ),
                        'docs'     => (string) \DavixWP\Support\Links::get( 'plugin_docs_url' ),
                        'support'  => (string) \DavixWP\Support\Links::get( 'support_url' ),
                        'account'  => \DavixWP\Admin\Shell::url( 'account' ),
                        'settings' => \DavixWP\Admin\Shell::url( 'settings' ),
                        'activity' => \DavixWP\Admin\Shell::url( 'activity' ),
                        'help'     => \DavixWP\Admin\Shell::url( 'help' ),
                    ),
                ),
                'i18n'      => array(
                    'saved'      => __( 'Settings saved.', 'davix-h2i' ),
                    'saveFailed' => __( 'Could not save settings.', 'davix-h2i' ),
                    'working'    => __( 'Working…', 'davix-h2i' ),
                    'done'       => __( 'Done', 'davix-h2i' ),
                    'failed'     => __( 'Failed', 'davix-h2i' ),
                    'confirm'    => __( 'Are you sure?', 'davix-h2i' ),
                    'noFiles'    => __( 'Choose at least one file first.', 'davix-h2i' ),
                    'chooseFiles' => __( 'Choose from Media Library', 'davix-h2i' ),
                    'units'      => __( 'units', 'davix-h2i' ),
                    'unit'       => __( 'unit', 'davix-h2i' ),
                    'createWithAi' => __( 'Generate', 'davix-h2i' ),
                ),
            ) )
        );
        return $last_js;
    }
}
