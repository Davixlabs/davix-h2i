<?php
/**
 * The automatic rules of one upload run as a chain, in the order of the list: the result of a step is the file the next step works on, so two rules
 * never work on the same file at the same time. A step that fails does not stop the chain: the next one takes the last good result. When the chain ends,
 * History, the log and a notice say which steps worked, which did not, and why.
 */

namespace DavixWP\Jobs;

use DavixWP\Core\AutoRules;
use DavixWP\History\Repository;
use DavixWP\Support\Logger;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Chain {

    const MAX     = 10;
    const NOTICES = 'davix_h2i_chain_notices';

    public static function hooks() {
        add_action( 'davix_h2i_job_ended', array( __CLASS__, 'job_ended' ) );
        add_action( 'admin_notices', array( __CLASS__, 'show_notices' ) );
    }

    private static function key( $id ) {
        return 'davix_h2i_chain_' . $id;
    }

    /**
     * Starts the chain of a new upload: the first step that fits is queued now, the others follow as each one ends.
     *
     * @param int      $attachment_id The upload.
     * @param string[] $rule_ids      The rules that apply, in the order of the list.
     * @param int      $user_id       Who uploaded it.
     */
    public static function start( $attachment_id, array $rule_ids, $user_id ) {
        if ( ! $rule_ids ) {
            return;
        }
        self::advance(
            array(
                'id'      => Queue::new_batch_id(),
                'object'  => (int) $attachment_id,
                'current' => (int) $attachment_id,
                'user'    => (int) $user_id,
                'rules'   => array_slice( $rule_ids, 0, self::MAX ),
                'next'    => 0,
                'steps'   => array(),
            )
        );
    }

    /** Queues the next step that fits the current file; steps that do not fit are noted and passed. */
    private static function advance( array $chain ) {
        while ( $chain['next'] < count( $chain['rules'] ) ) {
            $rule = AutoRules::find( $chain['rules'][ $chain['next'] ] );
            $chain['next']++;
            if ( ! $rule ) {
                continue;
            }
            $label = AutoRules::label( $rule );
            $plan  = AutoRules::plan_for( $rule, $chain['current'] );
            if ( is_string( $plan ) ) {
                $chain['steps'][] = array( 'label' => $label, 'status' => 'skipped', 'message' => $plan, 'input' => $chain['current'], 'output' => $chain['current'] );
                continue;
            }
            $params = $plan['params'];
            $mode   = $rule['mode'];
            if ( 'copy' === $mode && self::ran( $chain ) ) {
                $mode = 'replace'; // only the first step may make a copy: the others change the file the chain is already working on
            }
            if ( '' !== $mode ) {
                $params['_mode'] = $mode;
            }
            $params['_chain'] = $chain['id'];
            $params['_step']  = count( $chain['steps'] );
            $chain['steps'][] = array( 'label' => $label, 'status' => 'running', 'message' => '', 'input' => $chain['current'], 'output' => $chain['current'] );
            Queue::enqueue(
                array(
                    'operation' => $plan['operation'],
                    'object_id' => $chain['current'],
                    'params'    => $params,
                    'source'    => 'upload',
                    'user_id'   => $chain['user'],
                    'batch_id'  => $chain['id'],
                )
            );
            set_transient( self::key( $chain['id'] ), $chain, DAY_IN_SECONDS );
            return;
        }
        self::finish( $chain );
    }

    private static function ran( array $chain ) {
        foreach ( $chain['steps'] as $s ) {
            if ( 'skipped' !== $s['status'] ) {
                return true;
            }
        }
        return false;
    }

    /** A queued job ended for good (done, failed or cancelled): when it was a step of a chain, the chain moves on. */
    public static function job_ended( $job_id ) {
        $job = Queue::find( $job_id );
        if ( ! $job || empty( $job['params']['_chain'] ) ) {
            return;
        }
        $chain = get_transient( self::key( $job['params']['_chain'] ) );
        $at    = (int) $job['params']['_step'];
        if ( ! is_array( $chain ) || ! isset( $chain['steps'][ $at ] ) || 'running' !== $chain['steps'][ $at ]['status'] ) {
            return;
        }
        $step = $chain['steps'][ $at ];
        if ( Queue::DONE === $job['status'] ) {
            $row              = $job['history_id'] ? Repository::find( $job['history_id'] ) : null;
            $step['status']   = 'done';
            $step['output']   = self::output_of( $row, $chain['current'] );
            $step['message']  = $row && ! empty( $row['result']['message'] ) ? (string) $row['result']['message'] : '';
            $chain['current'] = $step['output']; // the result of this step is what the next one works on
        } else {
            // The chain goes on with the last good result: this step left the file as it was.
            $step['status']  = 'failed';
            $step['message'] = $job['error_message'] ? $job['error_message'] : __( 'The step did not finish.', 'davix-h2i' );
            $step['code']    = $job['error_code'];
            $step['output']  = $chain['current'];
        }
        $step['history_id']    = (int) $job['history_id'];
        $chain['steps'][ $at ] = $step;
        self::advance( $chain );
    }

    /** The file a finished step left: the new one when it made a copy or a new file, otherwise the one it worked on. */
    private static function output_of( $row, $fallback ) {
        if ( $row && ! empty( $row['result']['outputs'] ) && is_array( $row['result']['outputs'] ) ) {
            foreach ( $row['result']['outputs'] as $o ) {
                if ( ! empty( $o['attachment_id'] ) && empty( $o['skipped'] ) ) {
                    return (int) $o['attachment_id'];
                }
            }
        }
        return (int) $fallback;
    }

    private static function finish( array $chain ) {
        delete_transient( self::key( $chain['id'] ) );
        $ran    = array_filter(
            $chain['steps'],
            function ( $s ) {
                return 'skipped' !== $s['status'];
            }
        );
        $failed = array_filter(
            $chain['steps'],
            function ( $s ) {
                return 'failed' === $s['status'];
            }
        );
        if ( count( $ran ) < 2 && ! $failed ) {
            return; // a single step already has its own History row
        }
        /* translators: 1: steps that worked, 2: steps that ran */
        $message = sprintf( __( '%1$d of %2$d steps worked.', 'davix-h2i' ), count( $ran ) - count( $failed ), count( $ran ) );
        $problem = '';
        foreach ( $failed as $s ) {
            /* translators: 1: step name, 2: the reason */
            $problem .= sprintf( __( '%1$s did not work: %2$s', 'davix-h2i' ), $s['label'], $s['message'] ) . ' ';
        }
        $problem = trim( $problem );
        Repository::insert(
            array(
                'user_id'       => $chain['user'],
                'operation'     => 'automatic.chain',
                'source'        => 'upload',
                'object_id'     => $chain['object'],
                'object_title'  => get_the_title( $chain['object'] ),
                'status'        => $failed ? 'failed' : 'success',
                'batch_id'      => $chain['id'],
                'error_message' => $problem,
                'result'        => array(
                    'message' => $message,
                    'steps'   => $chain['steps'],
                    'outputs' => $chain['current'] ? array( array( 'attachment_id' => $chain['current'] ) ) : array(),
                ),
            )
        );
        Logger::info( 'automatic chain finished', array( 'object' => $chain['object'], 'steps' => count( $ran ), 'failed' => count( $failed ) ) );
        if ( $failed ) {
            Logger::error( 'automatic chain had failed steps', array( 'object' => $chain['object'], 'detail' => $problem ) );
            $notices   = (array) get_option( self::NOTICES, array() );
            /* translators: 1: file name, 2: what went wrong */
            $notices[] = sprintf( __( 'Automatic rules for "%1$s": %2$s The chain went on with the result of the last step that worked.', 'davix-h2i' ), get_the_title( $chain['object'] ), $problem );
            update_option( self::NOTICES, array_slice( $notices, -10 ), false );
        }
    }

    /** What went wrong in a chain is shown on the next admin page of the plugin (and in the notification capsule), until it was seen there. */
    public static function show_notices() {
        $screen  = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        $notices = (array) get_option( self::NOTICES, array() );
        if ( ! $notices || ! $screen || ! current_user_can( 'manage_options' ) || ! in_array( $screen->base, array( 'dashboard', 'upload', 'toplevel_page_davix-h2i' ), true ) ) {
            return;
        }
        foreach ( $notices as $text ) {
            echo '<div class="notice notice-warning"><p>' . esc_html( $text ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=davix-h2i&tab=history' ) ) . '">' . esc_html__( 'See the steps in History', 'davix-h2i' ) . '</a></p></div>';
        }
        if ( 'toplevel_page_davix-h2i' === $screen->base ) {
            delete_option( self::NOTICES );
        }
    }
}
