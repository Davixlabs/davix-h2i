<?php

namespace DavixWP\Modules\Bulk;

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Core\Services;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The actions the Bulk screen offers, each with the settings it runs with. Only actions whose operation exists (its module is on) and that the plan
 * does not lock are listed.
 */
final class Catalog {

    /** @return array<string,array> id => label, description, operation, params, mimes, done (how "not done yet" is told), result (replace/copy choice), policy (AI text) */
    public static function all() {
        $items = array(
            'optimize' => array(
                'label'       => __( 'Make images smaller', 'davix-h2i' ),
                'description' => __( 'Smart optimization of every image. A backup of each original is kept.', 'davix-h2i' ),
                'operation'   => 'images.auto-optimize',
                'params'      => array(),
                'mimes'       => array( 'image/jpeg', 'image/png', 'image/webp' ),
                'done'        => '_davix_h2i_state',
                'result'      => true,
            ),
            'modern'   => array(
                'label'       => __( 'Make WebP and AVIF copies', 'davix-h2i' ),
                'description' => __( 'Smaller copies of your images that browsers use automatically. The originals are not changed.', 'davix-h2i' ),
                'operation'   => 'delivery.modern',
                'params'      => array(),
                'mimes'       => array( 'image/jpeg', 'image/png' ),
                'done'        => '_davix_h2i_modern',
            ),
            'alt'      => array(
                'label'       => __( 'Write alt text', 'davix-h2i' ),
                'description' => __( 'The AI describes every image that has no alt text. You can review each suggestion before it is saved.', 'davix-h2i' ),
                'operation'   => 'ai.content.alt-text',
                'params'      => array(),
                'mimes'       => array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif' ),
                'done'        => 'alt',
                'policy'      => true,
            ),
            'gps'      => array(
                'label'       => __( 'Remove location data from photos', 'davix-h2i' ),
                'description' => __( 'Takes the GPS position out of your photos, for privacy.', 'davix-h2i' ),
                'operation'   => 'images.metadata-edit',
                'params'      => array( 'mode' => 'merge', 'strip_gps' => true ),
                'mimes'       => array( 'image/jpeg' ),
                'done'        => '_davix_h2i_state',
                'result'      => true,
            ),
            'pdf'      => array(
                'label'       => __( 'Compress PDFs', 'davix-h2i' ),
                'description' => __( 'Makes your PDF files smaller for faster downloads.', 'davix-h2i' ),
                'operation'   => 'pdfs.optimize',
                'params'      => array( 'profile' => 'ebook' ),
                'mimes'       => array( 'application/pdf' ),
                'done'        => '_davix_h2i_state',
                'result'      => true,
            ),
        );
        $context = Services::has( 'context' ) ? Services::get( 'context' ) : null;
        $out     = array();
        foreach ( $items as $id => $item ) {
            if ( $context && $context->operation( $item['operation'] ) && CapabilityGate::allows( $item['operation'] ) ) {
                $out[ $id ] = $item;
            }
        }
        return $out;
    }

    public static function get( $id ) {
        $all = self::all();
        return isset( $all[ $id ] ) ? $all[ $id ] : null;
    }

    /** The scopes (which files), as value => label. */
    public static function scopes( array $item ) {
        $scopes = array( 'todo' => __( 'Files not done yet (recommended)', 'davix-h2i' ), 'all' => __( 'All files, again', 'davix-h2i' ), 'recent' => __( 'Files uploaded in the last 30 days', 'davix-h2i' ) );
        if ( class_exists( 'WooCommerce' ) ) {
            $scopes['products'] = __( 'Product images (WooCommerce)', 'davix-h2i' );
        }
        return $scopes;
    }
}
