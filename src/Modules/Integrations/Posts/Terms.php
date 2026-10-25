<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The taxonomies of a post type (categories, tags, product categories, template categories ...) and the terms a post has in them. The AI chooses
 * from the terms that exist; new tags are made only in a taxonomy that is a plain list of tags, which is how WordPress treats them too.
 */
final class Terms {

    const PREFIX = 'tax:';

    /** Taxonomies that are not something a person files content under. */
    const SKIP = array( 'post_format', 'product_visibility', 'product_type', 'wp_theme', 'link_category', 'nav_menu', 'elementor_library_type', 'wp_template_part_area', 'wp_pattern_category' );

    /** How many terms are offered to the AI at most. */
    const MAX = 100;

    /** @return \WP_Taxonomy[] name => taxonomy, the ones this person may file a post of this type under. */
    public static function of_type( $post_type ) {
        $out = array();
        foreach ( get_object_taxonomies( $post_type, 'objects' ) as $name => $tax ) {
            if ( $tax->show_ui && ! in_array( $name, self::SKIP, true ) && current_user_can( $tax->cap->assign_terms ) ) {
                $out[ $name ] = $tax;
            }
        }
        return $out;
    }

    public static function field( $taxonomy ) {
        return self::PREFIX . $taxonomy;
    }

    /** The taxonomy a field name stands for, or '' when it is not one. */
    public static function taxonomy_of( $field ) {
        return 0 === strpos( (string) $field, self::PREFIX ) ? substr( $field, strlen( self::PREFIX ) ) : '';
    }

    /** The name WordPress gives the taxonomy ("Categories", "Tags", "Template categories"). */
    public static function label( $taxonomy ) {
        $tax = get_taxonomy( $taxonomy );
        return $tax ? $tax->labels->name : $taxonomy;
    }

    /** The names of the terms a post has, as one comma separated text. */
    public static function names( $post_id, $taxonomy ) {
        $names = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
        return is_wp_error( $names ) ? '' : implode( ', ', $names );
    }

    /** The term that goes with the default of a hierarchical taxonomy ("Uncategorized"), or 0. */
    private static function default_term( $taxonomy ) {
        $option = array( 'category' => 'default_category', 'product_cat' => 'default_product_cat' );
        return isset( $option[ $taxonomy ] ) ? (int) get_option( $option[ $taxonomy ], 0 ) : 0;
    }

    /**
     * The terms the AI may choose from: their names, or "Parent > Child" where one name is used twice. The default term and names with a comma are left out.
     *
     * @return string[]
     */
    public static function choices( $taxonomy ) {
        $terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => self::MAX, 'orderby' => 'count', 'order' => 'DESC', 'exclude' => array( self::default_term( $taxonomy ) ) ) );
        if ( is_wp_error( $terms ) ) {
            return array();
        }
        $count = array_count_values( wp_list_pluck( $terms, 'name' ) );
        $out   = array();
        foreach ( $terms as $term ) {
            if ( false !== strpos( $term->name, ',' ) ) {
                continue;
            }
            $out[] = $count[ $term->name ] > 1 ? self::path( $term ) : $term->name;
        }
        return array_values( array_unique( $out ) );
    }

    private static function path( $term ) {
        $names = array( $term->name );
        foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
            array_unshift( $names, get_term( $id, $term->taxonomy )->name );
        }
        return implode( ' > ', array_slice( $names, -2 ) );
    }

    /** What the sidebar needs to offer the taxonomies of a post. */
    public static function describe( $post_type ) {
        $out = array();
        foreach ( self::of_type( $post_type ) as $name => $tax ) {
            $out[] = array( 'name' => $name, 'label' => $tax->labels->name, 'flat' => ! $tax->hierarchical, 'terms' => self::choices( $name ) );
        }
        return $out;
    }

    /** The existing term a name stands for ("Bread" or "Bakery > Bread"), or null. */
    private static function find( $name, $taxonomy ) {
        $parts = array_map( 'trim', explode( '>', $name ) );
        $last  = array_pop( $parts );
        foreach ( (array) get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'name' => $last ) ) as $term ) {
            if ( ! is_object( $term ) ) {
                continue;
            }
            $parent = $term->parent ? get_term( $term->parent, $taxonomy ) : null;
            if ( ! $parts || ( $parent && ! is_wp_error( $parent ) && $parent->name === end( $parts ) ) ) {
                return $term;
            }
        }
        return null;
    }

    /** The names from a text such as "a, b, c" (at most 10, no empty ones). */
    public static function listed( $text ) {
        return array_slice( array_values( array_unique( array_filter( array_map( 'trim', explode( ',', wp_strip_all_tags( (string) $text ) ) ) ) ) ), 0, 10 );
    }

    /**
     * Files a post under terms, on top of what it has: terms that exist, and new ones in a plain list of tags.
     *
     * @return string[] the names that were meant to be added
     */
    public static function add( $post_id, $taxonomy, $text ) {
        $tax = get_taxonomy( $taxonomy );
        if ( ! $tax || ! current_user_can( $tax->cap->assign_terms ) ) {
            return array();
        }
        $ids = array();
        $out = array();
        foreach ( self::listed( $text ) as $name ) {
            $term = self::find( $name, $taxonomy );
            if ( $term ) {
                $ids[] = (int) $term->term_id;
                $out[] = $term->name;
            } elseif ( ! $tax->hierarchical && current_user_can( $tax->cap->edit_terms ) ) {
                $ids[] = $name; // a new tag
                $out[] = $name;
            }
        }
        if ( $ids ) {
            wp_set_object_terms( $post_id, $ids, $taxonomy, true );
            $default = self::default_term( $taxonomy );
            if ( $default && $tax->hierarchical && array_diff( $ids, array( $default ) ) ) {
                wp_remove_object_terms( $post_id, $default, $taxonomy ); // the default is only there until a real one is
            }
        }
        return $out;
    }

    /** Puts a post back under exactly the terms of a text (what it had before). */
    public static function set( $post_id, $taxonomy, $text ) {
        $tax = get_taxonomy( $taxonomy );
        if ( ! $tax || ! current_user_can( $tax->cap->assign_terms ) ) {
            return;
        }
        $names = self::listed( $text );
        if ( ! $names && $tax->hierarchical && self::default_term( $taxonomy ) ) {
            $names = array( (int) self::default_term( $taxonomy ) );
        }
        wp_set_object_terms( $post_id, $names, $taxonomy, false );
    }
}
