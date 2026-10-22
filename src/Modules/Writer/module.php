<?php
/**
 * Writer: the "Write" tab of the Media Library sidebar. The AI writes the alternative text, caption, title and description of one image; you read the
 * suggestion, change it if you like, and press "Use it". Nothing is saved before that.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'writer',
    'label'      => 'Write',
    'release'    => '2.2',
    'order'      => 22,
    'operations' => array(),
);
