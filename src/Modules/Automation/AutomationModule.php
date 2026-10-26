<?php

namespace DavixWP\Modules\Automation;

use DavixWP\Admin\Components\AutoPanel;
use DavixWP\Core\Context;
use DavixWP\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The Automatic screen: one page with one "New rule" button and one filterable table of every rule. A rule always starts with what starts it: a file of one
 * kind that is uploaded (a picture, a PDF, any other file), or a post, page, product or template that is published or updated. The side panel then lists
 * only what can be done for that start.
 */
final class AutomationModule extends Module {

    public function register( Context $c ) {
        $c->add_tab(
            array(
                'id'         => 'automatic',
                'label'      => __( 'Automatic', 'davix-h2i' ),
                'icon'       => 'dashicons-update-alt',
                'group'      => 'work',
                'order'      => 8,
                'capability' => 'manage_options',
                'desc'       => __( 'What happens by itself when you upload a file or publish or update a post', 'davix-h2i' ),
                'render'     => array( $this, 'render' ),
            )
        );

        // The old Images, PDF and H2I Render tabs only held rules: their links now open the Automatic tab.
        add_filter(
            'davix_h2i_tab_alias',
            function ( $tab ) {
                return in_array( $tab, array( 'images', 'pdf', 'render' ), true ) ? 'automatic' : $tab;
            }
        );
    }

    /** What can start a rule. */
    public static function triggers() {
        $file    = __( 'A file is uploaded', 'davix-h2i' );
        $content = __( 'A post, page, product or template is published or updated', 'davix-h2i' );
        $list    = array(
            array( 'id' => 'file:image', 'label' => __( 'An image is uploaded', 'davix-h2i' ), 'group' => $file, 'kind' => 'image', 'noun' => __( 'image', 'davix-h2i' ) ),
            array( 'id' => 'file:pdf', 'label' => __( 'A PDF is uploaded', 'davix-h2i' ), 'group' => $file, 'kind' => 'pdf', 'noun' => __( 'PDF', 'davix-h2i' ) ),
            array( 'id' => 'file:other', 'label' => __( 'Another file is uploaded', 'davix-h2i' ), 'group' => $file, 'kind' => 'other', 'noun' => __( 'file', 'davix-h2i' ) ),
            array( 'id' => 'post:post', 'label' => __( 'A post', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'post' ), 'noun' => __( 'post', 'davix-h2i' ) ),
            array( 'id' => 'post:page', 'label' => __( 'A page', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'page' ), 'noun' => __( 'page', 'davix-h2i' ) ),
        );
        if ( in_array( 'woocommerce/woocommerce.php', (array) get_option( 'active_plugins', array() ), true ) ) {
            $list[] = array( 'id' => 'post:product', 'label' => __( 'A product', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'product' ), 'noun' => __( 'product', 'davix-h2i' ) );
        }
        $list[] = array( 'id' => 'post:template', 'label' => __( 'A template', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'elementor_library', 'bricks_template', 'wp_template', 'wp_template_part' ), 'noun' => __( 'template', 'davix-h2i' ) );
        return $list;
    }

    public function render() {
        AutoPanel::render( self::triggers() );
    }
}
