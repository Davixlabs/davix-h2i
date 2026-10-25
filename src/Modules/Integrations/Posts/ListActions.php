<?php

namespace DavixWP\Modules\Integrations\Posts;

use DavixWP\Admin\Shell;
use DavixWP\Connection\KeyStore;
use DavixWP\Jobs\Queue;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The bulk action of the Posts, Pages and Products lists: opens the Davix H2I sidebar on the ticked items (post-list.js does it, nothing is sent from the server). */
final class ListActions {
    const ALT      = 'davix_h2i_alt';
    const OPTIMIZE = 'davix_h2i_optimize';
    const OPEN     = 'davix_h2i_open';

    public static function hooks() {
        add_action( 'admin_init', array( __CLASS__, 'attach' ) );
    }

    public static function attach() {
        if ( ! KeyStore::has() || ! current_user_can( Shell::use_capability() ) ) {
            return;
        }
        foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
            if ( in_array( $type, array( 'attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles' ), true ) ) {
                continue;
            }
            add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'offer' ) );
        }
    }

    public static function offer( $actions ) {
        $actions[ self::OPEN ] = __( 'Davix H2I', 'davix-h2i' );
        return $actions;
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
                    'params'    => array( '_mode' => '' ),
                    'source'    => 'bulk',
                    'batch_id'  => $batch,
                    'user_id'   => get_current_user_id(),
                )
            );
            $queued++;
        }
        return array( 'queued' => $queued, 'skipped' => $skipped );
    }
}
