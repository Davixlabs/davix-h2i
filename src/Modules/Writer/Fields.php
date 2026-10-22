<?php

namespace DavixWP\Modules\Writer;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The four texts of an image the Write tab can write, and where each one is kept in WordPress. */
final class Fields {

    /**
     * @return array<string,array> key => label, operation, result (which text of the answer), rows, hint
     */
    public static function all() {
        return array(
            'alt'         => array(
                'label'     => __( 'Alternative text', 'davix-h2i' ),
                'hint'      => __( 'Read by screen readers and search engines. Short and plain.', 'davix-h2i' ),
                'operation' => 'ai.content.alt-text',
                'result'    => 'alt_text',
                'rows'      => 2,
            ),
            'caption'     => array(
                'label'     => __( 'Caption', 'davix-h2i' ),
                'hint'      => __( 'Shown under the image where the theme shows captions.', 'davix-h2i' ),
                'operation' => 'ai.content.caption',
                'result'    => 'caption',
                'rows'      => 2,
            ),
            'title'       => array(
                'label'     => __( 'Title', 'davix-h2i' ),
                'hint'      => __( 'The name of the file in the Media Library.', 'davix-h2i' ),
                'operation' => 'ai.content.title',
                'result'    => 'title',
                'rows'      => 1,
            ),
            'description' => array(
                'label'     => __( 'Description', 'davix-h2i' ),
                'hint'      => __( 'A longer text about the image, kept with the file.', 'davix-h2i' ),
                'operation' => 'ai.content.alt-text',
                'result'    => 'long_description',
                'rows'      => 4,
            ),
        );
    }

    public static function get( $key ) {
        $all = self::all();
        return isset( $all[ $key ] ) ? $all[ $key ] : null;
    }

    /** The saved value of one text of an attachment. */
    public static function read( $id, $key ) {
        $post = get_post( $id );
        if ( ! $post ) {
            return '';
        }
        switch ( $key ) {
            case 'alt':
                return (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
            case 'caption':
                return (string) $post->post_excerpt;
            case 'title':
                return (string) $post->post_title;
            case 'description':
                return (string) $post->post_content;
        }
        return '';
    }

    /** Saves one text. Plain fields are stripped of tags; caption and description keep the markup WordPress allows in posts. */
    public static function write( $id, $key, $value ) {
        $value = (string) $value;
        switch ( $key ) {
            case 'alt':
                update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $value ) );
                return;
            case 'caption':
                wp_update_post( array( 'ID' => $id, 'post_excerpt' => wp_kses_post( $value ) ) );
                return;
            case 'title':
                wp_update_post( array( 'ID' => $id, 'post_title' => sanitize_text_field( $value ) ) );
                return;
            case 'description':
                wp_update_post( array( 'ID' => $id, 'post_content' => wp_kses_post( $value ) ) );
                return;
        }
    }
}
