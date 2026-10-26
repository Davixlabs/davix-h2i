<?php

namespace DavixWP\Modules\Integrations\Builders;

use DavixWP\Admin\Assets;
use DavixWP\Admin\Embed;
use DavixWP\Admin\Shell;
use DavixWP\Connection\KeyStore;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** What every page builder needs to show the Davix H2I button: the frame that holds the sidebar, and one small script that adds the button in the builder's own bar. */
final class Host {

    /** @return bool Whether the person may use Davix H2I (the builder's pages are not admin screens, so the capability is checked here). */
    public static function allowed() {
        return KeyStore::has() && current_user_can( Shell::use_capability() );
    }

    /**
     * @param string   $adapter The builder's script (under assets/js/modules/integrations/, without .js).
     * @param string[] $deps    Scripts of the builder it must load after.
     */
    public static function enqueue( $adapter, array $deps = array() ) {
        $ver = defined( 'DAVIX_H2I_VERSION' ) ? DAVIX_H2I_VERSION : '1';
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $ver .= '.' . (string) filemtime( DAVIX_H2I_DIR . 'assets/js/modules/integrations/' . $adapter . '.js' );
        }
        wp_enqueue_style( 'davix-h2i-builder-host', DAVIX_H2I_URL . 'assets/css/modules/integrations/builder-host.css', array(), $ver );
        wp_enqueue_script( 'davix-h2i-builder-host', DAVIX_H2I_URL . 'assets/js/modules/integrations/builder-host.js', array(), $ver, true );
        wp_add_inline_script(
            'davix-h2i-builder-host',
            'window.DavixBuilder = ' . wp_json_encode(
                array(
                    'frameUrl' => Embed::url( 0 ),
                    'logo'     => Assets::url( 'image/logo/davix-h2i-logo-primary-color-transparent-128.png' ),
                    'logoWhite' => Assets::url( 'image/logo/davix-h2i-logo-monochrome-white-transparent.svg' ),
                    'label'    => 'Davix H2I',
                )
            ) . ';',
            'before'
        );
        wp_enqueue_script( 'davix-h2i-builder-' . $adapter, DAVIX_H2I_URL . 'assets/js/modules/integrations/' . $adapter . '.js', array_merge( array( 'davix-h2i-builder-host' ), $deps ), $ver, true );
    }
}
