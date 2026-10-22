<?php

namespace DavixWP\Modules\Widgets\Builders\Bricks;

use DavixWP\Modules\Widgets\Builders\Bricks;
use DavixWP\Modules\Widgets\Pdf;
use DavixWP\Modules\Widgets\Registry;
use DavixWP\Modules\Widgets\Render;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The shared part of the four Bricks elements: controls from the field list, the Generate panel, and the server-side drawing. */
abstract class Base extends \Bricks\Element {

    public $category = 'media';
    public $icon     = 'ti-image';

    abstract protected function type_id();

    private function type() {
        return Registry::get( $this->type_id() );
    }

    public function get_label() {
        return $this->type()->label();
    }

    public function get_keywords() {
        return array( 'davix', 'h2i', $this->type_id() );
    }

    public function set_control_groups() {
        $this->control_groups['davix_generate'] = array( 'title' => __( 'Generate', 'davix-h2i' ), 'tab' => 'content' );
        foreach ( $this->type()->fields() as $f ) {
            $key = $this->group_key( $f );
            if ( ! isset( $this->control_groups[ $key ] ) ) {
                $this->control_groups[ $key ] = array( 'title' => isset( $f['group'] ) ? $f['group'] : __( 'Settings', 'davix-h2i' ), 'tab' => 'content' );
            }
        }
    }

    private function group_key( array $f ) {
        return 'davix_g_' . md5( isset( $f['group'] ) ? $f['group'] : 'settings' );
    }

    public function set_controls() {
        $type = $this->type();
        $this->controls['davix_panel'] = array( 'tab' => 'content', 'group' => 'davix_generate', 'type' => 'info', 'content' => '<div class="dvw-bricks-host" data-dvw-type="' . esc_attr( $type->id() ) . '"></div>' );
        $this->controls['image']       = array( 'tab' => 'content', 'group' => 'davix_generate', 'label' => __( 'Media file ID (set by Generate)', 'davix-h2i' ), 'type' => 'number' );
        $this->controls['hash']        = array( 'tab' => 'content', 'group' => 'davix_generate', 'label' => __( 'Made with (set by Generate)', 'davix-h2i' ), 'type' => 'text' );
        foreach ( $type->fields() as $f ) {
            $this->controls[ $f['name'] ] = $this->control( $f );
        }
    }

    private function control( array $f ) {
        $c = array( 'tab' => 'content', 'group' => $this->group_key( $f ), 'label' => $f['label'] );
        if ( ! empty( $f['help'] ) ) {
            $c['description'] = $f['help'];
        }
        if ( ! empty( $f['requires'] ) ) {
            $c['required'] = array();
            foreach ( $f['requires'] as $name => $values ) {
                $values = (array) $values;
                $all    = $this->options_of( $name );
                if ( count( $values ) === 1 || ! $all ) {
                    $c['required'][] = array( $name, '=', reset( $values ) );
                } else {
                    // Bricks compares with one value at a time: hide it for every value that is not wanted.
                    foreach ( array_diff( array_map( 'strval', $all ), array_map( 'strval', $values ) ) as $other ) {
                        $c['required'][] = array( $name, '!=', $other );
                    }
                }
            }
        }
        $default = isset( $f['default'] ) ? $f['default'] : '';
        switch ( $f['type'] ) {
            case 'textarea':
                $c += array( 'type' => 'textarea', 'placeholder' => isset( $f['placeholder'] ) ? $f['placeholder'] : '', 'default' => $default );
                break;
            case 'number':
                $c += array( 'type' => 'number', 'min' => isset( $f['min'] ) ? $f['min'] : null, 'max' => isset( $f['max'] ) ? $f['max'] : null, 'step' => isset( $f['step'] ) ? $f['step'] : 1, 'placeholder' => (string) $default );
                break;
            case 'select':
                $c += array( 'type' => 'select', 'options' => $f['options'], 'inline' => false, 'placeholder' => isset( $f['options'][ $default ] ) ? $f['options'][ $default ] : '' );
                break;
            case 'switch':
                $c += array( 'type' => 'checkbox', 'default' => (bool) $default );
                break;
            case 'color':
                $c += array( 'type' => 'color', 'default' => array( 'hex' => $default ) );
                break;
            case 'media':
                $c += array( 'type' => 'image' );
                break;
            default:
                $c += array( 'type' => 'text', 'placeholder' => isset( $f['placeholder'] ) ? $f['placeholder'] : '', 'default' => $default );
        }
        return $c;
    }

    private function options_of( $name ) {
        foreach ( $this->type()->fields() as $f ) {
            if ( $f['name'] === $name && ! empty( $f['options'] ) ) {
                return array_keys( $f['options'] );
            }
        }
        return array();
    }

    public function render() {
        $a    = Bricks::settings( $this->type(), (array) $this->settings );
        $html = 'pdf' === $this->type_id() ? Pdf::button( $a ) : Render::image( $this->type_id(), $a );
        echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped by the widget code.
    }
}
