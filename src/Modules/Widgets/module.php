<?php
/**
 * Widgets: things you put on a page (a QR code, a chart, an AI image, a PDF button) as a block, a Bricks element, an Elementor widget or a shortcode.
 * Each is made once, when the editor presses Generate, and kept as a file in the Media Library: a visitor only ever sees that file, and viewing a page
 * never calls the service. Changing the settings marks the widget "out of date" until the editor presses Regenerate.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'id'         => 'widgets',
    'label'      => 'Widgets',
    'release'    => '2.2',
    'order'      => 40,
    'operations' => array( 'widget.qr', 'widget.chart', 'widget.ai-image', 'widget.pdf' ),
);
