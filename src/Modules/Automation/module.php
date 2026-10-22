<?php
/**
 * Automation: every rule that runs by itself (on a new upload, when a post is published) in one place, whichever module made the action.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'automation',
    'label'      => 'Automatic',
    'release'    => '2.2',
    'order'      => 8,
    'operations' => array(),
);
