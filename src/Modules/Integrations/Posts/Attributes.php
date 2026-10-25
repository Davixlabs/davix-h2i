<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The attributes of a WooCommerce product (material, size ...), read and written as lines of "Name: value". The AI pulls them out of the description;
 * only the product's own attributes are written (the ones the product page lists), never the shop's global attribute terms.
 */
final class Attributes {

    const FIELD = 'attributes';

    public static function available( $post_id ) {
        return class_exists( 'WC_Product_Attribute' ) && 'product' === get_post_type( $post_id );
    }

    private static function with_value( $attr, $value ) {
        $copy = clone $attr;
        $copy->set_options( array( $value ) );
        return $copy;
    }

    /** The product's attributes as lines of "Name: value | value". */
    public static function read( $post_id ) {
        $product = wc_get_product( $post_id );
        $lines   = array();
        if ( $product ) {
            foreach ( $product->get_attributes() as $attr ) {
                $values  = $attr->is_taxonomy() ? wc_get_product_terms( $post_id, $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
                $lines[] = wc_attribute_label( $attr->get_name() ) . ': ' . implode( ' | ', array_map( 'strval', $values ) );
            }
        }
        return implode( "\n", $lines );
    }

    /** The "Name: value" lines of a text, as name => value. */
    public static function parse( $text ) {
        $out = array();
        foreach ( preg_split( '/\r?\n/', wp_strip_all_tags( (string) $text ) ) as $line ) {
            $parts = array_map( 'trim', explode( ':', $line, 2 ) );
            if ( 2 === count( $parts ) && '' !== $parts[0] && '' !== $parts[1] ) {
                $out[ $parts[0] ] = $parts[1];
            }
        }
        return array_slice( $out, 0, 20, true );
    }

    /**
     * Adds the attributes of a text to the product; one with the same name has its value replaced, the others stay.
     *
     * @return string[] the lines that were meant to be added ("name: value")
     */
    public static function add( $post_id, $text ) {
        $product = wc_get_product( $post_id );
        $wanted  = self::parse( $text );
        if ( ! $product || ! $wanted || ! current_user_can( 'edit_post', $post_id ) ) {
            return array();
        }
        $attrs = $product->get_attributes();
        foreach ( $wanted as $name => $value ) {
            $key = sanitize_title( $name );
            if ( isset( $attrs[ $key ] ) && ! $attrs[ $key ]->is_taxonomy() ) {
                $attrs[ $key ] = self::with_value( $attrs[ $key ], $value ); // a new object: WooCommerce only notices a changed attribute list
            } elseif ( ! isset( $attrs[ $key ] ) ) {
                $attr = new \WC_Product_Attribute();
                $attr->set_name( $name );
                $attr->set_options( array( $value ) );
                $attr->set_position( count( $attrs ) );
                $attr->set_visible( true );
                $attr->set_variation( false );
                $attrs[ $key ] = $attr;
            }
        }
        $product->set_attributes( $attrs );
        $product->save();
        $lines = array();
        foreach ( $wanted as $name => $value ) {
            $lines[] = $name . ': ' . $value;
        }
        return $lines;
    }

    /** Puts the product's own attributes back as a text of lines says (what it had before). */
    public static function set( $post_id, $text ) {
        $product = wc_get_product( $post_id );
        if ( ! $product || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $wanted = array();
        foreach ( self::parse( $text ) as $name => $value ) {
            $wanted[ sanitize_title( $name ) ] = array( $name, $value );
        }
        $attrs = $product->get_attributes();
        foreach ( $attrs as $key => $attr ) {
            if ( ! $attr->is_taxonomy() && ! isset( $wanted[ $key ] ) ) {
                unset( $attrs[ $key ] );
            }
        }
        foreach ( $wanted as $key => $pair ) {
            if ( isset( $attrs[ $key ] ) && ! $attrs[ $key ]->is_taxonomy() ) {
                $attrs[ $key ] = self::with_value( $attrs[ $key ], $pair[1] );
            } elseif ( ! isset( $attrs[ $key ] ) ) {
                $attr = new \WC_Product_Attribute();
                $attr->set_name( $pair[0] );
                $attr->set_options( array( $pair[1] ) );
                $attr->set_visible( true );
                $attrs[ $key ] = $attr;
            }
        }
        $product->set_attributes( $attrs );
        $product->save();
    }
}
