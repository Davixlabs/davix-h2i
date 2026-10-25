<?php

namespace DavixWP\Modules\Integrations\Posts;

use DavixWP\Modules\Integrations\Seo\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The fields of a post that the AI's text can go into, read and written in one place so a save can be checked: every field is read
 * before, written, then read again, and the answer says for each one what it was, what it is, and whether it holds.
 */
final class Fields {

    /** field => label shown to the person */
    const LABELS = array(
        'title'             => 'Title',
        'excerpt'           => 'Excerpt',
        'slug'              => 'Slug',
        'short_description' => 'Short description',
        'description'       => 'Description',
        'seo_title'         => 'SEO title',
        'seo_description'   => 'Meta description',
        'seo_keywords'      => 'Keywords',
        'product_tags'      => 'Product tags',
        'product_categories' => 'Categories',
    );

    /** @return array<string,string> field => its text now (only the fields that exist for this post) */
    public static function read( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array();
        }
        $out = array(
            'title' => (string) $post->post_title,
            'slug'  => (string) $post->post_name,
        );
        if ( post_type_supports( $post->post_type, 'excerpt' ) ) {
            $out['excerpt'] = (string) $post->post_excerpt; // a page or a template has none: there is nowhere to see it
        }
        if ( 'product' === $post->post_type ) {
            $out['short_description'] = (string) $post->post_excerpt;
            $out['description']       = (string) $post->post_content;
        }
        if ( 'product' === $post->post_type ) {
            $out['product_tags']       = self::terms( $post_id, 'product_tag' );
            $out['product_categories'] = self::terms( $post_id, 'product_cat' );
        }
        $seo = Seo::detect();
        if ( $seo ) {
            $out['seo_title']       = (string) get_post_meta( $post_id, $seo['title'], true );
            $out['seo_description'] = (string) get_post_meta( $post_id, $seo['description'], true );
            $out['seo_keywords']    = (string) get_post_meta( $post_id, $seo['keywords'], true );
        }
        return $out;
    }

    /** The names of the terms a post has in a taxonomy, as one comma separated text. */
    private static function terms( $post_id, $taxonomy ) {
        $names = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
        return is_wp_error( $names ) ? '' : implode( ', ', $names );
    }

    /** The names from a text such as "a, b, c" (at most 10, no empty ones). */
    private static function names( $text ) {
        return array_slice( array_values( array_unique( array_filter( array_map( 'trim', explode( ',', wp_strip_all_tags( (string) $text ) ) ) ) ) ), 0, 10 );
    }

    /**
     * Adds tags (new ones are created) or categories (only ones that exist: a suggestion never makes a new category) to a product. What it had stays.
     *
     * @return string[] the names that were meant to be added
     */
    private static function add_terms( $post_id, $taxonomy, $text ) {
        $wanted = self::names( $text );
        if ( 'product_cat' === $taxonomy ) {
            $wanted = array_values(
                array_filter(
                    $wanted,
                    function ( $name ) {
                        return (bool) term_exists( $name, 'product_cat' );
                    }
                )
            );
        }
        if ( $wanted ) {
            wp_set_object_terms( $post_id, $wanted, $taxonomy, true );
            if ( 'product_cat' === $taxonomy && (int) get_option( 'default_product_cat', 0 ) ) {
                wp_remove_object_terms( $post_id, (int) get_option( 'default_product_cat' ), 'product_cat' ); // "Uncategorized" is only there until a real category is
            }
        }
        return $wanted;
    }

    /**
     * Puts fields back as they were (what read() gave before a write). Returns true when every one is back.
     *
     * @param array<string,string> $fields field => the text it had
     */
    public static function restore( $post_id, array $fields ) {
        $fields = array_intersect_key( $fields, self::LABELS );
        if ( ! $fields || ! get_post( $post_id ) ) {
            return false;
        }
        $update = array( 'ID' => $post_id );
        $seo    = Seo::detect();
        foreach ( $fields as $field => $text ) {
            $text = (string) $text;
            if ( 'title' === $field ) {
                $update['post_title'] = $text;
            } elseif ( 'excerpt' === $field || 'short_description' === $field ) {
                $update['post_excerpt'] = $text;
            } elseif ( 'slug' === $field ) {
                $update['post_name'] = $text;
            } elseif ( 'description' === $field ) {
                $update['post_content'] = $text;
            } elseif ( 'product_tags' === $field || 'product_categories' === $field ) {
                $taxonomy = 'product_tags' === $field ? 'product_tag' : 'product_cat';
                $names    = array_values( array_filter( array_map( 'trim', explode( ',', $text ) ) ) );
                if ( ! $names && 'product_cat' === $taxonomy ) {
                    $names = array( (int) get_option( 'default_product_cat', 0 ) );
                }
                wp_set_object_terms( $post_id, $names, $taxonomy, false );
            } elseif ( $seo ) {
                $key = $seo[ substr( $field, 4 ) ];
                '' === $text ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $text );
            }
        }
        if ( count( $update ) > 1 ) {
            $done = wp_update_post( $update, true );
            if ( is_wp_error( $done ) ) {
                return false;
            }
        }
        $now = self::read( $post_id );
        foreach ( $fields as $field => $text ) {
            if ( isset( $now[ $field ] ) && 'product_tags' !== $field && 'product_categories' !== $field && (string) $now[ $field ] !== (string) $text ) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<string,string> $fields field => new text
     * @return array|\WP_Error changes: field, label, before, after, ok
     */
    public static function write( $post_id, array $fields ) {
        $fields = array_intersect_key( $fields, self::read( $post_id ) );
        $before = self::read( $post_id );
        $update = array( 'ID' => $post_id );
        $seo    = array();
        $added  = array();
        foreach ( $fields as $field => $value ) {
            $value = (string) $value;
            if ( 'title' === $field ) {
                $update['post_title'] = sanitize_text_field( $value );
            } elseif ( 'excerpt' === $field || 'short_description' === $field ) {
                $update['post_excerpt'] = wp_kses_post( $value );
            } elseif ( 'slug' === $field ) {
                $update['post_name'] = sanitize_title( $value );
            } elseif ( 'description' === $field ) {
                $update['post_content'] = wp_kses_post( $value );
            } elseif ( 'product_tags' === $field || 'product_categories' === $field ) {
                $added[ $field ] = self::add_terms( $post_id, 'product_tags' === $field ? 'product_tag' : 'product_cat', $value );
            } else {
                $seo[ substr( $field, 4 ) ] = $value; // seo_title -> title
            }
        }
        if ( count( $update ) > 1 ) {
            $done = wp_update_post( $update, true );
            if ( is_wp_error( $done ) ) {
                return $done;
            }
        }
        if ( $seo ) {
            $saved = Seo::apply( $post_id, $seo );
            if ( is_wp_error( $saved ) ) {
                return $saved;
            }
        }
        $after   = self::read( $post_id );
        $plain   = function ( $v ) {
            return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $v ) ) );
        };
        $changes = array();
        foreach ( $fields as $field => $value ) {
            if ( isset( $added[ $field ] ) ) {
                // terms are added to what the product has: it holds when every name that was meant is there now
                $have      = array_map( 'strtolower', self::names( $after[ $field ] ) );
                $changes[] = array(
                    'field'  => $field,
                    'label'  => self::LABELS[ $field ],
                    'before' => $before[ $field ],
                    'after'  => $after[ $field ],
                    'ok'     => (bool) $added[ $field ] && ! array_diff( array_map( 'strtolower', $added[ $field ] ), $have ),
                );
                continue;
            }
            $meant = $value;
            if ( 'slug' === $field ) {
                $meant = sanitize_title( $value );
            } elseif ( 'seo_keywords' === $field ) {
                $limit = Seo::detect();
                $meant = implode( ',', array_slice( array_filter( array_map( 'trim', explode( ',', $value ) ) ), 0, $limit['keywords_max'] ) );
            }
            $changes[] = array(
                'field'  => $field,
                'label'  => self::LABELS[ $field ],
                'before' => $plain( $before[ $field ] ),
                'after'  => $plain( $after[ $field ] ),
                'ok'     => $plain( $after[ $field ] ) === $plain( $meant ) || $plain( $after[ $field ] ) === $plain( sanitize_text_field( $meant ) ),
            );
        }
        return $changes;
    }
}
