<?php

namespace DavixWP\Modules\Delivery;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Jobs\Queue;
use DavixWP\Modules\Delivery\Admin\ModernPage;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class DeliveryModule extends Module {

    public function register( Context $c ) {
        Settings::register();
        Operation::register( $c );

        $c->add_subtab(
            'settings',
            array(
                'id'         => 'modern',
                'label'      => __( 'Modern formats', 'davix-h2i' ),
                'order'      => 12,
                'operations' => array( Operation::ID ),
                'render'     => array( ModernPage::class, 'render' ),
            )
        );
        $c->add_auto_action(
            array(
                'id'          => Operation::ID,
                'label'       => __( 'Modern formats (WebP and AVIF)', 'davix-h2i' ),
                'description' => __( 'Make smaller copies of every new image for faster pages. The original stays as it is.', 'davix-h2i' ),
                'group'       => 'images',
                'order'       => 90,
                'accepts'     => array( 'image/jpeg', 'image/png' ),
                'types'       => array( 'image/jpeg' => 'JPEG', 'image/png' => 'PNG' ),
                'plan'        => function () {
                    return array( 'operation' => Operation::ID, 'params' => array() );
                },
                'skip'        => function ( $attachment_id ) {
                    return Sidecars::complete( $attachment_id );
                },
            )
        );
        Serve::hooks();
        add_action( 'davix_h2i_operation_finished', array( $this, 'refresh' ), 10, 2 );
        add_action( 'davix_h2i_options_updated', array( $this, 'forget_counts' ) );
        add_action( 'delete_attachment', array( $this, 'forget_counts' ) );
    }

    /** An image that already had copies was edited: its copies are out of date, so they are made again in the background. */
    public function refresh( $outcome, $req ) {
        if ( empty( $outcome['ok'] ) || Operation::ID === $req['operation'] || empty( $outcome['attachment_ids'] ) ) {
            return;
        }
        foreach ( array_unique( array_map( 'intval', $outcome['attachment_ids'] ) ) as $id ) {
            if ( $id && get_post_meta( $id, Sidecars::META, true ) ) {
                Sidecars::forget();
                if ( ! Sidecars::complete( $id ) ) {
                    Queue::enqueue( array( 'operation' => Operation::ID, 'object_id' => $id, 'source' => 'upload', 'user_id' => (int) $req['user_id'] ) );
                }
            }
        }
    }

    public function forget_counts() {
        delete_transient( 'davix_h2i_modern_counts' );
    }
}
