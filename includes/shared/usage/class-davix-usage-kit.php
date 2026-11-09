<?php
/**
 * Davix Usage Kit — one ledger, one budget, shared by every Davix AI plugin.
 *
 * The AI Engine and the stand-alone Reply, Creator, Forms, SEO and Snippets plugins all write their AI requests to
 * the same table (`davix_openai_usage`) and check the same kind of budget before a request is sent. The kit is a
 * copy in each plugin (see tools/sync_shared.py); the AI Engine copy is the source.
 *
 * - Ledger: record() stores one request (plugin module, model, tokens, estimated cost).
 * - Budget: a limit is a "profile" (money and/or tokens, reset day, warn or stop, warning percent, e-mail, message).
 *   With the Engine active ONE place holds them: a shared pool or one profile per plugin. Without the Engine each
 *   plugin has its own profile that limits only that plugin.
 * - gate() answers "may this module send a request now?" and is called before each request.
 *
 * Limits are enforced here, never by the AI provider.
 *
 * @package DavixAIEngine
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- queries run on the plugins' own usage table; every dynamic value goes through $wpdb->prepare().

if ( ! class_exists( 'Davix_Usage_Kit' ) ) {

class Davix_Usage_Kit {

    const VERSION      = '1.0.0';
    const OPT_ENGINE   = 'davix_usage_budget';
    const OPT_PLUGIN   = 'davix_usage_budget_';
    const OPT_STATE    = 'davix_usage_budget_state';
    const OPT_BLOCKED  = 'davix_usage_blocked';
    const OPT_DB_VER   = 'davix_usage_kit_db';
    const CACHE_GROUP  = 'davix_usage_kit';

    /** @var array<string,array> Plugins that registered themselves with this copy of the kit. */
    private static $registered = array();

    // ───────────────────────────────────────────────────────────────────────────── who is who

    /**
     * The plugins whose usage is told apart. `modules` are the raw `module` values in the usage table.
     * Anything not listed counts for the Engine.
     *
     * @return array<string,array>
     */
    public static function plugins() {
        return array(
            'engine'         => array( 'label' => 'Davix AI Engine', 'short' => 'Engine', 'color' => '#4da3ff', 'modules' => array( 'chatbot', 'agent', 'semantic_search', 'knowledge_base', 'llm_index' ), 'primary' => 'chatbot' ),
            'autoreply'      => array( 'label' => 'Davix Reply', 'short' => 'Reply', 'color' => '#006fe6', 'modules' => array( 'autoreply' ), 'primary' => 'autoreply' ),
            'creator'        => array( 'label' => 'Davix Creator', 'short' => 'Creator', 'color' => '#ff64b4', 'modules' => array( 'creator_content', 'creator_image', 'creator_alt_text', 'creator_agent' ), 'primary' => 'creator_content' ),
            'forms'          => array( 'label' => 'Davix Forms', 'short' => 'Forms', 'color' => '#22c55e', 'modules' => array( 'forms' ), 'primary' => 'forms' ),
            'davix_seo'      => array( 'label' => 'Davix SEO', 'short' => 'SEO', 'color' => '#b3d7ff', 'modules' => array( 'davix_seo' ), 'primary' => 'davix_seo' ),
            'davix_snippets' => array( 'label' => 'Davix Snippets', 'short' => 'Snippets', 'color' => '#fc0082', 'modules' => array( 'davix_snippets' ), 'primary' => 'davix_snippets' ),
        );
    }

    /** Plugin key that owns a raw module value ('engine' for anything unknown). */
    public static function plugin_for_module( $module ) {
        $module = sanitize_key( (string) $module );
        foreach ( self::plugins() as $key => $def ) {
            if ( in_array( $module, $def['modules'], true ) ) {
                return $key;
            }
        }
        return 'engine';
    }

    /** Modules a plugin owns. */
    public static function modules_of( $key ) {
        $all = self::plugins();
        return isset( $all[ $key ] ) ? $all[ $key ]['modules'] : array();
    }

    /** Readable name for a module value. */
    public static function module_label( $module ) {
        $map = array(
            'chatbot' => 'Chatbot', 'agent' => 'Agent', 'semantic_search' => 'Semantic search', 'knowledge_base' => 'Knowledge base',
            'llm_index' => 'LLM index', 'autoreply' => 'Auto-reply', 'creator_content' => 'Content', 'creator_image' => 'Images',
            'creator_alt_text' => 'Alt text', 'creator_agent' => 'Page builder', 'forms' => 'Forms', 'davix_seo' => 'SEO', 'davix_snippets' => 'Snippets',
        );
        $module = sanitize_key( (string) $module );
        return isset( $map[ $module ] ) ? $map[ $module ] : ucwords( str_replace( array( '_', '-' ), ' ', $module ) );
    }

    // ───────────────────────────────────────────────────────────────────────────── request kinds and audiences

    /** The kinds of AI request a provider is asked for. */
    public static function kinds() {
        return array(
            'text'           => __( 'Text and chat', 'davix-h2i' ),
            'speech_to_text' => __( 'Speech to text', 'davix-h2i' ),
            'text_to_speech' => __( 'Text to speech', 'davix-h2i' ),
            'image'          => __( 'Images', 'davix-h2i' ),
            'embedding'      => __( 'Embeddings (search index)', 'davix-h2i' ),
            'moderation'     => __( 'Moderation', 'davix-h2i' ),
        );
    }

    /** The kind of a task or request type ('audio_transcription', 'seo_meta', 'image_generation' ...). */
    public static function kind_of( $type ) {
        $type = sanitize_key( (string) $type );
        if ( preg_match( '/embed/', $type ) ) {
            return 'embedding';
        }
        if ( preg_match( '/(transcri|speech_to_text|audio_in|stt)/', $type ) ) {
            return 'speech_to_text';
        }
        if ( preg_match( '/(text_to_speech|tts|audio_out)/', $type ) ) {
            return 'text_to_speech';
        }
        if ( preg_match( '/(image|picture|photo)/', $type ) ) {
            return 'image';
        }
        if ( 'moderation' === $type ) {
            return 'moderation';
        }
        return 'text';
    }

    /**
     * Which kinds each module can send, for the per-request limits.
     *
     * @return array<string,string[]> module => kinds
     */
    public static function module_kinds() {
        $voice = array( 'text', 'speech_to_text', 'text_to_speech', 'image', 'embedding', 'moderation' );
        return apply_filters( 'davix_usage_module_kinds', array(
            'chatbot'          => $voice,
            'agent'            => $voice,
            'semantic_search'  => array( 'embedding' ),
            'knowledge_base'   => array( 'embedding', 'text' ),
            'llm_index'        => array( 'embedding' ),
            'autoreply'        => array( 'text', 'moderation' ),
            'creator_content'  => array( 'text' ),
            'creator_image'    => array( 'image' ),
            'creator_alt_text' => array( 'text', 'image' ),
            'creator_agent'    => array( 'text', 'speech_to_text' ),
            'forms'            => array( 'text', 'speech_to_text' ),
            'davix_seo'        => array( 'text', 'image' ),
            'davix_snippets'   => array( 'text' ),
        ) );
    }

    /** 'in' for a logged-in user (and background jobs run by the site), 'out' for a visitor. */
    public static function audience() {
        if ( ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
            return 'in';
        }
        return function_exists( 'is_user_logged_in' ) && is_user_logged_in() ? 'in' : 'out';
    }

    public static function audience_label( $aud ) {
        return 'out' === $aud ? __( 'logged-out visitors', 'davix-h2i' ) : __( 'logged-in users', 'davix-h2i' );
    }

    /**
     * A plugin announces itself so the kit can find its assets and settings page.
     *
     * @param string $key Key from plugins().
     * @param array  $cfg { file: main plugin file, cap?: capability, dashboard_url?: string, budget_url?: string }
     */
    public static function register( $key, array $cfg ) {
        self::$registered[ sanitize_key( $key ) ] = $cfg;
    }

    public static function registered( $key = '' ) {
        if ( '' === $key ) {
            return self::$registered;
        }
        return isset( self::$registered[ $key ] ) ? self::$registered[ $key ] : null;
    }

    /** Is the AI Engine active next to this plugin? Then the Engine owns the dashboard and the budgets. */
    public static function engine_active() {
        return (bool) apply_filters( 'davix_usage_engine_active', defined( 'DAVIX_AI_ENGINE_PLUGIN_FILE' ) );
    }

    // ───────────────────────────────────────────────────────────────────────────── ledger

    public static function table() {
        global $wpdb;
        return class_exists( 'Davix_AE_Table_Registry' ) ? Davix_AE_Table_Registry::table( 'davix_openai_usage' ) : $wpdb->prefix . 'davix_openai_usage';
    }

    /** Create the usage table when it is missing (the Engine does the same with the same columns). */
    public static function ensure_table() {
        global $wpdb;
        static $done = false;
        if ( $done ) {
            return;
        }
        $done  = true;
        $table = self::table();
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
            self::upgrade_columns( $table );
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        dbDelta( "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            module varchar(64) NOT NULL,
            request_type varchar(128) NOT NULL,
            model varchar(128) NOT NULL,
            provider_mode varchar(32) NOT NULL DEFAULT 'openai',
            prompt_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            completion_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            total_tokens bigint(20) unsigned NOT NULL DEFAULT 0,
            estimated_cost decimal(18,8) NULL,
            currency varchar(8) NOT NULL DEFAULT 'USD',
            meta longtext NULL,
            kind varchar(24) NOT NULL DEFAULT '',
            audience varchar(4) NOT NULL DEFAULT 'in',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY module_created_at (module, created_at),
            KEY rule_lookup (module, kind, audience, created_at),
            KEY model_created_at (model, created_at),
            KEY provider_mode_created_at (provider_mode, created_at),
            KEY request_type_created_at (request_type, created_at),
            KEY created_at (created_at)
        ) {$charset};" );
    }


    /**
     * Older tables have no `kind` and `audience` columns: add them once and fill `kind` from the request type.
     * The AI Engine's own table setup calls this too.
     */
    public static function upgrade_columns( $table = '' ) {
        global $wpdb;
        $table = '' !== $table ? $table : self::table();
        if ( 'yes' === get_option( self::OPT_DB_VER . '_cols' ) ) {
            return;
        }
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            return;
        }
        $have = $wpdb->get_col( "SHOW COLUMNS FROM {$table}" );
        if ( ! in_array( 'kind', (array) $have, true ) ) {
            $wpdb->query( "ALTER TABLE {$table} ADD COLUMN kind varchar(24) NOT NULL DEFAULT '' AFTER meta, ADD COLUMN audience varchar(4) NOT NULL DEFAULT 'in' AFTER kind, ADD KEY rule_lookup (module, kind, audience, created_at)" );
        }
        if ( in_array( 'kind', (array) $wpdb->get_col( "SHOW COLUMNS FROM {$table}" ), true ) ) {
            $wpdb->query( "UPDATE {$table} SET kind = CASE
                WHEN request_type LIKE '%embed%' THEN 'embedding'
                WHEN request_type LIKE '%transcri%' OR request_type LIKE '%speech_to_text%' THEN 'speech_to_text'
                WHEN request_type LIKE '%text_to_speech%' OR request_type LIKE '%tts%' THEN 'text_to_speech'
                WHEN request_type LIKE '%image%' THEN 'image'
                WHEN request_type = 'moderation' THEN 'moderation'
                ELSE 'text' END WHERE kind = ''" );
        }
        update_option( self::OPT_DB_VER . '_cols', 'yes', false );
    }

    /** Price per million tokens for known models (USD). */
    public static function pricing_map() {
        return array(
            'gpt-4o' => array( 2.50, 10.00 ), 'gpt-4o-2024-11-20' => array( 2.50, 10.00 ), 'gpt-4o-2024-08-06' => array( 2.50, 10.00 ),
            'gpt-4o-mini' => array( 0.15, 0.60 ), 'gpt-4o-mini-2024-07-18' => array( 0.15, 0.60 ),
            'gpt-4.1' => array( 2.00, 8.00 ), 'gpt-4.1-mini' => array( 0.40, 1.60 ), 'gpt-4.1-nano' => array( 0.10, 0.40 ),
            'gpt-4-turbo' => array( 10.00, 30.00 ), 'gpt-4-turbo-preview' => array( 10.00, 30.00 ), 'gpt-4-0125-preview' => array( 10.00, 30.00 ), 'gpt-4-1106-preview' => array( 10.00, 30.00 ),
            'gpt-4' => array( 30.00, 60.00 ), 'gpt-4-32k' => array( 60.00, 120.00 ),
            'o1' => array( 15.00, 60.00 ), 'o1-mini' => array( 3.00, 12.00 ), 'o1-preview' => array( 15.00, 60.00 ),
            'o3' => array( 10.00, 40.00 ), 'o3-mini' => array( 1.10, 4.40 ), 'o4-mini' => array( 1.10, 4.40 ),
            'gpt-3.5-turbo' => array( 0.50, 1.50 ), 'gpt-3.5-turbo-1106' => array( 1.00, 2.00 ), 'gpt-3.5-turbo-0125' => array( 0.50, 1.50 ), 'gpt-3.5-turbo-16k' => array( 3.00, 4.00 ),
            'text-embedding-3-small' => array( 0.02, 0.0 ), 'text-embedding-3-large' => array( 0.13, 0.0 ), 'text-embedding-ada-002' => array( 0.10, 0.0 ),
            'claude-opus-4' => array( 15.00, 75.00 ), 'claude-opus-4-5' => array( 15.00, 75.00 ), 'claude-sonnet-4-5' => array( 3.00, 15.00 ), 'claude-haiku-4-5' => array( 0.80, 4.00 ),
            'claude-3-5-sonnet-20241022' => array( 3.00, 15.00 ), 'claude-3-5-sonnet-20240620' => array( 3.00, 15.00 ), 'claude-3-5-haiku-20241022' => array( 0.80, 4.00 ),
            'claude-3-opus-20240229' => array( 15.00, 75.00 ), 'claude-3-sonnet-20240229' => array( 3.00, 15.00 ), 'claude-3-haiku-20240307' => array( 0.25, 1.25 ),
            'claude-opus-4-8' => array( 15.00, 75.00 ), 'claude-sonnet-4-6' => array( 3.00, 15.00 ), 'claude-haiku-4-5-20251001' => array( 0.80, 4.00 ),
        );
    }

    /** @return float|null Estimated cost in USD, or null when the model has no known price. */
    public static function estimate_cost( $model, $prompt_tokens, $completion_tokens ) {
        $map   = self::pricing_map();
        $model = (string) $model;
        if ( ! isset( $map[ $model ] ) ) {
            return null;
        }
        return round( ( (float) $prompt_tokens / 1000000 ) * $map[ $model ][0] + ( (float) $completion_tokens / 1000000 ) * $map[ $model ][1], 8 );
    }

    /**
     * Store one request. Tokens and a cost are enough; the text of a request is never stored.
     *
     * @param array $r { module, request_type, model, provider_mode, prompt_tokens, completion_tokens, total_tokens?, estimated_cost? }
     * @return bool
     */
    public static function record( array $r ) {
        global $wpdb;
        self::ensure_table();
        $prompt     = max( 0, (int) ( $r['prompt_tokens'] ?? 0 ) );
        $completion = max( 0, (int) ( $r['completion_tokens'] ?? 0 ) );
        $total      = isset( $r['total_tokens'] ) ? max( 0, (int) $r['total_tokens'] ) : $prompt + $completion;
        $model      = sanitize_text_field( (string) ( $r['model'] ?? '' ) );
        $module     = sanitize_key( (string) ( $r['module'] ?? 'unknown' ) );
        $cost       = array_key_exists( 'estimated_cost', $r ) ? $r['estimated_cost'] : self::estimate_cost( $model, $prompt, $completion );
        $ok         = false !== $wpdb->insert(
            self::table(),
            array(
                'module'            => $module,
                'request_type'      => sanitize_key( (string) ( $r['request_type'] ?? 'chat' ) ),
                'model'             => $model,
                'provider_mode'     => sanitize_key( (string) ( $r['provider_mode'] ?? 'openai' ) ),
                'prompt_tokens'     => $prompt,
                'completion_tokens' => $completion,
                'total_tokens'      => $total,
                'estimated_cost'    => null === $cost ? null : (float) $cost,
                'currency'          => 'USD',
                'meta'              => null,
                'kind'              => sanitize_key( (string) ( $r['kind'] ?? self::kind_of( $r['request_type'] ?? '' ) ) ),
                'audience'          => ( isset( $r['audience'] ) && 'out' === $r['audience'] ) ? 'out' : self::audience(),
                'created_at'        => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%f', '%s', '%s', '%s', '%s', '%s' )
        );
        if ( $ok ) {
            self::after_record( $module );
        }
        return $ok;
    }

    /**
     * Token counts from a decoded provider response (OpenAI chat and responses, Anthropic, embeddings).
     *
     * @return array|null { prompt_tokens, completion_tokens, total_tokens }
     */
    public static function usage_from_body( $body ) {
        if ( ! is_array( $body ) || empty( $body['usage'] ) || ! is_array( $body['usage'] ) ) {
            return null;
        }
        $u      = $body['usage'];
        $prompt = (int) ( $u['prompt_tokens'] ?? $u['input_tokens'] ?? 0 );
        $comp   = (int) ( $u['completion_tokens'] ?? $u['output_tokens'] ?? 0 );
        $total  = (int) ( $u['total_tokens'] ?? ( $prompt + $comp ) );
        if ( $prompt + $comp + $total <= 0 ) {
            return null;
        }
        return array( 'prompt_tokens' => $prompt, 'completion_tokens' => $comp, 'total_tokens' => $total );
    }

    /**
     * Hook for the stand-alone HTTP clients: asks the budget before a request.
     *
     * @return array|null An HTTP-client style error envelope when the request must not go out, else null.
     */
    public static function gate_http( $plugin_key, $module = '', $url = '' ) {
        if ( self::engine_active() ) {
            return null; // The Engine's dispatcher does the checking.
        }
        $module = self::resolve_module( $plugin_key, $module );
        $gate   = self::gate( $module, self::kind_of( self::type_from_url( $url ) ) );
        if ( $gate['allowed'] ) {
            return null;
        }
        self::count_blocked( $plugin_key );
        return array( 'status_code' => 0, 'body' => '', 'error' => $gate['message'], 'duration_ms' => 0, 'budget_blocked' => true );
    }

    /** Hook for the stand-alone HTTP clients: records a finished request. */
    public static function track_http( $plugin_key, $url, array $payload, $status_code, $raw_body, $module = '' ) {
        if ( self::engine_active() || (int) $status_code < 200 || (int) $status_code >= 300 ) {
            return;
        }
        $body  = json_decode( (string) $raw_body, true );
        $usage = self::usage_from_body( $body );
        $type  = self::type_from_url( $url );
        $model = (string) ( $payload['model'] ?? ( is_array( $body ) ? ( $body['model'] ?? '' ) : '' ) );
        $cost  = null;
        $has   = (bool) $usage;
        if ( ! $usage ) {
            // Speech requests often come without token counts: count the request, and price it by length where possible.
            if ( ! in_array( $type, array( 'audio_transcription', 'text_to_speech' ), true ) ) {
                return;
            }
            $usage = array( 'prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0 );
            if ( 'audio_transcription' === $type && is_array( $body ) && ! empty( $body['duration'] ) && 0 === strpos( $model, 'whisper' ) ) {
                $cost = round( (float) $body['duration'] / 60 * 0.006, 6 );
            } elseif ( 'text_to_speech' === $type && ! empty( $payload['input'] ) && is_string( $payload['input'] ) ) {
                $cost = round( strlen( $payload['input'] ) * ( false !== strpos( $model, 'hd' ) ? 0.00003 : 0.000015 ), 6 );
            }
        }
        $provider = false !== strpos( $url, 'anthropic' ) ? 'anthropic' : ( false !== strpos( $url, 'openrouter' ) ? 'openrouter' : 'openai' );
        $row = array_merge( $usage, array(
            'module'        => self::resolve_module( $plugin_key, $module ),
            'request_type'  => $type,
            'model'         => $model,
            'provider_mode' => $provider,
        ) );
        if ( ! $has && null !== $cost ) {
            $row['estimated_cost'] = $cost;
        }
        self::record( $row );
    }

    /** Request type from a provider URL. */
    public static function type_from_url( $url ) {
        $url = (string) $url;
        if ( false !== strpos( $url, 'embedding' ) ) {
            return 'embedding';
        }
        if ( false !== strpos( $url, 'images' ) ) {
            return 'image';
        }
        if ( false !== strpos( $url, 'transcriptions' ) || false !== strpos( $url, 'translations' ) ) {
            return 'audio_transcription';
        }
        if ( false !== strpos( $url, 'audio/speech' ) ) {
            return 'text_to_speech';
        }
        if ( false !== strpos( $url, 'moderations' ) ) {
            return 'moderation';
        }
        return false !== strpos( $url, 'responses' ) ? 'responses' : 'chat';
    }

    /** @var string The module the running request belongs to (set by a plugin's dispatcher). */
    private static $ctx_module = '';

    /** A plugin's dispatcher says which module the request it is about to send belongs to. */
    public static function use_module( $module ) {
        self::$ctx_module = sanitize_key( (string) $module );
    }

    /** The module to count a request under: the one named, else the dispatcher's, else the plugin's main one. */
    public static function resolve_module( $plugin_key, $module = '' ) {
        $module = '' !== $module ? sanitize_key( $module ) : self::$ctx_module;
        if ( '' !== $module && self::plugin_for_module( $module ) === $plugin_key ) {
            return $module;
        }
        return self::primary_module( $plugin_key );
    }

    /**
     * wp_remote_post() for a stand-alone plugin's own AI calls: asks the budget first, records the request after.
     * With the Engine active it is a plain wp_remote_post (the Engine's dispatcher does the checking).
     *
     * @return array|WP_Error
     */
    public static function post( $plugin_key, $module, $url, array $args ) {
        if ( ! self::engine_active() ) {
            $gate = self::gate_http( $plugin_key, $module, $url );
            if ( $gate ) {
                return new WP_Error( 'davix_budget_reached', $gate['error'] );
            }
        }
        $response = wp_remote_post( $url, $args );
        if ( ! is_wp_error( $response ) && ! self::engine_active() ) {
            $payload = ( isset( $args['body'] ) && is_string( $args['body'] ) ) ? json_decode( $args['body'], true ) : array();
            self::track_http( $plugin_key, $url, is_array( $payload ) ? $payload : array(), wp_remote_retrieve_response_code( $response ), wp_remote_retrieve_body( $response ), $module );
        }
        return $response;
    }

    public static function primary_module( $plugin_key ) {
        $all = self::plugins();
        return isset( $all[ $plugin_key ] ) ? $all[ $plugin_key ]['primary'] : 'unknown';
    }

    // ───────────────────────────────────────────────────────────────────────────── budget settings

    /** One limit. All numbers are plain values; 0 means "no limit of this kind". */
    public static function profile_defaults() {
        return array(
            'enabled'      => 0,
            'limit'        => 0.0,
            'token_limit'  => 0,
            'reset_day'    => 1,
            'mode'         => 'warn',
            'warn_percent' => 80,
            'notify'       => 1,
            'notify_to'    => '',
            'tg'           => 0,
            'tg_to'        => '',
            'weekly'       => 0,
            'message'      => '',
            'admin_bypass' => 0,
            'rules'        => array(),
            'rules_mode'   => 'block',
            'rules_reset'  => 1,
            'rules_on'     => 0,
            'rules_added'  => array(),
        );
    }

    /**
     * Keys of the per-request limits: "module|kind|in" or "module|kind|out".
     */
    public static function rule_key( $module, $kind, $aud ) {
        return sanitize_key( $module ) . '|' . sanitize_key( $kind ) . '|' . ( 'out' === $aud ? 'out' : 'in' );
    }

    /** A list typed as rows (an array) or as "a, b": trimmed, no empty ones. */
    private static function clean_list( $v ) {
        $items = is_array( $v ) ? $v : preg_split( '/[\s,;]+/', (string) $v );
        $out   = array();
        foreach ( (array) $items as $i ) {
            $i = sanitize_text_field( (string) $i );
            if ( '' !== trim( $i ) ) {
                $out[] = trim( $i );
            }
        }
        return array_values( array_unique( $out ) );
    }

    public static function profile_clean( $raw ) {
        $in    = is_array( $raw ) ? $raw : array();
        $p     = wp_parse_args( $in, self::profile_defaults() );
        $rules = self::rules_clean( $p['rules'] );
        // The plugin has its own per-request limits only when it was added (older saves: when it has any amount).
        $on    = array_key_exists( 'rules_on', $in ) ? ! empty( $in['rules_on'] ) : ! empty( $rules );
        $added = array();
        if ( $on ) {
            foreach ( (array) $p['rules_added'] as $row ) {
                if ( preg_match( '/^[a-z0-9_]+\|[a-z_]+$/', (string) $row ) ) {
                    $added[] = (string) $row;
                }
            }
            foreach ( array_keys( $rules ) as $rkey ) {
                $added[] = substr( $rkey, 0, strrpos( $rkey, '|' ) );
            }
            $added = array_values( array_unique( $added ) );
        } else {
            $rules = array();
        }
        return array(
            'enabled'      => empty( $p['enabled'] ) ? 0 : 1,
            'limit'        => max( 0.0, min( 1000000.0, round( (float) $p['limit'], 2 ) ) ),
            'token_limit'  => max( 0, min( 100000000000, (int) $p['token_limit'] ) ),
            'reset_day'    => max( 1, min( 28, (int) $p['reset_day'] ) ),
            'mode'         => 'block' === $p['mode'] ? 'block' : 'warn',
            'warn_percent' => max( 1, min( 99, (int) $p['warn_percent'] ) ),
            'notify'       => empty( $p['notify'] ) ? 0 : 1,
            'notify_to'    => implode( ', ', self::clean_list( $p['notify_to'] ) ),
            'tg'           => empty( $p['tg'] ) ? 0 : 1,
            'tg_to'        => implode( ', ', self::clean_list( $p['tg_to'] ) ),
            'weekly'       => empty( $p['weekly'] ) ? 0 : 1,
            'message'      => sanitize_text_field( (string) $p['message'] ),
            'admin_bypass' => empty( $p['admin_bypass'] ) ? 0 : 1,
            'rules'        => $rules,
            'rules_mode'   => ( $on && 'warn' === $p['rules_mode'] ) ? 'warn' : 'block',
            'rules_reset'  => $on ? max( 1, min( 28, (int) $p['rules_reset'] ) ) : 1,
            'rules_on'     => $on ? 1 : 0,
            'rules_added'  => $added,
        );
    }

    /** Keep only well-formed per-request limits with an amount above zero. */
    private static function rules_clean( $raw ) {
        $out = array();
        foreach ( (array) $raw as $key => $amount ) {
            if ( ! preg_match( '/^[a-z0-9_]+\|[a-z_]+\|(in|out)$/', (string) $key ) || ! is_numeric( $amount ) ) {
                continue;
            }
            $amount = round( (float) $amount, 2 );
            if ( $amount > 0 ) {
                $out[ $key ] = min( 1000000.0, $amount );
            }
        }
        return $out;
    }

    /**
     * Settings of the Engine: one shared pool or one profile per plugin.
     *
     * @return array { scope: shared|per_plugin, shared: profile, plugins: key => profile, weekly_report: 0|1 }
     */
    public static function engine_config() {
        $saved = get_option( self::OPT_ENGINE, null );
        if ( ! is_array( $saved ) ) {
            $saved = self::migrate_legacy();
        }
        $cfg = array(
            'scope'         => ( isset( $saved['scope'] ) && 'per_plugin' === $saved['scope'] ) ? 'per_plugin' : 'shared',
            'shared'        => self::profile_clean( $saved['shared'] ?? array() ),
            'plugins'       => array(),
            'weekly_report' => empty( $saved['weekly_report'] ) ? 0 : 1,
        );
        foreach ( array_keys( self::plugins() ) as $key ) {
            $cfg['plugins'][ $key ] = self::profile_clean( $saved['plugins'][ $key ] ?? array() );
        }
        return $cfg;
    }

    /** The old Engine budget (one monthly figure plus per-module figures) in the new shape. */
    private static function migrate_legacy() {
        $old = get_option( 'davix_ai_budget', array() );
        if ( ! is_array( $old ) || ! $old ) {
            return array();
        }
        $base = array(
            'mode'         => $old['mode'] ?? 'warn',
            'warn_percent' => $old['warn_percent'] ?? 80,
            'notify'       => $old['notify'] ?? 1,
            'notify_to'    => $old['notify_to'] ?? '',
        );
        $out = array(
            'scope'         => 'shared',
            'shared'        => array_merge( $base, array( 'enabled' => ! empty( $old['monthly_limit'] ) ? 1 : 0, 'limit' => (float) ( $old['monthly_limit'] ?? 0 ) ) ),
            'plugins'       => array(),
            'weekly_report' => $old['weekly_report'] ?? 0,
        );
        foreach ( (array) ( $old['module_limits'] ?? array() ) as $module => $amount ) {
            $key = self::plugin_for_module( $module );
            $amt = (float) $amount;
            if ( $amt > 0 ) {
                $current = (float) ( $out['plugins'][ $key ]['limit'] ?? 0 );
                $out['plugins'][ $key ] = array_merge( $base, array( 'enabled' => 1, 'limit' => max( $current, $amt ) ) );
            }
        }
        if ( empty( $old['monthly_limit'] ) && $out['plugins'] ) {
            $out['scope'] = 'per_plugin';
        }
        return $out;
    }

    public static function save_engine_config( array $cfg ) {
        $out = array(
            'scope'         => ( isset( $cfg['scope'] ) && 'per_plugin' === $cfg['scope'] ) ? 'per_plugin' : 'shared',
            'shared'        => self::profile_clean( $cfg['shared'] ?? array() ),
            'plugins'       => array(),
            'weekly_report' => empty( $cfg['weekly_report'] ) ? 0 : 1,
        );
        foreach ( array_keys( self::plugins() ) as $key ) {
            $out['plugins'][ $key ] = self::profile_clean( $cfg['plugins'][ $key ] ?? array() );
        }
        update_option( self::OPT_ENGINE, $out, false );
        delete_option( self::OPT_STATE );
        self::flush_cache();
        return $out;
    }

    /** The profile of a stand-alone plugin. */
    public static function plugin_profile( $key ) {
        return self::profile_clean( get_option( self::OPT_PLUGIN . sanitize_key( $key ), array() ) );
    }

    public static function save_plugin_profile( $key, array $profile ) {
        $clean = self::profile_clean( $profile );
        update_option( self::OPT_PLUGIN . sanitize_key( $key ), $clean, false );
        delete_option( self::OPT_STATE );
        self::flush_cache();
        return $clean;
    }

    /**
     * Every limit that applies right now, as [ id, label, profile, modules ].
     * Engine active: the shared pool, or the profile of each plugin. Otherwise: the profile of the plugins that are
     * installed on their own (callers pass the plugin keys they care about).
     *
     * @param string[] $only_plugins Restrict to these plugin keys (stand-alone callers). Empty = all.
     */
    public static function limits( array $only_plugins = array() ) {
        $out   = array();
        $all   = self::plugins();
        if ( self::engine_active() ) {
            $cfg = self::engine_config();
            if ( 'shared' === $cfg['scope'] ) {
                $mods = array();
                foreach ( $all as $def ) {
                    $mods = array_merge( $mods, $def['modules'] );
                }
                $out[] = array( 'id' => 'shared', 'label' => __( 'All plugins', 'davix-h2i' ), 'profile' => $cfg['shared'], 'modules' => $mods, 'plugin' => '' );
            } else {
                foreach ( $all as $key => $def ) {
                    if ( $only_plugins && ! in_array( $key, $only_plugins, true ) ) {
                        continue;
                    }
                    $out[] = array( 'id' => $key, 'label' => $def['label'], 'profile' => $cfg['plugins'][ $key ], 'modules' => $def['modules'], 'plugin' => $key );
                }
            }
            foreach ( $all as $key => $def ) {
                if ( ! $only_plugins || in_array( $key, $only_plugins, true ) ) {
                    $out = array_merge( $out, self::rule_limits( $key, $cfg['plugins'][ $key ] ) );
                }
            }
            return $out;
        }
        foreach ( $all as $key => $def ) {
            if ( $only_plugins && ! in_array( $key, $only_plugins, true ) ) {
                continue;
            }
            if ( ! isset( self::$registered[ $key ] ) ) {
                continue;
            }
            $profile = self::plugin_profile( $key );
            $out[]   = array( 'id' => $key, 'label' => $def['label'], 'profile' => $profile, 'modules' => $def['modules'], 'plugin' => $key );
            $out     = array_merge( $out, self::rule_limits( $key, $profile ) );
        }
        return $out;
    }

    /**
     * The per-request limits of a plugin as limit entries (one per module, kind and audience).
     */
    private static function rule_limits( $key, array $profile ) {
        $out  = array();
        $defs = self::plugins();
        foreach ( $profile['rules'] as $rkey => $amount ) {
            list( $module, $kind, $aud ) = explode( '|', $rkey );
            $kinds = self::kinds();
            if ( ! isset( $defs[ $key ] ) || ! in_array( $module, $defs[ $key ]['modules'], true ) ) {
                continue;
            }
            $p = array_merge( $profile, array( 'enabled' => 1, 'limit' => (float) $amount, 'token_limit' => 0, 'mode' => $profile['rules_mode'], 'reset_day' => $profile['rules_reset'] ) );
            $out[] = array(
                'id'      => 'rule:' . $rkey,
                'label'   => sprintf( '%s · %s · %s', self::module_label( $module ), isset( $kinds[ $kind ] ) ? $kinds[ $kind ] : $kind, self::audience_label( $aud ) ),
                'profile' => $p,
                'modules' => array( $module ),
                'plugin'  => $key,
                'kind'    => $kind,
                'aud'     => $aud,
            );
        }
        return $out;
    }

    // ───────────────────────────────────────────────────────────────────────────── spending

    /**
     * The budget period that contains today, for a reset day (1 to 28).
     *
     * @return array { start: Y-m-d H:i:s, end: Y-m-d H:i:s, key: string, days: int, elapsed: int }
     */
    public static function period( $reset_day = 1, $now = null ) {
        $reset_day = max( 1, min( 28, (int) $reset_day ) );
        $now       = null === $now ? current_time( 'timestamp' ) : (int) $now; // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site's local calendar day is wanted.
        $today     = new DateTime( gmdate( 'Y-m-d', $now ), new DateTimeZone( 'UTC' ) );
        $start     = new DateTime( $today->format( 'Y-m-' ) . sprintf( '%02d', $reset_day ), new DateTimeZone( 'UTC' ) );
        if ( (int) $today->format( 'j' ) < $reset_day ) {
            $start->modify( 'first day of previous month' )->setDate( (int) $start->format( 'Y' ), (int) $start->format( 'n' ), $reset_day );
        }
        $end = clone $start;
        $end->modify( 'first day of next month' )->setDate( (int) $end->format( 'Y' ), (int) $end->format( 'n' ), $reset_day );
        return array(
            'start'   => $start->format( 'Y-m-d' ) . ' 00:00:00',
            'end'     => $end->format( 'Y-m-d' ) . ' 00:00:00',
            'key'     => $start->format( 'Y-m-d' ),
            'days'    => max( 1, (int) $start->diff( $end )->days ),
            'elapsed' => max( 1, (int) $start->diff( $today )->days + 1 ),
        );
    }

    /**
     * Cost, tokens and requests of some modules since the period began.
     *
     * @return array { cost: float, tokens: int, requests: int, unpriced: int }
     */
    public static function spent( array $modules, $reset_day = 1, $fresh = false, $kind = '', $aud = '' ) {
        global $wpdb;
        $period = self::period( $reset_day );
        sort( $modules );
        $key = 'spent_' . md5( $period['key'] . '|' . implode( ',', $modules ) . '|' . $kind . '|' . $aud );
        if ( ! $fresh ) {
            $hit = wp_cache_get( $key, self::CACHE_GROUP );
            if ( is_array( $hit ) ) {
                return $hit;
            }
        }
        $empty = array( 'cost' => 0.0, 'tokens' => 0, 'requests' => 0, 'unpriced' => 0 );
        if ( ! $modules ) {
            return $empty;
        }
        self::ensure_table();
        $table        = self::table();
        $placeholders = implode( ',', array_fill( 0, count( $modules ), '%s' ) );
        $extra        = '';
        $params       = array_merge( array( $period['start'] ), $modules );
        if ( '' !== $kind ) {
            $extra   .= ' AND kind = %s';
            $params[] = $kind;
        }
        if ( '' !== $aud ) {
            $extra   .= ' AND audience = %s';
            $params[] = $aud;
        }
        $row          = $wpdb->get_row( $wpdb->prepare(
            "SELECT COALESCE(SUM(estimated_cost),0) AS cost, COALESCE(SUM(total_tokens),0) AS tokens, COUNT(*) AS requests, SUM(CASE WHEN estimated_cost IS NULL THEN 1 ELSE 0 END) AS unpriced FROM {$table} WHERE created_at >= %s AND module IN ({$placeholders}){$extra}",
            $params
        ), ARRAY_A );
        $out = $row ? array( 'cost' => (float) $row['cost'], 'tokens' => (int) $row['tokens'], 'requests' => (int) $row['requests'], 'unpriced' => (int) $row['unpriced'] ) : $empty;
        wp_cache_set( $key, $out, self::CACHE_GROUP, 30 );
        return $out;
    }

    /** 'ok', 'warn' or 'limit' for a limit entry from limits(). */
    public static function level_of( array $limit, array $spent ) {
        $p = $limit['profile'];
        if ( empty( $p['enabled'] ) ) {
            return 'ok';
        }
        $level = 'ok';
        if ( $p['limit'] > 0 ) {
            $level = self::level( $spent['cost'], $p['limit'], $p['warn_percent'] );
        }
        if ( $p['token_limit'] > 0 ) {
            $t = self::level( $spent['tokens'], $p['token_limit'], $p['warn_percent'] );
            if ( 'limit' === $t || ( 'warn' === $t && 'ok' === $level ) ) {
                $level = $t;
            }
        }
        return $level;
    }

    public static function level( $spent, $limit, $warn_percent ) {
        if ( $limit <= 0 ) {
            return 'ok';
        }
        if ( $spent >= $limit ) {
            return 'limit';
        }
        return ( $spent / $limit ) * 100 >= $warn_percent ? 'warn' : 'ok';
    }

    public static function money( $amount ) {
        $amount = (float) $amount;
        return '$' . number_format_i18n( $amount, $amount < 10 ? 2 : 0 );
    }

    /**
     * May a request of this module go out now? Only a limit set to "stop requests" ever says no.
     *
     * @return array { allowed: bool, message: string }
     */
    public static function gate( $module, $kind = 'text', $audience = '' ) {
        $ok       = array( 'allowed' => true, 'message' => '' );
        $module   = sanitize_key( (string) $module );
        $kind     = sanitize_key( (string) $kind );
        $audience = '' !== $audience ? ( 'out' === $audience ? 'out' : 'in' ) : self::audience();
        $plugin = self::plugin_for_module( $module );
        foreach ( self::limits() as $limit ) {
            $p = $limit['profile'];
            if ( empty( $p['enabled'] ) || 'block' !== $p['mode'] ) {
                continue;
            }
            if ( '' !== $limit['plugin'] && $limit['plugin'] !== $plugin ) {
                continue; // Another plugin's own limit.
            }
            if ( isset( $limit['kind'] ) && ( $limit['kind'] !== $kind || $limit['aud'] !== $audience ) ) {
                continue; // A per-request limit for another kind of request or another audience.
            }
            if ( ! in_array( $module, $limit['modules'], true ) && '' !== $limit['plugin'] ) {
                continue;
            }
            $spent = self::spent( $limit['modules'], $p['reset_day'], false, isset( $limit['kind'] ) ? $limit['kind'] : '', isset( $limit['aud'] ) ? $limit['aud'] : '' );
            if ( 'limit' !== self::level_of( $limit, $spent ) ) {
                continue;
            }
            if ( ! empty( $p['admin_bypass'] ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
                continue;
            }
            $message = '' !== $p['message'] ? $p['message'] : sprintf(
                /* translators: 1: which budget, 2: when it starts again */
                __( 'The AI budget of %1$s has been reached, so AI requests are paused until %2$s.', 'davix-h2i' ),
                $limit['label'],
                mysql2date( get_option( 'date_format' ), self::period( $p['reset_day'] )['end'] )
            );
            $result = array( 'allowed' => false, 'message' => $message );
            /**
             * Let code allow a request after all.
             *
             * @param array  $result The decision.
             * @param string $module The module asking.
             */
            $result = apply_filters( 'davix_ai_budget_gate', $result, $module );
            if ( empty( $result['allowed'] ) ) {
                self::count_blocked( $plugin );
                return $result;
            }
        }
        return $ok;
    }

    /** Count a refused request (shown on the dashboard). */
    public static function count_blocked( $plugin ) {
        $period = self::period( 1 )['key'];
        $data   = get_option( self::OPT_BLOCKED, array() );
        if ( ! is_array( $data ) || ( $data['period'] ?? '' ) !== $period ) {
            $data = array( 'period' => $period, 'counts' => array() );
        }
        $data['counts'][ $plugin ] = (int) ( $data['counts'][ $plugin ] ?? 0 ) + 1;
        update_option( self::OPT_BLOCKED, $data, false );
    }

    public static function blocked_counts() {
        $data = get_option( self::OPT_BLOCKED, array() );
        return ( is_array( $data ) && ( $data['period'] ?? '' ) === self::period( 1 )['key'] ) ? (array) $data['counts'] : array();
    }

    // ───────────────────────────────────────────────────────────────────────────── alerts

    /** After each recorded request: keeps the state and mails when a line is crossed. */
    public static function after_record( $module = '' ) {
        $limits = array_filter( self::limits(), static function ( $l ) {
            return ! empty( $l['profile']['enabled'] ) && ( $l['profile']['limit'] > 0 || $l['profile']['token_limit'] > 0 );
        } );
        if ( ! $limits ) {
            delete_option( self::OPT_STATE );
            return;
        }
        self::flush_cache();
        $rank  = array( 'ok' => 0, 'warn' => 1, 'limit' => 2 );
        $state = get_option( self::OPT_STATE, array() );
        $state = is_array( $state ) ? $state : array();
        $items = array();
        foreach ( $limits as $limit ) {
            $p      = $limit['profile'];
            $period = self::period( $p['reset_day'] );
            $spent  = self::spent( $limit['modules'], $p['reset_day'], true, isset( $limit['kind'] ) ? $limit['kind'] : '', isset( $limit['aud'] ) ? $limit['aud'] : '' );
            $level  = self::level_of( $limit, $spent );
            $id     = $limit['id'];
            $seen   = ( isset( $state['sent'][ $id ] ) && ( $state['period'][ $id ] ?? '' ) === $period['key'] ) ? $state['sent'][ $id ] : 'ok';
            $items[ $id ] = array( 'spent' => $spent['cost'], 'tokens' => $spent['tokens'], 'level' => $level, 'label' => $limit['label'], 'limit' => $p['limit'], 'token_limit' => $p['token_limit'] );
            $state['period'][ $id ] = $period['key'];
            if ( $rank[ $level ] > $rank[ $seen ] ) {
                $state['sent'][ $id ] = $level;
                self::announce( $limit, $level, $spent );
            } elseif ( ! isset( $state['sent'][ $id ] ) || ( $state['period'][ $id ] ?? '' ) !== $period['key'] ) {
                $state['sent'][ $id ] = $level;
            }
        }
        $state['items'] = $items;
        update_option( self::OPT_STATE, $state, false );
    }

    private static function announce( array $limit, $level, array $spent ) {
        $p    = $limit['profile'];
        $what = sprintf( /* translators: %s: plugin name or "All plugins" */ __( 'The AI budget of %s', 'davix-h2i' ), $limit['label'] );
        $used = $p['limit'] > 0 ? sprintf( '%s / %s', self::money( $spent['cost'] ), self::money( $p['limit'] ) ) : sprintf( '%s / %s tokens', number_format_i18n( $spent['tokens'] ), number_format_i18n( $p['token_limit'] ) );
        if ( 'limit' === $level ) {
            $line  = sprintf( /* translators: 1: what, 2: amounts */ __( '%1$s has been reached: %2$s.', 'davix-h2i' ), $what, $used );
            $line .= ' ' . ( 'block' === $p['mode'] ? __( 'AI requests are paused until the budget starts again.', 'davix-h2i' ) : __( 'Requests still go through because this budget only warns.', 'davix-h2i' ) );
        } else {
            $line = sprintf( /* translators: 1: what, 2: percent, 3: amounts */ __( '%1$s is %2$d%% used: %3$s.', 'davix-h2i' ), $what, (int) $p['warn_percent'], $used );
        }
        if ( class_exists( 'Davix_Usage_Notify' ) ) {
            Davix_Usage_Notify::alert( $limit, $level, $spent, $line, $used );
        }
        if ( class_exists( 'Davix_Webhook_Engine_Events' ) ) {
            Davix_Webhook_Engine_Events::emit( 'engine.usage.threshold_reached', array(
                'metric'    => 'cost_usd',
                'threshold' => $p['limit'],
                'observed'  => round( $spent['cost'], 4 ),
                'period'    => current_time( 'Y-m' ),
                'level'     => $level,
                'module'    => $limit['plugin'],
            ) );
        }
    }

    /** Admin notice for the limits that are near or over (only on Davix pages). */
    public static function admin_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 0 !== strpos( $page, 'davix' ) ) {
            return;
        }
        $state = get_option( self::OPT_STATE, array() );
        if ( ! is_array( $state ) || empty( $state['items'] ) ) {
            return;
        }
        foreach ( $state['items'] as $item ) {
            if ( 'ok' === $item['level'] ) {
                continue;
            }
            $amount = $item['limit'] > 0 ? sprintf( '%s of %s', self::money( $item['spent'] ), self::money( $item['limit'] ) ) : sprintf( '%s of %s tokens', number_format_i18n( $item['tokens'] ), number_format_i18n( $item['token_limit'] ) );
            printf(
                '<div class="notice %1$s"><p><strong>Davix AI:</strong> %2$s</p></div>',
                'limit' === $item['level'] ? 'notice-error' : 'notice-warning',
                esc_html( sprintf(
                    /* translators: 1: plugin name, 2: used amount */
                    'limit' === $item['level'] ? __( 'The AI budget of %1$s has been reached (%2$s).', 'davix-h2i' ) : __( 'The AI budget of %1$s is nearly used up (%2$s).', 'davix-h2i' ),
                    $item['label'],
                    $amount
                ) )
            );
        }
    }

    /** Forget the short-lived spending numbers (not every cache back end can flush one group). */
    public static function flush_cache() {
        if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
            wp_cache_flush_group( self::CACHE_GROUP );
            return;
        }
        if ( function_exists( 'wp_cache_flush_runtime' ) ) {
            wp_cache_flush_runtime();
        }
    }
}

} // class_exists

if ( ! class_exists( 'Davix_Usage_Notify' ) ) {

/**
 * Notifications of the usage kit: the branded e-mail (alerts and the weekly summary), Telegram, the addresses and chat IDs, and the test buttons.
 */
final class Davix_Usage_Notify {

    const OPT_TG    = 'davix_usage_telegram';
    const CRON      = 'davix_usage_weekly_standalone';
    const TEST_NONCE = 'davix_usage_notify_test';

    public static function init() {
        add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
        add_action( 'init', array( __CLASS__, 'sync_schedule' ), 31 );
        add_action( self::CRON, array( __CLASS__, 'send_standalone_weekly' ) );
        add_action( 'wp_ajax_davix_usage_test_mail', array( __CLASS__, 'ajax_test_mail' ) );
        add_action( 'wp_ajax_davix_usage_test_telegram', array( __CLASS__, 'ajax_test_telegram' ) );
        add_action( 'wp_ajax_davix_usage_test_token', array( __CLASS__, 'ajax_test_token' ) );
    }

    public static function schedules( $s ) {
        if ( ! isset( $s['davix_weekly'] ) ) {
            $s['davix_weekly'] = array( 'interval' => 7 * DAY_IN_SECONDS, 'display' => __( 'Once a week', 'davix-h2i' ) );
        }
        return $s;
    }

    // ── addresses and chat IDs ───────────────────────────────────────────────────────────

    /** A stored list ("a, b") as rows. */
    public static function split_list( $raw ) {
        $out = array();
        foreach ( (array) ( is_array( $raw ) ? $raw : preg_split( '/[\s,;]+/', (string) $raw ) ) as $i ) {
            if ( '' !== trim( (string) $i ) ) {
                $out[] = trim( (string) $i );
            }
        }
        return $out;
    }

    /** Valid, unique e-mail addresses from a list or from "a, b; c". */
    public static function emails( $raw ) {
        $list = is_array( $raw ) ? $raw : preg_split( '/[\s,;]+/', (string) $raw );
        $out  = array();
        foreach ( (array) $list as $a ) {
            $a = trim( (string) $a );
            if ( '' !== $a && is_email( $a ) ) {
                $out[] = $a;
            }
        }
        return array_values( array_unique( $out ) );
    }

    /** Telegram chat IDs (numbers, negative for groups) or @channel names. */
    public static function chats( $raw ) {
        $list = is_array( $raw ) ? $raw : preg_split( '/[\s,;]+/', (string) $raw );
        $out  = array();
        foreach ( (array) $list as $c ) {
            $c = trim( (string) $c );
            if ( preg_match( '/^(-?\d{5,20}|@[A-Za-z0-9_]{4,})$/', $c ) ) {
                $out[] = $c;
            }
        }
        return array_values( array_unique( $out ) );
    }

    // ── Telegram ─────────────────────────────────────────────────────────────────────────

    public static function token() {
        $o = get_option( self::OPT_TG, array() );
        return ( is_array( $o ) && ! empty( $o['token'] ) ) ? (string) $o['token'] : '';
    }

    public static function save_token( $token ) {
        $token = trim( (string) $token );
        if ( preg_match( '/^\d{5,}:[A-Za-z0-9_-]{20,}$/', $token ) ) {
            update_option( self::OPT_TG, array( 'token' => $token ), false );
            return true;
        }
        return false;
    }

    /** @return array|WP_Error The "result" of the Telegram answer. */
    public static function tg_call( $method, array $body, $token = '' ) {
        $token = $token ? $token : self::token();
        if ( '' === $token ) {
            return new WP_Error( 'no_token', __( 'Add the Telegram bot token first.', 'davix-h2i' ) );
        }
        $r = wp_remote_post( 'https://api.telegram.org/bot' . $token . '/' . $method, array( 'timeout' => 15, 'body' => $body ) );
        if ( is_wp_error( $r ) ) {
            return $r;
        }
        $j = json_decode( (string) wp_remote_retrieve_body( $r ), true );
        if ( empty( $j['ok'] ) ) {
            return new WP_Error( 'telegram', isset( $j['description'] ) ? (string) $j['description'] : __( 'Telegram did not accept the request.', 'davix-h2i' ) );
        }
        return isset( $j['result'] ) ? (array) $j['result'] : array();
    }

    /** Send an HTML message to every chat. @return array chat => true|error text */
    public static function tg_send( $html, array $chats, $token = '' ) {
        $out = array();
        foreach ( $chats as $chat ) {
            $r = self::tg_call( 'sendMessage', array( 'chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true' ), $token );
            $out[ $chat ] = is_wp_error( $r ) ? $r->get_error_message() : true;
        }
        return $out;
    }

    // ── the message texts ────────────────────────────────────────────────────────────────

    private static function site() {
        return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
    }

    private static function e( $s ) {
        return esc_html( (string) $s );
    }

    /** The branded HTML e-mail. $m: kicker, title, intro, kpis[[label,value,sub]], bars{title, rows[[label,value,pct]]}, meter{label,pct,text,level}, button{label,url}, note. */
    public static function mail_html( array $m ) {
        $blue = '#4da3ff'; $pink = '#ff64b4'; $ink = '#0b0d10';
        $level_color = array( 'ok' => $blue, 'warn' => $pink, 'limit' => '#ef4444' );
        $site  = self::e( self::site() );
        $h     = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>' . self::e( $m['title'] ) . '</title></head>';
        $h    .= '<body style="margin:0;padding:0;background:#eef2f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:' . $ink . ';">';
        $h    .= '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#eef2f9;">' . self::e( $m['intro'] ) . '</div>';
        $h    .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f9;"><tr><td align="center" style="padding:28px 12px;">';
        $h    .= '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #dbe3f0;">';
        // header
        $h    .= '<tr><td bgcolor="#12151b" style="background:#12151b;background-image:linear-gradient(135deg,#1b2a44 0%,#12151b 55%,#3a1a33 100%);padding:28px 32px;">';
        $h    .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="font-size:13px;letter-spacing:3px;font-weight:800;color:' . $blue . ';">DAVIX</td><td align="right" style="font-size:12px;color:#9fb3cf;">' . $site . '</td></tr></table>';
        $h    .= '<div style="margin-top:18px;font-size:11px;letter-spacing:2px;text-transform:uppercase;font-weight:700;color:' . $pink . ';">' . self::e( $m['kicker'] ) . '</div>';
        $h    .= '<div style="margin-top:6px;font-size:26px;line-height:1.2;font-weight:800;color:#ffffff;">' . self::e( $m['title'] ) . '</div>';
        $h    .= '<div style="margin-top:14px;height:4px;width:96px;border-radius:2px;background:' . $blue . ';background-image:linear-gradient(90deg,' . $blue . ',' . $pink . ');"></div>';
        $h    .= '</td></tr>';
        // intro
        $h    .= '<tr><td style="padding:26px 32px 6px;font-size:15px;line-height:1.6;color:#2c3446;">' . self::e( $m['intro'] ) . '</td></tr>';
        // the message people see while AI is stopped
        if ( ! empty( $m['quote'] ) ) {
            $h .= '<tr><td style="padding:12px 32px 4px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="background:#fff4fa;border-left:4px solid ' . $pink . ';border-radius:8px;padding:12px 16px;"><div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#a03a74;font-weight:700;">' . self::e( $m['quote'][0] ) . '</div><div style="margin-top:4px;font-size:14px;line-height:1.5;color:#2c3446;">' . self::e( $m['quote'][1] ) . '</div></td></tr></table></td></tr>';
        }
        // kpis
        if ( ! empty( $m['kpis'] ) ) {
            $n  = count( $m['kpis'] );
            $w  = (int) floor( 100 / max( 1, $n ) );
            $h .= '<tr><td style="padding:14px 26px 4px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>';
            foreach ( $m['kpis'] as $k ) {
                $h .= '<td width="' . $w . '%" valign="top" style="padding:6px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f8fd;border:1px solid #dbe3f0;border-radius:14px;"><tr><td style="padding:14px 16px;">';
                $h .= '<div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#6b7690;font-weight:700;">' . self::e( $k[0] ) . '</div>';
                $h .= '<div style="margin-top:4px;font-size:26px;font-weight:800;color:' . $ink . ';">' . self::e( $k[1] ) . '</div>';
                $h .= '<div style="margin-top:2px;font-size:12px;color:#6b7690;">' . ( ! empty( $k[2] ) ? self::e( $k[2] ) : '&nbsp;' ) . '</div>';
                $h .= '</td></tr></table></td>';
            }
            $h .= '</tr></table></td></tr>';
        }
        // meter
        if ( ! empty( $m['meter'] ) ) {
            $me  = $m['meter'];
            $pct = max( 0, min( 100, (int) $me['pct'] ) );
            $col = isset( $level_color[ $me['level'] ] ) ? $level_color[ $me['level'] ] : $blue;
            $h  .= '<tr><td style="padding:14px 32px 4px;"><div style="font-size:12px;color:#6b7690;font-weight:700;text-transform:uppercase;letter-spacing:1px;">' . self::e( $me['label'] ) . '</div>';
            $h  .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;"><tr><td style="background:#e3eaf5;border-radius:6px;height:12px;"><table role="presentation" width="' . $pct . '%" cellpadding="0" cellspacing="0"><tr><td bgcolor="' . $col . '" style="background:' . $col . ';border-radius:6px;height:12px;font-size:1px;line-height:12px;">&nbsp;</td></tr></table></td></tr></table>';
            $h  .= '<div style="margin-top:6px;font-size:13px;color:#2c3446;">' . self::e( $me['text'] ) . '</div></td></tr>';
        }
        // bars
        if ( ! empty( $m['bars']['rows'] ) ) {
            $h .= '<tr><td style="padding:18px 32px 4px;"><div style="font-size:12px;color:#6b7690;font-weight:700;text-transform:uppercase;letter-spacing:1px;">' . self::e( $m['bars']['title'] ) . '</div>';
            $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;">';
            foreach ( $m['bars']['rows'] as $r ) {
                $pct = max( 2, min( 100, (int) $r[2] ) );
                $h  .= '<tr><td style="padding:7px 0;border-top:1px solid #edf1f8;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="font-size:14px;font-weight:700;color:' . $ink . ';">' . self::e( $r[0] ) . '</td><td align="right" style="font-size:14px;color:#2c3446;">' . self::e( $r[1] ) . '</td></tr></table>';
                $h  .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:5px;"><tr><td style="background:#e3eaf5;border-radius:4px;height:6px;"><table role="presentation" width="' . $pct . '%" cellpadding="0" cellspacing="0"><tr><td bgcolor="' . $blue . '" style="background:' . $blue . ';background-image:linear-gradient(90deg,' . $blue . ',' . $pink . ');border-radius:4px;height:6px;font-size:1px;line-height:6px;">&nbsp;</td></tr></table></td></tr></table></td></tr>';
            }
            $h .= '</table></td></tr>';
        }
        // button
        if ( ! empty( $m['button']['url'] ) ) {
            $h .= '<tr><td align="center" style="padding:26px 32px 10px;"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td align="center" bgcolor="' . $blue . '" style="border-radius:12px;background:' . $blue . ';background-image:linear-gradient(135deg,' . $blue . ',' . $pink . ');"><a href="' . esc_url( $m['button']['url'] ) . '" style="display:inline-block;padding:14px 30px;font-size:15px;font-weight:800;color:' . $ink . ';text-decoration:none;">' . self::e( $m['button']['label'] ) . '</a></td></tr></table></td></tr>';
        }
        if ( ! empty( $m['links'] ) ) {
            $h .= '<tr><td align="center" style="padding:6px 32px 0;font-size:13px;">';
            foreach ( $m['links'] as $lk ) {
                $h .= '<a href="' . esc_url( $lk[1] ) . '" style="color:#0b6fd6;text-decoration:underline;margin:0 8px;">' . self::e( $lk[0] ) . '</a>';
            }
            $h .= '</td></tr>';
        }
        // footer
        $h .= '<tr><td style="padding:22px 32px 28px;font-size:12px;line-height:1.6;color:#7a85a0;text-align:center;border-top:1px solid #edf1f8;">' . self::e( isset( $m['note'] ) ? $m['note'] : '' ) . '<br>' . $site . ' &middot; Davix</td></tr>';
        $h .= '</table></td></tr></table></body></html>';
        return $h;
    }

    /** The same content as plain text (the e-mail's second part). */
    public static function mail_text( array $m ) {
        $l = array( strtoupper( $m['kicker'] ), $m['title'], '', $m['intro'], '' );
        if ( ! empty( $m['quote'] ) ) {
            $l[] = $m['quote'][0] . ': ' . $m['quote'][1];
            $l[] = '';
        }
        foreach ( (array) ( $m['kpis'] ?? array() ) as $k ) {
            $l[] = $k[0] . ': ' . $k[1] . ( ! empty( $k[2] ) ? ' (' . $k[2] . ')' : '' );
        }
        if ( ! empty( $m['meter'] ) ) {
            $l[] = $m['meter']['label'] . ': ' . $m['meter']['text'];
        }
        if ( ! empty( $m['bars']['rows'] ) ) {
            $l[] = '';
            $l[] = $m['bars']['title'];
            foreach ( $m['bars']['rows'] as $r ) {
                $l[] = '- ' . $r[0] . ': ' . $r[1];
            }
        }
        if ( ! empty( $m['button']['url'] ) ) {
            $l[] = '';
            $l[] = $m['button']['label'] . ': ' . $m['button']['url'];
        }
        foreach ( (array) ( $m['links'] ?? array() ) as $lk ) {
            $l[] = $lk[0] . ': ' . $lk[1];
        }
        if ( ! empty( $m['note'] ) ) {
            $l[] = '';
            $l[] = $m['note'];
        }
        return implode( "\n", $l );
    }

    /** A text bar for chats: ▰▰▰▱▱ */
    private static function bar( $pct ) {
        $n = (int) round( max( 0, min( 100, (int) $pct ) ) / 10 );
        return str_repeat( '▰', $n ) . str_repeat( '▱', 10 - $n );
    }

    /** The Telegram text (HTML parse mode): the same data and links as the e-mail, laid out for a chat. */
    public static function tg_text( array $m ) {
        $t  = '<b>DAVIX · ' . self::e( $m['kicker'] ) . '</b>' . "
";
        $t .= '<b>' . self::e( $m['title'] ) . '</b>' . "
" . self::e( self::site() ) . "

" . self::e( $m['intro'] ) . "
";
        if ( ! empty( $m['quote'] ) ) {
            $t .= "
<b>" . self::e( $m['quote'][0] ) . ':</b> <i>' . self::e( $m['quote'][1] ) . '</i>' . "
";
        }
        foreach ( (array) ( $m['kpis'] ?? array() ) as $k ) {
            $t .= "
" . self::e( $k[0] ) . ': <b>' . self::e( $k[1] ) . '</b>' . ( ! empty( $k[2] ) ? ' (' . self::e( $k[2] ) . ')' : '' );
        }
        if ( ! empty( $m['meter'] ) ) {
            $t .= "

" . self::e( $m['meter']['label'] ) . "
" . self::bar( $m['meter']['pct'] ) . ' <b>' . (int) $m['meter']['pct'] . '%</b>' . "
" . self::e( $m['meter']['text'] );
        }
        if ( ! empty( $m['bars']['rows'] ) ) {
            $t .= "

<b>" . self::e( $m['bars']['title'] ) . '</b>';
            foreach ( $m['bars']['rows'] as $r ) {
                $t .= "
" . self::bar( $r[2] ) . ' ' . self::e( $r[0] ) . ' · ' . self::e( $r[1] );
            }
        }
        $links = array();
        if ( ! empty( $m['button']['url'] ) ) {
            $links[] = '<a href="' . htmlspecialchars( esc_url_raw( $m['button']['url'] ), ENT_QUOTES ) . '">' . self::e( $m['button']['label'] ) . '</a>';
        }
        foreach ( (array) ( $m['links'] ?? array() ) as $lk ) {
            $links[] = '<a href="' . htmlspecialchars( esc_url_raw( $lk[1] ), ENT_QUOTES ) . '">' . self::e( $lk[0] ) . '</a>';
        }
        if ( $links ) {
            $t .= "

" . implode( '  ·  ', $links );
        }
        if ( ! empty( $m['note'] ) ) {
            $t .= "

<i>" . self::e( $m['note'] ) . '</i>';
        }
        return $t;
    }

    public static function alt_body( $phpmailer ) {
        if ( ! empty( $GLOBALS['davix_usage_alt_body'] ) ) {
            $phpmailer->AltBody = $GLOBALS['davix_usage_alt_body'];
        }
    }

    /** E-mail in the brand design, with a plain-text part. */
    public static function send_mail( array $to, $subject, array $m ) {
        if ( ! $to ) {
            return false;
        }
        $GLOBALS['davix_usage_alt_body'] = self::mail_text( $m );
        add_action( 'phpmailer_init', array( __CLASS__, 'alt_body' ) );
        $ok = wp_mail( $to, $subject, self::mail_html( $m ), array( 'Content-Type: text/html; charset=UTF-8' ) );
        remove_action( 'phpmailer_init', array( __CLASS__, 'alt_body' ) );
        unset( $GLOBALS['davix_usage_alt_body'] );
        return (bool) $ok;
    }

    // ── what is sent ─────────────────────────────────────────────────────────────────────

    private static function money( $v ) {
        return Davix_Usage_Kit::money( (float) $v );
    }

    /** The budget profile whose addresses and chats receive the report of a context. */
    private static function profile_for( $context ) {
        if ( 'engine' === $context ) {
            $cfg = Davix_Usage_Kit::engine_config();
            return $cfg['shared'];
        }
        return Davix_Usage_Kit::plugin_profile( $context );
    }

    /** Last 7 days for one plugin or for all, by plugin. */
    public static function week( $context ) {
        global $wpdb;
        Davix_Usage_Kit::ensure_table();
        $table = Davix_Usage_Kit::table();
        $since = gmdate( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) . ' UTC' ) - 7 * DAY_IN_SECONDS );
        $rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT module, COUNT(*) AS n, COALESCE(SUM(total_tokens),0) AS tok, COALESCE(SUM(estimated_cost),0) AS cost FROM {$table} WHERE created_at >= %s GROUP BY module", $since ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $out   = array( 'cost' => 0.0, 'requests' => 0, 'tokens' => 0, 'plugins' => array() );
        $defs  = Davix_Usage_Kit::plugins();
        foreach ( $rows as $r ) {
            $plugin = Davix_Usage_Kit::plugin_for_module( $r['module'] );
            if ( 'engine' !== $context && $plugin !== $context ) {
                continue;
            }
            $label = isset( $defs[ $plugin ] ) ? $defs[ $plugin ]['label'] : $plugin;
            if ( ! isset( $out['plugins'][ $label ] ) ) {
                $out['plugins'][ $label ] = array( 'cost' => 0.0, 'n' => 0 );
            }
            $out['plugins'][ $label ]['cost'] += (float) $r['cost'];
            $out['plugins'][ $label ]['n']    += (int) $r['n'];
            $out['cost']                      += (float) $r['cost'];
            $out['requests']                  += (int) $r['n'];
            $out['tokens']                    += (int) $r['tok'];
        }
        uasort( $out['plugins'], static function ( $a, $b ) {
            return $b['cost'] <=> $a['cost'];
        } );
        return $out;
    }

    /** The content of the weekly summary. $sample fills in made-up numbers for the test buttons. */
    public static function weekly_content( $context, $sample = false ) {
        $site = self::site();
        $w    = $sample ? array( 'cost' => 4.37, 'requests' => 1284, 'tokens' => 2100000, 'plugins' => array( 'Davix Reply' => array( 'cost' => 2.10, 'n' => 640 ), 'Davix Creator' => array( 'cost' => 1.52, 'n' => 380 ), 'Davix SEO' => array( 'cost' => 0.75, 'n' => 264 ) ) ) : self::week( $context );
        $bars = array();
        $max  = 0.0;
        foreach ( $w['plugins'] as $p ) {
            $max = max( $max, $p['cost'] );
        }
        foreach ( $w['plugins'] as $label => $p ) {
            $bars[] = array( $label, sprintf( '%s · %s', self::money( $p['cost'] ), sprintf( /* translators: %s: number */ _n( '%s request', '%s requests', $p['n'], 'davix-h2i' ), number_format_i18n( $p['n'] ) ) ), $max > 0 ? round( 100 * $p['cost'] / $max ) : 0 );
        }
        $m = array(
            'kicker' => __( 'Weekly AI summary', 'davix-h2i' ),
            'title'  => sprintf( /* translators: %s: site */ __( 'AI use on %s this week', 'davix-h2i' ), $site ),
            'intro'  => __( 'Here is what AI cost over the last 7 days and where it was used.', 'davix-h2i' ),
            'kpis'   => array(
                array( __( 'Estimated cost', 'davix-h2i' ), self::money( $w['cost'] ), __( 'last 7 days', 'davix-h2i' ) ),
                array( __( 'Requests', 'davix-h2i' ), number_format_i18n( $w['requests'] ), '' ),
                array( __( 'Tokens', 'davix-h2i' ), number_format_i18n( $w['tokens'] ), '' ),
            ),
            'button' => array( 'label' => __( 'Open the dashboard', 'davix-h2i' ), 'url' => 'engine' === $context ? admin_url( 'admin.php?page=davix-ai-engine-dashboard' ) : admin_url() ),
            'links'  => 'engine' === $context ? array( array( __( 'Usage settings and budget', 'davix-h2i' ), admin_url( 'admin.php?page=davix-webhook-integrations&tab=openai-usage' ) ) ) : array(),
            'note'   => __( 'You get this every Monday. Switch it off in the Usage settings.', 'davix-h2i' ),
        );
        if ( $bars ) {
            $m['bars'] = array( 'title' => __( 'By plugin', 'davix-h2i' ), 'rows' => $bars );
        }
        $meter = self::month_meter( $context, $sample );
        if ( $meter ) {
            $m['meter'] = $meter;
        }
        if ( $sample ) {
            $m['note'] = __( 'This is a test message with sample numbers. ', 'davix-h2i' ) . $m['note'];
        }
        return $m;
    }

    private static function month_meter( $context, $sample ) {
        if ( $sample ) {
            return array( 'label' => __( 'This month', 'davix-h2i' ), 'pct' => 42, 'text' => sprintf( '%s / %s (42%%)', self::money( 4.2 ), self::money( 10 ) ), 'level' => 'ok' );
        }
        $keys = class_exists( 'Davix_Usage_UI' ) ? Davix_Usage_UI::plugin_keys( $context ) : array( $context );
        foreach ( Davix_Usage_Kit::limits( $keys ) as $limit ) {
            $p = $limit['profile'];
            if ( empty( $p['enabled'] ) || $p['limit'] <= 0 ) {
                continue;
            }
            $spent = Davix_Usage_Kit::spent( $limit['modules'], $p['reset_day'], true, isset( $limit['kind'] ) ? $limit['kind'] : '', isset( $limit['aud'] ) ? $limit['aud'] : '' );
            $pct   = (int) round( 100 * $spent['cost'] / $p['limit'] );
            return array( 'label' => $limit['label'], 'pct' => $pct, 'text' => sprintf( '%s / %s (%d%%)', self::money( $spent['cost'] ), self::money( $p['limit'] ), $pct ), 'level' => Davix_Usage_Kit::level_of( $limit, $spent ) );
        }
        return null;
    }

    /** Send the weekly summary of one context. It does not depend on the alert switches: e-mail goes to the addresses (or the admin), Telegram to the chat IDs once a bot token is saved. */
    public static function weekly( $context ) {
        $p  = self::profile_for( $context );
        $to = self::emails( $p['notify_to'] );
        if ( ! $to && is_email( get_option( 'admin_email' ) ) ) {
            $to = array( get_option( 'admin_email' ) );
        }
        $m  = self::weekly_content( $context );
        $ok = self::send_mail( $to, sprintf( /* translators: %s: site */ __( '[%s] Weekly AI summary', 'davix-h2i' ), self::site() ), $m );
        $chats = self::chats( $p['tg_to'] );
        if ( $chats && '' !== self::token() ) {
            $sent = self::tg_send( self::tg_text( $m ), $chats );
            $ok   = $ok || in_array( true, $sent, true );
        }
        return $ok;
    }

    /** A budget warning or limit: e-mail and/or Telegram. */
    public static function alert( array $limit, $level, array $spent, $line, $used ) {
        $p     = $limit['profile'];
        $pct   = $p['limit'] > 0 ? (int) round( 100 * $spent['cost'] / $p['limit'] ) : ( $p['token_limit'] > 0 ? (int) round( 100 * $spent['tokens'] / $p['token_limit'] ) : 0 );
        $m     = array(
            'kicker' => 'limit' === $level ? __( 'Budget reached', 'davix-h2i' ) : __( 'Budget warning', 'davix-h2i' ),
            'title'  => sprintf( /* translators: %s: plugin name */ __( 'AI budget of %s', 'davix-h2i' ), $limit['label'] ),
            'intro'  => $line,
            'kpis'   => array( array( __( 'Used', 'davix-h2i' ), $used, '' ), array( __( 'Share', 'davix-h2i' ), $pct . '%', '' ) ),
            'meter'  => array( 'label' => __( 'Budget', 'davix-h2i' ), 'pct' => $pct, 'text' => $used, 'level' => $level ),
            'button' => array( 'label' => __( 'Open the Usage settings', 'davix-h2i' ), 'url' => admin_url() ),
            'note'   => __( 'You are getting this because notifications are on for this budget.', 'davix-h2i' ),
        );
        if ( 'limit' === $level && 'block' === $p['mode'] ) {
            $m['quote'] = array( __( 'Message shown instead of AI answers', 'davix-h2i' ), '' !== trim( (string) $p['message'] ) ? (string) $p['message'] : __( 'The AI budget has been reached.', 'davix-h2i' ) );
        }
        if ( ! empty( $p['notify'] ) ) {
            $to = self::emails( $p['notify_to'] );
            if ( ! $to && is_email( get_option( 'admin_email' ) ) ) {
                $to = array( get_option( 'admin_email' ) );
            }
            self::send_mail( $to, sprintf( /* translators: %s: site name */ __( '[%s] AI spending notice', 'davix-h2i' ), self::site() ), $m );
        }
        if ( ! empty( $p['tg'] ) ) {
            $chats = self::chats( $p['tg_to'] );
            if ( $chats ) {
                self::tg_send( self::tg_text( $m ), $chats );
            }
        }
    }

    // ── the weekly job of a plugin used on its own (the Engine keeps its own job) ──────────

    private static function standalone_keys() {
        $out = array();
        if ( Davix_Usage_Kit::engine_active() ) {
            return $out;
        }
        foreach ( array_keys( Davix_Usage_Kit::registered() ) as $key ) {
            if ( 'engine' !== $key && isset( Davix_Usage_Kit::plugins()[ $key ] ) ) {
                $p = Davix_Usage_Kit::plugin_profile( $key );
                if ( ! empty( $p['weekly'] ) ) {
                    $out[] = $key;
                }
            }
        }
        return $out;
    }

    public static function sync_schedule() {
        $next = wp_next_scheduled( self::CRON );
        $want = (bool) self::standalone_keys();
        if ( $want && ! $next ) {
            $at = ( new DateTimeImmutable( 'now', wp_timezone() ) )->modify( 'next monday 08:00' )->getTimestamp();
            wp_schedule_event( $at, 'davix_weekly', self::CRON );
        } elseif ( ! $want && $next ) {
            wp_clear_scheduled_hook( self::CRON );
        }
    }

    public static function send_standalone_weekly() {
        foreach ( self::standalone_keys() as $key ) {
            self::weekly( $key );
        }
    }

    // ── the test buttons ─────────────────────────────────────────────────────────────────

    private static function test_guard() {
        check_ajax_referer( self::TEST_NONCE );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'davix-h2i' ) ), 403 );
        }
    }

    public static function ajax_test_mail() {
        self::test_guard();
        $to = self::emails( isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '' );
        if ( ! $to && is_email( get_option( 'admin_email' ) ) ) {
            $to = array( get_option( 'admin_email' ) );
        }
        if ( ! $to ) {
            wp_send_json_error( array( 'message' => __( 'Add an e-mail address first.', 'davix-h2i' ) ) );
        }
        $ok = self::send_mail( $to, sprintf( /* translators: %s: site */ __( '[%s] Test of the weekly AI summary', 'davix-h2i' ), self::site() ), self::weekly_content( 'engine', true ) );
        if ( $ok ) {
            wp_send_json_success( array( 'message' => sprintf( /* translators: %s: addresses */ __( 'Test e-mail sent to %s.', 'davix-h2i' ), implode( ', ', $to ) ) ) );
        }
        wp_send_json_error( array( 'message' => __( 'The server could not send the e-mail. Check the site\'s mail settings.', 'davix-h2i' ) ) );
    }

    public static function ajax_test_telegram() {
        self::test_guard();
        $chats = self::chats( isset( $_POST['chats'] ) ? sanitize_text_field( wp_unslash( $_POST['chats'] ) ) : '' );
        $typed = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
        if ( ! $chats ) {
            wp_send_json_error( array( 'message' => __( 'Add a Telegram chat ID first.', 'davix-h2i' ) ) );
        }
        $res = self::tg_send( self::tg_text( self::weekly_content( 'engine', true ) ), $chats, $typed );
        $bad = array_filter( $res, static function ( $r ) {
            return true !== $r;
        } );
        if ( ! $bad ) {
            wp_send_json_success( array( 'message' => sprintf( /* translators: %d: number of chats */ _n( 'Test message sent to %d chat.', 'Test message sent to %d chats.', count( $res ), 'davix-h2i' ), count( $res ) ) ) );
        }
        $first = reset( $bad );
        wp_send_json_error( array( 'message' => sprintf( /* translators: 1: chat, 2: reason */ __( 'Chat %1$s: %2$s', 'davix-h2i' ), key( $bad ), $first ) ) );
    }

    public static function ajax_test_token() {
        self::test_guard();
        $typed = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
        $r     = self::tg_call( 'getMe', array(), $typed );
        if ( is_wp_error( $r ) ) {
            wp_send_json_error( array( 'message' => $r->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => sprintf( /* translators: %s: bot name */ __( 'Connected as @%s.', 'davix-h2i' ), isset( $r['username'] ) ? $r['username'] : '' ) ) );
    }
}

Davix_Usage_Notify::init();

} // class_exists Davix_Usage_Notify
