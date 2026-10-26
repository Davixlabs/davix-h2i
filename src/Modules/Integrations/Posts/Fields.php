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
        'alt'               => 'Alternative text',
        'attributes'        => 'Attributes',
        'content'           => 'Body text',
    );

    /** The name a person knows a field by. */
    public static function label( $field, $post_type = '' ) {
        if ( 'excerpt' === $field && 'attachment' === $post_type ) {
            return 'Caption'; // what WordPress calls the excerpt of a file
        }
        return isset( self::LABELS[ $field ] ) ? self::LABELS[ $field ] : Terms::label( Terms::taxonomy_of( $field ) );
    }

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
        if ( 'attachment' === $post->post_type ) {
            // a file: its caption, its description and, for a picture, its alternative text
            $out['excerpt']     = (string) $post->post_excerpt;
            $out['description'] = (string) $post->post_content;
            if ( 0 === strpos( (string) $post->post_mime_type, 'image/' ) ) {
                $out['alt'] = (string) get_post_meta( $post_id, '_wp_attachment_image_alt', true );
            }
        } elseif ( post_type_supports( $post->post_type, 'excerpt' ) ) {
            $out['excerpt'] = (string) $post->post_excerpt; // a page or a template has none: there is nowhere to see it
        }
        // the words of an ordinary post or page, paragraph by paragraph (a page builder keeps its words in its own data, a product has its description)
        if ( 'attachment' !== $post->post_type && 'product' !== $post->post_type && ! Builder::of( $post_id ) && post_type_supports( $post->post_type, 'editor' ) ) {
            $body = Body::text( $post->post_content );
            if ( '' !== $body ) {
                $out['content'] = $body;
            }
        }
        if ( 'product' === $post->post_type ) {
            $out['short_description'] = (string) $post->post_excerpt;
            $out['description']       = (string) $post->post_content;
        }
        if ( Attributes::available( $post_id ) ) {
            $out[ Attributes::FIELD ] = Attributes::read( $post_id );
        }
        foreach ( array_keys( Terms::of_type( $post->post_type ) ) as $taxonomy ) {
            $out[ Terms::field( $taxonomy ) ] = Terms::names( $post_id, $taxonomy );
        }
        $seo = 'attachment' === $post->post_type ? null : Seo::detect();
        if ( $seo ) {
            $out['seo_title']       = (string) get_post_meta( $post_id, $seo['title'], true );
            $out['seo_description'] = (string) get_post_meta( $post_id, $seo['description'], true );
            $out['seo_keywords']    = (string) get_post_meta( $post_id, $seo['keywords'], true );
        }
        return $out;
    }

    /**
     * Puts fields back as they were (what read() gave before a write). Returns true when every one is back.
     *
     * @param array<string,string> $fields field => the text it had
     */
    public static function restore( $post_id, array $fields ) {
        $fields = array_intersect_key( $fields, self::read( $post_id ) );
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
            } elseif ( 'content' === $field ) {
                $new = Body::replace( (string) get_post_field( 'post_content', $post_id ), $text );
                if ( null !== $new ) {
                    $update['post_content'] = $new;
                }
            } elseif ( 'alt' === $field ) {
                '' === $text ? delete_post_meta( $post_id, '_wp_attachment_image_alt' ) : update_post_meta( $post_id, '_wp_attachment_image_alt', $text );
            } elseif ( Terms::taxonomy_of( $field ) ) {
                Terms::set( $post_id, Terms::taxonomy_of( $field ), $text );
            } elseif ( Attributes::FIELD === $field ) {
                Attributes::set( $post_id, $text );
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
            if ( isset( $now[ $field ] ) && ! Terms::taxonomy_of( $field ) && Attributes::FIELD !== $field && (string) $now[ $field ] !== (string) $text ) {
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
            } elseif ( 'content' === $field ) {
                // the words go back into the same paragraphs and headings; the rest of the layout is left as it is
                $new = Body::replace( (string) get_post_field( 'post_content', $post_id ), $value );
                if ( null !== $new ) {
                    $update['post_content'] = $new;
                }
            } elseif ( 'alt' === $field ) {
                update_post_meta( $post_id, '_wp_attachment_image_alt', sanitize_text_field( $value ) );
            } elseif ( Terms::taxonomy_of( $field ) ) {
                $added[ $field ] = Terms::add( $post_id, Terms::taxonomy_of( $field ), $value );
            } elseif ( Attributes::FIELD === $field ) {
                $added[ $field ] = Attributes::add( $post_id, $value );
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
            if ( Attributes::FIELD === $field ) {
                // attributes are added to what the product has: it holds when every line that was meant is there now
                $have      = array_map( 'strtolower', array_map( 'trim', explode( "\n", $after[ $field ] ) ) );
                $changes[] = array(
                    'field'  => $field,
                    'label'  => self::label( $field, get_post_type( $post_id ) ),
                    'before' => $before[ $field ],
                    'after'  => $after[ $field ],
                    'ok'     => (bool) $added[ $field ] && ! array_diff( array_map( 'strtolower', $added[ $field ] ), array_map( function ( $l ) {
                        return preg_replace( '/\s*\|\s*/', ' | ', $l );
                    }, $have ) ),
                );
                continue;
            }
            if ( isset( $added[ $field ] ) ) {
                // terms are added to what the product has: it holds when every name that was meant is there now
                $have      = array_map( 'strtolower', Terms::listed( $after[ $field ] ) );
                $changes[] = array(
                    'field'  => $field,
                    'label'  => self::label( $field, get_post_type( $post_id ) ),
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
                'label'  => self::label( $field, get_post_type( $post_id ) ),
                'before' => $plain( $before[ $field ] ),
                'after'  => $plain( $after[ $field ] ),
                'ok'     => $plain( $after[ $field ] ) === $plain( $meant ) || $plain( $after[ $field ] ) === $plain( sanitize_text_field( $meant ) ),
            );
        }
        return $changes;
    }
}
