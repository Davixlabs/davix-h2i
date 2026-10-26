<?php

namespace DavixWP\Modules\Integrations;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Integrations\Builders\Bricks;
use DavixWP\Modules\Integrations\Builders\Elementor;
use DavixWP\Modules\Integrations\Posts\AutoText;
use DavixWP\Modules\Integrations\Posts\Fields;
use DavixWP\Modules\Integrations\Posts\ListActions;
use DavixWP\Modules\Integrations\Posts\Placement;
use DavixWP\Modules\Integrations\Rest\Routes;
use DavixWP\Modules\Integrations\Seo\Seo;
use DavixWP\Modules\Integrations\Posts\MetaBox;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class IntegrationsModule extends Module {

    public function register( Context $c ) {
        $c->add_rest( array( new Routes(), 'register' ) );
        // The Davix H2I sidebar of a post, page or product, opened by the box on its edit screen. It is the same sidebar as the Media Library's; its tabs are the fields of
        // the post (Text, Search engines, Tags and categories), its images, and what can be made for it. A list of posts has Write (one action for each ticked post) and Images.
        $c->add_drawer_tab( array( 'id' => 'post-write', 'label' => __( 'Write', 'davix-h2i' ), 'order' => 1, 'kind' => 'ops', 'mimes' => array(), 'operations' => array(), 'context' => 'post', 'post' => array() ) );
        $fields = array(
            'text'  => array( __( 'Text', 'davix-h2i' ), 2 ),
            'seo'   => array( __( 'Search engines', 'davix-h2i' ), 3 ),
        );
        foreach ( $fields as $id => $tab ) {
            $c->add_drawer_tab( array( 'id' => 'post-' . $id, 'label' => $tab[0], 'order' => $tab[1], 'mimes' => array(), 'context' => 'post', 'norun' => true, 'render' => function () use ( $id ) {
                echo '<div data-dvx-post-fields="' . esc_attr( $id ) . '"></div>';
            } ) );
        }
        $c->add_drawer_tab( array( 'id' => 'post-images', 'label' => __( 'Files', 'davix-h2i' ), 'order' => 5, 'mimes' => array(), 'context' => 'post', 'norun' => true, 'render' => function () {
            echo '<div data-dvx-post-images></div>';
        } ) );
        $c->add_drawer_tab( array( 'id' => 'post-make', 'label' => __( 'Make', 'davix-h2i' ), 'order' => 6, 'kind' => 'ops', 'mimes' => array(), 'operations' => array(), 'context' => 'post', 'post' => array( 'ai.generation.generate', 'ai.generation.social', 'ai.generation.thumbnail', 'render.html-to-image', 'images.qr', 'render.html-to-pdf' ) ) );
        $c->add_assets( 'davix-h2i-post', array( 'css' => array( 'modules/integrations/post' ), 'js' => array( 'modules/integrations/post', 'modules/integrations/post-fields', 'modules/integrations/post-files' ), 'deps' => array(), 'screens' => array( 'editor', 'embed', 'posts-list', 'drawer' ) ) );
        $c->add_assets( 'davix-h2i-toolbar', array( 'css' => array(), 'js' => array( 'modules/integrations/toolbar' ), 'deps' => array( 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-i18n', 'wp-data', 'wp-blocks', 'wp-plugins', 'wp-editor' ), 'screens' => array( 'editor' ) ) );
        // inside the sidebar's frame over a page builder, and the button in the builders' own bars
        $c->add_assets( 'davix-h2i-embed', array( 'css' => array(), 'js' => array( 'modules/integrations/embed' ), 'deps' => array( 'davix-h2i-post-0' ), 'screens' => array( 'embed' ) ) );
        // The bulk action "Davix H2I" of the Posts, Pages and Products lists.
        $c->add_assets( 'davix-h2i-post-list', array( 'css' => array(), 'js' => array( 'modules/integrations/post-list' ), 'deps' => array( 'davix-h2i-post-0' ), 'screens' => array( 'posts-list' ) ) );
        Bricks::hooks();
        Elementor::hooks();
        ListActions::hooks();
        MetaBox::hooks();
        Placement::hooks();
        AutoText::register( $c );
        // the files a post uses, for the Automatic rules that start from a post
        add_filter( 'davix_h2i_post_file_ids', function ( $ids, $post_id ) {
            return array_merge( (array) $ids, \DavixWP\Modules\Integrations\Posts\Files::ids( (int) $post_id ) );
        }, 10, 2 );
        add_filter( 'davix_h2i_js_config', array( Seo::class, 'js_config' ) );
        // History puts back the fields of a post that this module wrote
        add_filter(
            'davix_h2i_recover',
            function ( $done, $row, $kind ) {
                return 'post' === $kind && ! empty( $row['result']['recover']['fields'] ) ? Fields::restore( (int) $row['object_id'], (array) $row['result']['recover']['fields'] ) : $done;
            },
            10,
            3
        );
    }
}
