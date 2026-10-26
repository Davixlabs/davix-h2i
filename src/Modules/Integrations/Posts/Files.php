<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Every file a post uses, of any kind: its featured image, what its text and its page builder data show or link to (pictures, PDFs, documents, audio,
 * video ...), a product's gallery and variations, SEO plugin images, and files kept in custom fields. Only files that are really used are listed.
 * Each is described for the sidebar: what kind it is and whether the plugin has tools for that kind.
 */
final class Files {

    const MAX_PER_POST = 120;

    /** The blocks that hold a file (their names), so a number in any other block is never taken for a file. */
    const MEDIA_BLOCK = '/image|gallery|cover|media|video|audio|file|slide|logo|icon|background|download|pdf/i';

    /**
     * The files this post really uses, and nothing else. A file that was only uploaded while writing the post (attached to it) is not listed: it is not used.
     *
     * @return int[] attachment ids, of any kind of file
     */
    public static function ids( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array();
        }
        $text = (string) $post->post_content;
        $ids  = array_merge( array( (int) get_post_thumbnail_id( $post ) ), self::in_text( $text ), Builder::image_ids( $post->ID ), MetaFiles::ids( $post->ID ) );
        // files the text and the builders link to or embed: the address is looked up in the Media Library
        $haystack = $text . ' ' . Builder::haystack( $post->ID );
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
        foreach ( array_unique( array_filter( array_map( 'intval', $ids ) ) ) as $id ) {
            if ( 'attachment' === get_post_type( $id ) ) {
                $out[] = $id;
            }
            if ( count( $out ) >= self::MAX_PER_POST ) {
                break;
            }
        }
        return $out;
    }

    /** @return int[] the ids of the files the blocks, the classes and the shortcodes of a text point at */
    public static function in_text( $text ) {
        $ids = array();
        if ( preg_match_all( '/wp-image-(\d+)/', $text, $m ) ) {
            $ids = array_map( 'intval', $m[1] );
        }
        if ( preg_match_all( '/\[(?:gallery|playlist)[^\]]*ids=["\']([\d,\s]+)["\']/', $text, $m ) ) {
            foreach ( $m[1] as $list ) {
                $ids = array_merge( $ids, array_map( 'intval', preg_split( '/[^\d]+/', $list, -1, PREG_SPLIT_NO_EMPTY ) ) );
            }
        }
        if ( has_blocks( $text ) ) {
            $walk = function ( $blocks ) use ( &$walk, &$ids ) {
                foreach ( $blocks as $block ) {
                    $name  = (string) ( isset( $block['blockName'] ) ? $block['blockName'] : '' );
                    $attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
                    if ( preg_match( self::MEDIA_BLOCK, $name ) ) {
                        foreach ( array( 'id', 'mediaId', 'attachmentId', 'imageId', 'imageID' ) as $key ) {
                            if ( isset( $attrs[ $key ] ) && is_numeric( $attrs[ $key ] ) ) {
                                $ids[] = (int) $attrs[ $key ];
                            }
                        }
                        foreach ( (array) ( isset( $attrs['ids'] ) ? $attrs['ids'] : array() ) as $one ) {
                            if ( is_numeric( $one ) ) {
                                $ids[] = (int) $one;
                            }
                        }
                    }
                    if ( ! empty( $block['innerBlocks'] ) ) {
                        $walk( $block['innerBlocks'] );
                    }
                }
            };
            $walk( parse_blocks( $text ) );
        }
        return $ids;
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
