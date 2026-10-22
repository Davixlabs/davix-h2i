<?php

namespace DavixWP\Modules\Widgets\Builders\Elementor;

use DavixWP\Modules\Widgets\Builders\Elementor;
use DavixWP\Modules\Widgets\Pdf;
use DavixWP\Modules\Widgets\Registry;
use DavixWP\Modules\Widgets\Render;
use Elementor\Controls_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The shared part of the four Elementor widgets: controls from the field list, the Generate panel, and the server-side drawing. */
abstract class Widget extends Widget_Base {

    abstract protected function type_id();

    private function type() {
        return Registry::get( $this->type_id() );
    }

    public function get_name() {
        return 'davix_h2i_' . str_replace( '-', '_', $this->type_id() );
    }

    public function get_title() {
        return $this->type()->label();
    }

    public function get_icon() {
        return 'eicon-image';
    }

    public function get_categories() {
        return array( 'davix-h2i' );
    }

    public function get_keywords() {
        return array( 'davix', 'h2i', $this->type_id() );
    }

    protected function register_controls() {
        $type = $this->type();

        $this->start_controls_section( 'davix_generate', array( 'label' => __( 'Generate', 'davix-h2i' ) ) );
        $this->add_control( 'davix_panel', array( 'type' => Controls_Manager::RAW_HTML, 'raw' => '<div class="dvw-elementor-host" data-dvw-type="' . esc_attr( $type->id() ) . '"></div>', 'content_classes' => 'dvw-elementor-wrap' ) );
        $this->add_control( 'image', array( 'type' => Controls_Manager::HIDDEN, 'default' => 0 ) );
        $this->add_control( 'hash', array( 'type' => Controls_Manager::HIDDEN, 'default' => '' ) );
        $this->end_controls_section();

        $open = '';
        foreach ( $type->fields() as $f ) {
            $group = isset( $f['group'] ) ? $f['group'] : __( 'Settings', 'davix-h2i' );
            if ( $group !== $open ) {
                if ( '' !== $open ) {
                    $this->end_controls_section();
                }
                $this->start_controls_section( 'davix_g_' . md5( $group ), array( 'label' => $group ) );
                $open = $group;
            }
            $this->add_control( $f['name'], $this->control( $f ) );
        }
        if ( '' !== $open ) {
            $this->end_controls_section();
        }
    }

    private function control( array $f ) {
        $c = array( 'label' => $f['label'], 'label_block' => true );
        if ( ! empty( $f['help'] ) ) {
            $c['description'] = $f['help'];
        }
        if ( ! empty( $f['requires'] ) ) {
            $c['condition'] = array();
            foreach ( $f['requires'] as $name => $values ) {
                $c['condition'][ $name ] = array_values( (array) $values );
            }
        }
        $default = isset( $f['default'] ) ? $f['default'] : '';
        switch ( $f['type'] ) {
            case 'textarea':
                $c += array( 'type' => Controls_Manager::TEXTAREA, 'default' => $default, 'rows' => isset( $f['rows'] ) ? $f['rows'] : 4, 'placeholder' => isset( $f['placeholder'] ) ? $f['placeholder'] : '' );
                break;
            case 'number':
                $c += array( 'type' => Controls_Manager::NUMBER, 'default' => $default, 'min' => isset( $f['min'] ) ? $f['min'] : null, 'max' => isset( $f['max'] ) ? $f['max'] : null, 'step' => isset( $f['step'] ) ? $f['step'] : 1 );
                break;
            case 'select':
                $c += array( 'type' => Controls_Manager::SELECT, 'default' => $default, 'options' => $f['options'] );
                break;
            case 'switch':
                $c += array( 'type' => Controls_Manager::SWITCHER, 'default' => $default ? 'yes' : '', 'return_value' => 'yes', 'label_block' => false );
                break;
            case 'color':
                $c += array( 'type' => Controls_Manager::COLOR, 'default' => $default, 'label_block' => false );
                break;
            case 'media':
                $c += array( 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ), 'media_types' => array( 'image' ) );
                break;
            default:
                $c += array( 'type' => Controls_Manager::TEXT, 'default' => $default, 'placeholder' => isset( $f['placeholder'] ) ? $f['placeholder'] : '' );
        }
        return $c;
    }

    protected function render() {
        $a = Elementor::settings( $this->type(), $this->get_settings_for_display() );
        echo 'pdf' === $this->type_id() ? Pdf::button( $a ) : Render::image( $this->type_id(), $a ); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped by the widget code.
    }
}
