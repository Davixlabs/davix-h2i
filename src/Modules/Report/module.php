<?php
/**
 * Report a problem: a small button on every screen and in the sidebars that sends the team a short note, with the place and the versions (never files).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'report',
    'label'      => 'Report a problem',
    'release'    => '2.4',
    'order'      => 95,
    'operations' => array(),
);
