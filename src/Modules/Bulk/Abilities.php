<?php
/**
 * The bulk actions an AI agent can use (list what can be done to many files, start a plan, cancel it): added to the plugin's abilities by a filter,
 * so the part of the plugin that tells agents what it can do does not need to know this module.
 */

namespace DavixWP\Modules\Bulk;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Abilities {

    public static function register() {
        add_filter( 'davix_h2i_agent_actions', array( __CLASS__, 'add' ) );
    }

    /** @return array<string,array> */
    public static function add( $actions ) {
        return array_merge( (array) $actions, array(
            'list_bulk_actions'     => array(
                'label'       => 'List H2I Bulk Actions',
                'description' => 'List the ready-made bulk actions (make images smaller, WebP and AVIF copies, alt text, remove GPS, compress PDFs) with how many files each would handle for every scope (todo, all, recent, products), and the plans that ran lately. Read only.',
                'callback'    => static function () {
                    $items = array();
                    foreach ( Catalog::all() as $id => $item ) {
                        $counts = array();
                        foreach ( array_keys( Catalog::scopes( $item ) ) as $scope ) {
                            $counts[ $scope ] = (int) Scope::count( $item, $scope );
                        }
                        $items[] = array( 'action' => $id, 'label' => $item['label'], 'description' => $item['description'], 'operation' => $item['operation'], 'files_by_scope' => $counts );
                    }
                    $plans = array();
                    foreach ( Plans::all() as $p ) {
                        $plans[] = Plans::with_counts( $p );
                    }
                    return \DavixWP\Support\AgentCapabilities::ok( array( 'actions' => $items, 'plans' => $plans ) );
                },
            ),
            'start_bulk_plan'       => array(
                'label'       => 'Start An H2I Bulk Plan',
                'description' => 'Queue a bulk action for many files (use list_bulk_actions for the action names and how many files each scope covers). It works in the background, uses the plan\'s allowance and changes media; originals are kept for a short time. Show the person the action, the scope and the file count and wait for their confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array(
                    'action' => array( 'type' => 'string', 'description' => 'optimize, modern, alt, gps or pdf.' ),
                    'scope'  => array( 'type' => 'string', 'description' => 'todo (default, not done yet), all, recent or products.' ),
                    'mode'   => array( 'type' => 'string', 'description' => 'copy or replace. Empty uses the setting.' ),
                ),
                'required'    => array( 'action' ),
                'callback'    => static function ( $input = null ) {
                    $r = Plans::start( isset( $input['action'] ) ? sanitize_key( $input['action'] ) : '', array( 'scope' => isset( $input['scope'] ) ? sanitize_key( $input['scope'] ) : 'todo', 'mode' => isset( $input['mode'] ) ? sanitize_key( $input['mode'] ) : '' ) );
                    return is_wp_error( $r ) ? \DavixWP\Support\AgentCapabilities::err( $r->get_error_message() ) : \DavixWP\Support\AgentCapabilities::ok( array( 'plan' => $r ) );
                },
            ),
            'cancel_bulk_plan'      => array(
                'label'       => 'Cancel An H2I Bulk Plan',
                'description' => 'Stop a bulk plan: files not yet started are cancelled, files already done stay done. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array( 'plan_id' => array( 'type' => 'string' ) ),
                'required'    => array( 'plan_id' ),
                'callback'    => static function ( $input = null ) {
                    $r = Plans::cancel( isset( $input['plan_id'] ) ? sanitize_text_field( $input['plan_id'] ) : '' );
                    return $r ? \DavixWP\Support\AgentCapabilities::ok( array( 'plan' => $r ) ) : \DavixWP\Support\AgentCapabilities::err( 'No plan has that id. Use list_bulk_actions.' );
                },
            ),
        ) );
    }
}
