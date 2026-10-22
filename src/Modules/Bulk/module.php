<?php
/**
 * Bulk: run one action on the files you already have, with a cost estimate, live progress, pause and cancel. Works in the background in small steps, so a
 * library of any size is fine.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'bulk',
    'label'      => 'Bulk',
    'release'    => '2.2',
    'order'      => 7,
    'operations' => array(),
);
