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
            )
        );
        // ready-made automations first: one click adds the rules, each one knowing where its files come from
        $c->add_subtab( 'automatic', array( 'id' => 'starters', 'label' => __( 'Starters', 'davix-h2i' ), 'order' => 5, 'render' => array( $this, 'starters' ) ) );
        $c->add_assets( 'davix-h2i-automation', array( 'css' => array( 'modules/automation/automation' ), 'js' => array( 'modules/automation/starters' ), 'screens' => array( 'tab:automatic' ) ) );
        // one sub-tab for every thing that can start a rule: its rules, and a new rule that already knows what starts it
        $order = 10;
        foreach ( self::triggers() as $trigger ) {
            $c->add_subtab(
                'automatic',
                array(
                    'id'     => $trigger['tab'],
                    'label'  => $trigger['short'],
                    'order'  => $order += 10,
                    'render' => function () use ( $trigger ) {
                        AutoPanel::render( self::triggers(), $trigger['id'] );
                    },
                )
            );
        }

        // The list of actions is organized like the tabs of the Media Library sidebar: the main tab (Image, PDF or File), Write, Analyze and Render.
        add_filter( 'davix_h2i_auto_section', array( __CLASS__, 'section' ), 10, 3 );

        // The old Images, PDF and H2I Render tabs only held rules: their links now open the Automatic tab.
        add_filter(
            'davix_h2i_tab_alias',
            function ( $tab ) {
                return in_array( $tab, array( 'images', 'pdf', 'render' ), true ) ? 'automatic' : $tab;
            }
        );
    }

    /** The gallery of starter automations. */
    public function starters() {
        \DavixWP\Admin\Ui::panel_open( __( 'Starter automations', 'davix-h2i' ), array( 'lead' => __( 'Ready-made automations. Add one and it becomes ordinary rules in the Images, PDFs or Posts tabs, where you can change, switch off or re-order them. Adding one again replaces its rules instead of doubling them.', 'davix-h2i' ) ) );
        \DavixWP\Support\Compat::render();
        echo '<div class="dvx-starters" data-dvx-starters><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></div>';
        \DavixWP\Admin\Ui::panel_close();
    }

    /** The sidebar tab an action belongs to (see davix_h2i_auto_section). */
    public static function section( $section, $action, $kind ) {
        $id = ! empty( $action['operation'] ) ? $action['operation'] : $action['id'];
        // what reads a file and answers (Analyze tab of the sidebar)
        $analyze = array();
        foreach ( \DavixWP\Core\Services::get( 'context' )->drawer_tabs() as $tab ) {
            if ( 'analyze' === $tab['id'] ) {
                $analyze = (array) $tab['operations'];
            }
        }
        if ( in_array( $id, $analyze, true ) || 0 === strpos( $id, 'ai.ocr.' ) ) {
            return array( 'id' => 'analyze', 'label' => __( 'Analyze', 'davix-h2i' ) );
        }
        if ( 0 === strpos( $id, 'render.' ) ) {
            return array( 'id' => 'render', 'label' => __( 'Render', 'davix-h2i' ) );
        }
        // what is written about a file: alt text, caption, tags, title, search engine text, summary, translation (Write tab of the sidebar)
        if ( 0 === strpos( $id, 'ai.content.' ) || 0 === strpos( $id, 'ai.documents.' ) ) {
            return array( 'id' => 'write', 'label' => __( 'Write', 'davix-h2i' ) );
        }
        return $section;
    }

    /** What can start a rule: each is a sub-tab of the Automatic tab. */
    public static function triggers() {
        $file    = __( 'A file is uploaded', 'davix-h2i' );
        $content = __( 'A post, page, product or template is published or updated', 'davix-h2i' );
        $list    = array(
            array( 'id' => 'file:image', 'tab' => 'images', 'short' => __( 'Images', 'davix-h2i' ), 'label' => __( 'An image is uploaded', 'davix-h2i' ), 'group' => $file, 'kind' => 'image', 'noun' => __( 'image', 'davix-h2i' ), 'lead' => __( 'What to do with every new image that is uploaded: make it smaller, change its format or size, add a watermark, remove the background, write its alt text and more. The same settings as in the Media Library sidebar.', 'davix-h2i' ) ),
            array( 'id' => 'file:pdf', 'tab' => 'pdf', 'short' => __( 'PDFs', 'davix-h2i' ), 'label' => __( 'A PDF is uploaded', 'davix-h2i' ), 'group' => $file, 'kind' => 'pdf', 'noun' => __( 'PDF', 'davix-h2i' ), 'lead' => __( 'What to do with every new PDF that is uploaded: compress it, stamp it, protect it, make pictures of its pages, write a summary and more.', 'davix-h2i' ) ),
            array( 'id' => 'file:other', 'tab' => 'files', 'short' => __( 'Other files', 'davix-h2i' ), 'label' => __( 'Another file is uploaded', 'davix-h2i' ), 'group' => $file, 'kind' => 'other', 'noun' => __( 'file', 'davix-h2i' ), 'lead' => __( 'What to do with every other new file that is uploaded: Word, Excel and PowerPoint documents, text and CSV files, and the files other actions can use.', 'davix-h2i' ) ),
            array( 'id' => 'post:post', 'tab' => 'posts', 'short' => __( 'Posts', 'davix-h2i' ), 'label' => __( 'A post', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'post' ), 'noun' => __( 'post', 'davix-h2i' ), 'lead' => __( 'What to do when a post is published or updated: with the post itself, or with the pictures, PDFs and other files it uses.', 'davix-h2i' ) ),
            array( 'id' => 'post:page', 'tab' => 'pages', 'short' => __( 'Pages', 'davix-h2i' ), 'label' => __( 'A page', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'page' ), 'noun' => __( 'page', 'davix-h2i' ), 'lead' => __( 'What to do when a page is published or updated: with the page itself, or with the pictures, PDFs and other files it uses.', 'davix-h2i' ) ),
        );
        if ( in_array( 'woocommerce/woocommerce.php', (array) get_option( 'active_plugins', array() ), true ) ) {
            $list[] = array( 'id' => 'post:product', 'tab' => 'products', 'short' => __( 'Products', 'davix-h2i' ), 'label' => __( 'A product', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'product' ), 'noun' => __( 'product', 'davix-h2i' ), 'lead' => __( 'What to do when a product is published or updated: with the product itself, or with its pictures, gallery, PDFs and other files.', 'davix-h2i' ) );
        }
        $list[] = array( 'id' => 'post:template', 'tab' => 'templates', 'short' => __( 'Templates', 'davix-h2i' ), 'label' => __( 'A template', 'davix-h2i' ), 'group' => $content, 'post_types' => array( 'elementor_library', 'bricks_template', 'wp_template', 'wp_template_part' ), 'noun' => __( 'template', 'davix-h2i' ), 'lead' => __( 'What to do when a template (Elementor, Bricks or a block theme) is published or updated: with the template itself, or with the files it uses.', 'davix-h2i' ) );
        return $list;
    }
}
