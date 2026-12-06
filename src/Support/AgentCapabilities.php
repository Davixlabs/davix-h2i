<?php
/**
 * Davix H2I — Agent capabilities (an internal MCP for the AI Engine's Agent).
 *
 * Davix H2I OWNS its Agent tools and registers them through the shared Davix_Agent_Kit (the canonical `davix_agent_register_capabilities` hook).
 * The plugin has no engine mode: without the AI Engine nothing here runs. With it, the Agent can do what the Davix H2I screens do: read and change
 * every setting (through the plugin's own sanitizers), see the plan and usage, run an action on files, start bulk work, manage the queue, the
 * automatic rules and the library presets, look at the history and put an original back, and troubleshoot with the debug log.
 *
 * Safety: reading is safe; changes wait for the person's Confirm; actions that change media or spend the plan's allowance (running an action,
 * bulk work, restoring, deleting) are marked dangerous. The API key is never returned and never set through the Agent; the webhook secret is
 * never returned.
 *
 * @package DavixH2I
 */

namespace DavixWP\Support;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Connection\ClientFactory;
use DavixWP\Connection\ConnectionTester;
use DavixWP\Connection\ErrorMapper;
use DavixWP\Connection\KeyStore;
use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;
use DavixWP\Core\Services;
use DavixWP\History\Repository;
use DavixWP\Jobs\Queue;
use DavixWP\Media\Recovery;
use DavixWP\Operations\Executor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AgentCapabilities {

    const PLUGIN_SLUG = 'h2i';

    public static function init() {
        if ( ! class_exists( '\Davix_Agent_Kit' ) ) {
            require_once DAVIX_H2I_DIR . 'includes/shared/agent-kit/class-davix-agent-kit.php';
        }
        \Davix_Agent_Kit::register( self::PLUGIN_SLUG, array(
            'name'       => 'Davix H2I',
            'version'    => defined( 'DAVIX_H2I_VERSION' ) ? DAVIX_H2I_VERSION : '1.0.0',
            'guide_file' => DAVIX_H2I_DIR . 'skills/davix-h2i-guide.md',
            'settings'   => array(
                'fields' => array( __CLASS__, 'fields' ),
                'get'    => array( __CLASS__, 'get_value' ),
                'update' => array( __CLASS__, 'update' ),
                'clean'  => array( __CLASS__, 'clean' ),
            ),
            'debug'      => array(
                'slug' => 'h2i',
                'set'  => array( __CLASS__, 'set_debug' ),
            ),
            'actions'    => self::actions(),
        ) );
        add_filter( 'davix_ai_builtin_skill_dirs', static function ( $packs ) {
            $packs[] = array( 'slug' => 'davix-h2i', 'label' => 'Davix H2I', 'dir' => DAVIX_H2I_DIR . 'skills' );
            return $packs;
        } );
    }

    /* ------------------------------------------------------------------ settings adapter */

    /** Never offered as a setting: the connection state, the wizard, the rules (own tools) and anything secret. */
    private static function skipped( $section, $path ) {
        if ( in_array( $section, array( 'connection', 'wizard', 'auto' ), true ) ) {
            return true;
        }
        return (bool) preg_match( '/secret|key|token|password|access\.manage/i', $path );
    }

    private static function where_of( $section, $path ) {
        if ( 'runtime' === $section ) {
            if ( 0 === strpos( $path, 'runtime.log_' ) ) {
                return array( 'Help', 'Debug Logs', 'Debug log' );
            }
            if ( preg_match( '/timeout|retries|auto_idempotency/', $path ) ) {
                return array( 'Settings', 'Performance', 'Requests' );
            }
            if ( preg_match( '/background|batch|remote_jobs/', $path ) ) {
                return array( 'Settings', 'Performance', 'Background work' );
            }
            return array( 'Settings', 'Privacy & data', 'History, access and clean-up' );
        }
        $map = array(
            'images'   => array( 'Automatic', 'Images', 'Where the result goes' ),
            'pdf'      => array( 'Automatic', 'PDFs', 'Where the result goes' ),
            'render'   => array( 'Library', 'Templates', 'Pictures and PDFs made from pages' ),
            'delivery' => array( 'Settings', 'Modern formats', 'WebP / AVIF for visitors' ),
            'notify'   => array( 'Settings', 'Notifications', 'Emails and webhook' ),
            'ai'       => array( 'AI', 'Settings', 'Language and style' ),
        );
        return isset( $map[ $section ] ) ? $map[ $section ] : array( 'Settings', $section, '' );
    }

    /** Known limits and text, so the Agent is told what the screens tell the person. */
    private static function meta() {
        return array(
            'runtime.timeout'             => array( 'Timeout (seconds)', 'How long to wait for one answer. Large files and AI can take longer.', 'number', 5, 300 ),
            'runtime.retries'             => array( 'Retries', 'Only temporary problems are retried, and never twice for the same file.', 'number', 0, 5 ),
            'runtime.auto_idempotency'    => array( 'Protect against double charges', 'Sends a unique request key so a repeated request is never counted twice.' ),
            'runtime.background'          => array( 'Run in the background by default', 'The default for the "Run in the background" switch on action screens.' ),
            'runtime.batch'               => array( 'Jobs per minute', 'How many queued files are handled each time the queue runs.', 'number', 1, 200 ),
            'runtime.remote_jobs'         => array( 'Let Davix H2I process large jobs in the cloud', 'Uses the plan\'s background jobs when it includes them.' ),
            'runtime.history_enabled'     => array( 'Keep a history of actions', '' ),
            'runtime.history_retention'   => array( 'Keep history for (days)', '0 keeps it until it is cleared.', 'number', 0, 3650 ),
            'runtime.jobs_retention'      => array( 'Keep finished jobs for (days)', '', 'number', 1, 365 ),
            'runtime.keep_originals'      => array( 'Keep the original of a changed file for', 'After a change the original stays for this long and History can put it back. After that it is deleted.', 'number', 1, 999 ),
            'runtime.keep_originals_unit' => array( 'Unit of that time', '', 'select', array( 'minutes' => 'Minutes', 'hours' => 'Hours' ) ),
            'runtime.access.use'          => array( 'Who can use the plugin', 'Connection and settings always need an administrator.', 'select', array( 'upload_files' => 'Anyone who can upload files', 'edit_posts' => 'Anyone who can edit posts', 'publish_posts' => 'Anyone who can publish posts', 'manage_options' => 'Administrators only' ) ),
            'runtime.upgrade_badges'      => array( 'Show "Upgrade" on features outside the plan', '' ),
            'runtime.uninstall_cleanup'   => array( 'Remove all plugin data when the plugin is deleted', 'Settings, history, jobs and backups. Media files are never deleted.' ),
            'runtime.log_enabled'         => array( 'Enable Davix H2I debug mode', 'Writes the details of every call, job and rule to the debug log.' ),
            'runtime.log_max_kb'          => array( 'Largest size of the debug log (KB)', '', 'number', 32, 4096 ),
            'images.output.mode'          => array( 'Result of image actions', 'copy keeps the original and adds a new file; replace changes the original (it stays recoverable for a short time).', 'select', array( 'copy' => 'Add a copy', 'replace' => 'Replace the original' ) ),
            'pdf.output.mode'             => array( 'Result of PDF actions', 'copy keeps the original; replace changes it.', 'select', array( 'copy' => 'Add a copy', 'replace' => 'Replace the original' ) ),
            'render.output.mode'          => array( 'Result of rendered pictures and PDFs', '', 'select', array( 'copy' => 'Add a copy', 'replace' => 'Replace the original' ) ),
            'delivery.serve'              => array( 'Serve WebP / AVIF to visitors', 'Browsers that understand them get the smaller copy automatically.' ),
            'delivery.formats'            => array( 'Modern formats to make', 'A list: avif, webp (avif is smaller).', 'list', array( 'avif', 'webp' ) ),
            'delivery.quality'            => array( 'Quality of the modern copies', '', 'number', 40, 95 ),
            'notify.email.on'             => array( 'Send emails about important events', '' ),
            'notify.email.to'             => array( 'Send them to', 'An email address.' ),
            'notify.usage.threshold'      => array( 'Warn when this share of the allowance is used (%)', '', 'number', 1, 100 ),
            'notify.webhook.events'       => array( 'Events sent to the webhook', 'A list of: usage, paused, bulk_done, job_failed.', 'list', array( 'usage', 'paused', 'bulk_done', 'job_failed' ) ),
        );
    }

    private static function flatten( array $a, $prefix ) {
        $out = array();
        foreach ( $a as $k => $v ) {
            $path = $prefix . '.' . $k;
            if ( is_array( $v ) && $v && array_keys( $v ) !== range( 0, count( $v ) - 1 ) ) {
                $out = array_merge( $out, self::flatten( $v, $path ) );
            } else {
                $out[ $path ] = $v;
            }
        }
        return $out;
    }

    public static function fields() {
        $meta = self::meta();
        $out  = array();
        foreach ( Options::sections() as $section ) {
            foreach ( self::flatten( Options::defaults( $section ), $section ) as $path => $default ) {
                if ( self::skipped( $section, $path ) ) {
                    continue;
                }
                if ( is_array( $default ) && ! isset( $meta[ $path ] ) ) {
                    continue; // an unknown list or empty group: not safe to edit blind.
                }
                $m     = isset( $meta[ $path ] ) ? $meta[ $path ] : array();
                $where = self::where_of( $section, $path );
                $type  = is_bool( $default ) ? 'toggle' : ( is_int( $default ) || is_float( $default ) ? 'number' : 'text' );
                if ( isset( $m[2] ) ) {
                    $type = 'list' === $m[2] ? 'text' : $m[2];
                }
                $row = array(
                    'key'      => $path,
                    'label'    => isset( $m[0] ) ? $m[0] : ucfirst( str_replace( array( '.', '_' ), array( ': ', ' ' ), $path ) ),
                    'type'     => $type,
                    'tab'      => $where[0],
                    'subtab'   => $where[1],
                    'card'     => $where[2],
                    'default'  => is_array( $default ) ? implode( ', ', $default ) : ( is_bool( $default ) ? ( $default ? '1' : '0' ) : $default ),
                    'desc'     => isset( $m[1] ) ? $m[1] : '',
                    'section'  => $section,
                    'is_list'  => isset( $m[2] ) && 'list' === $m[2],
                    'secret'   => 'notify.webhook.url' === $path,
                );
                if ( 'number' === $type && isset( $m[3], $m[4] ) ) {
                    $row['min'] = $m[3];
                    $row['max'] = $m[4];
                }
                if ( 'select' === $type && isset( $m[3] ) ) {
                    $row['options'] = $m[3];
                }
                $out[] = $row;
            }
        }
        return $out;
    }

    public static function get_value( $path ) {
        $v = Options::get( $path );
        if ( is_bool( $v ) ) {
            return $v ? '1' : '0';
        }
        return is_array( $v ) ? implode( ', ', $v ) : $v;
    }

    /** One value through the plugin's own sanitizer: what the section would really keep. */
    public static function clean( $f, $value ) {
        $path = $f['key'];
        if ( ! empty( $f['is_list'] ) ) {
            $value = array_values( array_filter( array_map( 'trim', is_array( $value ) ? $value : explode( ',', (string) $value ) ), 'strlen' ) );
        } elseif ( 'notify.email.to' === $path ) {
            $value = sanitize_email( (string) $value );
            if ( '' === $value ) {
                return new \WP_Error( 'h2i_email', 'That is not a valid email address.' );
            }
        } elseif ( 'notify.webhook.url' === $path ) {
            $value = esc_url_raw( (string) $value );
            if ( '' !== $value && 0 !== strpos( $value, 'https://' ) ) {
                return new \WP_Error( 'h2i_url', 'The webhook address must start with https://.' );
            }
        }
        $kept = self::sanitized_value( $path, $value );
        return is_array( $kept ) ? implode( ', ', $kept ) : $kept;
    }

    private static function nest( $path, $value ) {
        $parts = explode( '.', $path );
        array_shift( $parts );
        $arr = $value;
        foreach ( array_reverse( $parts ) as $p ) {
            $arr = array( $p => $arr );
        }
        return $arr;
    }

    private static function sanitized_value( $path, $value ) {
        $section = explode( '.', $path )[0];
        $merged  = Options::merge( Options::section( $section ), self::nest( $path, $value ) );
        $clean   = Options::sanitize( $section, $merged );
        $v       = $clean;
        foreach ( array_slice( explode( '.', $path ), 1 ) as $p ) {
            $v = is_array( $v ) && array_key_exists( $p, $v ) ? $v[ $p ] : null;
        }
        return $v;
    }

    public static function update( array $changes ) {
        $by = array();
        foreach ( self::fields() as $f ) {
            if ( ! array_key_exists( $f['key'], $changes ) ) {
                continue;
            }
            $value = $changes[ $f['key'] ];
            if ( 'toggle' === $f['type'] ) {
                $value = '1' === (string) $value;
            } elseif ( ! empty( $f['is_list'] ) ) {
                $value = array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ), 'strlen' ) );
            }
            $by[ $f['section'] ][] = self::nest( $f['key'], $value );
        }
        foreach ( $by as $section => $parts ) {
            $merged = array();
            foreach ( $parts as $p ) {
                $merged = Options::merge( $merged, $p );
            }
            Options::update( $section, $merged );
        }
        Logger::info( 'settings saved by the Agent', array( 'sections' => implode( ',', array_keys( $by ) ) ) );
        return array();
    }

    public static function set_debug( $on ) {
        Options::update( 'runtime', array( 'log_enabled' => (bool) $on ) );
        return true;
    }

    /* ------------------------------------------------------------------ helpers */

    public static function ok( $extra = array() ) {
        return array_merge( array( 'status' => 'success' ), $extra );
    }

    public static function err( $m ) {
        return array( 'status' => 'error', 'error' => $m );
    }

    private static function job_view( array $j ) {
        return array_intersect_key( $j, array_flip( array( 'id', 'batch_id', 'object_id', 'operation', 'source', 'status', 'attempts', 'error_code', 'error_message', 'created_at', 'updated_at' ) ) );
    }

    private static function history_view( array $h ) {
        return array_intersect_key( $h, array_flip( array( 'id', 'created_at', 'operation', 'source', 'object_id', 'object_title', 'status', 'bytes_before', 'bytes_after', 'error_code', 'error_message', 'batch_id' ) ) );
    }

    private static function context() {
        return Services::has( 'context' ) ? Services::get( 'context' ) : null;
    }

    private static function call_service( $id, array $params = array() ) {
        try {
            return array( 'ok' => true, 'data' => ClientFactory::make()->call( $id, $params )->data );
        } catch ( \Throwable $e ) {
            $m = ErrorMapper::map( $e );
            return array( 'ok' => false, 'message' => $m['message'], 'code' => $m['code'] );
        }
    }

    /** Runs one of the plugin's own REST routes inside WordPress (same code, same permission check as the screen). */
    private static function rest_call( $method, $route, array $params = array() ) {
        $req = new \WP_REST_Request( $method, '/' . \DavixWP\Rest\Api::NAMESPACE_V2 . $route );
        foreach ( $params as $k => $v ) {
            $req->set_param( $k, $v );
        }
        $res  = rest_do_request( $req );
        $data = $res->get_data();
        if ( $res->is_error() ) {
            return self::err( is_array( $data ) && isset( $data['message'] ) ? $data['message'] : 'The request failed.' );
        }
        if ( is_array( $data ) && array_key_exists( 'ok', $data ) && false === $data['ok'] ) {
            return self::err( isset( $data['message'] ) ? $data['message'] : 'The service refused the request.' );
        }
        return self::ok( array( 'result' => is_array( $data ) && isset( $data['data'] ) ? $data['data'] : $data ) );
    }

    /* ------------------------------------------------------------------ the plugin's own actions */

    private static function actions() {
        return array_merge( self::base_actions(), self::own_actions(), (array) apply_filters( 'davix_h2i_agent_actions', array() ) );
    }

    private static function base_actions() {
        return array(
            'get_status'            => array(
                'label'       => 'Get H2I Status',
                'description' => 'Show whether Davix H2I is connected, the plan name, how many jobs are queued, running or failed, whether the queue is paused, whether background work is on, and the last history numbers. Read only. The API key is never shown.',
                'callback'    => array( __CLASS__, 'get_status' ),
            ),
            'test_connection'       => array(
                'label'       => 'Test H2I Connection',
                'description' => 'Check that the saved API key works and show the plan. Read only (the key is never shown). The person enters or changes the key in Account > Connection.',
                'callback'    => static function () {
                    $r = ConnectionTester::test();
                    return array( 'status' => ! empty( $r['ok'] ) ? 'success' : 'error', 'connected' => ! empty( $r['ok'] ), 'plan' => isset( $r['plan'] ) ? $r['plan'] : '', 'message' => isset( $r['message'] ) ? $r['message'] : '', 'code' => isset( $r['code'] ) ? $r['code'] : '' );
                },
            ),
            'get_usage'             => array(
                'label'       => 'Get H2I Plan And Usage',
                'description' => 'Show the plan limits and how much of the allowance is used (as the service reports it) and the totals of the local history. Read only.',
                'schema'      => array( 'refresh' => array( 'type' => 'boolean', 'description' => 'true asks the service again instead of using the saved answer.' ) ),
                'callback'    => static function ( $input = null ) {
                    $s = LimitsService::snapshot( ! empty( $input['refresh'] ) );
                    return self::ok( array( 'limits' => $s['limits'], 'ai' => $s['ai'], 'fetched_at' => $s['fetched_at'] ? gmdate( 'Y-m-d H:i:s', $s['fetched_at'] ) . ' UTC' : '', 'service_error' => $s['error'], 'history' => Repository::stats() ) );
                },
            ),
            'list_operations'       => array(
                'label'       => 'List H2I Operations',
                'description' => 'List the actions Davix H2I can run on files (optimize, convert, resize, watermark, alt text, PDF tools ...) with their id, group and whether the plan allows them. Use the id with run_operation. Read only.',
                'schema'      => array( 'group' => array( 'type' => 'string', 'description' => 'Only this group: images, ai, pdfs, render, documents ...' ) ),
                'callback'    => static function ( $input = null ) {
                    $c = self::context();
                    if ( ! $c ) {
                        return self::err( 'Davix H2I is not ready.' );
                    }
                    $g   = isset( $input['group'] ) ? sanitize_key( $input['group'] ) : '';
                    $out = array();
                    foreach ( $c->operations() as $id => $d ) {
                        if ( ! empty( $d['hidden'] ) || ( '' !== $g && 0 !== strpos( $id, $g ) && ( ! isset( $d['group'] ) || $g !== $d['group'] ) ) ) {
                            continue;
                        }
                        $out[] = array( 'id' => $id, 'label' => $d['label'], 'group' => $d['group'], 'result' => $d['result'], 'store' => $d['store'], 'plan_allows' => CapabilityGate::allows( $id ) );
                    }
                    return self::ok( array( 'count' => count( $out ), 'operations' => $out ) );
                },
            ),
            'run_operation'         => array(
                'label'       => 'Run An H2I Operation On Files',
                'description' => 'Run one action (see list_operations) on up to 10 media-library files now. It uses the plan\'s allowance and changes media: with mode "copy" (default) the original stays and a new file is added; with "replace" the original is changed (History can put it back for a short time). Tell the person the action, the files and the mode and wait for their confirmation. For many files use start_bulk_plan.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array(
                    'operation' => array( 'type' => 'string', 'description' => 'The operation id, e.g. images.optimize or ai.content.alt-text.' ),
                    'object_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Media library attachment ids (1 to 10).' ),
                    'params'    => array( 'type' => 'object', 'description' => 'The operation\'s own options, e.g. {"quality":80}. Leave empty for the defaults.', 'properties' => new \stdClass() ),
                    'mode'      => array( 'type' => 'string', 'description' => 'copy (default) or replace.' ),
                ),
                'required'    => array( 'operation', 'object_ids' ),
                'callback'    => static function ( $input = null ) {
                    $c   = self::context();
                    $op  = isset( $input['operation'] ) ? preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) $input['operation'] ) : '';
                    $ids = isset( $input['object_ids'] ) ? array_slice( array_values( array_filter( array_map( 'absint', (array) $input['object_ids'] ) ) ), 0, 10 ) : array();
                    if ( ! $c || ! $c->operation( $op ) ) {
                        return self::err( 'Unknown operation. Use list_operations.' );
                    }
                    if ( ! $ids ) {
                        return self::err( 'Give 1 to 10 media-library ids in object_ids.' );
                    }
                    $mode = isset( $input['mode'] ) && 'replace' === $input['mode'] ? 'replace' : 'copy';
                    @set_time_limit( 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,Squiz.PHP.DiscouragedFunctions.Discouraged
                    $results = array();
                    foreach ( $ids as $id ) {
                        $r         = Executor::run( array( 'operation' => $op, 'object_id' => $id, 'params' => isset( $input['params'] ) && is_array( $input['params'] ) ? $input['params'] : array(), 'mode' => $mode, 'source' => 'agent' ) );
                        $results[] = array( 'object_id' => $id, 'ok' => ! empty( $r['ok'] ), 'status' => isset( $r['status'] ) ? $r['status'] : '', 'message' => isset( $r['message'] ) ? $r['message'] : '', 'history_id' => isset( $r['history_id'] ) ? (int) $r['history_id'] : 0, 'attachment_ids' => isset( $r['attachment_ids'] ) ? $r['attachment_ids'] : array(), 'error' => ! empty( $r['error'] ) && is_array( $r['error'] ) ? ( isset( $r['error']['message'] ) ? $r['error']['message'] : '' ) : '' );
                    }
                    return self::ok( array( 'mode' => $mode, 'results' => $results ) );
                },
            ),
            'list_queue'            => array(
                'label'       => 'List H2I Background Jobs',
                'description' => 'List the background jobs (newest first) with their state, and the totals per state, and whether the queue is paused and why. Filter by state (queued, running, waiting_remote, done, failed, cancelled), group or a word. Read only.',
                'schema'      => array(
                    'status' => array( 'type' => 'string' ),
                    'group'  => array( 'type' => 'string', 'description' => 'images, ai, pdfs ...' ),
                    'search' => array( 'type' => 'string' ),
                    'limit'  => array( 'type' => 'integer', 'description' => 'Default 25, at most 100.' ),
                ),
                'callback'    => static function ( $input = null ) {
                    $f = array();
                    foreach ( array( 'status', 'group', 'search' ) as $k ) {
                        if ( ! empty( $input[ $k ] ) ) {
                            $f[ $k ] = sanitize_text_field( (string) $input[ $k ] );
                        }
                    }
                    $q = Queue::query( $f, 1, isset( $input['limit'] ) ? max( 1, min( 100, (int) $input['limit'] ) ) : 25 );
                    $p = Queue::paused();
                    return self::ok( array( 'counts' => Queue::counts(), 'paused' => $p ? array( 'reason' => $p['reason'], 'since' => gmdate( 'Y-m-d H:i:s', (int) $p['at'] ) . ' UTC' ) : null, 'total_matching' => (int) $q['total'], 'jobs' => array_map( array( __CLASS__, 'job_view' ), $q['items'] ) ) );
                },
            ),
            'pause_queue'           => array(
                'label'       => 'Pause The H2I Queue',
                'description' => 'Stop the background queue from starting new jobs (for an hour by default). Jobs that wait stay waiting. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array( 'minutes' => array( 'type' => 'integer', 'description' => 'How long (default 60, at most 1440).' ) ),
                'callback'    => static function ( $input = null ) {
                    Queue::pause( 'manual', 60 * ( isset( $input['minutes'] ) ? max( 1, min( 1440, (int) $input['minutes'] ) ) : 60 ) );
                    return self::ok();
                },
            ),
            'resume_queue'          => array(
                'label'       => 'Resume The H2I Queue',
                'description' => 'Let the paused background queue work again. Needs the person\'s confirmation.',
                'type'        => 'write',
                'callback'    => static function () {
                    Queue::resume();
                    Queue::kick();
                    return self::ok();
                },
            ),
            'retry_failed_jobs'     => array(
                'label'       => 'Retry Failed H2I Jobs',
                'description' => 'Put the failed jobs (all, or one batch) back in the queue. Check the reason first with list_queue or the debug log. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array( 'batch_id' => array( 'type' => 'string' ) ),
                'callback'    => static function ( $input = null ) {
                    return self::ok( array( 'jobs_requeued' => (int) Queue::retry_failed( isset( $input['batch_id'] ) ? sanitize_text_field( $input['batch_id'] ) : '' ) ) );
                },
            ),
            'cancel_queued_jobs'    => array(
                'label'       => 'Cancel Waiting H2I Jobs',
                'description' => 'Cancel jobs that have not started: one job (job_id) or a whole batch (batch_id). Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array( 'job_id' => array( 'type' => 'integer' ), 'batch_id' => array( 'type' => 'string' ) ),
                'callback'    => static function ( $input = null ) {
                    if ( ! empty( $input['job_id'] ) ) {
                        return self::ok( array( 'cancelled' => (int) Queue::cancel( absint( $input['job_id'] ) ) ) );
                    }
                    if ( ! empty( $input['batch_id'] ) ) {
                        return self::ok( array( 'cancelled' => (int) Queue::cancel_batch( sanitize_text_field( $input['batch_id'] ) ) ) );
                    }
                    return self::err( 'Give a job_id or a batch_id.' );
                },
            ),
            'clear_finished_jobs'   => array(
                'label'       => 'Clear Finished H2I Jobs',
                'description' => 'Delete the finished, failed and cancelled jobs from the list (waiting and running jobs stay). The history is not touched. Cannot be undone. Needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'callback'    => static function () {
                    return self::ok( array( 'jobs_removed' => (int) Queue::clear_finished() ) );
                },
            ),
            'list_history'          => array(
                'label'       => 'List H2I History',
                'description' => 'List what Davix H2I did (newest first): the action, the file, the result, the bytes saved, errors. Filter by action, group, state (success, failed, pending_review, restored), file id, source or a word. Read only.',
                'schema'      => array(
                    'operation' => array( 'type' => 'string' ),
                    'group'     => array( 'type' => 'string' ),
                    'status'    => array( 'type' => 'string' ),
                    'object_id' => array( 'type' => 'integer' ),
                    'source'    => array( 'type' => 'string' ),
                    'search'    => array( 'type' => 'string' ),
                    'limit'     => array( 'type' => 'integer', 'description' => 'Default 25, at most 100.' ),
                ),
                'callback'    => static function ( $input = null ) {
                    $f = array();
                    foreach ( array( 'operation', 'group', 'status', 'source', 'search' ) as $k ) {
                        if ( ! empty( $input[ $k ] ) ) {
                            $f[ $k ] = sanitize_text_field( (string) $input[ $k ] );
                        }
                    }
                    if ( ! empty( $input['object_id'] ) ) {
                        $f['object_id'] = absint( $input['object_id'] );
                    }
                    $q = Repository::query( $f, 1, isset( $input['limit'] ) ? max( 1, min( 100, (int) $input['limit'] ) ) : 25 );
                    return self::ok( array( 'stats' => Repository::stats( $f ), 'total_matching' => (int) $q['total'], 'entries' => array_map( array( __CLASS__, 'history_view' ), $q['items'] ) ) );
                },
            ),
            'restore_original'      => array(
                'label'       => 'Put An Original Back',
                'description' => 'Undo one history entry: put the original file (or text) back, if it is still kept (the settings say for how long). Needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array( 'history_id' => array( 'type' => 'integer' ) ),
                'required'    => array( 'history_id' ),
                'callback'    => static function ( $input = null ) {
                    $row = Repository::find( isset( $input['history_id'] ) ? absint( $input['history_id'] ) : 0 );
                    if ( ! $row || ! $row['object_id'] ) {
                        return self::err( 'No history entry has that id. Use list_history.' );
                    }
                    if ( ! Recovery::restore( $row ) ) {
                        return self::err( 'This cannot be recovered: the original is kept for ' . Recovery::window_label() . ' after a change, and that time has passed.' );
                    }
                    Repository::update( $row['id'], array( 'status' => 'restored' ) );
                    return self::ok( array( 'restored' => (int) $row['object_id'] ) );
                },
            ),
            'list_auto_rules'       => array(
                'label'       => 'List H2I Automatic Rules',
                'description' => 'List the automatic rules ("when a new file is uploaded or a post is published, run this action") and the actions a rule can use. Read only.',
                'callback'    => static function () {
                    $actions = array();
                    $c       = self::context();
                    if ( $c ) {
                        foreach ( $c->auto_actions() as $id => $a ) {
                            $actions[] = array( 'action' => $id, 'label' => isset( $a['label'] ) ? $a['label'] : $id, 'trigger' => isset( $a['trigger'] ) ? $a['trigger'] : '' );
                        }
                    }
                    return self::ok( array( 'rules' => AutoRules::rules(), 'available_actions' => $actions ) );
                },
            ),
            'add_auto_rule'         => array(
                'label'       => 'Add An H2I Automatic Rule',
                'description' => 'Add a rule that runs an action by itself on every new upload (or published post). It uses the plan\'s allowance from then on, so show the person the action, the file types and the mode and wait for their confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array(
                    'action'  => array( 'type' => 'string', 'description' => 'An action id from list_auto_rules.' ),
                    'types'   => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Mime types such as image/jpeg, or post types for posts.' ),
                    'min_kb'  => array( 'type' => 'integer', 'description' => 'Only files bigger than this many KB.' ),
                    'mode'    => array( 'type' => 'string', 'description' => 'copy, replace or empty for the setting.' ),
                    'params'  => array( 'type' => 'object', 'description' => 'The action\'s own options.', 'properties' => new \stdClass() ),
                    'enabled' => array( 'type' => 'boolean' ),
                    'from'    => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Where the file must come from: media_library, editor, product, elementor, bricks, builder, customizer, frontend, rest, import, cli, other. Empty: anywhere.' ),
                    'from_types' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'For files from an editor, builder or product page: only these content types (post, page, product ...).' ),
                    'only'    => array( 'type' => 'object', 'description' => 'More conditions: max_kb, min_w, max_w, min_h, max_h, shape (landscape, portrait, square), name_has, name_not, roles.', 'properties' => new \stdClass() ),
                    'stop'    => array( 'type' => 'boolean', 'description' => 'When this rule applies to a file, the rules after it do not run for that file.' ),
                    'recipe'  => array( 'type' => 'string', 'description' => 'The id of a saved recipe (list_recipes): the rule then does what the recipe says.' ),
                ),
                'required'    => array( 'action' ),
                'callback'    => static function ( $input = null ) {
                    $rules   = AutoRules::rules();
                    $new     = array(
                        'action'  => isset( $input['action'] ) ? (string) $input['action'] : '',
                        'types'   => isset( $input['types'] ) ? (array) $input['types'] : array(),
                        'min_kb'  => isset( $input['min_kb'] ) ? (int) $input['min_kb'] : 0,
                        'mode'    => isset( $input['mode'] ) ? (string) $input['mode'] : '',
                        'params'  => isset( $input['params'] ) && is_array( $input['params'] ) ? $input['params'] : array(),
                        'enabled' => ! isset( $input['enabled'] ) || ! empty( $input['enabled'] ),
                        'origin'  => 'agent',
                        'from'       => isset( $input['from'] ) ? (array) $input['from'] : array(),
                        'from_types' => isset( $input['from_types'] ) ? (array) $input['from_types'] : array(),
                        'only'       => isset( $input['only'] ) && is_array( $input['only'] ) ? $input['only'] : array(),
                        'stop'       => ! empty( $input['stop'] ),
                        'recipe'     => isset( $input['recipe'] ) ? sanitize_key( $input['recipe'] ) : '',
                    );
                    if ( ! in_array( $new['action'], AutoRules::action_ids(), true ) ) {
                        return self::err( 'Unknown action. Use list_auto_rules.' );
                    }
                    $rules[] = $new;
                    $saved   = AutoRules::save( $rules );
                    return self::ok( array( 'rules_now' => count( $saved ), 'added' => end( $saved ) ) );
                },
            ),
            'set_auto_rule_enabled' => array(
                'label'       => 'Switch An H2I Automatic Rule On Or Off',
                'description' => 'Switch one automatic rule on or off. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array( 'id' => array( 'type' => 'string' ), 'enabled' => array( 'type' => 'boolean' ) ),
                'required'    => array( 'id', 'enabled' ),
                'callback'    => static function ( $input = null ) {
                    $id    = isset( $input['id'] ) ? sanitize_key( $input['id'] ) : '';
                    $found = false;
                    $rules = AutoRules::rules();
                    foreach ( $rules as $i => $r ) {
                        if ( $r['id'] === $id ) {
                            $rules[ $i ]['enabled'] = ! empty( $input['enabled'] );
                            $found                  = true;
                        }
                    }
                    if ( ! $found ) {
                        return self::err( 'No rule has that id. Use list_auto_rules.' );
                    }
                    AutoRules::save( $rules );
                    return self::ok( array( 'id' => $id, 'enabled' => ! empty( $input['enabled'] ) ) );
                },
            ),
            'delete_auto_rule'      => array(
                'label'       => 'Delete An H2I Automatic Rule',
                'description' => 'Delete one automatic rule. Cannot be undone (the rule must be made again). Needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array( 'id' => array( 'type' => 'string' ) ),
                'required'    => array( 'id' ),
                'callback'    => static function ( $input = null ) {
                    $id    = isset( $input['id'] ) ? sanitize_key( $input['id'] ) : '';
                    $rules = AutoRules::rules();
                    $keep  = array_values( array_filter( $rules, static function ( $r ) use ( $id ) {
                        return $r['id'] !== $id;
                    } ) );
                    if ( count( $keep ) === count( $rules ) ) {
                        return self::err( 'No rule has that id. Use list_auto_rules.' );
                    }
                    AutoRules::save( $keep );
                    return self::ok( array( 'deleted' => $id ) );
                },
            ),
            'list_library_presets'  => array(
                'label'       => 'List H2I Library Presets',
                'description' => 'List the saved presets (a named set of options for an action) from the Davix H2I account. Needs a working connection. Read only.',
                'callback'    => static function () {
                    $r = self::call_service( 'presets' );
                    return $r['ok'] ? self::ok( array( 'presets' => $r['data'] ) ) : self::err( $r['message'] );
                },
            ),
            'save_library_preset'   => array(
                'label'       => 'Save An H2I Library Preset',
                'description' => 'Create a preset (a name, the operation id it is for and its options) in the Davix H2I account. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array(
                    'name'       => array( 'type' => 'string' ),
                    'endpoint'   => array( 'type' => 'string', 'description' => 'The operation id, e.g. images.optimize.' ),
                    'parameters' => array( 'type' => 'object', 'properties' => new \stdClass() ),
                ),
                'required'    => array( 'name', 'endpoint' ),
                'callback'    => static function ( $input = null ) {
                    $r = self::call_service( 'presets.post', array( 'name' => sanitize_text_field( isset( $input['name'] ) ? $input['name'] : '' ), 'endpoint' => sanitize_text_field( isset( $input['endpoint'] ) ? $input['endpoint'] : '' ), 'parameters' => (object) ( isset( $input['parameters'] ) && is_array( $input['parameters'] ) ? $input['parameters'] : array() ) ) );
                    return $r['ok'] ? self::ok( array( 'preset' => $r['data'] ) ) : self::err( $r['message'] );
                },
            ),
            'delete_library_preset' => array(
                'label'       => 'Delete An H2I Library Preset',
                'description' => 'Delete one preset from the Davix H2I account. Cannot be undone. Needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array( 'id' => array( 'type' => 'string' ) ),
                'required'    => array( 'id' ),
                'callback'    => static function ( $input = null ) {
                    $r = self::call_service( 'presets.{id}.delete', array( 'id' => preg_replace( '/[^A-Za-z0-9_\-]/', '', isset( $input['id'] ) ? (string) $input['id'] : '' ) ) );
                    return $r['ok'] ? self::ok() : self::err( $r['message'] );
                },
            ),
            'list_library_templates' => array(
                'label'       => 'List H2I Library Templates',
                'description' => 'List the HTML templates saved in the Davix H2I account (id, name, description, variables) used for pictures and PDFs made from HTML. Needs a working connection. Read only.',
                'callback'    => static function () {
                    return self::rest_call( 'GET', '/library/templates' );
                },
            ),
            'get_library_template'  => array(
                'label'       => 'Get One H2I Library Template',
                'description' => 'Read one template with its HTML, CSS and variables. Read only.',
                'schema'      => array( 'id' => array( 'type' => 'string' ) ),
                'required'    => array( 'id' ),
                'callback'    => static function ( $input = null ) {
                    return self::rest_call( 'GET', '/library/templates/' . preg_replace( '/[^A-Za-z0-9_\-]/', '', isset( $input['id'] ) ? (string) $input['id'] : '' ) );
                },
            ),
            'save_library_template' => array(
                'label'       => 'Save An H2I Library Template',
                'description' => 'Create a template (no id) or replace one (with its id) in the Davix H2I account: name, HTML, CSS, optional description and variables (use {name} for a variable in the HTML). Show the person the HTML first. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array(
                    'id'          => array( 'type' => 'string', 'description' => 'Leave out to create.' ),
                    'name'        => array( 'type' => 'string' ),
                    'html'        => array( 'type' => 'string' ),
                    'css'         => array( 'type' => 'string' ),
                    'description' => array( 'type' => 'string' ),
                    'variables'   => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => new \stdClass() ) ),
                ),
                'required'    => array( 'name', 'html' ),
                'callback'    => static function ( $input = null ) {
                    $id   = isset( $input['id'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $input['id'] ) : '';
                    $body = array_intersect_key( (array) $input, array_flip( array( 'name', 'html', 'css', 'description', 'variables' ) ) );
                    return self::rest_call( $id ? 'PUT' : 'POST', $id ? '/library/templates/' . $id : '/library/templates', $body );
                },
            ),
            'use_library_template'  => array(
                'label'       => 'Use A Library Template For Rendering',
                'description' => 'Make one template the HTML and CSS that the Render settings use (Library > Templates > Use). It replaces the current render HTML and CSS. Needs the person\'s confirmation.',
                'type'        => 'write',
                'schema'      => array( 'id' => array( 'type' => 'string' ) ),
                'required'    => array( 'id' ),
                'callback'    => static function ( $input = null ) {
                    return self::rest_call( 'POST', '/library/templates/' . preg_replace( '/[^A-Za-z0-9_\-]/', '', isset( $input['id'] ) ? (string) $input['id'] : '' ) . '/use' );
                },
            ),
            'delete_library_template' => array(
                'label'       => 'Delete An H2I Library Template',
                'description' => 'Delete one template from the Davix H2I account. Cannot be undone. Needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array( 'id' => array( 'type' => 'string' ) ),
                'required'    => array( 'id' ),
                'callback'    => static function ( $input = null ) {
                    return self::rest_call( 'DELETE', '/library/templates/' . preg_replace( '/[^A-Za-z0-9_\-]/', '', isset( $input['id'] ) ? (string) $input['id'] : '' ) );
                },
            ),
            'export_settings'       => array(
                'label'       => 'Export H2I Settings',
                'description' => 'Return the Davix H2I settings as one document (without the API key and the webhook secret) for a backup. Read only.',
                'callback'    => static function () {
                    $out = array();
                    foreach ( self::fields() as $f ) {
                        $out[ $f['key'] ] = empty( $f['secret'] ) ? self::get_value( $f['key'] ) : '(hidden)';
                    }
                    return self::ok( array( 'plugin' => 'davix-h2i', 'settings' => $out, 'automatic_rules' => AutoRules::rules() ) );
                },
            ),
        );
    }

    /** What an agent can do with the places a file comes from, recipes, starter automations and the test of the rules. */
    private static function own_actions() {
        return array(
            'list_recipes'              => array(
                'label'       => 'List H2I Recipes',
                'description' => 'List the saved recipes (a named piece of work: an action with its settings) that can be run on files or used in automatic rules. Read only.',
                'callback'    => static function () {
                    return self::ok( array( 'recipes' => \DavixWP\Core\Recipes::all() ) );
                },
            ),
            'run_recipe'                => array(
                'label'       => 'Run An H2I Recipe On Files',
                'description' => 'Run saved recipes on media files, in the background and in order. The files are changed (a backup of the original is kept) or copied, as each recipe says. It uses the plan\'s allowance. Needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array(
                    'recipes' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Recipe ids from list_recipes.' ),
                    'ids'     => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Media Library attachment ids.' ),
                ),
                'required'    => array( 'recipes', 'ids' ),
                'callback'    => static function ( $input = null ) {
                    $ids = isset( $input['ids'] ) ? array_map( 'intval', (array) $input['ids'] ) : array();
                    foreach ( $ids as $id ) {
                        if ( ! current_user_can( 'edit_post', $id ) ) {
                            return self::err( 'You cannot change one of these files.' );
                        }
                    }
                    $n = \DavixWP\Core\Recipes::run( isset( $input['recipes'] ) ? array_map( 'sanitize_key', (array) $input['recipes'] ) : array(), $ids, get_current_user_id() );
                    return self::ok( array( 'queued' => $n ) );
                },
            ),
            'list_starter_automations'  => array(
                'label'       => 'List H2I Starter Automations',
                'description' => 'List the ready-made automations (web-ready pictures, product photos, privacy, smaller PDFs ...) and which ones are already added. Read only.',
                'callback'    => static function () {
                    $have = \DavixWP\Core\Starters::installed();
                    $out  = array();
                    foreach ( \DavixWP\Core\Starters::all() as $id => $s ) {
                        $out[] = array( 'id' => $id, 'title' => $s['title'], 'description' => $s['description'], 'installed' => in_array( $id, $have, true ) );
                    }
                    return self::ok( array( 'starters' => $out ) );
                },
            ),
            'add_starter_automation'    => array(
                'label'       => 'Add An H2I Starter Automation',
                'description' => 'Add the rules of a starter automation (list_starter_automations). They run on new uploads, change files and use the plan, so this needs the person\'s confirmation.',
                'type'        => 'write',
                'risk'        => 'dangerous',
                'schema'      => array( 'id' => array( 'type' => 'string' ) ),
                'required'    => array( 'id' ),
                'callback'    => static function ( $input = null ) {
                    $saved = \DavixWP\Core\Starters::apply( isset( $input['id'] ) ? sanitize_key( $input['id'] ) : '' );
                    return null === $saved ? self::err( 'No starter has that id. Use list_starter_automations.' ) : self::ok( array( 'rules_now' => count( $saved ) ) );
                },
            ),
            'test_auto_rules'           => array(
                'label'       => 'Test The H2I Automatic Rules On A File',
                'description' => 'Say which automatic rules would run for a media file, in order, and why the others would not, as if it were uploaded from a place you give (media_library, editor, product, elementor, bricks, frontend ...). Nothing is changed or sent. Read only.',
                'schema'      => array(
                    'attachment_id' => array( 'type' => 'integer' ),
                    'source'        => array( 'type' => 'string', 'description' => 'The place to pretend. Empty: the place it really came from.' ),
                    'post_type'     => array( 'type' => 'string' ),
                    'role'          => array( 'type' => 'string' ),
                ),
                'required'    => array( 'attachment_id' ),
                'callback'    => static function ( $input = null ) {
                    $id = isset( $input['attachment_id'] ) ? (int) $input['attachment_id'] : 0;
                    if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
                        return self::err( 'That is not a file of the Media Library.' );
                    }
                    $source = isset( $input['source'] ) ? sanitize_key( $input['source'] ) : '';
                    $origin = '' !== $source ? array( 'source' => $source, 'post_type' => isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : '', 'role' => isset( $input['role'] ) ? sanitize_key( $input['role'] ) : '' ) : null;
                    return self::ok( array( 'origin' => $origin ? $origin : \DavixWP\Core\UploadOrigin::of( $id ), 'rules' => \DavixWP\Core\AutoRules::explain( $id, $origin ) ) );
                },
            ),
        );
    }

    /* ------------------------------------------------------------------ action bodies */

    public static function get_status( $input = null, $context = null, $action = null ) {
        $verified = (int) Options::get( 'connection.verified_at', 0 );
        $p        = Queue::paused();
        return array(
            'status'          => 'success',
            'version'         => defined( 'DAVIX_H2I_VERSION' ) ? DAVIX_H2I_VERSION : '',
            'connected'       => (bool) KeyStore::has(),
            'plan_name'       => (string) Options::get( 'connection.plan_name', '' ),
            'last_verified'   => $verified ? gmdate( 'Y-m-d H:i:s', $verified ) . ' UTC' : '',
            'background_work' => (bool) Options::get( 'runtime.background', true ),
            'debug_log_on'    => (bool) Options::get( 'runtime.log_enabled', false ),
            'queue'           => Queue::counts(),
            'queue_paused'    => $p ? $p['reason'] : null,
            'history'         => Repository::stats(),
            'automatic_rules' => count( AutoRules::rules() ),
        );
    }
}
