<?php
/**
 * Starter automations: ready-made sets of rules that a site owner adds with one click, each one knowing where its files come from. They are ordinary
 * rules (marked with the origin "starter-<id>"), so they can be changed, switched off and re-ordered like any other, and adding one again replaces
 * the earlier copy instead of doubling it.
 */

namespace DavixWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Starters {

    const ORIGIN = 'starter-';

    /** The names the rules of a starter are shown with: filled in by all(), because the words are translated. */
    private static $names = array();

    private static function image_types() {
        return array( 'image/jpeg', 'image/png' );
    }

    /** A rule for new files of one kind. */
    private static function rule( $id, $action, $kind, array $more = array() ) {
        $name = isset( self::$names[ $id ] ) ? self::$names[ $id ] : '';
        return array_merge(
            array(
                'action'     => $action,
                'target'     => 'file',
                'kind'       => $kind,
                'on'         => array( 'upload' ),
                'post_types' => array(),
                'types'      => array(),
                'enabled'    => true,
                'origin'     => self::ORIGIN . $id,
                'generated'  => false,
                'mode'       => '',
                'params'     => array(),
            ),
            AutoConditions::defaults(),
            array( 'name' => $name ),
            $more
        );
    }

    private static function chips( array $chips, array $fields ) {
        return array( 'chips' => $chips, 'fields' => $fields );
    }

    /**
     * @return array<string,array{id:string,title:string,description:string,group:string,rules:array[]}>
     */
    public static function all() {
        $site    = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
        self::$names = array(
            'web-images'        => __( 'Web-ready pictures', 'davix-h2i' ),
            'product-photos'    => __( 'Product photos', 'davix-h2i' ),
            'content-images'    => __( 'Pictures for posts and pages', 'davix-h2i' ),
            'library-watermark' => __( 'Watermark from the Media Library', 'davix-h2i' ),
            'big-photos'        => __( 'Shrink very large photos', 'davix-h2i' ),
            'privacy'           => __( 'Remove location from photos', 'davix-h2i' ),
            'alt-text'          => __( 'Alternative text', 'davix-h2i' ),
            'smaller-pdfs'      => __( 'Smaller PDFs', 'davix-h2i' ),
        );
        $content = array( 'editor', 'elementor', 'bricks', 'builder' );
        $list    = array(
            'web-images'    => array(
                'title'       => __( 'Web-ready pictures', 'davix-h2i' ),
                'description' => __( 'Every new photo is made smaller, no wider than 1600 pixels, and saved as WebP. The original is kept as a backup.', 'davix-h2i' ),
                'group'       => 'images',
                'rules'       => array(
                    self::rule( 'web-images', 'images.chips', 'image', array(
                        'types'  => self::image_types(),
                        'mode'   => 'replace',
                        'params' => self::chips( array( 'resize', 'format', 'smart' ), array(
                            'resize' => array( 'width' => 1600, 'height' => 1600, 'fit' => 'fit', 'enlarge' => false ),
                            'format' => array( 'format' => 'webp', 'quality' => 82 ),
                        ) ),
                    ) ),
                ),
            ),
            'product-photos' => array(
                'title'       => __( 'Product photos', 'davix-h2i' ),
                'description' => __( 'Pictures added on a WooCommerce product page become square, 1200 pixels, WebP, with a small watermark of your site name.', 'davix-h2i' ),
                'group'       => 'shop',
                'rules'       => array(
                    self::rule( 'product-photos', 'images.chips', 'image', array(
                        'from'   => array( 'product' ),
                        'types'  => self::image_types(),
                        'mode'   => 'replace',
                        'params' => self::chips( array( 'resize', 'watermark', 'format', 'smart' ), array(
                            'resize'    => array( 'width' => 1200, 'height' => 1200, 'fit' => 'cover', 'enlarge' => true ),
                            'watermark' => array( 'text' => $site, 'position' => 'bottom-right', 'opacity' => 0.35, 'fontSize' => 28 ),
                            'format'    => array( 'format' => 'webp', 'quality' => 85 ),
                        ) ),
                    ) ),
                ),
            ),
            'content-images' => array(
                'title'       => __( 'Pictures for posts and pages', 'davix-h2i' ),
                'description' => __( 'Pictures added in the post and page editors, Elementor, Bricks and other builders: 1600 pixels wide at most, WebP, and alternative text written for you.', 'davix-h2i' ),
                'group'       => 'content',
                'rules'       => array(
                    self::rule( 'content-images', 'images.chips', 'image', array(
                        'from'   => $content,
                        'types'  => self::image_types(),
                        'mode'   => 'replace',
                        'params' => self::chips( array( 'resize', 'format', 'smart' ), array(
                            'resize' => array( 'width' => 1600, 'height' => 1600, 'fit' => 'fit', 'enlarge' => false ),
                            'format' => array( 'format' => 'webp', 'quality' => 82 ),
                        ) ),
                    ) ),
                    self::rule( 'content-images', 'ai.content.alt-text', 'image', array( 'from' => $content ) ),
                ),
            ),
            'library-watermark' => array(
                'title'       => __( 'Watermark pictures from the Media Library', 'davix-h2i' ),
                'description' => __( 'Only pictures you upload in the Media Library get your site name stamped on them. Pictures from other places are left alone. A copy is saved.', 'davix-h2i' ),
                'group'       => 'images',
                'rules'       => array(
                    self::rule( 'library-watermark', 'images.chips', 'image', array(
                        'from'   => array( 'media_library' ),
                        'types'  => self::image_types(),
                        'mode'   => 'copy',
                        'params' => self::chips( array( 'watermark' ), array(
                            'watermark' => array( 'text' => $site, 'position' => 'bottom-right', 'opacity' => 0.4, 'fontSize' => 32 ),
                        ) ),
                    ) ),
                ),
            ),
            'big-photos'    => array(
                'title'       => __( 'Shrink very large photos', 'davix-h2i' ),
                'description' => __( 'Only pictures wider than 2400 pixels are scaled down to 2400. Smaller pictures are not touched.', 'davix-h2i' ),
                'group'       => 'images',
                'rules'       => array(
                    self::rule( 'big-photos', 'images.chips', 'image', array(
                        'types'  => self::image_types(),
                        'mode'   => 'replace',
                        'only'   => array( 'min_w' => 2401 ),
                        'params' => self::chips( array( 'resize' ), array(
                            'resize' => array( 'width' => 2400, 'height' => 2400, 'fit' => 'fit', 'enlarge' => false ),
                        ) ),
                    ) ),
                ),
            ),
            'privacy'       => array(
                'title'       => __( 'Remove location from photos', 'davix-h2i' ),
                'description' => __( 'The GPS position inside new photos is removed, so a picture of your home or office does not tell where it was taken.', 'davix-h2i' ),
                'group'       => 'privacy',
                'rules'       => array(
                    self::rule( 'privacy', 'images.chips', 'image', array(
                        'types'  => array( 'image/jpeg', 'image/png', 'image/webp', 'image/heic' ),
                        'mode'   => 'replace',
                        'params' => self::chips( array( 'privacy' ), array( 'privacy' => array( 'strip_gps' => true ) ) ),
                    ) ),
                ),
            ),
            'alt-text'      => array(
                'title'       => __( 'Alternative text for every picture', 'davix-h2i' ),
                'description' => __( 'The AI describes each new picture, so your site is easier to use with a screen reader and better for search engines. Needs an AI feature in your plan.', 'davix-h2i' ),
                'group'       => 'images',
                'rules'       => array( self::rule( 'alt-text', 'ai.content.alt-text', 'image' ) ),
            ),
            'smaller-pdfs'  => array(
                'title'       => __( 'Smaller PDFs', 'davix-h2i' ),
                'description' => __( 'New PDFs are compressed for faster downloads. Your original is kept as a backup.', 'davix-h2i' ),
                'group'       => 'files',
                'rules'       => array(
                    self::rule( 'smaller-pdfs', 'pdfs.optimize', 'pdf', array( 'types' => array( 'application/pdf' ), 'mode' => 'replace', 'params' => array( 'profile' => 'ebook' ) ) ),
                ),
            ),
        );
        foreach ( $list as $id => $row ) {
            $list[ $id ]['id'] = $id;
        }
        return (array) apply_filters( 'davix_h2i_starter_automations', $list );
    }

    public static function find( $id ) {
        $all = self::all();
        return isset( $all[ $id ] ) ? $all[ $id ] : null;
    }

    /** The ids of the starters that are in the rule list now. */
    public static function installed() {
        $out = array();
        foreach ( AutoRules::rules() as $rule ) {
            if ( 0 === strpos( (string) $rule['origin'], self::ORIGIN ) ) {
                $out[ substr( $rule['origin'], strlen( self::ORIGIN ) ) ] = true;
            }
        }
        return array_keys( $out );
    }

    /** Adds the rules of a starter (replacing an earlier copy of the same starter). Returns the rules saved, or null when the starter is not known. */
    public static function apply( $id ) {
        $starter = self::find( $id );
        if ( ! $starter ) {
            return null;
        }
        $keep = array_values( array_filter( AutoRules::rules(), function ( $r ) use ( $id ) {
            return self::ORIGIN . $id !== $r['origin'];
        } ) );
        return AutoRules::save( array_merge( $keep, $starter['rules'] ) );
    }

    public static function remove( $id ) {
        return AutoRules::save( array_values( array_filter( AutoRules::rules(), function ( $r ) use ( $id ) {
            return self::ORIGIN . $id !== $r['origin'];
        } ) ) );
    }
}
