<?php

namespace DavixWP\Modules\Widgets\Builders;

use DavixWP\Modules\Widgets\Data;
use DavixWP\Modules\Widgets\Pdf;
use DavixWP\Modules\Widgets\Registry;
use DavixWP\Modules\Widgets\Render;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The block editor: one block per widget, drawn on the site by the server (so the settings can change without the old saved markup going stale). */
final class Gutenberg {

    public static function hooks() {
        add_action( 'init', array( __CLASS__, 'register_blocks' ) );
        add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
        add_filter( 'block_categories_all', array( __CLASS__, 'category' ) );
    }

    public static function category( $cats ) {
        $cats[] = array( 'slug' => 'davix-h2i', 'title' => 'Davix H2I', 'icon' => null );
        return $cats;
    }

    public static function register_blocks() {
        foreach ( Registry::all() as $id => $type ) {
            $attrs = array( 'image' => array( 'type' => 'number', 'default' => 0 ), 'hash' => array( 'type' => 'string', 'default' => '' ) );
            foreach ( $type->fields() as $f ) {
                $attrs[ $f['name'] ] = array( 'type' => Data::attribute_type( $f ), 'default' => isset( $f['default'] ) ? $f['default'] : '' );
            }
            register_block_type(
                'davix-h2i/' . $id,
                array(
                    'api_version'     => 2,
                    'title'           => $type->label(),
                    'description'     => $type->description(),
                    'category'        => 'davix-h2i',
                    'icon'            => substr( $type->icon(), 10 ),
                    'attributes'      => $attrs,
                    'supports'        => array( 'html' => false, 'customClassName' => true, 'align' => array( 'wide', 'full' ) ),
                    'render_callback' => function ( $attributes ) use ( $id ) {
                        return 'pdf' === $id ? Pdf::button( (array) $attributes ) : Render::image( $id, (array) $attributes );
                    },
                )
            );
        }
    }

    public static function editor_assets() {
        wp_enqueue_style( 'davix-h2i-widgets-editor', DAVIX_H2I_URL . 'assets/css/widgets/editor.css', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/css/widgets/editor.css' ) );
        wp_enqueue_script( 'davix-h2i-widgets-core', DAVIX_H2I_URL . 'assets/js/widgets/widgets-core.js', array(), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/widgets-core.js' ), true );
        wp_add_inline_script( 'davix-h2i-widgets-core', 'window.DavixWidgetsData = ' . wp_json_encode( Data::localized() ) . ';', 'before' );
        wp_enqueue_script( 'davix-h2i-blocks', DAVIX_H2I_URL . 'assets/js/widgets/blocks.js', array( 'davix-h2i-widgets-core', 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-i18n' ), \DavixWP\Modules\Widgets\Data::ver( 'assets/js/widgets/blocks.js' ), true );
    }
}
