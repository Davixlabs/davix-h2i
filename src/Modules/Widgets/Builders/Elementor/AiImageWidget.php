<?php

namespace DavixWP\Modules\Widgets\Builders\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AiImageWidget extends Widget {

    protected function type_id() {
        return 'ai-image';
    }
}
