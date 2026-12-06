<?php
/**
 * Runs when the plugin is deleted. Everything is removed only if "Remove all plugin data when the plugin is deleted"
 * is on (Settings > Privacy & data). Media files are never deleted (only the modern copies the plugin made next to them).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Removes everything the plugin keeps for one site. On a network every site is visited in turn.
 */
function davix_h2i_remove_site_data() {
    global $wpdb;

    // The modern copies (WebP/AVIF) sit next to the images: remove them before the records that list them.
    $upload = wp_upload_dir( null, false );
    $ids    = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", '_davix_h2i_modern' ) ); // phpcs:ignore WordPress.DB
    foreach ( (array) $ids as $post_id ) {
        $file = get_attached_file( (int) $post_id );
        if ( ! $file ) {
            continue;
        }
        $meta  = wp_get_attachment_metadata( (int) $post_id );
        $paths = array( $file );
        foreach ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() as $size ) {
            if ( ! empty( $size['file'] ) ) {
                $paths[] = dirname( $file ) . '/' . $size['file'];
            }
        }
        foreach ( $paths as $path ) {
            foreach ( array( 'webp', 'avif' ) as $ext ) {
                if ( is_file( $path . '.' . $ext ) ) {
                    wp_delete_file( $path . '.' . $ext );
                }
            }
        }
    }

    foreach ( array( 'connection', 'runtime', 'images', 'ai', 'pdf', 'render', 'auto', 'recipes', 'delivery', 'notify', 'wizard' ) as $section ) {
        delete_option( 'davix_h2i_' . $section );
    }
    foreach ( array( 'davix_h2i_key', 'davix_h2i_version', 'davix_h2i_db_version', 'davix_h2i_limits_at', 'davix_h2i_auto_migrated', 'davix_h2i_usage_told', 'davix_h2i_bulk_plans', 'davix_h2i_deleted_originals', 'davix_h2i_contract_idx' ) as $option ) {
        delete_option( $option );
    }
    foreach ( array( 'davix_h2i_activated', 'davix_h2i_limits', 'davix_h2i_ai_caps', 'davix_h2i_usage', 'davix_h2i_health', 'davix_h2i_queue_paused', 'davix_h2i_worker_lock', 'davix_h2i_latest_release', 'davix_h2i_modern_counts', 'davix_h2i_nt_failed', 'davix_h2i_nt_failed_count', 'davix_h2i_nt_paused_quota', 'davix_h2i_nt_paused_auth' ) as $transient ) {
        delete_transient( $transient );
    }

    $wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'davix_h2i_jobs' ); // phpcs:ignore WordPress.DB
    $wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'davix_h2i_history' ); // phpcs:ignore WordPress.DB

    foreach ( array( '_davix_h2i_state', '_davix_h2i_generated', '_davix_h2i_backup', '_davix_h2i_original_text', '_davix_h2i_source', '_davix_h2i_tags', '_davix_h2i_seo', '_davix_h2i_flags', '_davix_h2i_modern', '_davix_h2i_origin' ) as $meta_key ) {
        delete_metadata( 'post', 0, $meta_key, '', true );
    }

    wp_clear_scheduled_hook( 'davix_h2i_run_queue' );
    wp_clear_scheduled_hook( 'davix_h2i_run_queue_now' );
    wp_clear_scheduled_hook( 'davix_h2i_prune' );

    // The plugin's own folders in uploads: davix-h2i (backups and the debug log, closed to the web) and davix-h2i-files (PDFs made for visitors, results kept for review).
    foreach ( array( 'davix-h2i', 'davix-h2i-files', 'davix-h2i-logs' ) as $folder ) {
        $dir = trailingslashit( $upload['basedir'] ) . $folder;
        if ( is_dir( $dir ) ) {
            $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
            foreach ( $items as $item ) {
                if ( $item->isDir() ) {
                    rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions
                } else {
                    wp_delete_file( $item->getPathname() );
                }
            }
            rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        }
    }
}

/** Does this site want its data removed? (each site of a network decides for itself) */
function davix_h2i_site_wants_cleanup() {
    $runtime = get_option( 'davix_h2i_runtime', array() );
    return ! empty( $runtime['uninstall_cleanup'] );
}

if ( is_multisite() ) {
    foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $davix_h2i_site_id ) {
        switch_to_blog( $davix_h2i_site_id );
        if ( davix_h2i_site_wants_cleanup() ) {
            davix_h2i_remove_site_data();
        }
        restore_current_blog();
    }
} elseif ( davix_h2i_site_wants_cleanup() ) {
    davix_h2i_remove_site_data();
}
