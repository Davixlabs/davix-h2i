<?php

namespace DavixWP\Modules\Automation;

use DavixWP\Admin\Components\AutoPanel;
use DavixWP\Core\Context;
use DavixWP\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The Automatic screen: one tab for each thing that can start a rule. Pictures, PDFs and other files start a rule when they are uploaded; posts, pages,
 * products and templates start one when they are published or updated, and can work on the post itself or on the pictures, PDFs and other files it
 * uses. Each tab lists only what can be done for it, and its rules run from the first to the last.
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
            )
        );

        $tabs = array(
            array( 'id' => 'images', 'label' => __( 'Images', 'davix-h2i' ), 'kind' => 'image', 'lead' => __( 'What to do with every new image that is uploaded: make it smaller, change its format or size, add a watermark, remove the background, write its alt text and more. The same settings as in the Media Library sidebar.', 'davix-h2i' ) ),
            array( 'id' => 'pdf', 'label' => __( 'PDFs', 'davix-h2i' ), 'kind' => 'pdf', 'lead' => __( 'What to do with every new PDF that is uploaded: compress it, stamp it, protect it, make pictures of its pages, write a summary and more.', 'davix-h2i' ) ),
            array( 'id' => 'files', 'label' => __( 'Other files', 'davix-h2i' ), 'kind' => 'other', 'lead' => __( 'What to do with every other new file that is uploaded: Word, Excel and PowerPoint documents, text and CSV files, and the files other actions can use.', 'davix-h2i' ) ),
            array( 'id' => 'posts', 'label' => __( 'Posts', 'davix-h2i' ), 'post_types' => array( 'post' ), 'noun' => __( 'post', 'davix-h2i' ), 'lead' => __( 'What to do when a post is published or updated: with the post itself, or with the pictures, PDFs and other files it uses.', 'davix-h2i' ) ),
            array( 'id' => 'pages', 'label' => __( 'Pages', 'davix-h2i' ), 'post_types' => array( 'page' ), 'noun' => __( 'page', 'davix-h2i' ), 'lead' => __( 'What to do when a page is published or updated: with the page itself, or with the pictures, PDFs and other files it uses.', 'davix-h2i' ) ),
        );
        if ( in_array( 'woocommerce/woocommerce.php', (array) get_option( 'active_plugins', array() ), true ) ) {
            $tabs[] = array( 'id' => 'products', 'label' => __( 'Products', 'davix-h2i' ), 'post_types' => array( 'product' ), 'noun' => __( 'product', 'davix-h2i' ), 'lead' => __( 'What to do when a product is published or updated: with the product itself, or with its pictures, gallery, PDFs and other files.', 'davix-h2i' ) );
        }
        $tabs[] = array( 'id' => 'templates', 'label' => __( 'Templates', 'davix-h2i' ), 'post_types' => array( 'elementor_library', 'bricks_template', 'wp_template', 'wp_template_part' ), 'noun' => __( 'template', 'davix-h2i' ), 'lead' => __( 'What to do when a template (Elementor, Bricks or a block theme) is published or updated: with the template itself, or with the files it uses.', 'davix-h2i' ) );

        $order = 10;
        foreach ( $tabs as $tab ) {
            $c->add_subtab(
                'automatic',
                array(
                    'id'     => $tab['id'],
                    'label'  => $tab['label'],
                    'order'  => $order += 10,
                    'render' => function () use ( $tab ) {
                        AutoPanel::render( $tab );
                    },
                )
            );
        }

        // The old Images, PDF and H2I Render tabs only held rules: their links now open the Automatic tab.
        add_filter(
            'davix_h2i_tab_alias',
            function ( $tab ) {
                return in_array( $tab, array( 'images', 'pdf', 'render' ), true ) ? 'automatic' : $tab;
            }
        );
    }
}
