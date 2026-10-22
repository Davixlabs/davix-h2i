<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Modules\Widgets\Types\AiImageType;
use DavixWP\Modules\Widgets\Types\BaseType;
use DavixWP\Modules\Widgets\Types\ChartType;
use DavixWP\Modules\Widgets\Types\PdfType;
use DavixWP\Modules\Widgets\Types\QrType;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The kinds of widget, by id. */
final class Registry {

    /** @var array<string,BaseType>|null */
    private static $types = null;

    /** @return array<string,BaseType> */
    public static function all() {
        if ( null === self::$types ) {
            self::$types = array();
            foreach ( array( new QrType(), new ChartType(), new AiImageType(), new PdfType() ) as $t ) {
                self::$types[ $t->id() ] = $t;
            }
            /**
             * Lets another plugin add a kind of widget (a BaseType object).
             *
             * @param array<string,BaseType> $types
             */
            self::$types = apply_filters( 'davix_h2i_widget_types', self::$types );
        }
        return self::$types;
    }

    public static function get( $id ) {
        $all = self::all();
        return isset( $all[ $id ] ) ? $all[ $id ] : null;
    }

    /** The shortcode of a type: davix_qr, davix_chart, davix_ai_image, davix_pdf. */
    public static function shortcode( $id ) {
        return 'davix_' . str_replace( '-', '_', $id );
    }
}
