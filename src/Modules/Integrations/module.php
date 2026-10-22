<?php
/**
 * Integrations: where Davix H2I meets the rest of the site. Actions in the posts list, a button on the image block's toolbar, the SEO text for Yoast, Rank
 * Math and Davix SEO, and product descriptions for WooCommerce.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'integrations',
    'label'      => 'Integrations',
    'release'    => '2.2',
    'order'      => 45,
    'operations' => array(),
);
