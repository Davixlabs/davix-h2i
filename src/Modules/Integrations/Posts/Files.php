<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Every file a post uses, of any kind: its featured image, what is attached to it, what its text and its page builder data show or link to
 * (pictures, PDFs, documents, audio, video ...), and a product's gallery. Each is described for the sidebar: what kind it is and whether
 * the plugin has tools for that kind.
 */
final class Files {

    const MAX_PER_POST = 120;

    /** @return int[] attachment ids, of any kind of file */
    public static function ids( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array();
        }
        $ids   = Images::of( $post_id );
        $ids[] = (int) get_post_thumbnail_id( $post );
        foreach ( get_children( array( 'post_parent' => $post->ID, 'post_type' => 'attachment', 'fields' => 'ids', 'numberposts' => self::MAX_PER_POST ) ) as $child ) {
            $ids[] = (int) $child;
        }
        $ids = array_merge( $ids, MetaFiles::ids( $post->ID ) );
        if ( preg_match_all( '/"(?:mediaId|attachmentId|imageId)":\s*(\d+)/', (string) $post->post_content, $mm ) ) {
            $ids = array_merge( $ids, array_map( 'intval', $mm[1] ) );
        }
        // files the text links to or embeds: the address is looked up in the Media Library
        $haystack = (string) $post->post_content . ' ' . wp_json_encode( Builder::data( $post->ID ) );
        $uploads  = wp_get_upload_dir();
        $base     = isset( $uploads['baseurl'] ) ? preg_quote( preg_replace( '#^https?:#', '', (string) $uploads['baseurl'] ), '#' ) : '';
        if ( $base && preg_match_all( '#(?:https?:)?' . $base . '/[^"\'\s<>\\\\)]+#i', str_replace( '\\/', '/', $haystack ), $m ) ) {
            foreach ( array_slice( array_unique( $m[0] ), 0, 200 ) as $url ) {
                $id = attachment_url_to_postid( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url );
                if ( $id ) {
                    $ids[] = (int) $id;
                }
            }
        }
        $out = array();
        foreach ( array_unique( array_filter( $ids ) ) as $id ) {
            if ( 'attachment' === get_post_type( $id ) ) {
                $out[] = (int) $id;
            }
            if ( count( $out ) >= self::MAX_PER_POST ) {
                break;
            }
        }
        return $out;
    }

    /** The sort of file a type is: image, pdf, document (office, text, csv), audio, video, or other. */
    public static function kind( $mime ) {
        $mime = (string) $mime;
        if ( 0 === strpos( $mime, 'image/' ) ) {
            return 'image';
        }
        if ( 'application/pdf' === $mime ) {
            return 'pdf';
        }
        if ( 0 === strpos( $mime, 'text/' ) || 0 === strpos( $mime, 'application/vnd.' ) || in_array( $mime, array( 'application/msword', 'application/rtf' ), true ) ) {
            return 'document';
        }
        if ( 0 === strpos( $mime, 'audio/' ) ) {
            return 'audio';
        }
        return 0 === strpos( $mime, 'video/' ) ? 'video' : 'other';
    }

    /** What the sidebar shows for each file. */
    public static function describe( $post_id ) {
        $featured = (int) get_post_thumbnail_id( $post_id );
        $out      = array();
        foreach ( self::ids( $post_id ) as $id ) {
            $mime  = (string) get_post_mime_type( $id );
            $kind  = self::kind( $mime );
            $thumb = 'image' === $kind ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
            $path  = (string) get_attached_file( $id );
            $out[] = array(
                'id'        => $id,
                'title'     => get_the_title( $id ),
                'file'      => $path ? wp_basename( $path ) : '',
                'mime'      => $mime,
                'kind'      => $kind,
                'ext'       => strtoupper( pathinfo( $path, PATHINFO_EXTENSION ) ),
                'thumb'     => $thumb ? $thumb : ( 'image' === $kind ? (string) wp_get_attachment_url( $id ) : '' ),
                'alt'       => 'image' === $kind ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '',
                'featured'  => $id === $featured,
                // images, PDFs and documents have tools; audio, video and the rest are shown but cannot be worked on
                'supported' => in_array( $kind, array( 'image', 'pdf', 'document' ), true ),
            );
        }
        return $out;
    }
}
