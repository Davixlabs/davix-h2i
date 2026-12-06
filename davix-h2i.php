<?php
/**
 * Plugin Name: Davix H2I
 * Plugin URI: https://h2i.davixlabs.io/docs/wordpress-plugin/
 * Description: Use your Davix H2I account inside WordPress: optimize and edit images, make social cards, add alt text and SEO with AI, work with PDFs, and keep a history of everything it does.
 * Version: 2.4.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Davix Labs
 * Author URI: https://davix.dev
 * Update URI: https://github.com/Davixlabs/davix-h2i
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: davix-h2i
 * Domain Path: /languages
 *
 * This file only boots the plugin. Everything else lives in src/ (PHP, one folder per feature under src/Modules),
 * assets/ (every CSS, JS and image file) and vendor/ (the Davix H2I PHP SDK, exactly as the app publishes it).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DAVIX_H2I_VERSION', '2.4.0' );
define( 'DAVIX_H2I_FILE', __FILE__ );
define( 'DAVIX_H2I_DIR', plugin_dir_path( __FILE__ ) );
define( 'DAVIX_H2I_URL', plugin_dir_url( __FILE__ ) );
define( 'DAVIX_H2I_BASENAME', plugin_basename( __FILE__ ) );
define( 'DAVIX_H2I_MIN_PHP', '7.4' );
// The Davix H2I server this plugin talks to. Hard-coded on purpose. (A site can still point it elsewhere with DAVIX_H2I_SERVER_URL in
// wp-config.php, or the davix_h2i_base_url filter; a local test setup does.)
if ( ! defined( 'DAVIX_H2I_SERVER_URL' ) ) {
    define( 'DAVIX_H2I_SERVER_URL', 'https://app.h2i.davixlabs.io' );
}

if ( version_compare( PHP_VERSION, DAVIX_H2I_MIN_PHP, '<' ) ) {
    add_action(
        'admin_notices',
        static function () {
            echo '<div class="notice notice-error"><p>' . esc_html(
                sprintf(
                    /* translators: 1: required PHP version, 2: current PHP version */
                    __( 'Davix H2I needs PHP %1$s or newer. This site runs PHP %2$s, so the plugin is switched off.', 'davix-h2i' ),
                    DAVIX_H2I_MIN_PHP,
                    PHP_VERSION
                )
            ) . '</p></div>';
        }
    );
    return;
}

require_once DAVIX_H2I_DIR . 'src/Autoloader.php';
require_once DAVIX_H2I_DIR . 'src/davix-nc-dismiss.php'; // remembers dismissed notices (shared with the other Davix plugins)
// The kits every Davix plugin shares (kept identical by the AI Engine's tools/sync_shared.py): links, documentation buttons, tours, the Help tab, guided setup.
foreach ( array( 'links/class-davix-links.php', 'tour/class-davix-tour-kit.php', 'help/class-davix-help-kit.php', 'wizard/class-davix-wizard-kit.php', 'debug/class-davix-debug-log-kit.php', 'usage/class-davix-usage-kit.php', 'usage/class-davix-usage-ui.php' ) as $davix_h2i_kit ) {
    require_once DAVIX_H2I_DIR . 'includes/shared/' . $davix_h2i_kit;
}
unset( $davix_h2i_kit );
Davix_Usage_Kit::register( 'h2i', array( 'file' => __FILE__ ) );
add_action( 'plugins_loaded', array( 'Davix_Usage_UI', 'init' ), 5 );
\DavixWP\Autoloader::register( DAVIX_H2I_DIR . 'src/' );

// Agent -> Tools: one read-only status tool (connection, plan and queue; never the key).
\DavixWP\Support\AgentCapabilities::init();

// The Davix H2I PHP SDK, unmodified (vendor/davix-h2i-sdk). If another plugin already loaded the SDK, that copy is used.
if ( ! class_exists( '\Davix\H2I\Client', false ) ) {
    require_once DAVIX_H2I_DIR . 'vendor/davix-h2i-sdk/autoload.php';
}

register_activation_hook( DAVIX_H2I_FILE, array( '\DavixWP\Core\Installer', 'activate' ) );
register_deactivation_hook( DAVIX_H2I_FILE, array( '\DavixWP\Core\Installer', 'deactivate' ) );

add_action(
    'plugins_loaded',
    static function () {
        \DavixWP\Updates\Updater::register(); // new versions are offered on the Plugins page (see src/Updates)
        \DavixWP\Core\Plugin::instance()->boot();
    }
);
