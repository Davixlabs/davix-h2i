<?php

namespace DavixWP\Modules\Integrations;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Modules\Integrations\Builders\Bricks;
use DavixWP\Modules\Integrations\Builders\Elementor;
use DavixWP\Modules\Integrations\Posts\ListActions;
use DavixWP\Modules\Integrations\Rest\Routes;
use DavixWP\Modules\Integrations\Seo\Seo;
use DavixWP\Modules\Integrations\Woo\MetaBox;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class IntegrationsModule extends Module {

    public function register( Context $c ) {
        $c->add_rest( array( new Routes(), 'register' ) );
        // The Davix H2I sidebar of a post: the same sidebar as the Media Library's, with the tools for the post instead of for a file.
        $write = array( 'ai.content.seo', 'ai.documents.summarize', 'ai.content.title', 'ai.content.social-post', 'ai.documents.correct', 'ai.documents.translate' );
        $c->add_drawer_tab( array( 'id' => 'post-write', 'label' => __( 'Write', 'davix-h2i' ), 'order' => 1, 'kind' => 'ops', 'mimes' => array(), 'operations' => array(), 'context' => 'post', 'post' => $write ) );
        $c->add_drawer_tab( array( 'id' => 'post-images', 'label' => __( 'Images', 'davix-h2i' ), 'order' => 2, 'mimes' => array(), 'context' => 'post', 'norun' => true, 'render' => function () {
            echo '<div data-dvx-post-images></div>';
        } ) );
        $c->add_drawer_tab( array( 'id' => 'post-product', 'label' => __( 'Product', 'davix-h2i' ), 'order' => 3, 'mimes' => array(), 'context' => 'post', 'norun' => true, 'render' => function () {
            echo '<div data-dvx-post-product></div>';
        } ) );
        $c->add_drawer_tab( array( 'id' => 'post-make', 'label' => __( 'Create', 'davix-h2i' ), 'order' => 4, 'kind' => 'ops', 'mimes' => array(), 'operations' => array(), 'context' => 'post', 'post' => array( 'render.html-to-image', 'render.html-to-pdf', 'images.qr', 'ai.generation.generate' ) ) );
        $c->add_assets( 'davix-h2i-post', array( 'css' => array( 'modules/integrations/post' ), 'js' => array( 'modules/integrations/post' ), 'deps' => array(), 'screens' => array( 'editor', 'embed', 'posts-list' ) ) );
        $c->add_assets( 'davix-h2i-toolbar', array( 'css' => array(), 'js' => array( 'modules/integrations/toolbar' ), 'deps' => array( 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-i18n', 'wp-data', 'wp-blocks' ), 'screens' => array( 'editor' ) ) );
        // inside the sidebar's frame over a page builder, and the button in the builders' own bars
        $c->add_assets( 'davix-h2i-embed', array( 'css' => array(), 'js' => array( 'modules/integrations/embed' ), 'deps' => array( 'davix-h2i-post-0' ), 'screens' => array( 'embed' ) ) );
        // The bulk action "Davix H2I" of the Posts, Pages and Products lists.
        $c->add_assets( 'davix-h2i-post-list', array( 'css' => array(), 'js' => array( 'modules/integrations/post-list' ), 'deps' => array( 'davix-h2i-post-0' ), 'screens' => array( 'posts-list' ) ) );
        Bricks::hooks();
        Elementor::hooks();
        ListActions::hooks();
        MetaBox::hooks();
        add_filter( 'davix_h2i_js_config', array( Seo::class, 'js_config' ) );
    }
}
