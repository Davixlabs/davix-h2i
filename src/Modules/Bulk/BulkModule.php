<?php

namespace DavixWP\Modules\Bulk;

use DavixWP\Core\Context;
use DavixWP\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Working on many files has no screen of its own: tick them in the Media Library or in a list of posts and open the Davix H2I sidebar, which shows what
 * the plan allows for that many items. What is left here is the WP-CLI command and the background runs it starts.
 */
final class BulkModule extends Module {

    public function register( Context $c ) {
        Abilities::register();
        $c->add_cli( 'bulk', Cli\BulkCommand::class );
        add_action( 'davix_h2i_run_queue', array( Plans::class, 'tick' ), 20 );
    }
}
