<?php
/**
 * Notify: tells you when something needs you (the plan is nearly used up, the queue stopped, a bulk run finished) by a notice, an email and, if you
 * want, a signed webhook for your own tools.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'notify',
    'label'      => 'Notifications',
    'release'    => '2.2',
    'order'      => 70,
    'operations' => array(),
);
