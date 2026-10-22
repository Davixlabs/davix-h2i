<?php

namespace DavixWP\Modules\Widgets\Types;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** A chart from a small table of data typed or pasted as CSV. */
final class ChartType extends BaseType {

    const MAX_ROWS = 500;

    public function id() {
        return 'chart';
    }

    public function label() {
        return __( 'Chart', 'davix-h2i' );
    }

    public function description() {
        return __( 'A bar, line, area, pie or other chart made from a small table of data.', 'davix-h2i' );
    }

    public function icon() {
        return 'dashicons-chart-bar';
    }

    public function operation() {
        return 'widget.chart';
    }

    public function fields() {
        $c = __( 'Data', 'davix-h2i' );
        $l = __( 'Look', 'davix-h2i' );
        $d = __( 'Display', 'davix-h2i' );
        return array(
            array( 'name' => 'data', 'label' => __( 'Data (CSV)', 'davix-h2i' ), 'type' => 'textarea', 'default' => "Month,Sales\nJan,12\nFeb,19\nMar,14\nApr,22\nMay,27", 'group' => $c, 'rows' => 7, 'max_length' => 60000, 'help' => __( 'The first line holds the column names. One row per line, values separated by commas. You can paste from a spreadsheet saved as CSV.', 'davix-h2i' ) ),
            array( 'name' => 'x', 'label' => __( 'Column for the categories (x)', 'davix-h2i' ), 'type' => 'text', 'default' => 'Month', 'group' => $c, 'help' => __( 'A column name from the first line. For a pie, the slices.', 'davix-h2i' ) ),
            array( 'name' => 'y', 'label' => __( 'Column for the values (y)', 'davix-h2i' ), 'type' => 'text', 'default' => 'Sales', 'group' => $c ),
            array( 'name' => 'group', 'label' => __( 'Column for colour groups (optional)', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'help' => __( 'Marks with the same value in this column share a colour.', 'davix-h2i' ) ),

            array( 'name' => 'chart_type', 'label' => __( 'Kind of chart', 'davix-h2i' ), 'type' => 'select', 'default' => 'bar', 'group' => $l, 'options' => array(
                'bar' => __( 'Bars', 'davix-h2i' ), 'line' => __( 'Line', 'davix-h2i' ), 'area' => __( 'Area', 'davix-h2i' ), 'scatter' => __( 'Dots (scatter)', 'davix-h2i' ),
                'pie' => __( 'Pie', 'davix-h2i' ), 'donut' => __( 'Donut', 'davix-h2i' ), 'stacked-bar' => __( 'Stacked bars', 'davix-h2i' ), 'grouped-bar' => __( 'Grouped bars', 'davix-h2i' ), 'histogram' => __( 'Histogram', 'davix-h2i' ),
            ) ),
            array( 'name' => 'title', 'label' => __( 'Title', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $l ),
            array( 'name' => 'theme', 'label' => __( 'Theme', 'davix-h2i' ), 'type' => 'select', 'default' => 'light', 'group' => $l, 'options' => array( 'light' => __( 'Light', 'davix-h2i' ), 'dark' => __( 'Dark', 'davix-h2i' ) ) ),
            array( 'name' => 'width', 'label' => __( 'Width of the file (px)', 'davix-h2i' ), 'type' => 'number', 'default' => 800, 'min' => 50, 'max' => 4000, 'group' => $l ),
            array( 'name' => 'height', 'label' => __( 'Height of the file (px)', 'davix-h2i' ), 'type' => 'number', 'default' => 450, 'min' => 50, 'max' => 4000, 'group' => $l ),
            array( 'name' => 'scale', 'label' => __( 'Sharpness', 'davix-h2i' ), 'type' => 'select', 'default' => '2', 'group' => $l, 'options' => array( '1' => __( 'Normal', 'davix-h2i' ), '2' => __( 'Sharp (for high-density screens)', 'davix-h2i' ), '3' => __( 'Very sharp', 'davix-h2i' ) ) ),
            array( 'name' => 'format', 'label' => __( 'File type', 'davix-h2i' ), 'type' => 'select', 'default' => 'png', 'group' => $l, 'options' => array( 'png' => 'PNG', 'svg' => 'SVG', 'jpeg' => 'JPEG', 'webp' => 'WebP' ) ),

            array( 'name' => 'align', 'label' => __( 'Alignment', 'davix-h2i' ), 'type' => 'select', 'default' => 'center', 'group' => $d, 'gen' => false, 'options' => array( 'left' => __( 'Left', 'davix-h2i' ), 'center' => __( 'Centre', 'davix-h2i' ), 'right' => __( 'Right', 'davix-h2i' ) ) ),
            array( 'name' => 'display_width', 'label' => __( 'Largest width on the page (px, 0 = full width)', 'davix-h2i' ), 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 3000, 'group' => $d, 'gen' => false ),
            array( 'name' => 'caption', 'label' => __( 'Caption', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $d, 'gen' => false ),
            array( 'name' => 'alt', 'label' => __( 'Alternative text', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $d, 'gen' => false, 'placeholder' => __( 'A chart', 'davix-h2i' ) ),
        );
    }

    /** The CSV as rows of named values; numbers become numbers. */
    public static function rows( $csv ) {
        $lines = preg_split( '/\r\n|\r|\n/', trim( (string) $csv ) );
        $lines = array_values( array_filter( $lines, function ( $l ) {
            return '' !== trim( $l );
        } ) );
        if ( count( $lines ) < 2 ) {
            return new \WP_Error( 'davix_h2i_widget', __( 'The data needs a first line with the column names and at least one row.', 'davix-h2i' ) );
        }
        $delim  = ( substr_count( $lines[0], "\t" ) > substr_count( $lines[0], ',' ) ) ? "\t" : ( ( substr_count( $lines[0], ';' ) > substr_count( $lines[0], ',' ) ) ? ';' : ',' );
        $header = array_map( 'trim', str_getcsv( $lines[0], $delim ) );
        $rows   = array();
        foreach ( array_slice( $lines, 1, self::MAX_ROWS ) as $line ) {
            $cells = str_getcsv( $line, $delim );
            $row   = array();
            foreach ( $header as $i => $name ) {
                $v           = isset( $cells[ $i ] ) ? trim( $cells[ $i ] ) : '';
                $row[ $name ] = is_numeric( $v ) ? $v + 0 : $v;
            }
            $rows[] = $row;
        }
        return array( 'header' => $header, 'rows' => $rows );
    }

    public function params( array $s, array $ctx ) {
        $parsed = self::rows( $s['data'] );
        if ( is_wp_error( $parsed ) ) {
            return $parsed;
        }
        foreach ( array( 'x' => __( 'categories (x)', 'davix-h2i' ), 'y' => __( 'values (y)', 'davix-h2i' ) ) as $key => $label ) {
            if ( ! in_array( $s[ $key ], $parsed['header'], true ) ) {
                /* translators: 1: kind of column 2: the names that exist */
                return new \WP_Error( 'davix_h2i_widget', sprintf( __( 'The column for the %1$s is not in the data. The columns are: %2$s.', 'davix-h2i' ), $label, implode( ', ', $parsed['header'] ) ) );
            }
        }
        if ( '' !== $s['group'] && ! in_array( $s['group'], $parsed['header'], true ) ) {
            return new \WP_Error( 'davix_h2i_widget', __( 'The column for the colour groups is not in the data.', 'davix-h2i' ) );
        }
        $p = array(
            'type'   => $s['chart_type'],
            'data'   => $parsed['rows'],
            'x'      => $s['x'],
            'y'      => $s['y'],
            'output' => $s['format'],
            'width'  => $s['width'],
            'height' => $s['height'],
            'theme'  => $s['theme'],
            'scale'  => (int) $s['scale'],
        );
        if ( '' !== $s['group'] ) {
            $p['color'] = $s['group'];
        }
        if ( '' !== $s['title'] ) {
            $p['title'] = $s['title'];
        }
        return $p;
    }

    public function filename( array $s ) {
        return 'chart-' . ( '' !== $s['title'] ? sanitize_title( $s['title'] ) : $s['chart_type'] );
    }

    public function default_alt( array $s ) {
        return '' !== $s['title'] ? $s['title'] : __( 'A chart', 'davix-h2i' );
    }
}
