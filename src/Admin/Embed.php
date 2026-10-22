<?php
/**
 * The Davix H2I sidebar inside a page builder (Bricks, Elementor ...). The builders' own pages are not WordPress admin screens, so the
 * sidebar is shown from a small admin page of its own, in a frame over the builder: the same sidebar, styled like in the editors, with
 * the tools for the post that is being built. The page has no menus or header, only the sidebar, on a see-through background.
 */

namespace DavixWP\Admin;

use DavixWP\Core\Context;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Embed {

    const PAGE   = 'davix-h2i-embed';
    const SCREEN = 'admin_page_davix-h2i-embed';

    /** @var Context */
    private $context;

    public function __construct( Context $context ) {
        $this->context = $context;
    }

    public function hooks() {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'load-' . self::SCREEN, array( $this, 'render' ) );
        add_filter( 'davix_h2i_js_config', array( $this, 'js_config' ) );
    }

    /** The address of the sidebar page for a post (what a builder puts in its frame). */
    public static function url( $post_id ) {
        return add_query_arg( array( 'page' => self::PAGE, 'post' => (int) $post_id ), admin_url( 'admin.php' ) );
    }

    public static function post_id() {
        return isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
    }

    public function menu() {
        add_submenu_page( '', __( 'Davix H2I', 'davix-h2i' ), '', Shell::use_capability(), self::PAGE, '__return_null' );
    }

    public function js_config( $cfg ) {
        if ( $this->on_page() ) {
            $cfg['embed'] = array( 'postId' => self::post_id() );
        }
        return $cfg;
    }

    private function on_page() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        return $screen && self::SCREEN === $screen->id;
    }

    public function render() {
        $post_id = self::post_id();
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'davix-h2i' ), '', array( 'response' => 403 ) );
        }
        global $hook_suffix;
        $hook_suffix = self::SCREEN; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
        nocache_headers();
        header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
        ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="davix-embed">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php esc_html_e( 'Davix H2I', 'davix-h2i' ); ?></title>
<?php
        do_action( 'admin_enqueue_scripts', $hook_suffix );
        do_action( 'admin_print_styles' );
        do_action( 'admin_print_scripts' );
        do_action( 'admin_head' );
        ?>
</head>
<body class="wp-admin wp-core-ui davix-embed-body">
<?php
        do_action( 'admin_footer', '' );
        do_action( 'admin_print_footer_scripts' );
        ?>
</body>
</html>
        <?php
        exit;
    }
}
