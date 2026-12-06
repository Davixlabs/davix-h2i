<?php
/**
 * Davix Usage UI — the dashboard and the budget screen, identical in the AI Engine and in every stand-alone plugin.
 *
 * Dashboard: the data is collected here (daily rows by plugin, module, model and provider) and sent to a small script
 * that lets the user change metric, grouping, period and plugins without reloading.
 * Budget: one form. In the Engine it holds a shared pool or one limit per plugin; in a stand-alone plugin it holds the
 * limit of that plugin only. Saved through admin-post, then back to the screen it came from.
 *
 * The text of a request is never shown or stored here: only counts, models and costs.
 *
 * @package DavixAIEngine
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries run on the plugins' own usage table; every dynamic value goes through $wpdb->prepare().

if ( ! class_exists( 'Davix_Usage_UI' ) ) {

class Davix_Usage_UI {

    const SAVE_ACTION   = 'davix_usage_budget_save';
    const LAYOUT_ACTION = 'davix_usage_layout';

    private static $booted = false;

    /** @var string Id of the form the budget fields belong to (the form itself is printed in the footer, so the fields can sit inside a plugin's own settings form). */
    private static $form_id = '';

    public static function init() {
        if ( self::$booted ) {
            return;
        }
        self::$booted = true;
        add_action( 'admin_post_' . self::SAVE_ACTION, array( __CLASS__, 'handle_save' ) );
        add_action( 'wp_ajax_' . self::LAYOUT_ACTION, array( __CLASS__, 'ajax_layout' ) );
        add_action( 'admin_notices', array( 'Davix_Usage_Kit', 'admin_notice' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_tone' ), 20 );
    }

    /** The tone layer (green good, yellow in the middle, red bad) on every Davix admin screen, once, from whichever plugin comes first. */
    public static function enqueue_tone( $hook ) {
        if ( false === strpos( (string) $hook, 'davix' ) || wp_style_is( 'davix-tone', 'enqueued' ) ) {
            return;
        }
        $root = dirname( __FILE__, 4 );
        $css  = 'assets/css/shared/davix-tone.css';
        if ( ! file_exists( $root . '/' . $css ) ) {
            return;
        }
        wp_enqueue_style( 'davix-tone', plugin_dir_url( $root . '/index.php' ) . $css, array(), (string) filemtime( $root . '/' . $css ) );
        $js = 'assets/js/shared/davix-tone.js';
        if ( file_exists( $root . '/' . $js ) ) {
            wp_enqueue_script( 'davix-tone', plugin_dir_url( $root . '/index.php' ) . $js, array(), (string) filemtime( $root . '/' . $js ), true );
        }
    }

    // ───────────────────────────────────────────────────────────────────────────── assets

    /** Enqueue the dashboard script and style from whichever plugin is rendering. */
    public static function enqueue( $context ) {
        $file = self::plugin_file( $context );
        if ( ! $file ) {
            return;
        }
        $dir  = plugin_dir_path( $file );
        $css  = 'assets/css/shared/davix-usage.css';
        $js   = 'assets/js/shared/davix-usage.js';
        wp_enqueue_style( 'davix-usage', plugins_url( $css, $file ), array(), file_exists( $dir . $css ) ? filemtime( $dir . $css ) : Davix_Usage_Kit::VERSION );
        wp_enqueue_script( 'davix-usage', plugins_url( $js, $file ), array(), file_exists( $dir . $js ) ? filemtime( $dir . $js ) : Davix_Usage_Kit::VERSION, true );
    }

    private static function plugin_file( $context ) {
        if ( 'engine' === $context && defined( 'DAVIX_AI_ENGINE_PLUGIN_FILE' ) ) {
            return DAVIX_AI_ENGINE_PLUGIN_FILE;
        }
        $reg = Davix_Usage_Kit::registered( $context );
        if ( $reg && ! empty( $reg['file'] ) ) {
            return $reg['file'];
        }
        $any = Davix_Usage_Kit::registered();
        $one = reset( $any );
        return $one && ! empty( $one['file'] ) ? $one['file'] : '';
    }

    // ───────────────────────────────────────────────────────────────────────────── dashboard data

    /**
     * Which plugins the dashboard shows.
     *
     * @param string $context 'engine' (every installed plugin) or a plugin key (only that plugin).
     * @return string[]
     */
    public static function plugin_keys( $context ) {
        if ( 'engine' !== $context ) {
            return array( $context );
        }
        $keys = array( 'engine' );
        foreach ( array_keys( Davix_Usage_Kit::registered() ) as $key ) {
            if ( 'engine' !== $key && isset( Davix_Usage_Kit::plugins()[ $key ] ) ) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    public static function data( $context ) {
        global $wpdb;
        $keys  = self::plugin_keys( $context );
        $defs  = Davix_Usage_Kit::plugins();
        $out   = array(
            'context' => $context,
            'plugins' => array(),
            'rows'    => array(),
            'recent'  => array(),
            'limits'  => array(),
            'today'   => current_time( 'Y-m-d' ),
            'period'  => Davix_Usage_Kit::period( 1 ),
            'blocked' => Davix_Usage_Kit::blocked_counts(),
            'site'    => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url() ),
        );
        foreach ( $keys as $key ) {
            $out['plugins'][ $key ] = array( 'label' => $defs[ $key ]['label'], 'short' => $defs[ $key ]['short'], 'color' => $defs[ $key ]['color'] );
        }
        Davix_Usage_Kit::ensure_table();
        $table = Davix_Usage_Kit::table();
        $since = gmdate( 'Y-m-d 00:00:00', strtotime( current_time( 'Y-m-d' ) . ' -120 days' ) );

        $where  = 'created_at >= %s';
        $params = array( $since );
        if ( 'engine' !== $context ) {
            $mods = Davix_Usage_Kit::modules_of( $context );
            if ( ! $mods ) {
                $mods = array( '-' );
            }
            $where .= ' AND module IN (' . implode( ',', array_fill( 0, count( $mods ), '%s' ) ) . ')';
            $params = array_merge( $params, $mods );
        }
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE(created_at) AS d, module, model, provider_mode, SUM(prompt_tokens) AS pt, SUM(completion_tokens) AS ct, COUNT(*) AS n, COALESCE(SUM(estimated_cost),0) AS cost, SUM(CASE WHEN estimated_cost IS NULL THEN 1 ELSE 0 END) AS unpriced FROM {$table} WHERE {$where} GROUP BY d, module, model, provider_mode ORDER BY d ASC LIMIT 20000",
            $params
        ), ARRAY_A );
        foreach ( (array) $rows as $r ) {
            $plugin = Davix_Usage_Kit::plugin_for_module( $r['module'] );
            if ( ! isset( $out['plugins'][ $plugin ] ) ) {
                continue;
            }
            $out['rows'][] = array( $r['d'], $plugin, Davix_Usage_Kit::module_label( $r['module'] ), (string) $r['model'], (string) $r['provider_mode'], (int) $r['pt'], (int) $r['ct'], (int) $r['n'], round( (float) $r['cost'], 6 ), (int) $r['unpriced'] );
        }
        $recent = $wpdb->get_results( $wpdb->prepare(
            "SELECT created_at, module, model, total_tokens, estimated_cost FROM {$table} WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT 10",
            $params
        ), ARRAY_A );
        foreach ( (array) $recent as $r ) {
            $plugin = Davix_Usage_Kit::plugin_for_module( $r['module'] );
            if ( ! isset( $out['plugins'][ $plugin ] ) ) {
                continue;
            }
            $out['recent'][] = array( mysql2date( 'M j, H:i', $r['created_at'] ), $plugin, Davix_Usage_Kit::module_label( $r['module'] ), (string) $r['model'], (int) $r['total_tokens'], null === $r['estimated_cost'] ? null : round( (float) $r['estimated_cost'], 6 ) );
        }
        foreach ( Davix_Usage_Kit::limits( $keys ) as $limit ) {
            $p = $limit['profile'];
            if ( empty( $p['enabled'] ) || ( $p['limit'] <= 0 && $p['token_limit'] <= 0 ) ) {
                continue;
            }
            $spent = Davix_Usage_Kit::spent( $limit['modules'], $p['reset_day'], true, isset( $limit['kind'] ) ? $limit['kind'] : '', isset( $limit['aud'] ) ? $limit['aud'] : '' );
            $out['limits'][] = array(
                'id'          => $limit['id'],
                'label'       => $limit['label'],
                'color'       => $limit['plugin'] && isset( $defs[ $limit['plugin'] ] ) ? $defs[ $limit['plugin'] ]['color'] : '#4da3ff',
                'spent'       => round( $spent['cost'], 4 ),
                'tokens'      => $spent['tokens'],
                'limit'       => $p['limit'],
                'token_limit' => $p['token_limit'],
                'mode'        => $p['mode'],
                'level'       => Davix_Usage_Kit::level_of( $limit, $spent ),
                'ends'        => mysql2date( 'M j', Davix_Usage_Kit::period( $p['reset_day'] )['end'] ),
            );
        }
        $out['hasPricing'] = true;
        return $out;
    }

    /**
     * Print the dashboard. The page around it (title, tabs) belongs to the plugin.
     *
     * @param string $context 'engine' or a plugin key.
     * @param array  $extra   { export_url?: string, budget_url?: string }
     */
    public static function render_dashboard( $context, array $extra = array() ) {
        self::init();
        self::enqueue( $context );
        $data           = self::data( $context );
        $data['links']  = array(
            'budget' => isset( $extra['budget_url'] ) ? (string) $extra['budget_url'] : '',
            'export' => isset( $extra['export_url'] ) ? (string) $extra['export_url'] : '',
        );
        $data['i18n']   = self::strings();
        $data['models'] = self::plugin_models( self::plugin_keys( $context ), $context );
        if ( ! empty( $extra['model'] ) && is_array( $extra['model'] ) ) {
            // A plugin with a richer dashboard than the shared kit offers brings its own model (and keeps its AI widgets off until added).
            $defs = Davix_Usage_Kit::plugins();
            $data['models'][ $context ] = array( 'label' => isset( $defs[ $context ] ) ? $defs[ $context ]['label'] : $context, 'color' => isset( $defs[ $context ] ) ? $defs[ $context ]['color'] : '#4da3ff', 'model' => $extra['model'] );
        }
        if ( ! empty( $extra['ai_hidden'] ) ) {
            $data['aiHidden'] = true;
        }
        $data['layout'] = self::layout( $context );
        $data['ajax']   = array( 'url' => admin_url( 'admin-ajax.php' ), 'action' => self::LAYOUT_ACTION, 'nonce' => wp_create_nonce( self::LAYOUT_ACTION ) );
        ?>
        <div class="dvx-ud" data-dvx-usage-dashboard>
            <script type="application/json" class="dvx-ud-data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON for the script, tag characters are hex-escaped. ?></script>
            <div class="dvx-ud-root"><p class="dvx-ud-loading"><?php esc_html_e( 'Loading usage…', 'davix-h2i' ); ?></p></div>
        </div>
        <?php
    }


    // ───────────────────────────────────────────────────────────────────────────── a widget dashboard without AI usage

    /**
     * The same dashboard for a plugin that has no AI cost to show (Vault, H2I, Speed, PWA): only that plugin's own widgets.
     *
     * @param string $context Short id of the plugin (it names the saved layout).
     * @param array  $entry   { label, color, model: { kpis, attention, facts, gauge, chart, setup } } (the dashboard kit's model format)
     * @param array  $extra   { before?: callable, links?: array }
     */
    public static function render_widgets( $context, array $entry, array $extra = array() ) {
        self::init();
        $context = sanitize_key( $context );
        self::enqueue( $context );
        $label = isset( $entry['label'] ) ? (string) $entry['label'] : $context;
        $data  = array(
            'context' => $context,
            'ai'      => false,
            'plugins' => array( $context => array( 'label' => $label, 'short' => $label, 'color' => isset( $entry['color'] ) ? $entry['color'] : '#4da3ff' ) ),
            'rows'    => array(),
            'recent'  => array(),
            'limits'  => array(),
            'blocked' => array(),
            'site'    => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url() ),
            'today'   => current_time( 'Y-m-d' ),
            'period'  => array( 'start' => current_time( 'Y-m-01 00:00:00' ), 'end' => current_time( 'Y-m-01 00:00:00' ), 'key' => '', 'days' => 30, 'elapsed' => 1 ),
            'links'   => array( 'budget' => '', 'export' => '' ),
            'i18n'    => self::strings(),
            'models'  => array( $context => array( 'label' => $label, 'color' => isset( $entry['color'] ) ? $entry['color'] : '#4da3ff', 'model' => isset( $entry['model'] ) ? $entry['model'] : array() ) ),
            'layout'  => self::layout( $context ),
            'ajax'    => array( 'url' => admin_url( 'admin-ajax.php' ), 'action' => self::LAYOUT_ACTION, 'nonce' => wp_create_nonce( self::LAYOUT_ACTION ) ),
        );
        ?>
        <div class="dvx-ud" data-dvx-usage-dashboard>
            <script type="application/json" class="dvx-ud-data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON for the script, tag characters are hex-escaped. ?></script>
            <div class="dvx-ud-root"><p class="dvx-ud-loading"><?php esc_html_e( 'Loading…', 'davix-h2i' ); ?></p></div>
        </div>
        <?php
    }

    // ───────────────────────────────────────────────────────────────────────────── plugin widgets and layout

    /**
     * Each plugin's own dashboard numbers (the model the shared dashboard kit already collects for the WordPress dashboard
     * widget), so the plugin can show them as widgets here.
     *
     * @param string[] $keys Plugin keys of the Usage Kit.
     * @return array<string,array>
     */
    private static function plugin_models( array $keys, $context = '' ) {
        if ( ! class_exists( 'Davix_Dashboard_Kit' ) ) {
            return 'engine' === $context ? self::site_models() : array();
        }
        $ids  = array( 'engine' => 'engine', 'autoreply' => 'reply', 'creator' => 'creator', 'forms' => 'forms', 'davix_seo' => 'seo', 'davix_snippets' => 'snippets' );
        $defs = Davix_Usage_Kit::plugins();
        $out  = array();
        foreach ( $keys as $key ) {
            if ( empty( $ids[ $key ] ) || empty( $defs[ $key ] ) ) {
                continue;
            }
            $m    = Davix_Dashboard_Kit::model( $ids[ $key ] );
            $keep = array();
            foreach ( array( 'kpis', 'attention', 'facts', 'gauge', 'chart', 'setup', 'code' ) as $field ) {
                if ( ! empty( $m[ $field ] ) ) {
                    $keep[ $field ] = $m[ $field ];
                }
            }
            if ( $keep ) {
                $out[ $key ] = array( 'label' => $defs[ $key ]['label'], 'color' => $defs[ $key ]['color'], 'model' => $keep );
            }
        }
        if ( 'engine' === $context ) {
            foreach ( self::site_models() as $key => $model ) {
                $out[ $key ] = $model;
            }
        }
        return $out;
    }

    /**
     * Widgets about the WordPress site itself (content, discussion, updates, people, shop) for the Engine's Dashboard.
     * They are off by default; a person adds the ones they need. Counts only, cached for five minutes.
     *
     * @return array<string,array>
     */
    private static function site_models() {
        $cached = get_transient( 'davix_dash_site_models' );
        if ( is_array( $cached ) ) {
            return $cached;
        }
        $gray = '#94a3b8';
        $out  = array();
        $posts = wp_count_posts( 'post' );
        $pages = wp_count_posts( 'page' );
        $out['site_content'] = array( 'label' => __( 'Site content', 'davix-h2i' ), 'color' => $gray, 'hidden' => true, 'model' => array( 'kpis' => array(
            array( 'label' => __( 'Published posts', 'davix-h2i' ), 'value' => number_format_i18n( (int) $posts->publish ) ),
            array( 'label' => __( 'Published pages', 'davix-h2i' ), 'value' => number_format_i18n( (int) $pages->publish ) ),
            array( 'label' => __( 'Drafts', 'davix-h2i' ), 'value' => number_format_i18n( (int) $posts->draft + (int) $pages->draft ) ),
            array( 'label' => __( 'Scheduled', 'davix-h2i' ), 'value' => number_format_i18n( (int) $posts->future + (int) $pages->future ) ),
        ) ) );
        $comments = wp_count_comments();
        $out['site_discussion'] = array( 'label' => __( 'Comments', 'davix-h2i' ), 'color' => $gray, 'hidden' => true, 'model' => array( 'kpis' => array(
            array( 'label' => __( 'Waiting for approval', 'davix-h2i' ), 'value' => number_format_i18n( (int) $comments->moderated ), 'tone' => $comments->moderated > 0 ? 'warn' : '' ),
            array( 'label' => __( 'Approved', 'davix-h2i' ), 'value' => number_format_i18n( (int) $comments->approved ) ),
            array( 'label' => __( 'Spam', 'davix-h2i' ), 'value' => number_format_i18n( (int) $comments->spam ) ),
        ) ) );
        $updates = function_exists( 'wp_get_update_data' ) ? wp_get_update_data() : array( 'counts' => array() );
        $c       = isset( $updates['counts'] ) ? $updates['counts'] : array();
        $attn    = array();
        foreach ( array( 'plugins' => __( 'plugin updates are available.', 'davix-h2i' ), 'themes' => __( 'theme updates are available.', 'davix-h2i' ), 'wordpress' => __( 'WordPress update is available.', 'davix-h2i' ) ) as $k => $text ) {
            if ( ! empty( $c[ $k ] ) ) {
                $attn[] = array( 'tone' => 'warn', 'text' => ( 'wordpress' === $k ? '' : number_format_i18n( (int) $c[ $k ] ) . ' ' ) . $text, 'url' => admin_url( 'update-core.php' ), 'cta' => __( 'Update', 'davix-h2i' ) );
            }
        }
        $out['site_updates'] = array( 'label' => __( 'Updates', 'davix-h2i' ), 'color' => $gray, 'hidden' => true, 'model' => array(
            'kpis'      => array( array( 'label' => __( 'Updates waiting', 'davix-h2i' ), 'value' => number_format_i18n( (int) ( $c['total'] ?? 0 ) ), 'tone' => ! empty( $c['total'] ) ? 'warn' : '' ) ),
            'attention' => $attn,
        ) );
        $users = count_users();
        $out['site_people'] = array( 'label' => __( 'People', 'davix-h2i' ), 'color' => $gray, 'hidden' => true, 'model' => array( 'kpis' => array(
            array( 'label' => __( 'Users', 'davix-h2i' ), 'value' => number_format_i18n( (int) $users['total_users'] ) ),
            array( 'label' => __( 'Administrators', 'davix-h2i' ), 'value' => number_format_i18n( (int) ( $users['avail_roles']['administrator'] ?? 0 ) ) ),
        ) ) );
        if ( function_exists( 'wc_orders_count' ) ) {
            $out['site_shop'] = array( 'label' => __( 'Shop', 'davix-h2i' ), 'color' => $gray, 'hidden' => true, 'model' => array( 'kpis' => array(
                array( 'label' => __( 'Processing orders', 'davix-h2i' ), 'value' => number_format_i18n( (int) wc_orders_count( 'processing' ) ), 'tone' => wc_orders_count( 'processing' ) > 0 ? 'warn' : '' ),
                array( 'label' => __( 'On hold', 'davix-h2i' ), 'value' => number_format_i18n( (int) wc_orders_count( 'on-hold' ) ) ),
                array( 'label' => __( 'Completed', 'davix-h2i' ), 'value' => number_format_i18n( (int) wc_orders_count( 'completed' ) ) ),
            ) ) );
        }
        set_transient( 'davix_dash_site_models', $out, 5 * MINUTE_IN_SECONDS );
        return $out;
    }

    private static function layout_meta_key( $context ) {
        return 'davix_usage_layout_' . sanitize_key( $context );
    }

    /** The saved layout of the current person: order, hidden widgets, sizes. */
    public static function layout( $context ) {
        $saved = get_user_meta( get_current_user_id(), self::layout_meta_key( $context ), true );
        return is_array( $saved ) ? self::clean_layout( $saved ) : new stdClass();
    }

    private static function clean_layout( array $raw ) {
        $ids = static function ( $list ) {
            $out = array();
            foreach ( (array) $list as $id ) {
                $id = is_string( $id ) ? preg_replace( '/[^a-z0-9_\-]/i', '', $id ) : '';
                if ( '' !== $id && strlen( $id ) <= 64 && ! in_array( $id, $out, true ) ) {
                    $out[] = $id;
                }
            }
            return array_slice( $out, 0, 200 );
        };
        $sizes = array();
        foreach ( (array) ( $raw['sizes'] ?? array() ) as $id => $size ) {
            $id = preg_replace( '/[^a-z0-9_\-]/i', '', (string) $id );
            if ( '' !== $id && in_array( (int) $size, array( 1, 2 ), true ) ) {
                $sizes[ $id ] = (int) $size;
            }
        }
        $rows = array();
        foreach ( (array) ( $raw['rows'] ?? array() ) as $id => $n ) {
            $id = preg_replace( '/[^a-z0-9_\-]/i', '', (string) $id );
            if ( '' !== $id && (int) $n >= 1 && (int) $n <= 12 ) {
                $rows[ $id ] = (int) $n;
            }
        }
        $sides = array();
        foreach ( (array) ( $raw['sides'] ?? array() ) as $id => $n ) {
            $id = preg_replace( '/[^a-z0-9_\-]/i', '', (string) $id );
            if ( '' !== $id && in_array( (int) $n, array( 1, 2 ), true ) ) {
                $sides[ $id ] = (int) $n;
            }
        }
        $colors = array();
        foreach ( (array) ( $raw['colors'] ?? array() ) as $id => $hex ) {
            $id = preg_replace( '/[^a-z0-9_\-]/i', '', (string) $id );
            if ( '' !== $id && is_string( $hex ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ) {
                $colors[ $id ] = strtolower( $hex );
            }
        }
        $palette = array();
        foreach ( (array) ( $raw['palette'] ?? array() ) as $hex ) {
            if ( is_string( $hex ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) && count( $palette ) < 14 && ! in_array( strtolower( $hex ), $palette, true ) ) {
                $palette[] = strtolower( $hex );
            }
        }
        return array( 'order' => $ids( $raw['order'] ?? array() ), 'hidden' => $ids( $raw['hidden'] ?? array() ), 'seen' => $ids( $raw['seen'] ?? array() ), 'sizes' => $sizes, 'rows' => $rows, 'sides' => $sides, 'colors' => $colors, 'palette' => $palette );
    }

    /** Save the layout of the current person (their own preference only). */
    public static function ajax_layout() {
        check_ajax_referer( self::LAYOUT_ACTION );
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( null, 403 );
        }
        $context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : '';
        if ( '' === $context || strlen( $context ) > 24 ) {
            wp_send_json_error( null, 400 );
        }
        $json = isset( $_POST['layout'] ) ? json_decode( wp_unslash( $_POST['layout'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every id and size is cleaned in clean_layout().
        if ( ! is_array( $json ) ) {
            wp_send_json_error( null, 400 );
        }
        update_user_meta( get_current_user_id(), self::layout_meta_key( $context ), self::clean_layout( $json ) );
        wp_send_json_success();
    }

    private static function strings() {
        return array(
            'spend'        => __( 'Spend', 'davix-h2i' ),
            'tokens'       => __( 'Tokens', 'davix-h2i' ),
            'requests'     => __( 'Requests', 'davix-h2i' ),
            'projected'    => __( 'Projected this period', 'davix-h2i' ),
            'input'        => __( 'Input', 'davix-h2i' ),
            'output'       => __( 'Output', 'davix-h2i' ),
            'cost'         => __( 'Cost', 'davix-h2i' ),
            'metric'       => __( 'Show', 'davix-h2i' ),
            'group'        => __( 'Group by', 'davix-h2i' ),
            'plugin'       => __( 'Plugin', 'davix-h2i' ),
            'model'        => __( 'Model', 'davix-h2i' ),
            'provider'     => __( 'Provider', 'davix-h2i' ),
            'feature'      => __( 'Feature', 'davix-h2i' ),
            'columns'      => __( 'Columns', 'davix-h2i' ),
            'line'         => __( 'Line', 'davix-h2i' ),
            'share'        => __( 'Share', 'davix-h2i' ),
            'today'        => __( 'Today', 'davix-h2i' ),
            'd7'           => __( '7 days', 'davix-h2i' ),
            'd30'          => __( '30 days', 'davix-h2i' ),
            'd90'          => __( '90 days', 'davix-h2i' ),
            'thismonth'    => __( 'This month', 'davix-h2i' ),
            'lastmonth'    => __( 'Last month', 'davix-h2i' ),
            'plugins'      => __( 'Plugins', 'davix-h2i' ),
            'topmodels'    => __( 'Top models', 'davix-h2i' ),
            'budgets'      => __( 'Budgets', 'davix-h2i' ),
            'recent'       => __( 'Recent requests', 'davix-h2i' ),
            'efficiency'   => __( 'Efficiency', 'davix-h2i' ),
            'avgtokens'    => __( 'Tokens per request', 'davix-h2i' ),
            'avgcost'      => __( 'Cost per request', 'davix-h2i' ),
            'blocked'      => __( 'Requests blocked by a budget', 'davix-h2i' ),
            'unpriced'     => __( 'Requests without a known price', 'davix-h2i' ),
            'nodata'       => __( 'No AI requests in this period yet.', 'davix-h2i' ),
            'nobudget'     => __( 'No budget is set.', 'davix-h2i' ),
            'setbudget'    => __( 'Set a budget', 'davix-h2i' ),
            'ontrack'      => __( 'On track', 'davix-h2i' ),
            'overbudget'   => __( 'Over budget', 'davix-h2i' ),
            'nolimit'      => __( 'No limit set', 'davix-h2i' ),
            'of'           => __( 'of', 'davix-h2i' ),
            'used'         => __( 'used', 'davix-h2i' ),
            'paused'       => __( 'Requests stop at the limit', 'davix-h2i' ),
            'warnonly'     => __( 'Warns only', 'davix-h2i' ),
            'resets'       => __( 'resets', 'davix-h2i' ),
            'export'       => __( 'Export PDF', 'davix-h2i' ),
            'share_of'     => __( 'share', 'davix-h2i' ),
            'vsprev'       => __( 'vs previous period', 'davix-h2i' ),
            'all'          => __( 'All', 'davix-h2i' ),
            'total'        => __( 'Total', 'davix-h2i' ),
            'perday'       => __( 'per day', 'davix-h2i' ),
            'busiest'      => __( 'Busiest day', 'davix-h2i' ),
            'usesmost'     => __( 'Uses most', 'davix-h2i' ),
            'mostreq'      => __( 'Most requests', 'davix-h2i' ),
            'chart'        => __( 'Usage over time', 'davix-h2i' ),
            'attention'    => __( 'Needs attention', 'davix-h2i' ),
            'status'       => __( 'Status', 'davix-h2i' ),
            'nowidgets'    => __( 'No widgets are shown. Use Customize to add some.', 'davix-h2i' ),
            'customize'    => __( 'Customize', 'davix-h2i' ),
            'done'         => __( 'Done', 'davix-h2i' ),
            'movebefore'   => __( 'Move earlier', 'davix-h2i' ),
            'moveafter'    => __( 'Move later', 'davix-h2i' ),
            'onecol'       => __( 'Make it one column wide', 'davix-h2i' ),
            'twocol'       => __( 'Make it two columns wide', 'davix-h2i' ),
            'remove'       => __( 'Remove from the dashboard', 'davix-h2i' ),
            'addwidget'    => __( 'Add a widget', 'davix-h2i' ),
            'copy'         => __( 'Copy', 'davix-h2i' ),
            'shortcuts'    => __( 'Shortcuts', 'davix-h2i' ),
            'copied'       => __( 'Copied', 'davix-h2i' ),
            'compact'      => __( 'compact', 'davix-h2i' ),
            'tall'         => __( 'tall', 'davix-h2i' ),
            'dragwidth'    => __( 'Drag to make it one or two columns wide', 'davix-h2i' ),
            'dragheight'   => __( 'Drag to make it taller or shorter', 'davix-h2i' ),
            'dragboth'     => __( 'Drag to change width and height', 'davix-h2i' ),
            'budgetleft'   => __( 'Budget left', 'davix-h2i' ),
            'providers'    => __( 'By provider', 'davix-h2i' ),
            'weekday'      => __( 'By day of the week', 'davix-h2i' ),
            'left'         => __( 'left', 'davix-h2i' ),
            'daysatpace'   => __( 'days at this pace', 'davix-h2i' ),
            'nospend'      => __( 'nothing spent yet', 'davix-h2i' ),
            'avgday'       => __( 'Average per day', 'davix-h2i' ),
            'when'         => __( 'When', 'davix-h2i' ),
            'problems'     => __( 'Problems', 'davix-h2i' ),
            'warnings'     => __( 'Warnings', 'davix-h2i' ),
            'hints'        => __( 'Hints', 'davix-h2i' ),
            'prevperiod'   => __( 'Previous period', 'davix-h2i' ),
            'aiusage'      => __( 'AI usage', 'davix-h2i' ),
            'close'        => __( 'Close', 'davix-h2i' ),
            'save'         => __( 'Save', 'davix-h2i' ),
            'glance'       => __( '%s at a glance', 'davix-h2i' ),
            'setupnow'     => __( 'Finish the setup', 'davix-h2i' ),
            'hint'         => __( 'This is the recommended dashboard. Press Customize to add more widgets, resize them, and make your own.', 'davix-h2i' ),
            'desc'         => array(
                'ai-spend'      => __( 'What AI has cost in the chosen period. This is an estimate from the provider\'s prices.', 'davix-h2i' ),
                'ai-tokens'     => __( 'Tokens are the small pieces of text AI reads and writes. More tokens means a higher cost.', 'davix-h2i' ),
                'ai-requests'   => __( 'How many times your site asked AI for something.', 'davix-h2i' ),
                'ai-projected'  => __( 'Where the cost will end this month if use stays like it is now.', 'davix-h2i' ),
                'ai-chart'      => __( 'How AI use goes up and down over time. Look for sudden jumps.', 'davix-h2i' ),
                'ai-plugins'    => __( 'Which plugin or feature uses AI the most.', 'davix-h2i' ),
                'ai-budgetleft' => __( 'How much of your monthly limit is still free.', 'davix-h2i' ),
                'ai-budgets'    => __( 'Your limits and how close each one is. Set them in Usage settings.', 'davix-h2i' ),
                'ai-models'     => __( 'The AI models used the most. Cheaper models can lower the cost.', 'davix-h2i' ),
                'ai-providers'  => __( 'Which AI company the requests went to.', 'davix-h2i' ),
                'ai-weekday'    => __( 'On which days of the week AI is used most.', 'davix-h2i' ),
                'ai-recent'     => __( 'The latest AI requests, newest first.', 'davix-h2i' ),
                'ai-efficiency' => __( 'Average cost and size of one request.', 'davix-h2i' ),
                'kpis'          => __( 'The main numbers of this plugin. Start here.', 'davix-h2i' ),
                'gauge'         => __( 'One score for how healthy this plugin is.', 'davix-h2i' ),
                'attention'     => __( 'Things to fix or look at. Each has a button that takes you there.', 'davix-h2i' ),
                'facts'         => __( 'Quick checks of what is switched on and working.', 'davix-h2i' ),
                'actions'       => __( 'Buttons for the things you do most.', 'davix-h2i' ),
                'chart'         => __( 'The same numbers over time, to spot trends.', 'davix-h2i' ),
                'setup'         => __( 'A few questions and the plugin is ready. You only do it once.', 'davix-h2i' ),
                'code'          => __( 'A ready example to copy into your own code.', 'davix-h2i' ),
            ),
            'exporthint'   => __( 'Export this dashboard as a PDF report', 'davix-h2i' ),
            'report'       => __( 'Dashboard report', 'davix-h2i' ),
            'generated'    => __( 'Generated', 'davix-h2i' ),
            'reportintro'  => __( 'This report is a snapshot of the %1$s dashboard of %2$s. It shows the widgets chosen on the dashboard at the moment of export, with the same numbers, charts and colours. Figures cover the period set in each widget (by default the current month).', 'davix-h2i' ),
            'color'        => __( 'Widget colour', 'davix-h2i' ),
            'colorhint'    => __( 'Pick a colour to tell this widget apart from the others. Blue is the default.', 'davix-h2i' ),
            'brandcolors'  => __( 'Brand colours', 'davix-h2i' ),
            'morecolors'   => __( 'More colours', 'davix-h2i' ),
            'custom'       => __( 'Your own colour', 'davix-h2i' ),
            'addcolor'     => __( 'Add a colour', 'davix-h2i' ),
            'savecolor'    => __( 'Add and use', 'davix-h2i' ),
            'cancel'       => __( 'Cancel', 'davix-h2i' ),
            'removecolor'  => __( 'Remove this colour', 'davix-h2i' ),
            'usedefault'   => __( 'Default', 'davix-h2i' ),
            'done'         => __( 'Done', 'davix-h2i' ),
            'reset'        => __( 'Reset to the default layout', 'davix-h2i' ),
        );
    }

    // ───────────────────────────────────────────────────────────────────────────── budget form

    /**
     * Print the budget settings.
     *
     * @param string $context 'engine' (shared pool or one limit per plugin) or a plugin key (that plugin only).
     */
    public static function render_budget( $context ) {
        self::init();
        $is_engine = 'engine' === $context;
        $defs      = Davix_Usage_Kit::plugins();
        $keys      = self::plugin_keys( $context );
        $cfg       = $is_engine ? Davix_Usage_Kit::engine_config() : null;
        $saved     = isset( $_GET['budget'] ) && 'saved' === sanitize_key( wp_unslash( $_GET['budget'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        self::enqueue( $context );
        self::$form_id = 'dvx-ub-form-' . $context;
        add_action( 'admin_footer', static function () use ( $context ) {
            Davix_Usage_UI::print_form( $context );
        } );
        ?>
        <div class="dvx-ub" data-dvx-usage-budget data-context="<?php echo esc_attr( $context ); ?>">
            <?php if ( $saved ) : ?>
                <div class="notice notice-success inline"><p><?php esc_html_e( 'Budget saved.', 'davix-h2i' ); ?></p></div>
            <?php endif; ?>
            <div class="dvx-ub-form">

                <?php if ( $is_engine ) : ?>
                    <div class="dvs-settings-card">
                        <div class="dvs-settings-card-head"><h3><?php esc_html_e( 'How limits apply', 'davix-h2i' ); ?></h3></div>
                        <div class="dvs-settings-card-body">
                            <table class="form-table" role="presentation">
                                <?php
                                self::row_select( 'scope', 'dvx-ub-scope', __( 'Budget type', 'davix-h2i' ), $cfg['scope'], array(
                                    'shared'     => __( 'One shared budget for all plugins', 'davix-h2i' ),
                                    'per_plugin' => __( 'A separate limit for each plugin', 'davix-h2i' ),
                                ), __( 'A shared budget is one amount that every plugin draws from; when it is used up, all of them stop. Separate limits count each plugin on its own.', 'davix-h2i' ) );
                                self::row_toggle( 'weekly_report', __( 'Weekly summary', 'davix-h2i' ), ! empty( $cfg['weekly_report'] ), __( 'Send a summary of AI use every Monday', 'davix-h2i' ), __( 'It goes through every channel that has recipients below: e-mail to the addresses, Telegram to the chat IDs. Fill in one of them for that channel only, or both to use both. The alert switches below do not affect it.', 'davix-h2i' ) );
                                ?>
                            </table>
                        </div>
                    </div>
                    <div class="dvx-ub-scope-panel" data-scope="shared">
                        <?php self::profile_card( 'shared', __( 'Shared budget', 'davix-h2i' ), $cfg['shared'], array_keys( $defs ), __( 'All plugins together', 'davix-h2i' ), false ); ?>
                    </div>
                    <div class="dvx-ub-scope-panel" data-scope="per_plugin">
                        <?php
                        foreach ( $keys as $key ) {
                            self::profile_card( 'plugins][' . $key, $defs[ $key ]['label'], $cfg['plugins'][ $key ], array( $key ), $defs[ $key ]['label'], true );
                        }
                        ?>
                    </div>
                    <?php self::rules_engine( $keys, $cfg ); ?>
                <?php else : ?>
                    <?php
                    self::profile_card( 'plugin', isset( $defs[ $context ] ) ? $defs[ $context ]['label'] : $context, Davix_Usage_Kit::plugin_profile( $context ), array( $context ), '', true );
                    self::rules_standalone( $context, Davix_Usage_Kit::plugin_profile( $context ) );
                    ?>
                <?php endif; ?>

                <p><button type="submit" class="button button-primary" form="<?php echo esc_attr( self::$form_id ); ?>"><?php esc_html_e( 'Save budget', 'davix-h2i' ); ?></button></p>
            </div>
        </div>
        <?php
    }

    /** The real form, printed in the footer: the fields point at it with the form attribute. */
    public static function print_form( $context ) {
        ?>
        <form id="<?php echo esc_attr( 'dvx-ub-form-' . $context ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
            <input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE_ACTION ); ?>">
            <input type="hidden" name="context" value="<?php echo esc_attr( $context ); ?>">
            <?php wp_nonce_field( self::SAVE_ACTION, '_dvx_ub_nonce', true ); ?>
        </form>
        <?php
    }

    /** The limit and the notifications of one budget: two containers. */
    private static function profile_card( $name, $title, array $p, array $plugin_keys, $unused_label, $with_enable ) {
        $modules = array();
        foreach ( $plugin_keys as $key ) {
            $modules = array_merge( $modules, Davix_Usage_Kit::modules_of( $key ) );
        }
        $spent = Davix_Usage_Kit::spent( $modules, $p['reset_day'] );
        $field = static function ( $f ) use ( $name ) {
            return 'profile[' . $name . '][' . $f . ']';
        };
        $slug = sanitize_key( str_replace( array( '[', ']' ), '-', $name ) );
        ?>
        <div class="dvs-settings-card">
            <div class="dvs-settings-card-head">
                <h3><?php echo esc_html( $title ); ?></h3>
            </div>
            <div class="dvs-settings-card-body">
                <table class="form-table" role="presentation">
                    <?php
                    self::row_status( $p, $spent );
                    self::row_toggle( $field( 'enabled' ), __( 'Limit', 'davix-h2i' ), ! empty( $p['enabled'] ), __( 'Use a limit', 'davix-h2i' ), __( 'Turn this on to count the AI spending against the limit below.', 'davix-h2i' ) );
                    self::row_number( $field( 'limit' ), 'dvx-ub-' . $slug . '-limit', __( 'Money limit (USD)', 'davix-h2i' ), $p['limit'] > 0 ? $p['limit'] : '', '0.01', __( 'The most to spend in one budget period. Empty or 0 means no money limit.', 'davix-h2i' ) );
                    self::row_number( $field( 'token_limit' ), 'dvx-ub-' . $slug . '-tokens', __( 'Token limit', 'davix-h2i' ), $p['token_limit'] > 0 ? $p['token_limit'] : '', '1000', __( 'Optional. The most tokens (input and output) in one budget period. Empty or 0 means no token limit.', 'davix-h2i' ) );
                    self::row_select( $field( 'reset_day' ), 'dvx-ub-' . $slug . '-reset', __( 'Starts again on day', 'davix-h2i' ), (string) $p['reset_day'], array_combine( array_map( 'strval', range( 1, 28 ) ), array_map( 'strval', range( 1, 28 ) ) ), __( 'The day of the month the counter goes back to zero. Day 1 is a calendar month.', 'davix-h2i' ) );
                    self::row_select( $field( 'mode' ), 'dvx-ub-' . $slug . '-mode', __( 'When it is reached', 'davix-h2i' ), $p['mode'], array(
                        'warn'  => __( 'Warn me and keep going', 'davix-h2i' ),
                        'block' => __( 'Stop AI requests', 'davix-h2i' ),
                    ), __( 'Stopping is done by the plugin, not by the AI provider. Visitors see the message below.', 'davix-h2i' ) );
                    self::row_toggle( $field( 'admin_bypass' ), __( 'Administrators', 'davix-h2i' ), ! empty( $p['admin_bypass'] ), __( 'Let administrators keep using AI after the limit', 'davix-h2i' ), __( 'So you can still test while visitors are stopped.', 'davix-h2i' ) );
                    ?>
                </table>
            </div>
        </div>
        <div class="dvs-settings-card">
            <div class="dvs-settings-card-head">
                <h3><?php echo esc_html( 'shared' === $name ? __( 'Notifications', 'davix-h2i' ) : sprintf( /* translators: %s: plugin name */ __( '%s: notifications', 'davix-h2i' ), $title ) ); ?></h3>
            </div>
            <div class="dvs-settings-card-body">
                <table class="form-table" role="presentation">
                    <?php
                    self::row_number( $field( 'warn_percent' ), 'dvx-ub-' . $slug . '-warn', __( 'Warn me at (%)', 'davix-h2i' ), $p['warn_percent'], '1', __( 'A notice and an e-mail are sent when this share of the limit is used.', 'davix-h2i' ), 1, 99 );
                    self::row_toggle( $field( 'notify' ), __( 'E-mail alert', 'davix-h2i' ), ! empty( $p['notify'] ), __( 'Send an e-mail at the warning level and at the limit', 'davix-h2i' ), __( 'Alerts only: the warning at your percentage and the message when the budget is reached. The weekly summary has its own switch.', 'davix-h2i' ) );
                    self::row_rows( $field( 'notify_to' ), __( 'E-mail addresses', 'davix-h2i' ), $p['notify_to'], get_option( 'admin_email' ), __( 'One address per line. Used for e-mail alerts and the weekly e-mail. Empty means the site admin address.', 'davix-h2i' ), 'email' );
                    self::row_toggle( $field( 'tg' ), __( 'Telegram alert', 'davix-h2i' ), ! empty( $p['tg'] ), __( 'Send a Telegram message at the warning level and at the limit', 'davix-h2i' ), __( 'Alerts only, the same moments as the e-mail. Use it together with the e-mail or instead of it. Needs the bot token below.', 'davix-h2i' ) );
                    self::row_rows( $field( 'tg_to' ), __( 'Telegram chat IDs', 'davix-h2i' ), $p['tg_to'], '123456789', __( 'One chat ID per line (a person, a group or @channel). Used for Telegram alerts and the weekly Telegram message. The bot must be allowed to write to it.', 'davix-h2i' ), 'chat' );
                    if ( 0 !== strpos( $name, 'plugins' ) ) {
                        self::row_token();
                    }
                    if ( 'plugin' === $name ) {
                        self::row_toggle( $field( 'weekly' ), __( 'Weekly summary', 'davix-h2i' ), ! empty( $p['weekly'] ), __( 'Send a summary of AI use every Monday', 'davix-h2i' ), __( 'It goes through every channel that has recipients above: e-mail to the addresses, Telegram to the chat IDs, or both. The alert switches do not affect it.', 'davix-h2i' ) );
                    }
                    self::row_tests();
                    self::row_text( $field( 'message' ), 'dvx-ub-' . $slug . '-msg', __( 'Message when stopped', 'davix-h2i' ), $p['message'], __( 'The AI budget has been reached.', 'davix-h2i' ), __( 'Shown instead of an AI answer when requests are stopped. Empty uses a standard message.', 'davix-h2i' ) );
                    ?>
                </table>
            </div>
        </div>
        <?php
    }

    /** Engine: the plugins that have their own per-request limits. A plugin that is not added follows the shared limits. */
    private static function rules_engine( array $keys, array $cfg ) {
        $defs = Davix_Usage_Kit::plugins();
        ?>
        <div class="dvx-ub-rules" data-dvx-rules="plugins">
            <div class="dvs-settings-card dvx-ub-mother">
                <div class="dvs-settings-card-head">
                    <h3><?php esc_html_e( 'Limit per kind of request', 'davix-h2i' ); ?></h3>
                    <span class="dvx-ub-anchor dvx-ub-anchor--end"><button type="button" class="button dvx-ub-add" data-dvx-add="plugin" aria-haspopup="listbox" aria-expanded="false">+ <?php esc_html_e( 'Add plugin', 'davix-h2i' ); ?></button></span>
                </div>
                <div class="dvs-settings-card-body">
                    <p class="dvx-ub-note"><?php esc_html_e( 'A plugin you do not add here follows the shared limits above. Add a plugin to give it its own limits for single kinds of AI request.', 'davix-h2i' ); ?></p>
                    <div class="dvx-ub-plugins">
                        <?php
                        foreach ( $keys as $key ) {
                            self::rules_plugin( 'plugins][' . $key, $key, $cfg['plugins'][ $key ], false, $defs[ $key ]['label'] );
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /** Stand-alone: the plugin is the shared budget; only its kinds of request are added or removed. */
    private static function rules_standalone( $key, array $p ) {
        $defs = Davix_Usage_Kit::plugins();
        self::rules_plugin( 'plugin', $key, $p, true, isset( $defs[ $key ] ) ? $defs[ $key ]['label'] : $key );
    }

    /**
     * The per-request limits of one plugin as one container. Engine: the container itself can be added and removed
     * and has its own "when reached" and "starts again" settings. Stand-alone: always there, those two follow the
     * budget above. Each kind of request is a row that is added from a menu and removed again.
     */
    private static function rules_plugin( $name, $key, array $p, $standalone, $label ) {
        $kinds = Davix_Usage_Kit::kinds();
        $map   = Davix_Usage_Kit::module_kinds();
        $defs  = Davix_Usage_Kit::plugins();
        $slug  = sanitize_key( str_replace( array( '[', ']' ), '-', $name ) ) . '-rules';
        $field = static function ( $f ) use ( $name ) {
            return 'profile[' . $name . '][' . $f . ']';
        };
        $on    = $standalone || ! empty( $p['rules_on'] );
        ?>
        <div class="dvx-ub-plugin<?php echo $standalone ? ' dvs-settings-card' : ' dvx-ub-child'; ?>" data-dvx-plugin="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $label ); ?>"<?php echo $on ? '' : ' hidden'; ?>>
            <div class="<?php echo $standalone ? 'dvs-settings-card-head' : 'dvx-ub-child-head'; ?>">
                <<?php echo $standalone ? 'h3' : 'h4'; ?>><?php echo esc_html( $standalone ? __( 'Limit per kind of request', 'davix-h2i' ) : $label ); ?></<?php echo $standalone ? 'h3' : 'h4'; ?>>
                <?php if ( ! $standalone ) : ?>
                    <button type="button" class="dvx-ub-x" data-dvx-remove="plugin" title="<?php echo esc_attr( sprintf( /* translators: %s: plugin name */ __( 'Remove %s', 'davix-h2i' ), $label ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: plugin name */ __( 'Remove %s', 'davix-h2i' ), $label ) ); ?>">&times;</button>
                <?php endif; ?>
            </div>
            <div class="<?php echo $standalone ? 'dvs-settings-card-body' : 'dvx-ub-child-body'; ?>">
                <input type="hidden" form="<?php echo esc_attr( self::$form_id ); ?>" name="<?php echo esc_attr( $field( 'rules_on' ) ); ?>" value="<?php echo $on ? '1' : '0'; ?>" data-dvx-on>
                <?php if ( ! $standalone ) : ?>
                <table class="form-table" role="presentation">
                    <?php
                    {
                        self::row_select( $field( 'rules_mode' ), 'dvx-ub-' . $slug . '-mode', __( 'When one is reached', 'davix-h2i' ), $p['rules_mode'], array(
                            'block' => __( 'Stop that kind of request', 'davix-h2i' ),
                            'warn'  => __( 'Warn me and keep going', 'davix-h2i' ),
                        ), __( 'Applies to every amount below. Only the request that reached its limit is stopped; the rest of the plugin keeps working.', 'davix-h2i' ) );
                        self::row_select( $field( 'rules_reset' ), 'dvx-ub-' . $slug . '-reset', __( 'Starts again on day', 'davix-h2i' ), (string) $p['rules_reset'], array_combine( array_map( 'strval', range( 1, 28 ) ), array_map( 'strval', range( 1, 28 ) ) ), __( 'The day of the month these amounts go back to zero.', 'davix-h2i' ) );
                    }
                    ?>
                </table>
                <?php endif; ?>
                <div class="dvx-ub-reqs">
                    <?php
                    $reset = $standalone ? $p['reset_day'] : $p['rules_reset'];
                    foreach ( $defs[ $key ]['modules'] as $module ) {
                        if ( empty( $map[ $module ] ) ) {
                            continue;
                        }
                        foreach ( $map[ $module ] as $kind ) {
                            $in    = Davix_Usage_Kit::rule_key( $module, $kind, 'in' );
                            $out   = Davix_Usage_Kit::rule_key( $module, $kind, 'out' );
                            $row   = $module . '|' . $kind;
                            $added = in_array( $row, (array) $p['rules_added'], true ) || isset( $p['rules'][ $in ] ) || isset( $p['rules'][ $out ] );
                            $s_in  = Davix_Usage_Kit::spent( array( $module ), $reset, false, $kind, 'in' );
                            $s_out = Davix_Usage_Kit::spent( array( $module ), $reset, false, $kind, 'out' );
                            $id    = 'dvx-ub-' . $slug . '-' . sanitize_key( $module . '-' . $kind );
                            $text  = Davix_Usage_Kit::module_label( $module ) . ' · ' . $kinds[ $kind ];
                            echo '<div class="dvx-ub-req" data-dvx-req data-label="' . esc_attr( $text ) . '"' . ( $added ? '' : ' hidden' ) . '>';
                            echo '<div class="dvx-ub-req-main"><span class="dvx-ub-req-label"><label for="' . esc_attr( $id . '-in' ) . '">' . esc_html( $text ) . '</label>' . self::hint( sprintf( /* translators: %s: kind of request, for example "Chatbot · Text and chat" */ __( 'The most this kind of AI request (%s) may cost in one budget period: one amount for logged-in users and one for logged-out visitors. Leave an amount empty or 0 for no limit. Remove the card with the red button and this kind of request follows the budget above again.', 'davix-h2i' ), $text ), $text ) . '</span>';
                            echo '<div class="dvx-ub-pair">';
                            self::pair_field( $id . '-in', $field( 'rules' ) . '[' . $in . ']', __( 'Logged-in users', 'davix-h2i' ), isset( $p['rules'][ $in ] ) ? $p['rules'][ $in ] : '', $s_in['cost'], ! $added, __( 'The most signed-in users together may spend on this kind of request in one budget period. Empty or 0 means no limit for them.', 'davix-h2i' ) );
                            self::pair_field( $id . '-out', $field( 'rules' ) . '[' . $out . ']', __( 'Logged-out visitors', 'davix-h2i' ), isset( $p['rules'][ $out ] ) ? $p['rules'][ $out ] : '', $s_out['cost'], ! $added, __( 'The most visitors who are not signed in may spend on this kind of request in one budget period. Empty or 0 means no limit for them.', 'davix-h2i' ) );
                            echo '<input type="hidden" form="' . esc_attr( self::$form_id ) . '" name="' . esc_attr( $field( 'rules_added' ) ) . '[]" value="' . esc_attr( $row ) . '"' . ( $added ? '' : ' disabled' ) . '>';
                            echo '</div></div>';
                            echo '<button type="button" class="dvx-ub-x dvx-ub-x--bar" data-dvx-remove="req" title="' . esc_attr( sprintf( /* translators: %s: kind of request */ __( 'Remove %s', 'davix-h2i' ), $text ) ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: kind of request */ __( 'Remove %s', 'davix-h2i' ), $text ) ) . '">&times;</button>';
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
                <div class="dvx-ub-addbar">
                    <span class="dvx-ub-anchor"><button type="button" class="button dvx-ub-add" data-dvx-add="req" aria-haspopup="listbox" aria-expanded="false">+ <?php esc_html_e( 'Add request', 'davix-h2i' ); ?></button></span>
                    <span class="dvx-ub-note"><?php esc_html_e( 'A kind of request you do not add follows the budget above.', 'davix-h2i' ); ?></span>
                </div>
            </div>
        </div>
        <?php
    }

    /** The "?" hint mark (same markup as the plugins' own hint helper; the shared hint script opens it). */
    private static function hint( $text, $title = '' ) {
        return '<span role="button" tabindex="0" class="davix-hint" aria-label="' . esc_attr( sprintf( /* translators: %s: what the hint explains */ __( 'Help: %s', 'davix-h2i' ), '' !== (string) $title ? $title : __( 'More information', 'davix-h2i' ) ) ) . '" aria-haspopup="dialog" data-hint-body="' . esc_attr( $text ) . '"' . ( '' !== (string) $title ? ' data-hint-title="' . esc_attr( $title ) . '"' : '' ) . '><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg></span>';
    }

    private static function pair_field( $id, $name, $caption, $value, $spent, $disabled = false, $tip = '' ) {
        echo '<div class="dvx-ub-pair-field"><span class="dvx-ub-pair-cap"><label for="' . esc_attr( $id ) . '">' . esc_html( $caption ) . ' ($)</label>' . ( '' !== $tip ? self::hint( $tip, $caption ) : '' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hint() escapes.
        echo '<input type="number" class="small-text" form="' . esc_attr( self::$form_id ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="0" step="0.01" placeholder="0"' . ( $disabled ? ' disabled' : '' ) . '>';
        echo '<small>' . esc_html( sprintf( /* translators: %s: amount */ __( '%s used', 'davix-h2i' ), Davix_Usage_Kit::money( $spent ) ) ) . '</small></div>';
    }

    private static function row_status( array $p, array $spent ) {
        $has_money = $p['limit'] > 0;
        $has_tok   = $p['token_limit'] > 0;
        $pct       = $has_money ? min( 100, (int) round( $spent['cost'] / $p['limit'] * 100 ) ) : ( $has_tok ? min( 100, (int) round( $spent['tokens'] / $p['token_limit'] * 100 ) ) : 0 );
        $level     = 'ok';
        if ( $pct >= 100 ) {
            $level = 'limit';
        } elseif ( $pct >= $p['warn_percent'] ) {
            $level = 'warn';
        }
        ?>
        <tr>
            <th scope="row"><?php esc_html_e( 'This period', 'davix-h2i' ); ?></th>
            <td>
                <div class="dvx-ub-meter dvx-ub-meter--<?php echo esc_attr( $level ); ?>">
                    <div class="dvx-ub-meter-line">
                        <strong><?php echo esc_html( Davix_Usage_Kit::money( $spent['cost'] ) ); ?></strong>
                        <span>
                        <?php
                        if ( $has_money ) {
                            /* translators: 1: money limit, 2: percent used */
                            echo esc_html( sprintf( __( 'of %1$s · %2$d%% used', 'davix-h2i' ), Davix_Usage_Kit::money( $p['limit'] ), $pct ) );
                        } else {
                            echo esc_html( sprintf( /* translators: %s: token count */ __( '%s tokens · no money limit', 'davix-h2i' ), number_format_i18n( $spent['tokens'] ) ) );
                        }
                        ?>
                        </span>
                    </div>
                    <div class="dvx-ub-meter-bar" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: percent */ __( '%d percent of the budget used', 'davix-h2i' ), $pct ) ); ?>"><span style="width:<?php echo esc_attr( $pct ); ?>%"></span></div>
                </div>
            </td>
        </tr>
        <?php
    }

    private static function row_label( $id, $label ) {
        echo '<th scope="row"><label' . ( $id ? ' for="' . esc_attr( $id ) . '"' : '' ) . '>' . esc_html( $label ) . '</label></th>';
    }

    private static function row_desc( $desc ) {
        if ( '' !== (string) $desc ) {
            echo '<p class="description">' . esc_html( $desc ) . '</p>';
        }
    }

    private static function row_number( $name, $id, $label, $value, $step, $desc, $min = 0, $max = '' ) {
        echo '<tr>';
        self::row_label( $id, $label );
        echo '<td><input type="number" class="small-text" form="' . esc_attr( self::$form_id ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '"' . ( '' !== $max ? ' max="' . esc_attr( $max ) . '"' : '' ) . ' step="' . esc_attr( $step ) . '" placeholder="0">';
        self::row_desc( $desc );
        echo '</td></tr>';
    }

    private static function row_text( $name, $id, $label, $value, $placeholder, $desc ) {
        echo '<tr>';
        self::row_label( $id, $label );
        echo '<td><input type="text" class="regular-text" form="' . esc_attr( self::$form_id ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
        self::row_desc( $desc );
        echo '</td></tr>';
    }

    private static function row_select( $name, $id, $label, $value, array $options, $desc ) {
        $id = $id ? $id : 'dvx-ub-' . sanitize_key( $name );
        echo '<tr>';
        self::row_label( $id, $label );
        echo '<td><select form="' . esc_attr( self::$form_id ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
        foreach ( $options as $v => $text ) {
            echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $value, (string) $v, false ) . '>' . esc_html( $text ) . '</option>';
        }
        echo '</select>';
        self::row_desc( $desc );
        echo '</td></tr>';
    }

    /** Several values, one per line, in a field that grows as you type (like the system prompt). */
    private static function row_rows( $name, $label, $value, $placeholder, $desc, $kind ) {
        $items = Davix_Usage_Notify::split_list( $value );
        echo '<tr>';
        self::row_label( '', $label );
        echo '<td><textarea class="large-text dvx-ub-lines" rows="' . esc_attr( (string) max( 2, count( $items ) ) ) . '" form="' . esc_attr( self::$form_id ) . '" name="' . esc_attr( $name ) . '" data-dvx-rows="' . esc_attr( $kind ) . '" placeholder="' . esc_attr( $placeholder ) . '" spellcheck="false" autocomplete="off">' . esc_textarea( implode( "
", $items ) ) . '</textarea>';
        self::row_desc( $desc );
        echo '</td></tr>';
    }

    /** The Telegram bot token: a dark box with the Test button and a status dot. */
    private static function row_token() {
        $has = '' !== Davix_Usage_Notify::token();
        echo '<tr>';
        self::row_label( '', __( 'Telegram bot token', 'davix-h2i' ) );
        echo '<td><div class="davix-credential-callout davix-credential-callout--inline dvx-ub-secret"><input type="password" class="regular-text davix-secret-field" form="' . esc_attr( self::$form_id ) . '" name="telegram_token" value="" placeholder="' . esc_attr( $has ? __( 'Saved. Type a new token to replace it.', 'davix-h2i' ) : '123456789:AA…' ) . '" autocomplete="new-password" spellcheck="false">';
        echo '<button type="button" class="button dvx-ub-test" data-dvx-test="token">' . esc_html__( 'Test', 'davix-h2i' ) . '</button><span class="dvx-ub-dot' . ( $has ? ' is-set' : '' ) . '" aria-hidden="true"></span></div>';
        self::row_desc( __( 'Create a bot with @BotFather in Telegram and paste its token here. One bot serves every Davix plugin.', 'davix-h2i' ) );
        echo '</td></tr>';
    }

    /** Two real test messages, built exactly like the weekly summary (with sample numbers). */
    private static function row_tests() {
        echo '<tr>';
        self::row_label( '', __( 'Test', 'davix-h2i' ) );
        echo '<td><div class="dvx-ub-tests" data-dvx-notify data-url="' . esc_attr( admin_url( 'admin-ajax.php' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( Davix_Usage_Notify::TEST_NONCE ) ) . '">';
        echo '<button type="button" class="button dvx-ub-test" data-dvx-test="mail">' . esc_html__( 'Send a test e-mail', 'davix-h2i' ) . '</button> ';
        echo '<button type="button" class="button dvx-ub-test" data-dvx-test="telegram">' . esc_html__( 'Send a test Telegram message', 'davix-h2i' ) . '</button>';
        echo '<span class="dvx-ub-test-out" role="status" aria-live="polite"></span></div>';
        self::row_desc( __( 'Uses the addresses and chat IDs typed above, even before you save.', 'davix-h2i' ) );
        echo '</td></tr>';
    }

    private static function row_toggle( $name, $label, $checked, $text, $desc ) {
        echo '<tr>';
        self::row_label( '', $label );
        echo '<td><label class="dvs-switch dvs-settings-toggle"><input type="checkbox" form="' . esc_attr( self::$form_id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $checked, true, false ) . '><span class="dvs-switch-ui" aria-hidden="true"></span><span>' . esc_html( $text ) . '</span></label>';
        self::row_desc( $desc );
        echo '</td></tr>';
    }

    // ───────────────────────────────────────────────────────────────────────────── saving

    public static function handle_save() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission.', 'davix-h2i' ), 403 );
        }
        check_admin_referer( self::SAVE_ACTION, '_dvx_ub_nonce' );
        $context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'engine';
        $raw     = isset( $_POST['profile'] ) && is_array( $_POST['profile'] ) ? wp_unslash( $_POST['profile'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field goes through Davix_Usage_Kit::profile_clean().
        if ( 'engine' === $context ) {
            Davix_Usage_Kit::save_engine_config( array(
                'scope'         => isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'shared',
                'weekly_report' => isset( $_POST['weekly_report'] ) ? 1 : 0,
                'shared'        => isset( $raw['shared'] ) && is_array( $raw['shared'] ) ? $raw['shared'] : array(),
                'plugins'       => isset( $raw['plugins'] ) && is_array( $raw['plugins'] ) ? $raw['plugins'] : array(),
            ) );
            if ( class_exists( 'Davix_AI_Usage_Report' ) ) {
                Davix_AI_Usage_Report::sync_schedule();
            }
        } elseif ( isset( Davix_Usage_Kit::plugins()[ $context ] ) ) {
            $plugin_raw                = isset( $raw['plugin'] ) && is_array( $raw['plugin'] ) ? $raw['plugin'] : array();
            // Stand-alone: the kinds of request follow the budget's own "when reached" and "starts again" settings.
            $plugin_raw['rules_on']    = 1;
            $plugin_raw['rules_mode']  = ( isset( $plugin_raw['mode'] ) && 'block' === $plugin_raw['mode'] ) ? 'block' : 'warn';
            $plugin_raw['rules_reset'] = isset( $plugin_raw['reset_day'] ) ? (int) $plugin_raw['reset_day'] : 1;
            Davix_Usage_Kit::save_plugin_profile( $context, $plugin_raw );
        }
        if ( ! empty( $_POST['telegram_token'] ) ) {
            Davix_Usage_Notify::save_token( sanitize_text_field( wp_unslash( $_POST['telegram_token'] ) ) );
        }
        Davix_Usage_Kit::after_record();
        $back = wp_get_referer();
        $back = $back ? $back : admin_url();
        wp_safe_redirect( add_query_arg( 'budget', 'saved', remove_query_arg( 'budget', $back ) ) );
        exit;
    }
}

} // class_exists
