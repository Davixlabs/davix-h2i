<?php

namespace DavixWP\Modules\Widgets;

use DavixWP\Media\AttachmentWriter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Keeps what the service made for a widget as a file in the Media Library, with a small note on it (which kind of widget, and the fingerprint of the
 * settings it was made from). When the editor chose to replace, the file of the earlier image is rewritten in place, so every place that already
 * shows that image shows the new one and nothing is left behind.
 */
final class Store {

    const META = '_davix_h2i_widget';

    /**
     * The operation's store handler.
     *
     * @return array[] output entries
     */
    public static function handle( array $files, array $req, $info ) {
        $w    = isset( $req['widget'] ) && is_array( $req['widget'] ) ? $req['widget'] : array();
        $type = isset( $w['type'] ) ? Registry::get( $w['type'] ) : null;
        if ( ! $type ) {
            throw new \RuntimeException( __( 'This kind of widget is not known.', 'davix-h2i' ) );
        }
        $settings = isset( $w['settings'] ) ? (array) $w['settings'] : array();
        if ( ! empty( $w['live'] ) ) {
            return self::keep_live( $files, (string) $w['live'] );
        }
        $name     = sanitize_file_name( $type->filename( $settings ) );
        $entries  = array();
        foreach ( $files as $i => $file ) {
            $ext      = AttachmentWriter::extension_for( $file['mime'], $file['name'] );
            $filename = $name . ( $i > 0 ? '-' . ( $i + 1 ) : '' ) . '.' . $ext;
            $replace  = ( 0 === $i && ! empty( $w['replace_id'] ) ) ? (int) $w['replace_id'] : 0;
            if ( $replace && ! self::is_ours( $replace, $type->id() ) ) {
                $replace = 0;
            }
            $id = 0;
            if ( $replace && get_post_mime_type( $replace ) === $file['mime'] ) {
                $current = get_attached_file( $replace );
                $r       = AttachmentWriter::replace( $replace, $file['path'], array( 'backup' => false, 'keep_source' => true, 'filename' => $current ? wp_basename( $current ) : $filename, 'mime' => $file['mime'] ) );
                if ( is_wp_error( $r ) ) {
                    throw new \RuntimeException( $r->get_error_message() );
                }
                $id = $replace;
            } else {
                $r = AttachmentWriter::import(
                    $file['path'],
                    array(
                        'filename'    => $filename,
                        'mime'        => $file['mime'],
                        'title'       => ucfirst( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ),
                        'parent'      => ! empty( $w['post_id'] ) ? (int) $w['post_id'] : 0,
                        'keep_source' => true,
                    )
                );
                if ( is_wp_error( $r ) ) {
                    throw new \RuntimeException( $r->get_error_message() );
                }
                $id = (int) $r['id'];
            }
            update_post_meta( $id, self::META, array( 'type' => $type->id(), 'hash' => (string) $w['hash'], 'at' => time() ) );
            $alt = '' !== trim( (string) ( isset( $settings['alt'] ) ? $settings['alt'] : '' ) ) ? $settings['alt'] : $type->default_alt( $settings );
            update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
            $entries[] = array(
                'filename'      => basename( (string) get_attached_file( $id ) ),
                'mime'          => $file['mime'],
                'size'          => $file['size'],
                'attachment_id' => $id,
                'url'           => wp_get_attachment_url( $id ),
            );
        }
        return $entries;
    }

    /** A PDF made for a visitor: kept in the plugin's own folder of the uploads (not in the Media Library), named by its key. */
    private static function keep_live( array $files, $key ) {
        $u   = wp_get_upload_dir();
        $dir = trailingslashit( $u['basedir'] ) . Pdf::FOLDER;
        if ( ! wp_mkdir_p( $dir ) ) {
            throw new \RuntimeException( __( 'The folder for the PDF could not be made.', 'davix-h2i' ) );
        }
        if ( ! is_file( $dir . '/index.html' ) ) {
            file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        }
        $target = $dir . '/' . sanitize_file_name( $key ) . '.pdf';
        if ( empty( $files[0] ) || ! @copy( $files[0]['path'], $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
            throw new \RuntimeException( __( 'The PDF could not be saved.', 'davix-h2i' ) );
        }
        return array( array( 'filename' => basename( $target ), 'mime' => 'application/pdf', 'size' => (int) filesize( $target ), 'url' => trailingslashit( $u['baseurl'] ) . Pdf::FOLDER . '/' . basename( $target ) ) );
    }

    /** Was this attachment made by a widget of this kind? (only those may be rewritten in place) */
    public static function is_ours( $id, $type_id ) {
        $meta = get_post_meta( (int) $id, self::META, true );
        return is_array( $meta ) && isset( $meta['type'] ) && $type_id === $meta['type'] && 'attachment' === get_post_type( (int) $id );
    }
}
