<?php

namespace DavixWP\Modules\Widgets\Builders\Bricks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/Base.php';

final class AiImageElement extends Base {

    public $name = 'davix-h2i-ai-image';

    protected function type_id() {
        return 'ai-image';
    }
}
