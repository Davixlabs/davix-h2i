<?php
/**
 * The check every result passes before the person sees it or anything is saved: is it really what the operation promised
 * (a readable file of the right kind, a text with words in it), and not an error that came back looking like an answer.
 */

namespace DavixWP\Operations;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ResultCheck {

    /** @return string Why the text is not usable, or '' when it is. */
    public static function text( array $text ) {
        foreach ( $text as $value ) {
            if ( is_bool( $value ) || is_numeric( $value ) || ( is_string( $value ) && '' !== trim( $value ) ) || ( is_array( $value ) && $value ) ) {
                return '';
            }
        }
        return __( 'The AI did not return any text.', 'davix-h2i' );
    }

    /** @return string Why the file is not usable, or '' when it is. */
    public static function file( $path, $mime ) {
        if ( ! is_file( $path ) || filesize( $path ) < 1 ) {
            return __( 'The result file is empty.', 'davix-h2i' );
        }
        if ( 0 === strpos( $mime, 'image/' ) && 'image/svg+xml' !== $mime && ! @getimagesize( $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
            return __( 'The result is not an image that can be opened.', 'davix-h2i' );
        }
        if ( 'application/pdf' === $mime ) {
            $head = (string) file_get_contents( $path, false, null, 0, 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
            if ( '%PDF-' !== $head ) {
                return __( 'The result is not a PDF that can be opened.', 'davix-h2i' );
            }
        }
        return '';
    }
}
