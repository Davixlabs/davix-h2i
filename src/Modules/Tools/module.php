<?php
/**
 * More tools: the Davix H2I tools WordPress sites use besides the main tabs (SVG, extra picture edits, PDF clean-up, document previews, a few AI helpers).
 * Listed in catalog.php; forms and options come from the SDK's contract.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'tools',
    'label'      => 'More tools',
    'release'    => '2.3',
    'order'      => 70,
    'operations' => array_keys( include __DIR__ . '/catalog.php' ),
);
