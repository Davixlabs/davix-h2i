<?php

namespace DavixWP\Modules\Help;

use DavixWP\Admin\Ui;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Core\Options;
use DavixWP\Jobs\Queue;
use DavixWP\Operations\Contract;
use DavixWP\Rest\Api;
use DavixWP\Support\Links;
use DavixWP\Support\Logger;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class HelpModule extends Module {

    /** The addresses of the support buttons come from assets/links.json (see Support\Links). */
    private static function link( $key ) {
        $map = array( 'support' => 'support_url', 'docs' => 'plugin_docs_url', 'keys' => 'docs.get_api_key', 'trouble' => 'docs.troubleshooting' );
        return isset( $map[ $key ] ) ? Links::get( $map[ $key ] ) : '';
    }

    public function register( Context $c ) {
        $c->add_tab( array(
            'id' => 'help', 'label' => __( 'Help', 'davix-h2i' ), 'icon' => 'dashicons-editor-help', 'group' => 'account', 'order' => 30,
            'capability' => 'manage_options', 'desc' => __( 'Help and guided tours', 'davix-h2i' ),
        ) );
        $c->add_subtab( 'help', array( 'id' => 'about', 'label' => __( 'Help', 'davix-h2i' ), 'order' => 10, 'render' => array( $this, 'about' ) ) );
        // Debug Logs: a main tab of its own, just above Help.
        $c->add_tab( array(
            'id' => 'debug', 'label' => __( 'Debug Logs', 'davix-h2i' ), 'icon' => 'dashicons-media-code', 'group' => 'account', 'order' => 25,
            'capability' => 'manage_options', 'desc' => __( 'Turn on logging and read the log', 'davix-h2i' ),
        ) );
        $c->add_subtab( 'debug', array( 'id' => 'debug', 'label' => __( 'Debug Logs', 'davix-h2i' ), 'order' => 10, 'render' => array( $this, 'debug' ) ) );
        $c->add_rest( array( $this, 'routes' ) );
        Kit::hooks();
        Logger::register();
        $c->add_assets( 'davix-h2i-help', array( 'css' => array( 'modules/help/help' ), 'js' => array( 'modules/help/help' ), 'screens' => array( 'tab:help', 'tab:debug' ) ) );
    }

    public function routes() {
        Api::route( '/logs', 'GET', function ( \WP_REST_Request $r ) {
            return array( 'enabled' => Logger::enabled(), 'lines' => Logger::tail( min( 1000, max( 10, (int) $r->get_param( 'lines' ) ? (int) $r->get_param( 'lines' ) : 300 ) ) ) );
        }, 'manage' );
        Api::route( '/logs/clear', 'POST', function () {
            Logger::clear();
            return array( 'ok' => true );
        }, 'manage' );
    }

    /** The Help page every Davix plugin has (shared kit), with the About text first. */
    public function about() {
        Ui::panel_open( __( 'Help', 'davix-h2i' ), array( 'lead' => __( 'Search the help, start the guided setup or a tour, and reach support.', 'davix-h2i' ) ) );
        Kit::render( explode( "
", $this->sysinfo() ) );
        Ui::panel_close();
    }

    private function sysinfo() {
        global $wp_version;
        $counts = Queue::counts();
        $lines  = array(
            'Plugin: ' . DAVIX_H2I_VERSION,
            'SDK: ' . ( class_exists( '\Davix\H2I\Client' ) ? \Davix\H2I\Client::SDK_VERSION : '-' ),
            'Contract: ' . Contract::version(),
            'WordPress: ' . $wp_version . ( is_multisite() ? ' (multisite)' : '' ),
            'PHP: ' . PHP_VERSION,
            'Memory limit: ' . ini_get( 'memory_limit' ),
            'Max upload: ' . size_format( wp_max_upload_size() ),
            'cURL: ' . ( function_exists( 'curl_version' ) ? curl_version()['version'] : 'no' ),
            'Sodium: ' . ( function_exists( 'sodium_crypto_secretbox' ) ? 'yes' : 'no' ),
            'Key stored: ' . \DavixWP\Connection\KeyStore::source(),
            'Server: ' . \DavixWP\Connection\ClientFactory::base_url(),
            'WP-Cron: ' . ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'disabled (needs a system cron)' : 'on' ),
            'Next queue run: ' . ( wp_next_scheduled( 'davix_h2i_run_queue' ) ? gmdate( 'Y-m-d H:i:s', wp_next_scheduled( 'davix_h2i_run_queue' ) ) . ' UTC' : 'not scheduled' ),
            'Queue: ' . wp_json_encode( $counts ),
            'Uploads writable: ' . ( wp_is_writable( wp_upload_dir()['basedir'] ) ? 'yes' : 'no' ),
            'Logging: ' . ( Logger::enabled() ? 'on' : 'off' ),
            'Locale: ' . get_locale(),
        );
        return implode( "\n", $lines );
    }

    public function debug() {
        Ui::form_open( 'runtime' );
        Ui::panel_open( __( 'Debug Logs', 'davix-h2i' ), array( 'save' => true, 'lead' => __( 'Turn on detailed logging while you look for a problem. Keys and signed links are never written.', 'davix-h2i' ) ) );
        if ( class_exists( '\\Davix_Debug_Log_Kit' ) ) {
            Logger::register();
            \Davix_Debug_Log_Kit::render_card( Logger::SLUG );
        }
        Ui::panel_close();
        Ui::form_close( false );
    }
}
