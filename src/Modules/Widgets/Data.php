<?php

namespace DavixWP\Modules\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** What the editors' scripts need: where the REST routes are, the nonce, the description of every widget and the words of the panel. */
final class Data {

    public static function localized() {
        $types = array();
        foreach ( Registry::all() as $id => $t ) {
            $types[ $id ] = $t->describe();
        }
        return array(
            'rest'  => esc_url_raw( rest_url( 'davix-h2i/v2/' ) ),
            'nonce' => wp_create_nonce( 'wp_rest' ),
            'types' => $types,
            'logo'  => DAVIX_H2I_URL . 'assets/image/logo/davix-h2i-logo-primary-color-transparent-128.png',
            'i18n'  => array(
                'none'       => __( 'No picture yet', 'davix-h2i' ),
                'current'    => __( 'Up to date', 'davix-h2i' ),
                'stale'      => __( 'The settings changed: the picture is out of date', 'davix-h2i' ),
                'generate'   => __( 'Generate', 'davix-h2i' ),
                'lookfirst'  => __( 'This is the new picture. Nothing is saved until you use it.', 'davix-h2i' ),
                'usenew'     => __( 'Use this picture', 'davix-h2i' ),
                'tryagain'   => __( 'Try again', 'davix-h2i' ),
                'regenerate' => __( 'Regenerate', 'davix-h2i' ),
                'making'     => __( 'Making…', 'davix-h2i' ),
                /* translators: %1$s: number of units */
                'cost'       => __( 'This uses %1$s of your plan.', 'davix-h2i' ),
                /* translators: %1$s: number of units */
                'left'       => __( 'You have %1$s left.', 'davix-h2i' ),
                'toomuch'    => __( 'That is more than you have left.', 'davix-h2i' ),
                'replace'    => __( 'Replace the earlier picture (it keeps its place everywhere it is used)', 'davix-h2i' ),
                'choose'     => __( 'Choose the one to use', 'davix-h2i' ),
                'notallowed' => __( 'Your plan does not include this.', 'davix-h2i' ),
                'live'       => __( 'This PDF is made when a visitor presses the button. Nothing to generate here.', 'davix-h2i' ),
                'chooseFile' => __( 'Choose from the Media Library', 'davix-h2i' ),
                'remove'     => __( 'Remove', 'davix-h2i' ),
            ),
        );
    }

    /** The version of an asset: the time of its file, so a changed script or style is never served from an old cache. */
    public static function ver( $relative ) {
        $file = DAVIX_H2I_DIR . ltrim( $relative, '/' );
        return is_file( $file ) ? DAVIX_H2I_VERSION . '.' . filemtime( $file ) : DAVIX_H2I_VERSION;
    }

    /** The block / builder attribute type of a field. */
    public static function attribute_type( array $f ) {
        switch ( isset( $f['type'] ) ? $f['type'] : 'text' ) {
            case 'number':
            case 'media':
                return 'number';
            case 'switch':
                return 'boolean';
        }
        return 'string';
    }
}
