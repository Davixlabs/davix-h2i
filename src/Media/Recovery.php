<?php
/**
 * How long the original of a file is kept after Davix H2I changes it, and what can be put back while it is kept: the file itself (BackupStore) and
 * the text fields (alt text, caption, title, tags...). The time is a setting; when it has passed, the original is deleted and cannot be recovered.
 */

namespace DavixWP\Media;

use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Recovery {

    const TEXT_META = '_davix_h2i_original_text';

    /** The fields each text action writes. */
    const FIELDS = array(
        'ai.content.alt-text'    => array( 'alt', 'description' ),
        'ai.content.caption'     => array( 'caption' ),
        'ai.content.title'       => array( 'title' ),
        'ai.content.tags'        => array( 'tags' ),
        'ai.content.seo'         => array( 'seo' ),
        'ai.documents.summarize' => array( 'summary', 'description' ),
    );

    /** How long an original is kept, in seconds. */
    public static function window() {
        $value = max( 1, (int) Options::get( 'runtime.keep_originals', 3 ) );
        $unit  = 'minutes' === Options::get( 'runtime.keep_originals_unit', 'hours' ) ? MINUTE_IN_SECONDS : HOUR_IN_SECONDS;
        return $value * $unit;
    }

    /** The same, in words: "3 hours", "45 minutes". */
    public static function window_label() {
        $seconds = self::window();
        if ( $seconds >= HOUR_IN_SECONDS && 0 === $seconds % HOUR_IN_SECONDS ) {
            /* translators: %d: number of hours */
            return sprintf( _n( '%d hour', '%d hours', (int) ( $seconds / HOUR_IN_SECONDS ), 'davix-h2i' ), (int) ( $seconds / HOUR_IN_SECONDS ) );
        }
        /* translators: %d: number of minutes */
        return sprintf( _n( '%d minute', '%d minutes', (int) ceil( $seconds / MINUTE_IN_SECONDS ), 'davix-h2i' ), (int) ceil( $seconds / MINUTE_IN_SECONDS ) );
    }

    /** Whether something kept at this time has been kept long enough. */
    public static function expired( $time ) {
        return (int) $time + self::window() <= time();
    }

    // ------------------------------------------------------------------ text

    /** The fields of a file as they are now, exactly as stored (so they can be put back as they were). */
    private static function raw( $id ) {
        $post = get_post( $id );
        return array(
            'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
            'description' => $post ? (string) $post->post_content : '',
            'caption'     => $post ? (string) $post->post_excerpt : '',
            'title'       => $post ? (string) $post->post_title : '',
            'tags'        => get_post_meta( $id, '_davix_h2i_tags', true ),
            'seo'         => get_post_meta( $id, '_davix_h2i_seo', true ),
            'summary'     => get_post_meta( $id, '_davix_h2i_summary', true ),
        );
    }

    private static function kept_text( $id ) {
        $kept = get_post_meta( $id, self::TEXT_META, true );
        return is_array( $kept ) && isset( $kept['time'], $kept['fields'] ) && ! self::expired( $kept['time'] ) ? $kept : null;
    }

    /** Keeps the text of a file as it is, before it is written. Once: while an original is kept, a later change never replaces it. */
    public static function keep_text( $id ) {
        if ( ! $id || ! get_post( $id ) || self::kept_text( $id ) ) {
            return;
        }
        update_post_meta( $id, self::TEXT_META, array( 'time' => time(), 'fields' => self::raw( $id ) ) );
    }

    /** When the kept text of a file stops being kept, or 0 when none is kept. */
    public static function text_until( $id ) {
        $kept = self::kept_text( $id );
        return $kept ? (int) $kept['time'] + self::window() : 0;
    }

    /** Puts back the fields one action wrote. Returns true when something was put back. */
    public static function restore_text( $id, $operation ) {
        $kept = self::kept_text( $id );
        if ( ! $kept || empty( self::FIELDS[ $operation ] ) ) {
            return false;
        }
        $done = false;
        foreach ( self::FIELDS[ $operation ] as $field ) {
            if ( ! array_key_exists( $field, $kept['fields'] ) ) {
                continue;
            }
            $value = $kept['fields'][ $field ];
            switch ( $field ) {
                case 'alt':
                    '' === $value ? delete_post_meta( $id, '_wp_attachment_image_alt' ) : update_post_meta( $id, '_wp_attachment_image_alt', $value );
                    break;
                case 'description':
                    wp_update_post( array( 'ID' => $id, 'post_content' => $value ) );
                    break;
                case 'caption':
                    wp_update_post( array( 'ID' => $id, 'post_excerpt' => $value ) );
                    break;
                case 'title':
                    wp_update_post( array( 'ID' => $id, 'post_title' => $value ) );
                    break;
                default:
                    $key = '_davix_h2i_' . $field;
                    empty( $value ) ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, $value );
                    break;
            }
            unset( $kept['fields'][ $field ] );
            $done = true;
        }
        if ( $done ) {
            $kept['fields'] ? update_post_meta( $id, self::TEXT_META, $kept ) : delete_post_meta( $id, self::TEXT_META );
        }
        return $done;
    }

    // ------------------------------------------------------------------ what a row of History can do

    /**
     * Whether the original behind a row of History can still be put back.
     *
     * @return array{state:string,kind:string,until:string} state: available, expired (it was kept and the time has passed) or none (nothing to put back)
     */
    public static function state( array $row ) {
        $none = array( 'state' => 'none', 'kind' => '', 'until' => '' );
        $id   = (int) $row['object_id'];
        if ( 'success' !== $row['status'] || ! $id ) {
            return $none;
        }
        $result  = is_array( $row['result'] ) ? $row['result'] : array();
        $file    = false;
        foreach ( isset( $result['outputs'] ) && is_array( $result['outputs'] ) ? $result['outputs'] : array() as $output ) {
            $file = $file || ! empty( $output['backup'] );
        }
        $text    = ! $file && ! empty( $result['changes'] ) && ! empty( self::FIELDS[ $row['operation'] ] );
        if ( ! $file && ! $text ) {
            return $none;
        }
        $kind  = $file ? 'file' : 'text';
        $until = $file ? BackupStore::until( $id ) : self::text_until( $id );
        if ( $until ) {
            return array( 'state' => 'available', 'kind' => $kind, 'until' => mysql2date( 'H:i', get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $until ) ) ) );
        }
        // nothing is kept: either the time has passed, or the original was already put back
        $made = strtotime( $row['created_at'] . ' UTC' );
        return $made && self::expired( $made ) ? array( 'state' => 'expired', 'kind' => $kind, 'until' => '' ) : $none;
    }

    /** Puts back the original behind a row of History. Returns false when it is no longer kept. */
    public static function restore( array $row ) {
        $state = self::state( $row );
        if ( 'available' !== $state['state'] ) {
            return false;
        }
        return 'file' === $state['kind'] ? BackupStore::restore( (int) $row['object_id'] ) : self::restore_text( (int) $row['object_id'], $row['operation'] );
    }

    /** Deletes every original that has been kept longer than the setting allows. */
    public static function purge() {
        global $wpdb;
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN (%s, %s)", BackupStore::META, self::TEXT_META ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        foreach ( $ids as $id ) {
            $id   = (int) $id;
            $file = get_post_meta( $id, BackupStore::META, true );
            if ( is_array( $file ) && ( empty( $file['time'] ) || self::expired( $file['time'] ) ) ) {
                BackupStore::delete( $id );
            }
            $text = get_post_meta( $id, self::TEXT_META, true );
            if ( is_array( $text ) && ( empty( $text['time'] ) || self::expired( $text['time'] ) ) ) {
                delete_post_meta( $id, self::TEXT_META );
            }
        }
    }
}
