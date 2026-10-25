<?php
/**
 * WP-CLI helpers shared by the plugin's commands. Commands are registered by the core (connection, queue, history) and by
 * modules (for example `wp davix optimize`), all under the `davix` namespace.
 */

namespace DavixWP\Cli;

use DavixWP\Core\Services;
use DavixWP\Jobs\Queue;
use DavixWP\Media\Selector;
use DavixWP\Operations\Executor;
use DavixWP\Operations\Preview;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class BaseCommand {

    /** Resolves "12,15" or "all" to attachment ids that accept the operation. */
    protected function resolve_ids( $ids, array $def ) {
        if ( 'all' === $ids ) {
            $mimes = array_map(
                function ( $p ) {
                    return rtrim( $p, '/' );
                },
                $def['accepts']
            );
            return get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => $mimes, 'posts_per_page' => -1, 'fields' => 'ids' ) );
        }
        return array_values( array_filter( array_map( 'intval', explode( ',', (string) $ids ) ) ) );
    }

    /**
     * Runs an operation for many attachments. Like in the sidebar, every result is kept aside and shown first; nothing is saved until you say yes
     * (--yes says it for you). With --queue the work is done in the background without a look (the originals are backed up, and text waits in
     * Activity > Review), which asks for the same yes.
     *
     * @param array $params Operation parameters.
     * @param array $assoc  The command's options (queue, yes).
     */
    protected function run_many( $operation, array $ids, array $params, array $assoc = array() ) {
        $def = Services::get( 'context' )->operation( $operation );
        if ( isset( $assoc['queue'] ) ) {
            if ( $def && 'text' !== $def['store'] ) {
                \WP_CLI::confirm( 'The results are applied in the background without a look. The originals are backed up. Continue?', $assoc );
            }
            $batch = Queue::new_batch_id();
            foreach ( $ids as $id ) {
                Queue::enqueue( array( 'operation' => $operation, 'object_id' => $id, 'params' => $params, 'source' => 'cli', 'batch_id' => $batch ) );
            }
            \WP_CLI::success( sprintf( '%d queued (batch %s). Run "wp davix queue run" to process them.', count( $ids ), $batch ) );
            return;
        }
        $kept   = array();
        $failed = 0;
        // what is kept aside is thrown away if nobody says yes (or the command stops)
        register_shutdown_function(
            function () use ( &$kept ) {
                foreach ( $kept as $item ) {
                    if ( ! empty( $item['out']['preview']['token'] ) ) {
                        Preview::discard( $item['out']['preview']['token'] );
                    }
                }
            }
        );
        foreach ( $ids as $id ) {
            $info = Selector::info( $id );
            $name = $info ? $info['filename'] : '';
            $out  = Executor::run( array( 'operation' => $operation, 'object_id' => $id, 'params' => $params, 'source' => 'cli', 'user_id' => 0, 'preview' => true, 'fresh' => true ) );
            if ( ! $out['ok'] ) {
                $failed++;
                \WP_CLI::warning( sprintf( '#%d %s: %s', $id, $name, $out['message'] ) );
                if ( ! empty( $out['error']['fatal'] ) ) {
                    \WP_CLI::error( 'Stopping: ' . $out['message'] );
                }
                continue;
            }
            $kept[ $id ] = array( 'out' => $out, 'name' => $name );
            $this->show( $id, $name, $out );
        }
        if ( ! $kept ) {
            \WP_CLI::error( sprintf( 'Nothing to save (%d failed).', $failed ) );
        }
        \WP_CLI::confirm( sprintf( 'Save these %d results?', count( $kept ) ), $assoc );
        $saved = 0;
        foreach ( $kept as $id => $item ) {
            $out = $item['out'];
            if ( 'text' === $out['preview']['kind'] ) {
                $done = Executor::commit_text( $operation, $id, $out['text'], 'cli' );
                foreach ( (array) ( isset( $done['changes'] ) ? $done['changes'] : array() ) as $c ) {
                    \WP_CLI::log( sprintf( '#%d %s: before "%s", after "%s" (%s)', $id, $c['field'], $c['before'], $c['after'], $c['ok'] ? 'saved' : 'NOT saved' ) );
                }
            } else {
                $done = Executor::commit( $out['preview']['token'] );
                \WP_CLI::log( sprintf( '#%d %s: %s', $id, $item['name'], $done['message'] ) );
            }
            $kept[ $id ]['out']['preview']['token'] = '';
            if ( $done['ok'] ) {
                $saved++;
            } else {
                $failed++;
                \WP_CLI::warning( sprintf( '#%d: %s', $id, $done['message'] ) );
            }
        }
        \WP_CLI::success( sprintf( '%d saved, %d failed.', $saved, $failed ) );
    }

    /** What a result looks like before it is saved: the suggestion next to what is there now, or the file that came back. */
    private function show( $id, $name, array $out ) {
        \WP_CLI::log( sprintf( '#%d %s', $id, $name ) );
        if ( 'text' === $out['preview']['kind'] ) {
            $now = isset( $out['preview']['current'] ) ? $out['preview']['current'] : array();
            foreach ( $out['text'] as $key => $value ) {
                $value = is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;
                if ( '' === $value ) {
                    continue;
                }
                $was = isset( $now[ $key ] ) && '' !== trim( (string) $now[ $key ] ) ? $now[ $key ] : '(empty)';
                \WP_CLI::log( sprintf( '  %s: now "%s" -> "%s"', $key, $was, $value ) );
            }
            return;
        }
        foreach ( (array) $out['preview']['files'] as $f ) {
            \WP_CLI::log( sprintf( '  result: %s, %s, %s', $f['name'], $f['mime'], size_format( $f['size'] ) ) );
        }
    }
}
