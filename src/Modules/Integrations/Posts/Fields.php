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
        'slug'              => 'Link ending (slug)',
        'short_description' => 'Short description',
        'description'       => 'Description',
        'seo_title'         => 'SEO title',
        'seo_description'   => 'SEO description',
        'seo_keywords'      => 'SEO keywords',
    );

    /** @return array<string,string> field => its text now (only the fields that exist for this post) */
    public static function read( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array();
        }
        $out = array(
            'title'   => (string) $post->post_title,
            'excerpt' => (string) $post->post_excerpt,
            'slug'    => (string) $post->post_name,
        );
        if ( 'product' === $post->post_type ) {
            $out['short_description'] = (string) $post->post_excerpt;
            $out['description']       = (string) $post->post_content;
        }
        $seo = Seo::detect();
        if ( $seo ) {
            $out['seo_title']       = (string) get_post_meta( $post_id, $seo['title'], true );
            $out['seo_description'] = (string) get_post_meta( $post_id, $seo['description'], true );
            $out['seo_keywords']    = (string) get_post_meta( $post_id, $seo['keywords'], true );
        }
        return $out;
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
