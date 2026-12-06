<?php
/**
 * The Media Library drawer: a side panel that opens on a chosen file (or several) with the actions that fit it.
 * The shell is printed once; its tabs come from the modules, and the generic "Actions" tab lists every operation the
 * file accepts. Forms are loaded on demand so the Media Library stays light.
 */

namespace DavixWP\Admin;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\Context;
use DavixWP\Core\Options;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Drawer {

    /** @var Context */
    private $context;

    public function __construct( Context $context ) {
        $this->context = $context;
    }

    public function hooks() {
        if ( ! KeyStore::has() ) {
            return;
        }
        add_action( 'admin_footer', array( $this, 'shell' ) );
        add_filter( 'attachment_fields_to_edit', array( $this, 'attachment_field' ), 20, 2 );
        add_filter( 'media_row_actions', array( $this, 'row_action' ), 20, 2 );
        add_filter( 'bulk_actions-upload', array( $this, 'bulk_action' ) );
    }

    public static function register_routes( Context $context ) {
        Api::route(
            '/drawer/form',
            'GET',
            function ( \WP_REST_Request $r ) use ( $context ) {
                $def = $context->operation( (string) $r->get_param( 'operation' ) );
                if ( ! $def ) {
                    return Api::error( __( 'Unknown action.', 'davix-h2i' ), 404 );
                }
                ob_start();
                $flow = isset( $def['flow'] ) ? (string) $def['flow'] : '';
                if ( '' === $flow ) {
                    \DavixWP\Admin\Components\OpPanel::render_form( $def );
                }
                if ( in_array( $def['store'], array( 'replace', 'copy' ), true ) ) {
                    echo '<div class="davix-h2i-field-group" data-dvx-result>' . Ui::label_html( '', __( 'Result', 'davix-h2i' ), __( 'Choose what happens to the original picture. Replace keeps the same file and address (a backup is kept so you can undo). Save as a new copy leaves the original untouched and adds a second file.', 'davix-h2i' ) ) . '<select class="davix-h2i-select" data-dvx-drawer-mode><option value="">' . esc_html__( 'Use my default', 'davix-h2i' ) . '</option><option value="replace">' . esc_html__( 'Replace the original (a backup is kept)', 'davix-h2i' ) . '</option><option value="copy">' . esc_html__( 'Save as a new copy', 'davix-h2i' ) . '</option></select></div>';
                    echo '<div class="davix-h2i-field-group" data-dvx-copyname hidden>' . Ui::label_html( '', __( 'New file name (optional)', 'davix-h2i' ), __( 'The file name of the new copy, without the extension, for example summer-banner. Leave it empty to keep the original name with a number after it (photo-1).', 'davix-h2i' ) ) . '<input type="text" class="davix-h2i-input" data-dvx-copyname-input placeholder="' . esc_attr__( 'Leave empty to keep the name and add 1, 2, 3', 'davix-h2i' ) . '" autocomplete="off" /><p class="description">' . esc_html__( 'The new copy gets this name. Empty: it keeps the original name with a number after it, so it is never the same as the original.', 'davix-h2i' ) . '</p></div>';
                }
                return array( 'html' => ob_get_clean(), 'store' => $def['store'], 'input' => $def['input'], 'label' => $def['label'], 'flow' => $flow, 'read' => isset( $def['read'] ) ? (string) $def['read'] : '' );
            }
        );
    }

    private function on_screen() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        return $screen && ( in_array( $screen->base, array( 'upload', 'post', 'edit' ), true ) || Embed::SCREEN === $screen->id );
    }

    public function attachment_field( $fields, $post ) {
        if ( ! current_user_can( Shell::use_capability() ) || ! $this->on_screen_or_ajax() ) {
            return $fields;
        }
        $fields['davix_h2i'] = array(
            'label' => __( 'Davix H2I', 'davix-h2i' ),
            'input' => 'html',
            'html'  => '<button type="button" class="button dvx-brand-btn" data-dvx-open-drawer="' . (int) $post->ID . '"><img src="' . esc_url( Assets::url( 'image/logo/davix-h2i-logo-monochrome-black-transparent.svg' ) ) . '" alt="" /><span>' . esc_html( self::edit_label( $post ) ) . '</span></button>',
        );
        return $fields;
    }

    /** The words on the button that opens the sidebar: Edit image, Edit PDF, or Edit file for anything else. */
    public static function edit_label( $post ) {
        $mime = (string) get_post_mime_type( $post );
        if ( 0 === strpos( $mime, 'image/' ) ) {
            return __( 'Edit image', 'davix-h2i' );
        }
        if ( 'application/pdf' === $mime ) {
            return __( 'Edit PDF', 'davix-h2i' );
        }
        return __( 'Edit file', 'davix-h2i' );
    }

    private function on_screen_or_ajax() {
        return wp_doing_ajax() || $this->on_screen();
    }

    /** The list's bulk action: opens the sidebar on every ticked file (the script does it, nothing is sent to the server). */
    public function bulk_action( $actions ) {
        if ( current_user_can( Shell::use_capability() ) ) {
            $actions['davix_h2i_open'] = __( 'Davix H2I', 'davix-h2i' );
        }
        return $actions;
    }

    public function row_action( $actions, $post ) {
        if ( current_user_can( Shell::use_capability() ) ) {
            $actions['davix_h2i'] = '<a href="#" data-dvx-open-drawer="' . (int) $post->ID . '">' . esc_html__( 'Davix H2I', 'davix-h2i' ) . '</a>';
        }
        return $actions;
    }

    public function shell() {
        if ( ! $this->on_screen() || ! current_user_can( Shell::use_capability() ) ) {
            return;
        }
        ?>
        <div id="dvx-drawer-backdrop" class="dvs-drawer-backdrop" hidden></div>
        <div id="davix-h2i-modal" class="dvs-drawer davix-admin davix-h2i-modal davix-h2i-theme" role="dialog" aria-modal="true" aria-labelledby="dvx-drawer-title" data-davix-doc="davix-h2i/panel" hidden>
            <div class="dvs-drawer-header davix-h2i-modal-header">
                <button type="button" class="dvs-drawer-back" data-dvx-drawer-back hidden aria-label="<?php esc_attr_e( 'Back', 'davix-h2i' ); ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                <div class="dvs-drawer-brand davix-h2i-modal-title">
                    <img class="dvs-drawer-brand-logo" src="<?php echo esc_url( Assets::url( 'image/logo/davix-h2i-logo-primary-color-transparent-128.png' ) ); ?>" alt="" />
                    <h2 class="dvs-drawer-title" id="dvx-drawer-title">Davix <span><?php esc_html_e( 'H2I', 'davix-h2i' ); ?></span></h2>
                </div>
                <?php do_action( 'davix_h2i_drawer_header_actions' ); // the report button ?>
                <button type="button" class="dvs-drawer-close davix-h2i-close" data-dvx-drawer-close aria-label="<?php esc_attr_e( 'Close', 'davix-h2i' ); ?>"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="nav-tab-wrapper wp-clearfix davix-page-subtabs dvs-drawer-tabs davix-h2i-modal-tabs" data-dvx-drawer-tabs role="tablist"></div>
            <div class="dvx-fit-note" data-dvx-fit-note hidden role="status"></div>
            <div class="dvs-drawer-body davix-h2i-modal-body" data-dvx-drawer-body>
                <?php
                foreach ( $this->context->drawer_tabs() as $tab ) {
                    echo '<template data-dvx-drawer-template="' . esc_attr( $tab['id'] ) . '" data-label="' . esc_attr( $tab['label'] ) . '" data-mimes="' . esc_attr( implode( ',', $tab['mimes'] ) ) . '" data-ops="' . esc_attr( implode( ',', $tab['operations'] ) ) . '" data-kind="' . esc_attr( isset( $tab['kind'] ) ? $tab['kind'] : '' ) . '" data-any="' . ( ! empty( $tab['any'] ) ? '1' : '0' ) . '" data-nofile="' . ( ! empty( $tab['nofile'] ) ? '1' : '0' ) . '" data-single="' . ( ! empty( $tab['single'] ) ? '1' : '0' ) . '" data-norun="' . ( ! empty( $tab['norun'] ) ? '1' : '0' ) . '" data-create="' . esc_attr( implode( ',', $tab['create'] ) ) . '" data-post="' . esc_attr( implode( ',', $tab['post'] ) ) . '" data-context="' . esc_attr( $tab['context'] ) . '">';
                    if ( ! empty( $tab['render'] ) && is_callable( $tab['render'] ) ) {
                        call_user_func( $tab['render'] );
                    }
                    echo '</template>';
                }
                ?>
                <div data-dvx-drawer-panel></div>
                <div class="dvx-results" data-dvx-drawer-results aria-live="polite"></div>
            </div>
            <div class="dvs-drawer-footer davix-h2i-drawer-footer">
                <div class="davix-h2i-actions">
                    <button type="button" class="dvs-save-button" data-dvx-drawer-run disabled><?php esc_html_e( 'Run', 'davix-h2i' ); ?></button>
                    <span class="dvx-muted" data-dvx-drawer-cost></span>
                </div>
            </div>
        </div>
        <?php
    }
}
