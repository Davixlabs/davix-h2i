<?php

namespace DavixWP\Modules\Integrations;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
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
        $c->add_assets( 'davix-h2i-toolbar', array( 'css' => array(), 'js' => array( 'modules/integrations/toolbar' ), 'deps' => array( 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-i18n' ), 'screens' => array( 'editor' ) ) );
        $c->add_assets( 'davix-h2i-woo', array( 'css' => array( 'modules/integrations/woo' ), 'js' => array( 'modules/integrations/woo' ), 'screens' => array( 'editor' ) ) );
        ListActions::hooks();
        MetaBox::hooks();
        add_filter( 'davix_h2i_js_config', array( Seo::class, 'js_config' ) );
    }
}
