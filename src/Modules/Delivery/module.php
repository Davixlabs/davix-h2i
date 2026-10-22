<?php
/**
 * Delivery: WebP and AVIF copies of every image, served to the browsers that can show them. The originals are never changed.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'delivery',
    'label'      => 'Delivery',
    'release'    => '2.2',
    'order'      => 25,
    'operations' => array( 'delivery.modern' ),
);
