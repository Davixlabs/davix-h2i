<?php

namespace DavixWP\Modules\Bulk\Cli;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Cli\BaseCommand;
use DavixWP\Jobs\Queue;
use DavixWP\Jobs\Worker;
use DavixWP\Modules\Bulk\Catalog;
use DavixWP\Modules\Bulk\Plans;
use DavixWP\Modules\Bulk\Scope;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Runs one action on the files you already have, from the command line (a run goes on in the background, in small steps).
 */
final class BulkCommand extends BaseCommand {

    /**
     * Runs a bulk action.
     *
     * ## OPTIONS
     * [<action>]
     * : What to do: optimize, modern, alt, gps or pdf. Leave out to list the actions.
     * [--scope=<scope>]
     * : todo (files not done yet, the default), all, recent (last 30 days) or products (WooCommerce).
     * [--result=<result>]
     * : replace or copy, for the actions that change the file.
     * [--yes]
     * : Do not ask before the results are applied without a look (alt text always waits in Activity > Review).
     * [--dry-run]
     * : Only count the files and show the cost.
     * [--background]
     * : Put the files in the queue and return; the site's cron works through them.
     *
     * ## EXAMPLES
     *     wp davix bulk
     *     wp davix bulk modern --dry-run
     *     wp davix bulk optimize --scope=all --result=copy
     *     wp davix bulk alt --background
     */
    public function __invoke( $args, $assoc ) {
        $actions = Catalog::all();
        if ( empty( $args[0] ) ) {
            foreach ( $actions as $id => $a ) {
                \WP_CLI::line( str_pad( $id, 10 ) . $a['label'] );
            }
            return;
        }
        $action = $args[0];
        if ( ! isset( $actions[ $action ] ) ) {
            \WP_CLI::error( 'Unknown or unavailable action. Run "wp davix bulk" to list the actions.' );
        }
        $item  = $actions[ $action ];
        $scope = isset( $assoc['scope'] ) ? (string) $assoc['scope'] : 'todo';
        if ( ! isset( Catalog::scopes( $item )[ $scope ] ) ) {
            \WP_CLI::error( 'Unknown scope. Use: ' . implode( ', ', array_keys( Catalog::scopes( $item ) ) ) );
        }
        $count = Scope::count( $item, $scope );
        $cost  = CapabilityGate::cost( $item['operation'] );
        \WP_CLI::line( sprintf( '%s files, about %s units of your plan.', number_format_i18n( $count ), number_format_i18n( $count * $cost ) ) );
        if ( isset( $assoc['dry-run'] ) || ! $count ) {
            return;
        }
        if ( 'alt' !== $action ) {
            \WP_CLI::confirm( 'The results are applied without a look. The originals are backed up and can be restored. Continue?', $assoc );
        }
        $plan = Plans::start( $action, array( 'scope' => $scope, 'mode' => isset( $assoc['result'] ) ? (string) $assoc['result'] : '' ) );
        if ( is_wp_error( $plan ) ) {
            \WP_CLI::error( $plan->get_error_message() );
        }
        Queue::resume();
        if ( isset( $assoc['background'] ) ) {
            \WP_CLI::success( 'Started. The queue works through it in the background (run id ' . $plan['id'] . ').' );
            return;
        }
        $progress = \WP_CLI\Utils\make_progress_bar( $item['label'], $plan['total'] );
        $last     = 0;
        while ( true ) {
            $stats = Worker::run( 25 );
            $plan  = Plans::advance( $plan['id'] );
            $done  = $plan['counts']['done'] + $plan['counts']['failed'] + $plan['counts']['cancelled'];
            for ( ; $last < $done; $last++ ) {
                $progress->tick();
            }
            if ( 'done' === $plan['status'] || 'cancelled' === $plan['status'] ) {
                break;
            }
            if ( $stats['paused'] ) {
                $progress->finish();
                \WP_CLI::warning( Queue::pause_text( $stats['paused'] ) . ' It continues when you run "wp davix queue resume".' );
                return;
            }
            if ( 0 === $stats['processed'] ) {
                sleep( 2 ); // jobs waiting to be retried
            }
        }
        $progress->finish();
        \WP_CLI::success( sprintf( '%d done, %d failed.', $plan['counts']['done'], $plan['counts']['failed'] ) );
    }
}
