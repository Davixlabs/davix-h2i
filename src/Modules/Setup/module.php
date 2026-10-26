<?php
/**
 * Setup: a wizard that takes a new person from the API key to a plugin that works by itself (how files are changed, pictures, alt text, posts, PDFs, alerts),
 * step by step, with the automatic rules it makes shown before anything is created.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'setup',
    'label'      => 'Setup wizard',
    'release'    => '2.3',
    'order'      => 6,
    'operations' => array(),
);
