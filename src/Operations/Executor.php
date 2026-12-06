<?php
/**
 * Runs one operation end to end for the plugin: plan check, input file, SDK call, result saved into WordPress, and a
 * History row. Every screen, the queue worker and WP-CLI go through here, which is why History shows only what the plugin did.
 */

namespace DavixWP\Operations;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Connection\ClientFactory;
use DavixWP\Connection\ErrorMapper;
use DavixWP\Core\Options;
use DavixWP\Core\Services;
use DavixWP\History\Repository;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Media\Selector;
use DavixWP\Media\StateMarker;
use DavixWP\Media\TextWriter;
use DavixWP\Support\Logger;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Executor {

    /** Sources that run by themselves, with nobody to review the result (automatic rules). */
    const UNATTENDED = array( 'upload', 'publish' );

    /** How many results one sidebar run keeps for the person to look at: each one waits for their OK, so a longer list is done in several runs. */
    const MAX_TO_REVIEW = 50;

    /** The stores that put a file the service made into WordPress: a call that returns no file for them did not do its job. */
    const FILE_STORES = array( 'replace', 'copy', 'new' );

    /**
     * @param array $req operation, object_id, object_ids, extra (field => attachment id), params, source, user_id, batch_id,
     *                   mode (replace|copy), async (bool), record (bool), job_id
     * @return array Outcome: ok, status, message, error, outputs, text, applied, attachment_ids, history_id, request_id, remote_job_id
     */
    public static function run( array $req ) {
        $req = self::defaults( $req );
        $def = self::definition( $req['operation'] );
        if ( ! $def ) {
            return self::failure( $req, array( 'code' => 'unknown_operation', 'kind' => 'other', 'message' => __( 'This action is not available.', 'davix-h2i' ), 'request_id' => '', 'fatal' => false, 'retryable' => false, 'retry_after' => 0, 'hint' => '', 'status' => 0 ) );
        }

        if ( ! CapabilityGate::allows( $def['id'] ) ) {
            $locked = CapabilityGate::LOCKED === CapabilityGate::state( $def['id'] );
            return self::failure(
                $req,
                array(
                    'code'        => $locked ? 'endpoint_not_allowed' : 'feature_unavailable',
                    'kind'        => $locked ? 'plan' : 'unavailable',
                    'message'     => $locked ? __( 'Your plan does not include this feature.', 'davix-h2i' ) : __( 'This feature is not available right now.', 'davix-h2i' ),
                    'request_id'  => '',
                    'fatal'       => false,
                    'retryable'   => false,
                    'retry_after' => 0,
                    'hint'        => '',
                    'status'      => 0,
                )
            );
        }

        $files = self::input_files( $def, $req );
        if ( is_array( $files ) && isset( $files['error'] ) ) {
            return self::failure( $req, $files['error'] );
        }

        try {
            $params  = self::build_params( $def, $req, $files );
            $options = array( 'idempotencyKey' => self::idempotency_key( $def, $req, $files, $params ) );
            if ( $req['async'] && ! empty( $def['async'] ) ) {
                $params['async'] = true;
            }
            Logger::info( 'call ' . $def['id'], array( 'object' => $req['object_id'], 'source' => $req['source'] ) );
            try {
                $response = ClientFactory::make()->call( $def['endpoint'], $params, $options );
            } catch ( \Throwable $first ) {
                $mapped = ErrorMapper::map( $first );
                if ( empty( $params['async'] ) || ! in_array( $mapped['code'], array( 'async_not_allowed', 'async_limit_reached', 'async_requires_customer_key' ), true ) ) {
                    throw $first;
                }
                // The plan does not allow a background job right now: run it directly instead.
                unset( $params['async'] );
                $response = ClientFactory::make()->call( $def['endpoint'], $params, $options );
            }
        } catch ( \Throwable $e ) {
            $error = ErrorMapper::map( $e );
            Logger::error( 'failed ' . $def['id'], array( 'code' => $error['code'], 'request_id' => $error['request_id'] ) );
            if ( in_array( $error['kind'], array( 'plan', 'quota', 'unavailable' ), true ) ) {
                LimitsService::flush();
            }
            return self::failure( $req, $error );
        }

        if ( $response->accepted() ) {
            return array(
                'ok'             => true,
                'status'         => 'waiting_remote',
                'message'        => __( 'Processing in the background.', 'davix-h2i' ),
                'error'          => null,
                'outputs'        => array(),
                'text'           => array(),
                'applied'        => array(),
                'attachment_ids' => array(),
                'history_id'     => 0,
                'request_id'     => (string) $response->requestId,
                'remote_job_id'  => (int) $response->jobId(),
            );
        }

        return self::complete( $req, is_array( $response->data ) ? $response->data : array(), (string) $response->requestId );
    }

    /**
     * Saves the result of a finished call (sync response or finished remote job) and records it in History.
     *
     * @param array  $req
     * @param array  $data Response body (or the remote job's `result`).
     */
    public static function complete( array $req, array $data, $request_id = '' ) {
        $req = self::defaults( $req );
        $def = self::definition( $req['operation'] );
        if ( ! $def ) {
            return self::failure( $req, array( 'code' => 'unknown_operation', 'kind' => 'other', 'message' => __( 'This action is not available.', 'davix-h2i' ), 'request_id' => '', 'fatal' => false, 'retryable' => false, 'retry_after' => 0, 'hint' => '', 'status' => 0 ) );
        }
        $info    = $req['object_id'] ? Selector::info( $req['object_id'] ) : null;
        $outcome = array(
            'ok'             => true,
            'status'         => 'success',
            'message'        => '',
            'error'          => null,
            'outputs'        => array(),
            'text'           => array(),
            'applied'        => array(),
            'attachment_ids' => array(),
            'history_id'     => 0,
            'request_id'     => (string) $request_id,
            'remote_job_id'  => 0,
            'bytes_before'   => $info ? $info['size'] : 0,
            'bytes_after'    => 0,
            'data'           => array(),
        );

        $urls = isset( $data['_staged'] ) ? (array) $data['_staged'] : self::collect_files( $data );
        if ( ! empty( $req['preview'] ) ) {
            return self::preview_outcome( $def, $req, $info, $data, $urls, $outcome );
        }

        try {
            if ( 'text' === $def['result'] ) {
                $result_key      = isset( $data['result'] ) ? $data['result'] : $data;
                $outcome['text'] = TextWriter::normalize( $def['id'], $result_key );
                $problem         = ResultCheck::text( $outcome['text'] );
                if ( '' !== $problem ) {
                    return self::failure( $req, self::simple_error( 'result_invalid', $problem ), $request_id );
                }
                if ( 'text' === $def['store'] && $req['object_id'] ) {
                    if ( in_array( $req['source'], self::UNATTENDED, true ) ) {
                        // An automatic rule nobody is watching: only empty fields are filled, a person's text is never replaced.
                        $outcome['applied'] = TextWriter::apply( $def['id'], $req['object_id'], $outcome['text'] )['applied'];
                    } else {
                        // Everything else waits in Activity > Review until the person approves it.
                        $outcome['status'] = 'pending_review';
                    }
                }
                $outcome['message'] = __( 'Done.', 'davix-h2i' );
            } elseif ( 'json' === $def['result'] ) {
                $outcome['data']    = $data;
                $outcome['message'] = __( 'Done.', 'davix-h2i' );
            } else {
                if ( ! $urls && in_array( $def['store'], self::FILE_STORES, true ) && empty( $req['params']['report_only'] ) ) {
                    return self::failure( $req, self::simple_error( 'result_invalid', self::no_file_message( $def ) ), $request_id );
                } elseif ( ! $urls ) {
                    $outcome['data']    = $data;
                    $outcome['message'] = __( 'Done.', 'davix-h2i' );
                } else {
                    self::store_files( $def, $req, $info, $urls, $outcome );
                }
            }
        } catch ( \Throwable $e ) {
            return self::failure( $req, ErrorMapper::map( $e ), $request_id );
        }

        $outcome['history_id'] = self::record( $def, $req, $outcome, $info );
        do_action( 'davix_h2i_operation_finished', $outcome, $req );
        return $outcome;
    }

    /** What to say when the service finished but sent no file back (it found nothing to change, or nothing to cut out). */
    private static function no_file_message( array $def ) {
        if ( 'images.crop-photos' === $def['id'] ) {
            return __( 'No separate photos were found in this picture. This action is for a scan or a sheet that holds several photos.', 'davix-h2i' );
        }
        if ( 'images.redact-text' === $def['id'] ) {
            return __( 'No text matching your words was found, so nothing was changed. Check the words and their spelling, or lower the minimum confidence.', 'davix-h2i' );
        }
        return __( 'No file came back.', 'davix-h2i' );
    }

    // ------------------------------------------------------------ two steps: look, then save
    /** The first step: the answer, kept for the person to look at. Nothing is stored, replaced or recorded. */
    private static function preview_outcome( array $def, array $req, $info, array $data, array $urls, array $outcome ) {
        $outcome['message'] = __( 'Done.', 'davix-h2i' );
        try {
            if ( 'text' === $def['result'] ) {
                $result_key         = isset( $data['result'] ) ? $data['result'] : $data;
                $outcome['text']    = TextWriter::normalize( $def['id'], $result_key );
                $problem            = ResultCheck::text( $outcome['text'] );
                if ( '' !== $problem ) {
                    return self::failure( $req, self::simple_error( 'result_invalid', $problem ), (string) $outcome['request_id'] );
                }
                $outcome['preview'] = array( 'kind' => 'text', 'token' => '', 'files' => array(), 'current' => 'text' === $def['store'] && $req['object_id'] ? TextWriter::current( $def['id'], $req['object_id'] ) : array() );
                return $outcome;
            }
            if ( ! $urls && 'files' === $def['result'] && in_array( $def['store'], self::FILE_STORES, true ) && empty( $req['params']['report_only'] ) ) {
                return self::failure( $req, self::simple_error( 'result_invalid', self::no_file_message( $def ) ), (string) $outcome['request_id'] );
            }
            if ( 'json' === $def['result'] || ! $urls ) {
                $outcome['data']    = $data;
                $outcome['preview'] = array( 'kind' => 'data', 'token' => '', 'files' => array() );
                return $outcome;
            }
            $details = array( 'request_id' => (string) $outcome['request_id'], 'bytes_before' => $outcome['bytes_before'], 'operation' => $def['id'] );
            $staged  = Preview::stage( $urls, $req, $details, array( __CLASS__, 'guess_mime' ) );
            if ( is_wp_error( $staged ) ) {
                return self::failure( $req, self::simple_error( 'preview_failed', $staged->get_error_message() ), (string) $outcome['request_id'] );
            }
        } catch ( \Throwable $e ) {
            return self::failure( $req, ErrorMapper::map( $e ), (string) $outcome['request_id'] );
        }
        $files = array();
        foreach ( $staged['files'] as $f ) {
            $problem = ResultCheck::file( $f['path'], $f['mime'] );
            if ( '' !== $problem ) {
                Preview::discard( $staged['token'] );
                return self::failure( $req, self::simple_error( 'result_invalid', $problem ), (string) $outcome['request_id'] );
            }
            $outcome['bytes_after'] += $f['size'];
            $files[] = array_intersect_key( $f, array_flip( array( 'name', 'mime', 'size', 'url', 'width', 'height' ) ) );
        }
        // what Save will do: add a new file, or change the original (replace), or add a copy of it
        $store = $def['store'];
        $how   = ( count( $files ) > 1 || 'new' === $store || ! $info ) ? 'new' : self::output_mode( $def, $req );
        if ( 'replace' === $how && $info && count( $files ) === 1 && AttachmentWriter::extension_for( $files[0]['mime'], $files[0]['name'] ) !== AttachmentWriter::extension_for( $info['mime'], $info['filename'] ) ) {
            $how = 'copy'; // another format cannot take the place of the original
        }
        $original = null;
        if ( $info && 0 === strpos( $info['mime'], 'image/' ) ) {
            $dim      = @getimagesize( $info['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
            $original = array( 'url' => (string) wp_get_attachment_url( $info['id'] ), 'size' => $info['size'], 'width' => $dim ? (int) $dim[0] : 0, 'height' => $dim ? (int) $dim[1] : 0, 'name' => $info['filename'] );
        } elseif ( $info ) {
            $original = array( 'url' => '', 'size' => $info['size'], 'width' => 0, 'height' => 0, 'name' => $info['filename'] );
        }
        $outcome['preview'] = array( 'kind' => 'files', 'token' => $staged['token'], 'files' => $files, 'save' => $how, 'original' => $original, 'optimize' => ! empty( $def['optimize'] ) );
        return $outcome;
    }

    /**
     * The second step: stores what was looked at, exactly as the request said (replace the original or a new copy), and records it in History.
     *
     * @param string $token  from the first step
     * @param array  $over   mode, name, post_id, featured: what the person chose last
     */
    public static function commit( $token, array $over = array() ) {
        $m = Preview::load( $token );
        if ( ! $m ) {
            return self::failure( self::defaults( array() ), self::simple_error( 'preview_gone', __( 'This result is no longer kept. Run it again.', 'davix-h2i' ) ) );
        }
        $req = array_merge( $m['req'], array_intersect_key( $over, array_flip( array( 'mode', 'name', 'post_id', 'featured', 'place' ) ) ) );
        $req['preview'] = false;
        $staged         = array();
        // only some of the files were chosen: the others are not saved (they are thrown away with the rest of the preview)
        if ( isset( $over['only'] ) && is_array( $over['only'] ) ) {
            $m['files'] = array_values( array_intersect_key( $m['files'], array_flip( array_map( 'intval', $over['only'] ) ) ) );
        }
        foreach ( $m['files'] as $f ) {
            $staged[] = array_merge( (array) $f['file'], array( 'local' => $f['path'], 'filename' => $f['name'], 'mimeType' => $f['mime'] ) );
        }
        $out = self::complete( $req, array( '_staged' => $staged ), isset( $m['details']['request_id'] ) ? $m['details']['request_id'] : '' );
        if ( ! empty( $out['ok'] ) ) {
            Preview::discard( $token );
            if ( ! empty( $req['then']['operation'] ) ) {
                $next = ! empty( $out['attachment_ids'] ) ? (int) $out['attachment_ids'][0] : (int) $req['object_id'];
                $out  = array_merge( self::run( array( 'operation' => $req['then']['operation'], 'object_id' => $next, 'params' => isset( $req['then']['params'] ) ? $req['then']['params'] : array(), 'mode' => 'replace', 'source' => $req['source'] ) ), array( 'attachment_ids' => $out['attachment_ids'] ) );
            }
        }
        return $out;
    }

    /** The second step for a text result: saves the (possibly edited) text on the file and records it. */
    public static function commit_text( $operation, $object_id, array $text, $source = 'drawer' ) {
        $req = self::defaults( array( 'operation' => $operation, 'object_id' => (int) $object_id, 'source' => $source ) );
        $def = self::definition( $operation );
        if ( ! $def || 'text' !== $def['result'] || 'text' !== $def['store'] ) {
            return self::failure( $req, self::simple_error( 'unknown_operation', __( 'This action is not available.', 'davix-h2i' ) ) );
        }
        $info    = $req['object_id'] ? Selector::info( $req['object_id'] ) : null;
        $before  = TextWriter::snapshot( $operation, $req['object_id'] );
        $applied = TextWriter::apply_approved( $operation, $req['object_id'], $text );
        $changes = TextWriter::changes( $before, TextWriter::snapshot( $operation, $req['object_id'] ), $applied['applied'] );
        $failed  = array_filter( $changes, function ( $c ) {
            return ! $c['ok'];
        } );
        $outcome = array(
            'changes' => $changes,
            'ok' => ! $failed, 'status' => $failed ? 'failed' : 'success', 'message' => $failed ? __( 'Some of it was not saved. Nothing was changed for those fields.', 'davix-h2i' ) : __( 'Saved.', 'davix-h2i' ), 'error' => null, 'outputs' => array(), 'text' => $text,
            'applied' => $applied['applied'], 'attachment_ids' => array(), 'history_id' => 0, 'request_id' => '', 'remote_job_id' => 0, 'bytes_before' => 0, 'bytes_after' => 0, 'data' => array(),
        );
        $outcome['history_id'] = self::record( $def, $req, $outcome, $info );
        do_action( 'davix_h2i_operation_finished', $outcome, $req );
        return $outcome;
    }

    // ------------------------------------------------------------ storing
    private static function store_files( array $def, array $req, $info, array $urls, array &$outcome ) {
        if ( ! function_exists( 'wp_tempnam' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $store  = $def['store'];
        if ( 'custom' === $store && is_callable( isset( $def['store_handler'] ) ? $def['store_handler'] : null ) ) {
            self::store_custom( $def, $req, $info, $urls, $outcome );
            return;
        }
        $mode   = self::output_mode( $def, $req );

        // Operations that return several files, or that never touch the original, become new media items.
        $many = count( $urls ) > 1 || 'new' === $store || ! $info;

        foreach ( $urls as $index => $file ) {
            $tmp = wp_tempnam( 'davix-h2i' );
            try {
                \DavixWP\Media\ResultFetcher::fetch( $file, $tmp );
            } catch ( \Throwable $e ) {
                @unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
                throw $e;
            }
            $size = (int) filesize( $tmp );
            $name = isset( $file['filename'] ) ? $file['filename'] : ( isset( $file['originalName'] ) && $file['originalName'] ? $file['originalName'] : '' );
            $mime = self::guess_mime( $tmp, $file, $name );
            $problem = ResultCheck::file( $tmp, $mime );
            if ( '' !== $problem ) {
                @unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
                throw new \RuntimeException( $problem );
            }
            $outcome['bytes_after'] += $size;

            $entry = array(
                'filename'      => $name,
                'mime'          => $mime,
                'size'          => $size,
                'remote_file_id' => isset( $file['file_id'] ) ? (int) $file['file_id'] : 0,
            );

            if ( $many || 'new' === $store ) {
                $saved = AttachmentWriter::import(
                    $tmp,
                    array(
                        'filename'  => self::output_name( $def, $info, $name, $mime, $index ),
                        'mime'      => $mime,
                        'parent'    => $info ? (int) wp_get_post_parent_id( $info['id'] ) : (int) $req['post_id'],
                        'source_id' => $info ? $info['id'] : 0,
                        'state'     => self::state( $def, $req, $info, $size, $outcome['request_id'] ),
                    )
                );
                if ( is_wp_error( $saved ) ) {
                    @unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
                    throw new \RuntimeException( $saved->get_error_message() );
                }
                $entry['attachment_id'] = $saved['id'];
                $entry['url']           = $saved['url'];
                $outcome['attachment_ids'][] = $saved['id'];
            } else {
                $format_changes = $info && AttachmentWriter::extension_for( $mime, $name ) !== AttachmentWriter::extension_for( $info['mime'], $info['filename'] );
                if ( 'replace' === $mode && $format_changes ) {
                    $mode = 'copy';
                }
                if ( 'replace' === $mode && ! empty( $def['optimize'] ) && $info && $size >= $info['size'] ) {
                    @unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
                    $outcome['bytes_after'] = $info['size'];
                    $outcome['message']     = __( 'Already as small as it can be. The original was kept.', 'davix-h2i' );
                    $entry['skipped']       = true;
                    $entry['attachment_id'] = $info['id'];
                    $outcome['outputs'][]   = $entry;
                    $outcome['attachment_ids'][] = $info['id'];
                    $outcome['status']      = 'success';
                    continue;
                }
                if ( 'replace' === $mode ) {
                    $saved = AttachmentWriter::replace(
                        $info['id'],
                        $tmp,
                        array(
                            'filename' => $name ? $name : $info['filename'],
                            'mime'     => $mime,
                            'state'    => self::state( $def, $req, $info, $size, $outcome['request_id'] ),
                        )
                    );
                    if ( ! is_wp_error( $saved ) ) {
                        $entry['attachment_id'] = $info['id'];
                        $entry['url']           = wp_get_attachment_url( $info['id'] );
                        $outcome['attachment_ids'][] = $info['id'];
                        $entry['backup']        = \DavixWP\Media\BackupStore::has( $info['id'] );
                    }
                } else {
                    $suffix = (string) Options::get( self::settings_group( $def ) . '.output.suffix', '_optimized' );
                    $saved  = AttachmentWriter::copy( $info['id'], $tmp, $suffix, array( 'name' => $req['name'], 'mime' => $mime, 'filename' => $name, 'state' => self::state( $def, $req, $info, $size, $outcome['request_id'] ) ) );
                    if ( ! is_wp_error( $saved ) ) {
                        $entry['attachment_id'] = $saved['id'];
                        $entry['url']           = $saved['url'];
                        $outcome['attachment_ids'][] = $saved['id'];
                    }
                }
                if ( is_wp_error( $saved ) ) {
                    @unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
                    throw new \RuntimeException( $saved->get_error_message() );
                }
            }
            $outcome['outputs'][] = $entry;
        }
        if ( $req['featured'] && $req['post_id'] && $outcome['attachment_ids'] ) {
            set_post_thumbnail( (int) $req['post_id'], (int) $outcome['attachment_ids'][0] );
        }
        if ( '' === $outcome['message'] ) {
            $outcome['message'] = __( 'Done.', 'davix-h2i' );
        }
    }

    /**
     * Operations that keep their result somewhere of their own (store "custom"): the files are fetched to temporary paths and handed to the operation's
     * store_handler( array files{path,name,mime,size,file}, array req, ?array info ), which returns the output entries or throws. Nothing is added to the Media Library.
     */
    private static function store_custom( array $def, array $req, $info, array $urls, array &$outcome ) {
        if ( ! function_exists( 'wp_tempnam' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $files = array();
        try {
            foreach ( $urls as $file ) {
                $tmp = wp_tempnam( 'davix-h2i' );
                \DavixWP\Media\ResultFetcher::fetch( $file, $tmp );
                $name    = isset( $file['filename'] ) ? $file['filename'] : ( isset( $file['originalName'] ) ? $file['originalName'] : '' );
                $files[] = array( 'path' => $tmp, 'name' => (string) $name, 'mime' => self::guess_mime( $tmp, $file, $name ), 'size' => (int) filesize( $tmp ), 'file' => $file );
            }
            $entries = call_user_func( $def['store_handler'], $files, $req, $info );
        } finally {
            foreach ( $files as $f ) {
                if ( is_file( $f['path'] ) ) {
                    wp_delete_file( $f['path'] );
                }
            }
        }
        foreach ( (array) $entries as $entry ) {
            $outcome['bytes_after'] += isset( $entry['size'] ) ? (int) $entry['size'] : 0;
            $outcome['outputs'][]    = $entry;
        }
        $outcome['message'] = __( 'Done.', 'davix-h2i' );
    }

    private static function output_name( array $def, $info, $name, $mime, $index ) {
        $ext  = AttachmentWriter::extension_for( $mime, $name );
        $base = $name ? pathinfo( $name, PATHINFO_FILENAME ) : ( $info ? pathinfo( $info['filename'], PATHINFO_FILENAME ) : substr( $def['id'], (int) strrpos( $def['id'], '.' ) + 1 ) );
        return sanitize_file_name( $base . ( $index > 0 && ! $name ? '-' . ( $index + 1 ) : '' ) . '.' . $ext );
    }

    private static function state( array $def, array $req, $info, $size, $request_id ) {
        return array(
            'operation'    => $def['id'],
            'params_hash'  => StateMarker::params_hash( $req['params'] ),
            'bytes_before' => $info ? $info['size'] : 0,
            'bytes_after'  => (int) $size,
            'request_id'   => (string) $request_id,
        );
    }

    private static function output_mode( array $def, array $req ) {
        if ( in_array( $req['mode'], array( 'replace', 'copy' ), true ) ) {
            return $req['mode'];
        }
        if ( 'copy' === $def['store'] ) {
            return 'copy';
        }
        $mode = (string) Options::get( self::settings_group( $def ) . '.output.mode', 'replace' );
        return 'copy' === $mode ? 'copy' : 'replace';
    }

    private static function settings_group( array $def ) {
        return 'pdf' === $def['group'] || 'documents' === $def['group'] ? 'pdf' : ( 'render' === $def['group'] ? 'render' : 'images' );
    }

    // ------------------------------------------------------------ request
    private static function defaults( array $req ) {
        return array_merge(
            array(
                'operation'  => '',
                'object_id'  => 0,
                'object_ids' => array(),
                'extra'      => array(),
                'params'     => array(),
                'source'     => 'library',
                'user_id'    => get_current_user_id(),
                'batch_id'   => '',
                'mode'       => '',
                'async'      => false,
                'record'     => true,
                'job_id'     => 0,
                'name'       => '',
                'post_id'    => 0,
                'featured'   => false,
                'place'      => '', // where a new image is put in a post (featured, gallery); the module that knows the post type does it
                'apply'      => array(), // what to do with the text that comes back, for a rule that writes a text of a post (the module that knows posts does it)
                'then'       => array(), // an action to run on the saved result (a chip plan's second step)
                'preview'    => false, // keep the result for the person to look at; nothing is saved until commit()
                'fresh'      => false, // a deliberate retry: never answered from an earlier identical call
            ),
            $req
        );
    }

    private static function definition( $id ) {
        if ( ! Services::has( 'context' ) ) {
            return null;
        }
        return Services::get( 'context' )->operation( $id );
    }

    /**
     * @return array|array{error:array} field => list of file arrays
     */
    private static function input_files( array $def, array $req ) {
        $ids = array();
        if ( $req['object_ids'] ) {
            $ids = array_map( 'intval', (array) $req['object_ids'] );
        } elseif ( $req['object_id'] ) {
            $ids = array( (int) $req['object_id'] );
        }
        $out = array();
        if ( 'none' === $def['input'] && ! $req['extra'] ) {
            return $out;
        }
        if ( 'file' === $def['input'] && ! $ids ) {
            return array( 'error' => self::simple_error( 'missing_file', __( 'Choose a file first.', 'davix-h2i' ) ) );
        }
        if ( ! $def['multiple'] ) {
            $ids = array_slice( $ids, 0, 1 );
        }
        $max = CapabilityGate::max_file_bytes( $def['id'] );
        foreach ( $ids as $id ) {
            $info = Selector::info( $id );
            if ( ! $info || ! $info['exists'] ) {
                return array( 'error' => self::simple_error( 'missing_file', __( 'The file could not be found on this site.', 'davix-h2i' ) ) );
            }
            if ( ! Definition::accepts( $def, $info['mime'], $info['filename'] ) ) {
                $message = Definition::accepts_kind( $def, $info['mime'] ) ? FormatFit::why( $def, $info['mime'], $info['filename'] ) : __( 'This action does not work with this kind of file.', 'davix-h2i' );
                return array( 'error' => self::simple_error( 'unsupported_file', $message ) );
            }
            if ( $max > 0 && $info['size'] > $max ) {
                return array( 'error' => self::simple_error( 'file_too_large', sprintf( /* translators: %s: size */ __( 'This file is larger than your plan allows (%s).', 'davix-h2i' ), size_format( $max ) ) ) );
            }
            $out[ $def['file_field'] ][] = array( 'path' => $info['path'], 'filename' => $info['filename'] );
        }
        foreach ( (array) $req['extra'] as $field => $attachment ) {
            $info = Selector::info( (int) $attachment );
            if ( $info && $info['exists'] ) {
                $out[ $field ][] = array( 'path' => $info['path'], 'filename' => $info['filename'] );
            }
        }
        return $out;
    }

    private static function build_params( array $def, array $req, array $files ) {
        $params = array_merge( $def['defaults'], (array) $req['params'] );
        $params = apply_filters( 'davix_h2i_operation_params', $params, $def['id'], $req );
        if ( is_callable( $def['translate'] ) ) {
            $params = (array) call_user_func( $def['translate'], $params, $req );
        }
        $clean  = array();
        // Every call says which app made it; the History of the account shows it next to the result.
        if ( ! isset( $params['app'] ) && Contract::has_field( $def['endpoint'], 'app' ) ) {
            $params['app'] = (string) apply_filters( 'davix_h2i_app_name', 'Davix H2I plugin' );
        }
        $csv = isset( $def['csv'] ) ? (array) $def['csv'] : array();
        foreach ( $params as $key => $value ) {
            if ( null === $value || '' === $value || array() === $value ) {
                continue;
            }
            // Some list fields are read as a comma separated string by the service.
            if ( in_array( $key, $csv, true ) && is_array( $value ) ) {
                $value = implode( ',', array_map( 'strval', $value ) );
            }
            $clean[ $key ] = $value;
        }
        foreach ( $files as $field => $list ) {
            $multi    = true;
            $endpoint = Contract::endpoint( $def['endpoint'] );
            if ( $endpoint ) {
                foreach ( $endpoint['request']['fields'] as $f ) {
                    if ( $f['name'] === $field && isset( $f['file']['multiple'] ) ) {
                        $multi = (bool) $f['file']['multiple'];
                    }
                }
            }
            $clean[ $field ] = $multi ? $list : $list[0];
        }
        return $clean;
    }

    private static function idempotency_key( array $def, array $req, array $files, array $params ) {
        $parts = array( site_url(), $def['id'], $req['object_id'], wp_json_encode( $req['object_ids'] ), floor( time() / 600 ) );
        if ( ! empty( $req['fresh'] ) ) {
            $parts[] = wp_generate_password( 12, false );
        }
        foreach ( $files as $list ) {
            foreach ( $list as $f ) {
                $parts[] = $f['path'] . '|' . ( is_file( $f['path'] ) ? filesize( $f['path'] ) . '|' . filemtime( $f['path'] ) : '' );
            }
        }
        $copy = $params;
        foreach ( array_keys( $files ) as $field ) {
            unset( $copy[ $field ] );
        }
        $parts[] = wp_json_encode( $copy );
        return 'h2i-wp-' . substr( sha1( implode( '|', $parts ) ), 0, 40 );
    }

    /** Every `url` object in the answer, in order, de-duplicated. */
    public static function collect_files( $data ) {
        $out  = array();
        $seen = array();
        $walk = function ( $value ) use ( &$walk, &$out, &$seen ) {
            if ( ! is_array( $value ) ) {
                return;
            }
            if ( isset( $value['url'] ) && is_string( $value['url'] ) && preg_match( '#/(render|image|pdf|ai|data|documents)/[^/\\\\?]+#', $value['url'] ) ) {
                if ( ! isset( $seen[ $value['url'] ] ) ) {
                    $seen[ $value['url'] ] = true;
                    $out[]                 = $value;
                }
                return;
            }
            foreach ( $value as $child ) {
                $walk( $child );
            }
        };
        $walk( $data );
        return $out;
    }

    public static function guess_mime( $path, array $file, $name ) {
        if ( ! empty( $file['mimeType'] ) ) {
            return (string) $file['mimeType'];
        }
        $format = isset( $file['format'] ) ? strtolower( (string) $file['format'] ) : '';
        $by     = array(
            'jpeg' => 'image/jpeg', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
            'avif' => 'image/avif', 'tiff' => 'image/tiff', 'svg' => 'image/svg+xml', 'pdf' => 'application/pdf', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon',
        );
        if ( isset( $by[ $format ] ) ) {
            return $by[ $format ];
        }
        $detected = function_exists( 'mime_content_type' ) ? mime_content_type( $path ) : '';
        if ( $detected && 'application/octet-stream' !== $detected ) {
            return $detected;
        }
        return AttachmentWriter::mime_of( $path, $name );
    }

    // ------------------------------------------------------------ outcomes
    private static function simple_error( $code, $message ) {
        return array(
            'code'        => $code,
            'kind'        => 'invalid',
            'message'     => $message,
            'hint'        => '',
            'request_id'  => '',
            'status'      => 0,
            'retryable'   => false,
            'retry_after' => 0,
            'fatal'       => false,
        );
    }

    private static function failure( array $req, array $error, $request_id = '' ) {
        $outcome = array(
            'ok'             => false,
            'status'         => 'failed',
            'message'        => $error['message'],
            'error'          => $error,
            'outputs'        => array(),
            'text'           => array(),
            'applied'        => array(),
            'attachment_ids' => array(),
            'history_id'     => 0,
            'request_id'     => $request_id ? $request_id : $error['request_id'],
            'remote_job_id'  => 0,
        );
        // A retry is still pending in the queue; only final failures are written to History.
        if ( ! empty( $error['retryable'] ) && $req['job_id'] ) {
            return $outcome;
        }
        $info                  = $req['object_id'] ? Selector::info( $req['object_id'] ) : null;
        $outcome['history_id'] = self::record( array( 'id' => $req['operation'] ), $req, $outcome, $info );
        do_action( 'davix_h2i_operation_finished', $outcome, $req );
        return $outcome;
    }

    private static function record( array $def, array $req, array $outcome, $info ) {
        if ( empty( $req['record'] ) ) {
            return 0;
        }
        $ids = array();
        foreach ( $outcome['outputs'] as $o ) {
            if ( ! empty( $o['remote_file_id'] ) ) {
                $ids[] = (int) $o['remote_file_id'];
            }
        }
        $status = 'failed';
        if ( $outcome['ok'] ) {
            $status = 'pending_review' === $outcome['status'] ? 'pending_review' : 'success';
        }
        $params = (array) $req['params'];
        foreach ( $params as $k => $v ) {
            if ( is_string( $v ) && strlen( $v ) > 1500 ) {
                $params[ $k ] = substr( $v, 0, 1500 ) . '…';
            }
        }
        $result = array(
            'outputs'  => $outcome['outputs'],
            'text'     => $outcome['text'],
            'applied'  => $outcome['applied'],
            'message'  => $outcome['message'],
            'data'     => isset( $outcome['data'] ) && $outcome['data'] ? self::trim_data( $outcome['data'] ) : array(),
            'changes'  => isset( $outcome['changes'] ) ? $outcome['changes'] : array(),
        );
        if ( 'pending_review' === $status ) {
            $result['pending'] = array( 'text' => $outcome['text'] );
        }
        $row = array(
            'user_id'       => (int) $req['user_id'],
            'operation'     => $def['id'],
            'source'        => $req['source'],
            'object_id'     => (int) $req['object_id'],
            'object_title'  => $info ? $info['title'] : '',
            'status'        => $status,
            'request_id'    => (string) $outcome['request_id'],
            'file_ids'      => $ids,
            'params'        => $params,
            'result'        => $result,
            'bytes_before'  => isset( $outcome['bytes_before'] ) ? (int) $outcome['bytes_before'] : ( $info ? $info['size'] : 0 ),
            'bytes_after'   => isset( $outcome['bytes_after'] ) ? (int) $outcome['bytes_after'] : 0,
            'error_code'    => $outcome['error'] ? $outcome['error']['code'] : '',
            'error_message' => $outcome['error'] ? $outcome['error']['message'] : '',
            'batch_id'      => (string) $req['batch_id'],
        );
        return Repository::insert( $row );
    }

    private static function trim_data( $data ) {
        $json = wp_json_encode( $data );
        if ( strlen( (string) $json ) > 60000 ) {
            return array( 'truncated' => true );
        }
        return $data;
    }
}
