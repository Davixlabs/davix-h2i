<?php

namespace DavixWP\Modules\Widgets\Builders\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ChartWidget extends Widget {

    protected function type_id() {
        return 'chart';
    }
}
