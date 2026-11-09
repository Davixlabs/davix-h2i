<?php
/**
 * How long the original of a file is kept after Davix H2I changes it, and what can be put back while it is kept: the file itself (BackupStore) and
 * the text fields (alt text, caption, title, tags...). The time is a setting; when it has passed, the original is deleted and cannot be recovered.
 */

namespace DavixWP\Media;

use DavixWP\Core\Options;
use DavixWP\History\Repository;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Recovery {

    const TEXT_META = '_davix_h2i_original_text';

    /** The originals of files that were deleted from the Media Library, still kept (id of the deleted file => what is needed to bring it back). */
    const DELETED = 'davix_h2i_deleted_originals';

    /** The fields each text action writes. */
    const FIELDS = array(
        'ai.content.alt-text'    => array( 'alt', 'description' ),
        'ai.content.caption'     => array( 'caption' ),
        'ai.content.title'       => array( 'title' ),
        'ai.ocr.text'            => array( 'description' ),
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

    // ------------------------------------------------------------------ a file that was deleted from the Media Library

    /** The time of the change Davix H2I made to a file that is still within the time kept, or 0 when it made none. */
    private static function changed_at( $id ) {
        $time = 0;
        foreach ( Repository::query( array( 'object_id' => $id ), 1, 50 )['items'] as $row ) {
            $made = strtotime( $row['created_at'] . ' UTC' );
            if ( 'success' === $row['status'] && $made && ! self::expired( $made ) && ( ! $time || $made < $time ) ) {
                $time = $made;
            }
        }
        return $time;
    }

    private static function deleted_all() {
        $all = get_option( self::DELETED, array() );
        return is_array( $all ) ? $all : array();
    }

    /** What is kept of a file that was deleted, or null when nothing is (or the time has passed). */
    public static function deleted_entry( $id ) {
        $all = self::deleted_all();
        $e   = isset( $all[ $id ] ) ? $all[ $id ] : null;
        if ( ! is_array( $e ) || empty( $e['path'] ) || ! is_file( $e['path'] ) || self::expired( $e['time'] ) ) {
            return null;
        }
        return $e;
    }

    /**
     * A file is being deleted from the Media Library. When Davix H2I changed it, its original (the kept backup, or the file as it is: a copy that was saved
     * leaves the original in place) moves to a folder the Media Library knows nothing about, and stays for the time that was set.
     */
    public static function keep_deleted( $id ) {
        $id   = (int) $id;
        $post = get_post( $id );
        if ( ! $post || 'attachment' !== $post->post_type ) {
            return;
        }
        $backup = BackupStore::kept( $id );
        $text   = self::kept_text( $id );
        $time   = $backup ? (int) $backup['time'] : ( $text ? (int) $text['time'] : self::changed_at( $id ) );
        $source = $backup ? $backup['path'] : (string) get_attached_file( $id );
        if ( ! $time || ! $source || ! is_file( $source ) ) {
            return;
        }
        $dir = BackupStore::dir() . '/deleted/' . $id;
        wp_mkdir_p( $dir );
        $target = $dir . '/' . wp_basename( $source );
        $moved  = $backup ? @rename( $source, $target ) : @copy( $source, $target ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions.rename_rename -- direct file operation on a file this plugin owns (an atomic write, a permission or a clean-up); the WordPress filesystem layer cannot do it.
        if ( ! $moved && $backup ) {
            $moved = @copy( $source, $target ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
        }
        if ( ! $moved ) {
            return;
        }
        $fields = self::raw( $id );
        if ( $text ) {
            $fields = array_merge( $fields, $text['fields'] );
        }
        $all        = self::deleted_all();
        $all[ $id ] = array( 'time' => $time, 'path' => $target, 'filename' => wp_basename( $source ), 'mime' => $backup ? $backup['mime'] : (string) get_post_mime_type( $id ), 'fields' => $fields );
        update_option( self::DELETED, $all, false );
        BackupStore::delete( $id );
    }

    /** Brings a deleted file back as a new item of the Media Library, with its text. */
    private static function restore_deleted( $id ) {
        $e = self::deleted_entry( $id );
        if ( ! $e ) {
            return false;
        }
        $made = AttachmentWriter::import( $e['path'], array( 'filename' => $e['filename'], 'mime' => $e['mime'], 'keep_source' => true, 'title' => $e['fields']['title'] ) );
        if ( is_wp_error( $made ) ) {
            return false;
        }
        $new = (int) $made['id'];
        wp_update_post( array( 'ID' => $new, 'post_title' => $e['fields']['title'], 'post_excerpt' => $e['fields']['caption'], 'post_content' => $e['fields']['description'] ) );
        if ( '' !== $e['fields']['alt'] ) {
            update_post_meta( $new, '_wp_attachment_image_alt', $e['fields']['alt'] );
        }
        self::forget_deleted( $id );
        return true;
    }

    private static function forget_deleted( $id ) {
        $all = self::deleted_all();
        if ( isset( $all[ $id ] ) ) {
            @unlink( $all[ $id ]['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
            @rmdir( dirname( $all[ $id ]['path'] ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- direct file operation on a file this plugin owns (an atomic write, a permission or a clean-up); the WordPress filesystem layer cannot do it.
            unset( $all[ $id ] );
            update_option( self::DELETED, $all, false );
        }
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
        // a change that carries its own original (the fields of a post): kept inside the row for the same time
        if ( ! empty( $result['recover']['kind'] ) ) {
            $made  = strtotime( $row['created_at'] . ' UTC' );
            $until = $made ? $made + self::window() : 0;
            if ( ! empty( $result['recover']['fields'] ) && $until > time() ) {
                return array( 'state' => 'available', 'kind' => (string) $result['recover']['kind'], 'until' => mysql2date( 'H:i', get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $until ) ) ) );
            }
            return array( 'state' => 'expired', 'kind' => (string) $result['recover']['kind'], 'until' => '' );
        }
        $file    = false;
        foreach ( isset( $result['outputs'] ) && is_array( $result['outputs'] ) ? $result['outputs'] : array() as $output ) {
            $file = $file || ! empty( $output['backup'] );
        }
        $made_file = $file;
        foreach ( isset( $result['outputs'] ) && is_array( $result['outputs'] ) ? $result['outputs'] : array() as $output ) {
            $made_file = $made_file || ! empty( $output['attachment_id'] );
        }
        $text    = ! $file && ! empty( $result['changes'] ) && ! empty( self::FIELDS[ $row['operation'] ] );
        if ( ! $made_file && ! $text ) {
            return $none;
        }
        if ( ! get_post( $id ) ) {
            // the file was deleted from the Media Library: what is kept can still bring it back
            $e = self::deleted_entry( $id );
            if ( $e ) {
                return array( 'state' => 'available', 'kind' => 'deleted', 'until' => mysql2date( 'H:i', get_date_from_gmt( gmdate( 'Y-m-d H:i:s', (int) $e['time'] + self::window() ) ) ) );
            }
            $made = strtotime( $row['created_at'] . ' UTC' );
            return $made && self::expired( $made ) ? array( 'state' => 'expired', 'kind' => 'deleted', 'until' => '' ) : $none;
        }
        if ( ! $file && ! $text ) {
            return $none; // a copy was saved: the original was not touched, there is nothing to put back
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
        if ( 'deleted' === $state['kind'] ) {
            return self::restore_deleted( (int) $row['object_id'] );
        }
        if ( ! in_array( $state['kind'], array( 'file', 'text' ), true ) ) {
            // a change that carries its own original: the module that wrote it puts it back
            return (bool) apply_filters( 'davix_h2i_recover', false, $row, $state['kind'] );
        }
        return 'file' === $state['kind'] ? BackupStore::restore( (int) $row['object_id'] ) : self::restore_text( (int) $row['object_id'], $row['operation'] );
    }

    /** The originals a row of History carries are removed once the time has passed (the row stays, and says it cannot be recovered). */
    private static function purge_rows() {
        global $wpdb;
        $table  = \DavixWP\Core\Installer::history_table();
        $cutoff = gmdate( 'Y-m-d H:i:s', time() - self::window() );
        $ids    = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE created_at < %s AND result LIKE %s", $cutoff, '%"recover"%' ) ); // phpcs:ignore WordPress.DB
        foreach ( $ids as $id ) {
            $row = Repository::find( (int) $id );
            if ( $row && ! empty( $row['result']['recover']['fields'] ) ) {
                $row['result']['recover']['fields'] = array();
                Repository::update( $row['id'], array( 'result' => $row['result'] ) );
            }
        }
    }

    /** Deletes every original that has been kept longer than the setting allows. */
    public static function purge() {
        global $wpdb;
        self::purge_rows();
        foreach ( self::deleted_all() as $id => $e ) {
            if ( empty( $e['time'] ) || self::expired( $e['time'] ) ) {
                self::forget_deleted( $id );
            }
        }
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
