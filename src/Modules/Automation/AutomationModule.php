<?php

namespace DavixWP\Modules\Automation;

use DavixWP\Admin\Components\AutoPanel;
use DavixWP\Core\Context;
use DavixWP\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The one Automatic screen: all the rules, from every module, in one list. A new rule can be any automatic action the modules registered. */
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
                'render'     => function ( $context ) {
                    AutoPanel::render(
                        array_keys( $context->auto_actions() ),
                        array( 'lead' => __( 'Rules that run on their own, in the background: when a file is uploaded, or a post is published. Uploads never wait for them. Your files are only sent to Davix H2I when a rule uses them. To work on files you already have, use Bulk.', 'davix-h2i' ) )
                    );
                },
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
}
