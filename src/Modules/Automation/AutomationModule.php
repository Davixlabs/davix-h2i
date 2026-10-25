<?php

namespace DavixWP\Modules\Automation;

use DavixWP\Admin\Components\AutoPanel;
use DavixWP\Core\Context;
use DavixWP\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The one Automatic screen: all the rules, from every module, in one list ("All rules"), and one tab for each kind of work (images, AI, PDF and
 * documents, render). A new rule can be any automatic action the modules registered, grouped by what it works on.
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
                'desc'       => __( 'What happens by itself when you upload a file or publish a post', 'davix-h2i' ),
            )
        );

        $lead = __( 'Rules that run on their own, in the background: when a file is uploaded, or a post is published. Uploads never wait for them. They run in the order of the numbers: the result of one rule is the file the next one works on, and if one fails the next one carries on with the last good result. Your files are only sent to Davix H2I when a rule uses them. To work on files you already have, tick them in the Media Library and choose Davix H2I.', 'davix-h2i' );
        // id => array( label, the groups of actions it lists, what it is for )
        $kinds = array(
            'all'    => array( __( 'All rules', 'davix-h2i' ), array(), $lead ),
            'images' => array( __( 'Images', 'davix-h2i' ), array( 'images' ), __( 'What to do with every new image: make it smaller, change its format or size, add a watermark, remove the background and more. The same settings as in the Media Library sidebar.', 'davix-h2i' ) ),
            'ai'     => array( __( 'AI', 'davix-h2i' ), array( 'ai' ), __( 'What the AI does with every new file: alt text, captions, tags, a safety check, SEO text, a product photo, a new background, a sharper picture.', 'davix-h2i' ) ),
            'pdf'    => array( __( 'PDF and documents', 'davix-h2i' ), array( 'pdf', 'documents' ), __( 'What to do with every new PDF, Word, Excel or PowerPoint file: compress, stamp, split, protect, make pictures of the pages, or convert it.', 'davix-h2i' ) ),
            'render' => array( __( 'Render', 'davix-h2i' ), array( 'render' ), __( 'Make an image or a PDF from your own HTML for every new upload (the uploaded file is {selected_image_url} in your HTML), or for every published post.', 'davix-h2i' ) ),
        );
        $order = 10;
        foreach ( $kinds as $id => $kind ) {
            $c->add_subtab(
                'automatic',
                array(
                    'id'     => $id,
                    'label'  => $kind[0],
                    'order'  => $order += 10,
                    'render' => function ( $context ) use ( $kind ) {
                        $ids = array();
                        foreach ( $context->auto_actions() as $action_id => $action ) {
                            if ( ! $kind[1] || in_array( $action['group'], $kind[1], true ) ) {
                                $ids[] = $action_id;
                            }
                        }
                        AutoPanel::render( $ids, array( 'title' => $kind[0], 'lead' => $kind[2] ) );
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
