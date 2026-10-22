<?php

namespace DavixWP\Modules\Bulk;

use DavixWP\Jobs\Queue;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * A bulk run is a plan: what to do, to which files, and how far the walk through the library has got. The plan puts the files in the queue in small
 * chunks (never more than a few hundred waiting at a time), so a library of any size is handled without a long request or a flooded queue. Plans are
 * advanced by the Bulk screen while it is open and by the queue's own minute tick otherwise, so closing the tab never stops a run.
 */
final class Plans {

    const OPTION = 'davix_h2i_bulk_plans';
    const CHUNK  = 100;
    const BUFFER = 300; // files waiting in the queue for one plan, at most
    const KEEP   = 8;   // plans remembered

    /** @return array<string,array> id => plan */
    public static function all() {
        $plans = get_option( self::OPTION, array() );
        return is_array( $plans ) ? $plans : array();
    }

    public static function get( $id ) {
        $all = self::all();
        return isset( $all[ $id ] ) ? $all[ $id ] : null;
    }

    private static function save( array $plan ) {
        $all                = self::all();
        $all[ $plan['id'] ] = $plan;
        uasort(
            $all,
            function ( $a, $b ) {
                return $b['created'] - $a['created'];
            }
        );
        update_option( self::OPTION, array_slice( $all, 0, self::KEEP, true ), false );
    }

    /**
     * Starts a plan. Returns it, or a WP_Error when the action or the scope is unknown or nothing matches.
     *
     * @param string $action Catalog id
     * @param array  $args   scope (todo|all|recent|products), mode (replace|copy|''), policy (AI text policy or '')
     */
    public static function start( $action, array $args ) {
        $item = Catalog::get( $action );
        if ( ! $item ) {
            return new \WP_Error( 'davix_h2i_bulk', __( 'This action is not available with your plan.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $scope = isset( $args['scope'] ) && isset( Catalog::scopes( $item )[ $args['scope'] ] ) ? $args['scope'] : 'todo';
        $total = Scope::count( $item, $scope );
        if ( $total < 1 ) {
            return new \WP_Error( 'davix_h2i_bulk', __( 'There is nothing to do: no file matches.', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $plan = array(
            'id'       => Queue::new_batch_id(),
            'action'   => $action,
            'label'    => $item['label'],
            'scope'    => $scope,
            'mode'     => isset( $args['mode'] ) && in_array( $args['mode'], array( 'replace', 'copy' ), true ) ? $args['mode'] : '',
            'policy'   => isset( $args['policy'] ) && in_array( $args['policy'], array( 'auto', 'empty', 'review' ), true ) ? $args['policy'] : '',
            'total'    => $total,
            'queued'   => 0,
            'last_id'  => 0,
            'status'   => 'running',
            'created'  => time(),
            'user_id'  => get_current_user_id(),
        );
        self::save( $plan );
        return self::advance( $plan['id'] );
    }

    /** Puts the next chunk of files in the queue (when the plan's share of the queue has room). Returns the plan with its live counts. */
    public static function advance( $id ) {
        $plan = self::get( $id );
        if ( ! $plan ) {
            return null;
        }
        if ( 'running' === $plan['status'] ) {
            $item = Catalog::get( $plan['action'] );
            if ( ! $item ) {
                $plan['status'] = 'cancelled';
            } else {
                $counts  = Queue::counts( $plan['id'] );
                $waiting = $counts['queued'] + $counts['running'] + $counts['waiting_remote'];
                if ( $waiting < self::BUFFER ) {
                    $ids = Scope::next( $item, $plan['scope'], $plan['last_id'], self::CHUNK );
                    foreach ( $ids as $attachment_id ) {
                        Queue::enqueue(
                            array(
                                'operation' => $item['operation'],
                                'object_id' => $attachment_id,
                                'params'    => array_merge( $item['params'], array( '_mode' => $plan['mode'], '_policy' => $plan['policy'] ) ),
                                'source'    => 'bulk',
                                'batch_id'  => $plan['id'],
                                'user_id'   => $plan['user_id'],
                            )
                        );
                        $plan['queued']++;
                        $plan['last_id'] = $attachment_id;
                    }
                    if ( count( $ids ) < self::CHUNK ) {
                        $plan['status'] = 'queued_all'; // everything is in the queue; it is finished when the queue has worked through it
                    }
                }
            }
            self::save( $plan );
        }
        return self::with_counts( $plan );
    }

    public static function cancel( $id ) {
        $plan = self::get( $id );
        if ( ! $plan ) {
            return null;
        }
        Queue::cancel_batch( $plan['id'] );
        $plan['status'] = 'cancelled';
        self::save( $plan );
        return self::with_counts( $plan );
    }

    /** The plan with what the queue says about it: done, failed, left, a percentage, and a final state. */
    public static function with_counts( array $plan ) {
        $c               = Queue::counts( $plan['id'] );
        $plan['counts']  = $c;
        $plan['left']    = $c['queued'] + $c['running'] + $c['waiting_remote'];
        $finished        = $c['done'] + $c['failed'] + $c['cancelled'];
        $plan['percent'] = $plan['total'] > 0 ? (int) min( 100, floor( 100 * $finished / $plan['total'] ) ) : 100;
        if ( 'queued_all' === $plan['status'] && 0 === $plan['left'] ) {
            $plan['status'] = 'done';
            self::save( array_diff_key( $plan, array( 'counts' => 1, 'left' => 1, 'percent' => 1 ) ) );
            do_action( 'davix_h2i_bulk_done', $plan );
        }
        return $plan;
    }

    /** Every minute: keeps the unfinished plans moving, so a run goes on after the Bulk screen is closed. */
    public static function tick() {
        foreach ( self::all() as $plan ) {
            if ( in_array( $plan['status'], array( 'running', 'queued_all' ), true ) && ! Queue::paused() ) {
                self::advance( $plan['id'] );
            }
        }
    }
}
