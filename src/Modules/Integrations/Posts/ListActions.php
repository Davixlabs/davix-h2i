<?php

namespace DavixWP\Modules\Integrations\Posts;

use DavixWP\Admin\Shell;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Core\Options;
use DavixWP\Jobs\Queue;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Bulk actions in the Posts, Pages and Products lists: work on the images of the ticked items, in the background. */
final class ListActions {

    const ALT      = 'davix_h2i_alt';
    const OPTIMIZE = 'davix_h2i_optimize';

    public static function hooks() {
        add_action( 'admin_init', array( __CLASS__, 'attach' ) );
        add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
    }

    public static function attach() {
        if ( ! current_user_can( Shell::use_capability() ) ) {
            return;
        }
        foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
            if ( in_array( $type, array( 'attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles' ), true ) ) {
                continue;
            }
            add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'offer' ) );
            add_filter( 'handle_bulk_actions-edit-' . $type, array( __CLASS__, 'handle' ), 10, 3 );
        }
    }

    public static function offer( $actions ) {
        if ( CapabilityGate::allows( 'ai.content.alt-text' ) ) {
            $actions[ self::ALT ] = __( 'Write alt text for the images (Davix H2I)', 'davix-h2i' );
        }
        if ( CapabilityGate::allows( 'images.auto-optimize' ) ) {
            $actions[ self::OPTIMIZE ] = __( 'Make the images smaller (Davix H2I)', 'davix-h2i' );
        }
        return $actions;
    }

    public static function handle( $redirect, $action, $post_ids ) {
        if ( ! in_array( $action, array( self::ALT, self::OPTIMIZE ), true ) || ! current_user_can( Shell::use_capability() ) ) {
            return $redirect;
        }
        $r = self::queue( $action, (array) $post_ids );
        return add_query_arg( array( 'davix_h2i_queued' => $r['queued'], 'davix_h2i_skipped' => $r['skipped'] ), $redirect );
    }

    /**
     * Puts the images of these posts in the background queue for one action (alt text or smaller files); the ones already done are skipped.
     *
     * @param string $action self::ALT or self::OPTIMIZE
     * @return array{queued:int,skipped:int}
     */
    public static function queue( $action, array $post_ids ) {
        $operation = self::ALT === $action ? 'ai.content.alt-text' : 'images.auto-optimize';
        $images    = array();
        foreach ( $post_ids as $post_id ) {
            if ( current_user_can( 'edit_post', (int) $post_id ) ) {
                $images = array_merge( $images, Images::of( (int) $post_id ) );
            }
        }
        $images  = array_values( array_unique( $images ) );
        $batch   = Queue::new_batch_id();
        $queued  = 0;
        $skipped = 0;
        foreach ( $images as $id ) {
            $done = self::ALT === $action ? '' !== (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : (bool) get_post_meta( $id, '_davix_h2i_state', true );
            if ( $done || ! current_user_can( 'edit_post', $id ) ) {
                $skipped++;
                continue;
            }
            Queue::enqueue(
                array(
                    'operation' => $operation,
                    'object_id' => $id,
                    'params'    => self::ALT === $action ? array( '_policy' => Options::get( 'ai.apply.policy', 'empty' ) ) : array( '_mode' => '', '_policy' => '' ),
                    'source'    => 'bulk',
                    'batch_id'  => $batch,
                    'user_id'   => get_current_user_id(),
                )
            );
            $queued++;
        }
        return array( 'queued' => $queued, 'skipped' => $skipped );
    }

    public static function notice() {
        if ( ! isset( $_GET['davix_h2i_queued'] ) || ! current_user_can( Shell::use_capability() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        $queued  = (int) $_GET['davix_h2i_queued']; // phpcs:ignore WordPress.Security.NonceVerification
        $skipped = isset( $_GET['davix_h2i_skipped'] ) ? (int) $_GET['davix_h2i_skipped'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
        if ( $queued ) {
            /* translators: 1: images queued, 2: images skipped */
            $text = sprintf( _n( '%1$d image is being worked on in the background (%2$d skipped: already done).', '%1$d images are being worked on in the background (%2$d skipped: already done).', $queued, 'davix-h2i' ), $queued, $skipped );
            $link = ' <a href="' . esc_url( admin_url( 'admin.php?page=davix-h2i&tab=activity' ) ) . '">' . esc_html__( 'Follow it in Activity', 'davix-h2i' ) . '</a>';
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text ) . $link . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
        } else {
            echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Nothing to do: the images of these items have no work left for this action.', 'davix-h2i' ) . '</p></div>';
        }
    }
}
