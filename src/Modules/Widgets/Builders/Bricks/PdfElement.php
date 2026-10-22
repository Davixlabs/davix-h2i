<?php

namespace DavixWP\Modules\Widgets\Builders\Bricks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/Base.php';

final class PdfElement extends Base {

    public $name = 'davix-h2i-pdf';

    protected function type_id() {
        return 'pdf';
    }
}
