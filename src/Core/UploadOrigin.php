<?php
/**
 * Where a new file came from. WordPress runs one hook for every upload, whoever started it, so the place is read from the request while the
 * file is being added and kept on the file (`_davix_h2i_origin`). Automatic rules can then say "only for files that come from a product page"
 * or "only from Elementor". A copy made by the plugin has the origin of the file it was made from.
 *
 * The sources: media_library, editor (a post, page or other content type), product (WooCommerce), elementor, bricks, builder (another page builder),
 * customizer, frontend (a visitor or a form on the site), rest (the REST API: an app or a block editor without a post), import, cli, other.
 * Other plugins can change or add one with the filter `davix_h2i_upload_origin`.
 */

namespace DavixWP\Core;

use DavixWP\Media\Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class UploadOrigin {

    const META = '_davix_h2i_origin';

    public static function hooks() {
        add_action( 'add_attachment', array( __CLASS__, 'on_add' ), 5 );
    }

    /** @return array<string,string> source id => label */
    public static function sources() {
        $list = array(
            'media_library' => __( 'The Media Library', 'davix-h2i' ),
            'editor'        => __( 'A post or page editor', 'davix-h2i' ),
            'product'       => __( 'A WooCommerce product', 'davix-h2i' ),
            'elementor'     => __( 'Elementor', 'davix-h2i' ),
            'bricks'        => __( 'Bricks', 'davix-h2i' ),
            'builder'       => __( 'Another page builder', 'davix-h2i' ),
            'customizer'    => __( 'The Customizer or site icon', 'davix-h2i' ),
            'frontend'      => __( 'A visitor or a form on the site', 'davix-h2i' ),
            'rest'          => __( 'An app or the REST API', 'davix-h2i' ),
            'import'        => __( 'An import', 'davix-h2i' ),
            'cli'           => __( 'WP-CLI', 'davix-h2i' ),
            'other'         => __( 'Somewhere else', 'davix-h2i' ),
        );
        return (array) apply_filters( 'davix_h2i_upload_sources', $list );
    }

    /** A new file is being added: keep where it came from (not for what this plugin itself makes: that inherits). */
    public static function on_add( $attachment_id ) {
        if ( Guard::active() ) {
            return;
        }
        $origin = self::detect( (int) $attachment_id );
        update_post_meta( (int) $attachment_id, self::META, $origin );
    }

    /**
     * The origin of a file: its own, or that of the file it was made from, or (for a file that was there before this existed) "other".
     *
     * @return array{source:string,post_id:int,post_type:string,builder:string,role:string,user:int}
     */
    public static function of( $attachment_id ) {
        $seen = array();
        $id   = (int) $attachment_id;
        while ( $id && ! isset( $seen[ $id ] ) ) {
            $seen[ $id ] = true;
            $own         = get_post_meta( $id, self::META, true );
            if ( is_array( $own ) && ! empty( $own['source'] ) ) {
                return self::complete( $own );
            }
            $id = (int) get_post_meta( $id, '_davix_h2i_source', true ); // a copy is made from this file
        }
        return self::complete( array( 'source' => 'other' ) );
    }

    private static function complete( array $o ) {
        return $o + array( 'source' => 'other', 'post_id' => 0, 'post_type' => '', 'builder' => '', 'role' => '', 'user' => 0 );
    }

    /**
     * Reads the request that is adding the file. Pure with respect to its inputs: `$ctx` may be given (a test, or a plugin that knows better),
     * otherwise it is taken from the request.
     *
     * @param int        $attachment_id The new file.
     * @param array|null $ctx           referer, action, post_id, rest, ajax, admin, cli, importing, user.
     */
    public static function detect( $attachment_id, $ctx = null ) {
        $ctx = is_array( $ctx ) ? $ctx : self::request();
        $ctx += array( 'referer' => '', 'action' => '', 'post_id' => 0, 'rest' => false, 'ajax' => false, 'admin' => false, 'cli' => false, 'importing' => false, 'user' => 0, 'route' => '' );

        $parent  = (int) $ctx['post_id'];
        if ( ! $parent && $attachment_id ) {
            $parent = (int) wp_get_post_parent_id( $attachment_id );
        }
        $ptype   = $parent ? (string) get_post_type( $parent ) : '';
        $ref     = strtolower( (string) $ctx['referer'] );
        $action  = strtolower( (string) $ctx['action'] );
        $builder = '';
        $source  = 'other';

        if ( $ctx['cli'] ) {
            $source = 'cli';
        } elseif ( $ctx['importing'] || 0 === strpos( $action, 'woocommerce_do_ajax_product_import' ) || false !== strpos( $action, 'import' ) ) {
            $source = 'import';
        } elseif ( 0 === strpos( $action, 'elementor' ) || false !== strpos( $ref, 'action=elementor' ) || false !== strpos( $ref, 'elementor-preview' ) ) {
            $source = 'elementor';
            $builder = 'elementor';
        } elseif ( 0 === strpos( $action, 'bricks' ) || false !== strpos( $ref, 'bricks=run' ) || false !== strpos( $ref, 'brickspreview' ) ) {
            $source = 'bricks';
            $builder = 'bricks';
        } elseif ( false !== strpos( $ref, 'et_fb=1' ) || false !== strpos( $ref, 'et_pb_preview' ) ) {
            $source = 'builder';
            $builder = 'divi';
        } elseif ( false !== strpos( $ref, 'fl_builder' ) || false !== strpos( $ref, 'ct_builder=true' ) || false !== strpos( $ref, 'breakdance' ) ) {
            $source = 'builder';
            $builder = false !== strpos( $ref, 'fl_builder' ) ? 'beaver' : ( false !== strpos( $ref, 'breakdance' ) ? 'breakdance' : 'oxygen' );
        } elseif ( false !== strpos( $ref, 'customize.php' ) || 'upload-site-icon' === $action || 'crop-image' === $action && false !== strpos( $ref, 'customize' ) ) {
            $source = 'customizer';
        } elseif ( $ctx['rest'] ) {
            $source = $parent ? ( 'product' === $ptype ? 'product' : 'editor' ) : 'rest';
        } elseif ( $ctx['admin'] || $ctx['ajax'] ) {
            if ( $parent ) {
                $source = in_array( $ptype, array( 'product', 'product_variation' ), true ) ? 'product' : 'editor';
            } elseif ( false !== strpos( $ref, 'upload.php' ) || false !== strpos( $ref, 'media-new.php' ) ) {
                $source = 'media_library';
            } elseif ( ! $ctx['user'] ) {
                $source = 'frontend';
            } elseif ( '' !== $ref && false === strpos( $ref, '/wp-admin/' ) ) {
                $source = 'frontend'; // admin-ajax.php called from a page of the site: a form or a front-end uploader
            } else {
                $source = 'media_library'; // the media window opened from a screen that has no post (settings, widgets, a page of another plugin)
            }
        } else {
            $source = 'frontend';
        }
        if ( ! $ctx['user'] && ! in_array( $source, array( 'cli', 'import' ), true ) && ! $ctx['rest'] ) {
            $source = 'frontend';
        }

        $user = (int) $ctx['user'];
        $role = '';
        if ( $user ) {
            $u    = get_userdata( $user );
            $role = $u && ! empty( $u->roles ) ? (string) reset( $u->roles ) : '';
        }
        $origin = array( 'source' => $source, 'post_id' => $parent, 'post_type' => $ptype, 'builder' => $builder, 'role' => $role, 'user' => $user );
        $origin = apply_filters( 'davix_h2i_upload_origin', $origin, (int) $attachment_id, $ctx );
        return self::complete( is_array( $origin ) ? $origin : array() );
    }

    /** What the running request says about itself. */
    private static function request() {
        // phpcs:disable WordPress.Security.NonceVerification -- reading where an upload came from; nothing is changed from these values
        $referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : '';
        $action  = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
        $post_id = isset( $_REQUEST['post_id'] ) ? (int) $_REQUEST['post_id'] : ( isset( $_REQUEST['post'] ) && ! is_array( $_REQUEST['post'] ) ? (int) $_REQUEST['post'] : 0 );
        // phpcs:enable
        return array(
            'referer'   => $referer,
            'action'    => $action,
            'post_id'   => $post_id,
            'rest'      => defined( 'REST_REQUEST' ) && REST_REQUEST,
            'ajax'      => function_exists( 'wp_doing_ajax' ) && wp_doing_ajax(),
            'admin'     => is_admin(),
            'cli'       => defined( 'WP_CLI' ) && WP_CLI,
            'importing' => defined( 'WP_IMPORTING' ) && WP_IMPORTING,
            'user'      => get_current_user_id(),
        );
    }
}
