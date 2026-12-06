<?php
/**
 * The options form of an operation, built from its definition, so a new operation gets a working form without extra markup. The Media Library
 * sidebar and the automatic rules show it.
 */

namespace DavixWP\Admin\Components;

use DavixWP\Admin\Ui;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Core\Options;
use DavixWP\Core\Services;
use DavixWP\Operations\Contract;
use DavixWP\Operations\Definition;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class OpPanel {

    public static function render_form( array $def ) {
        $id = $def['id'];
        echo '<div class="dvx-hidden" data-op-form="' . esc_attr( $id ) . '" data-endpoint="' . esc_attr( isset( $def['endpoint'] ) ? $def['endpoint'] : '' ) . '" data-templates="' . ( in_array( $def['endpoint'], array( 'render.html-to-pdf', 'render.html-to-image' ), true ) ? '1' : '0' ) . '" data-input="' . esc_attr( $def['input'] ) . '" data-batch="' . esc_attr( isset( $def['batch'] ) ? $def['batch'] : 'each' ) . '" data-multiple="' . ( $def['multiple'] ? '1' : '0' ) . '" data-store="' . esc_attr( $def['store'] ) . '" data-accepts="' . esc_attr( implode( ',', $def['accepts'] ) ) . '" data-result="' . esc_attr( $def['result'] ) . '">';
        if ( ! empty( $def['note'] ) ) {
            echo '<p class="description">' . esc_html( $def['note'] ) . '</p>';
        }
        // Extra files: a logo, a mask, a second PDF. Every file the service accepts besides the main one.
        foreach ( Definition::extra_files( $def ) as $field => $label ) {
            echo '<div class="davix-h2i-field-group">' . Ui::label_html( '', $label, sprintf( /* translators: %s: name of the extra file */ __( 'Choose the %s. It is sent to the service together with the picture you opened. Use a file from your Media Library or upload one.', 'davix-h2i' ), strtolower( $label ) ) ) . '';
            echo '<div class="dvx-toolbar"><button type="button" class="dvs-btn" data-dvx-pick-extra="' . esc_attr( $field ) . '">' . esc_html__( 'Choose', 'davix-h2i' ) . '</button><span class="dvx-muted" data-extra-label="' . esc_attr( $field ) . '"></span></div></div>';
        }
        $endpoint = Contract::endpoint( $def['endpoint'] );
        self::$meta = array( 'id' => $def['endpoint'], 'actions' => $endpoint && isset( $endpoint['actions'] ) ? $endpoint['actions'] : null, 'fields' => array() );
        if ( $endpoint ) {
            foreach ( $endpoint['request']['fields'] as $raw ) {
                self::$meta['fields'][ $raw['name'] ] = $raw;
            }
        }
        $main = self::prepare_rows( Definition::fields( $def ), false );
        if ( $main ) {
            Ui::rows( $main );
        }
        // Everything else the service supports for this action, folded away so beginners are not overwhelmed.
        $more = self::prepare_rows( Definition::advanced( $def ), true );
        if ( $more ) {
            echo '<details class="dvx-advanced"><summary>' . esc_html( sprintf( /* translators: %d: number of options */ _n( 'More options (%d)', 'More options (%d)', count( $more ), 'davix-h2i' ), count( $more ) ) ) . '</summary>';
            echo '<p class="description">' . esc_html__( 'Leave these as they are unless you need them. Only the options you change are sent.', 'davix-h2i' ) . '</p>';
            Ui::rows( $more );
            echo '</details>';
        }
        echo '</div>';
    }

    /**
     * The parts of the contract's description of a parameter the form behaves by: the range, the colour pattern, dependsOn and requiredWhen.
     * A property of a group is looked up inside the group, and its conditions name its sibling properties.
     *
     * @return array|null
     */
    private static function param_meta( $key, array $spec ) {
        if ( ! self::$meta ) {
            return null;
        }
        $raw = null;
        if ( isset( $spec['object'] ) ) {
            $parent = isset( self::$meta['fields'][ $spec['object'] ] ) ? self::$meta['fields'][ $spec['object'] ] : null;
            foreach ( $parent && ! empty( $parent['properties'] ) ? $parent['properties'] : array() as $prop ) {
                if ( isset( $spec['key'] ) && $prop['name'] === $spec['key'] ) {
                    $raw = $prop;
                }
            }
        } elseif ( isset( self::$meta['fields'][ $key ] ) ) {
            $raw = self::$meta['fields'][ $key ];
        }
        if ( ! $raw ) {
            return null;
        }
        $out = array_intersect_key( $raw, array_flip( array( 'type', 'minimum', 'maximum', 'pattern', 'format', 'dependsOn', 'requiredWhen', 'required', 'default' ) ) );
        $out['name'] = $raw['name'];
        return $out;
    }

    /** The contract's own description of the action's parameters, for the beginner forms (the same data Studio draws them from). @var array|null */
    private static $meta = null;

    /**
     * Form-ready rows for a list of field specs. "advanced" rows are only sent when the person changes them from the default.
     *
     * @return array<int,array>
     */
    private static function prepare_rows( array $fields, $advanced ) {
        $rows = array();
        foreach ( $fields as $spec ) {
            if ( 'file' === $spec['type'] ) {
                continue;
            }
            $spec['label'] = isset( $spec['label_override'] ) ? $spec['label_override'] : $spec['label'];
            if ( 'select' === $spec['type'] && null === $spec['default'] && empty( $spec['required'] ) && ! empty( $spec['options'] ) && ! isset( $spec['options'][''] ) ) {
                $spec['options'] = array( '' => __( 'Default', 'davix-h2i' ) ) + $spec['options'];
            }
            $key           = $spec['name'];
            $spec['name']  = 'p.' . $key;
            $spec['value'] = null === $spec['default'] ? '' : $spec['default'];
            $attrs         = ( isset( $spec['attrs'] ) ? $spec['attrs'] : '' ) . ' data-p="' . esc_attr( isset( $spec['object'] ) ? $spec['object'] : $key ) . '" data-ptype="' . esc_attr( $spec['type'] ) . '"';
            if ( isset( $spec['object'] ) ) {
                $attrs .= ' data-pkey="' . esc_attr( $spec['key'] ) . '"';
            }
            if ( $advanced ) {
                $attrs .= ' data-padv="1"';
            }
            // A list or an object the service takes as JSON gets Studio's beginner form (rows, a table, name and value pairs ...) with an "Edit as code" switch.
            if ( 'json' === $spec['type'] && self::$meta && isset( self::$meta['fields'][ $key ] ) ) {
                $raw    = self::$meta['fields'][ $key ];
                $attrs .= ' data-spec="' . esc_attr( wp_json_encode( array( 'op' => array( 'id' => self::$meta['id'], 'actions' => 'operations' === $key ? self::$meta['actions'] : null ), 'def' => $raw ) ) ) . '"';
            }
            // what the control needs to behave like Studio's: a slider for a bounded number, a colour picker, fields that only show when another one has a value
            $pmeta = self::param_meta( $key, $spec );
            if ( $pmeta ) {
                $attrs .= ' data-pmeta="' . esc_attr( wp_json_encode( $pmeta ) ) . '"';
            }
            if ( $advanced || 'switch' === $spec['type'] ) {
                $attrs .= ' data-pdefault="' . esc_attr( null === $spec['default'] ? '' : ( is_scalar( $spec['default'] ) ? (string) ( true === $spec['default'] ? 'true' : ( false === $spec['default'] ? 'false' : $spec['default'] ) ) : wp_json_encode( $spec['default'] ) ) ) . '"';
            }
            $spec['attrs'] = $attrs;
            $spec['tip']   = ! empty( $spec['help'] ) ? $spec['help'] : '';
            // what the contract says about the parameter: the "?" is written from it, the way Studio writes it
            if ( self::$meta && isset( self::$meta['fields'][ $key ] ) ) {
                $spec['hint_def'] = array_intersect_key( self::$meta['fields'][ $key ], array_flip( array( 'name', 'type', 'description', 'enum', 'default', 'minimum', 'maximum', 'maxLength', 'required', 'requiredWhen', 'example', 'format' ) ) );
                $spec['tip']      = '';
            }
            $spec['help']  = '';
            if ( in_array( $spec['type'], array( 'json', 'sizes' ), true ) && '' !== $spec['value'] && ! is_string( $spec['value'] ) ) {
                $spec['value'] = wp_json_encode( $spec['value'] );
            }
            $rows[] = $spec;
        }
        return $rows;
    }
}
