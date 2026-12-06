<?php
/**
 * Automatic rules: "when a new file of this kind is uploaded, run this action with these settings". One list for the whole
 * plugin, one engine, one hook. Modules only say which actions can be automatic (Context::add_auto_action); the core never
 * names a module.
 *
 * A rule: id, action, enabled, origin (who made it: the setup wizard marks its own), types (mime types), min_kb, generated (also files Davix H2I already made or changed; off: only files nothing has changed yet), mode (replace|copy|""),
 * params (the action's own settings).
 */

namespace DavixWP\Core;

use DavixWP\Connection\KeyStore;
use DavixWP\Jobs\Chain;
use DavixWP\Jobs\Queue;
use DavixWP\Media\Guard;
use DavixWP\Media\StateMarker;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoRules {

    const SECTION = 'auto';
    const MAX     = 40;

    public static function register_settings() {
        Options::register( self::SECTION, array( 'rules' => array() ), array( __CLASS__, 'sanitize' ) );
    }

    public static function hooks() {
        add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'on_metadata' ), 20, 2 );
        UploadOrigin::hooks();
        AutoPosts::hooks();
        add_action( 'init', array( __CLASS__, 'maybe_migrate' ), 20 );
        Chain::hooks();
    }

    // ------------------------------------------------------------------ storage
    /** @return array<int,array> */
    public static function rules() {
        $rules = Options::get( self::SECTION . '.rules', array() );
        return is_array( $rules ) ? array_map( array( __CLASS__, 'complete' ), array_values( $rules ) ) : array();
    }

    /** Replaces the whole list with sanitized rules and returns what was saved. */
    public static function save( array $rules ) {
        $saved = Options::update( self::SECTION, array( 'rules' => $rules ) );
        return isset( $saved['rules'] ) ? $saved['rules'] : array();
    }

    public static function new_id() {
        return 'r' . substr( md5( uniqid( '', true ) ), 0, 8 );
    }

    public static function sanitize( array $v, array $d ) {
        $out   = array();
        $seen  = array();
        $known = self::action_ids();
        foreach ( array_slice( isset( $v['rules'] ) && is_array( $v['rules'] ) ? $v['rules'] : array(), 0, self::MAX ) as $r ) {
            if ( ! is_array( $r ) || empty( $r['action'] ) ) {
                continue;
            }
            $action = (string) preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) $r['action'] );
            if ( '' === $action || ( $known && ! in_array( $action, $known, true ) ) ) {
                continue;
            }
            $id = isset( $r['id'] ) ? sanitize_key( $r['id'] ) : '';
            if ( '' === $id || isset( $seen[ $id ] ) ) {
                $id = self::new_id();
            }
            $seen[ $id ] = true;
            $def         = self::action( $action );
            $on_publish  = $def && 'publish' === $def['trigger'];
            $types       = array();
            foreach ( (array) ( isset( $r['types'] ) ? $r['types'] : array() ) as $t ) {
                $t = strtolower( trim( (string) $t ) );
                if ( $on_publish ) {
                    $t = sanitize_key( $t );
                    if ( '' !== $t && ( ! function_exists( 'post_type_exists' ) || post_type_exists( $t ) ) ) {
                        $types[] = $t;
                    }
                } elseif ( preg_match( '#^[a-z0-9.+\-]+/[a-z0-9.+\-*]*$#', $t ) ) {
                    $types[] = $t;
                }
            }
            $params = isset( $r['params'] ) && is_array( $r['params'] ) ? $r['params'] : array();
            $mode  = isset( $r['mode'] ) && in_array( $r['mode'], array( 'replace', 'copy' ), true ) ? $r['mode'] : '';
            $recipe = isset( $r['recipe'] ) ? sanitize_key( $r['recipe'] ) : '';
            if ( '' !== $recipe && ! Recipes::find( $recipe ) ) {
                $r['recipe'] = '';
            }
            $out[] = array_merge( self::where( $r, $def, $on_publish ? $types : array() ), AutoConditions::sanitize( $r ), array(
                'id'        => $id,
                'action'    => $action,
                'enabled'   => ! isset( $r['enabled'] ) || ! empty( $r['enabled'] ),
                'origin'    => isset( $r['origin'] ) ? sanitize_key( $r['origin'] ) : '',
                'types'     => $on_publish ? array() : array_values( array_unique( $types ) ),
                'min_kb'    => max( 0, (int) ( isset( $r['min_kb'] ) ? $r['min_kb'] : 0 ) ),
                'generated' => ! empty( $r['generated'] ),
                'mode'      => $mode,
                'params'    => $def && is_callable( $def['sanitize'] ) ? (array) call_user_func( $def['sanitize'], $params ) : self::clean_params( $params ),
            ) );
        }
        return array( 'rules' => $out );
    }

    /**
     * Where a rule starts and what it works on:
     *  - target "file": a new upload of one kind (image, pdf, other);
     *  - target "post": the post itself (a social card, a PDF copy ...), when it is published and/or updated;
     *  - target "files:image|pdf|other": the pictures, PDFs or other files a post uses, when it is published and/or updated.
     * A rule saved before these existed is read as what it was: an upload rule, or a "published post" rule.
     *
     * @param array      $r             the rule as given
     * @param array|null $def           its action
     * @param string[]   $legacy_posts  post types an earlier publish rule kept under "types"
     * @return array{target:string,on:string[],kind:string,post_types:string[]}
     */
    public static function where( array $r, $def, array $legacy_posts = array() ) {
        $targets = array( 'file', 'post', 'files:image', 'files:pdf', 'files:other' );
        $target  = isset( $r['target'] ) && in_array( $r['target'], $targets, true ) ? $r['target'] : ( $def && 'publish' === $def['trigger'] ? 'post' : 'file' );
        $kind    = isset( $r['kind'] ) && in_array( $r['kind'], AutoKinds::all(), true ) ? $r['kind'] : '';
        if ( 'file' === $target ) {
            $kind = '' !== $kind ? $kind : ( $def ? AutoKinds::of_action( $def ) : AutoKinds::IMAGE );
            return array( 'target' => 'file', 'on' => array( 'upload' ), 'kind' => $kind, 'post_types' => array() );
        }
        $on = array();
        foreach ( (array) ( isset( $r['on'] ) ? $r['on'] : array( 'publish' ) ) as $event ) {
            if ( in_array( $event, array( 'publish', 'update' ), true ) ) {
                $on[] = $event;
            }
        }
        $types = array();
        foreach ( (array) ( isset( $r['post_types'] ) ? $r['post_types'] : $legacy_posts ) as $t ) {
            $t = sanitize_key( $t );
            if ( '' !== $t && ( ! function_exists( 'post_type_exists' ) || post_type_exists( $t ) ) ) {
                $types[] = $t;
            }
        }
        return array(
            'target'     => $target,
            'on'         => $on ? array_values( array_unique( $on ) ) : array( 'publish' ),
            'kind'       => 0 === strpos( $target, 'files:' ) ? substr( $target, 6 ) : '',
            'post_types' => $types || isset( $r['post_types'] ) ? array_values( array_unique( $types ) ) : array( 'post' ),
        );
    }

    /** A stored rule with the fields newer versions added filled in; a rule that runs a recipe takes the recipe's action and settings. */
    private static function complete( array $rule ) {
        $rule += array( 'origin' => '' ) + AutoConditions::defaults();
        if ( '' !== $rule['recipe'] ) {
            $recipe = Recipes::find( $rule['recipe'] );
            if ( $recipe ) {
                $rule['action'] = $recipe['action'];
                $rule['params'] = $recipe['params'];
                $rule['mode']   = $recipe['mode'];
            }
        }
        $def = self::action( isset( $rule['action'] ) ? $rule['action'] : '' );
        if ( isset( $rule['target'], $rule['on'], $rule['kind'], $rule['post_types'] ) ) {
            return $rule;
        }
        $legacy = $def && 'publish' === $def['trigger'] && ! isset( $rule['post_types'] ) ? (array) ( isset( $rule['types'] ) ? $rule['types'] : array() ) : array();
        return array_merge( $rule, self::where( $rule, $def, $legacy ) );
    }

    public static function clean_params( array $params, $depth = 0 ) {
        $out = array();
        foreach ( $params as $k => $v ) {
            $key = is_int( $k ) ? $k : (string) preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) $k );
            if ( '' === (string) $key ) {
                continue;
            }
            if ( is_array( $v ) ) {
                if ( $depth < 4 ) {
                    $out[ $key ] = self::clean_params( $v, $depth + 1 );
                }
            } elseif ( is_bool( $v ) || is_int( $v ) || is_float( $v ) ) {
                $out[ $key ] = $v;
            } elseif ( is_scalar( $v ) ) {
                $out[ $key ] = sanitize_textarea_field( (string) $v );
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ actions
    private static function context() {
        return Services::has( 'context' ) ? Services::get( 'context' ) : null;
    }

    /** @return string[] */
    public static function action_ids() {
        $c = self::context();
        return $c ? array_keys( $c->auto_actions() ) : array();
    }

    public static function action( $id ) {
        $c = self::context();
        $a = $c ? $c->auto_actions() : array();
        return isset( $a[ $id ] ) ? $a[ $id ] : null;
    }

    // ------------------------------------------------------------------ engine
    public static function find( $id ) {
        if ( Recipes::is_id( $id ) ) {
            return Recipes::as_rule( $id ); // a recipe run by hand
        }
        foreach ( self::rules() as $rule ) {
            if ( $rule['id'] === $id ) {
                return $rule;
            }
        }
        return null;
    }

    public static function label( array $rule ) {
        if ( ! empty( $rule['name'] ) ) {
            return (string) $rule['name'];
        }
        $action = self::action( $rule['action'] );
        return $action && '' !== $action['label'] ? $action['label'] : $rule['action'];
    }

    /**
     * What a rule does to this file now, or why it does nothing (a sentence), when the file is not one it is for: another kind of file, smaller than
     * the rule's minimum, or already done.
     *
     * @return array{operation:string,params:array,then?:array}|string
     */
    public static function plan_for( array $rule, $attachment_id, $origin = null ) {
        $action = self::action( $rule['action'] );
        if ( ! $action ) {
            return __( 'This action is no longer available.', 'davix-h2i' );
        }
        if ( empty( $rule['enabled'] ) ) {
            return __( 'This rule is off.', 'davix-h2i' );
        }
        $mime = (string) get_post_mime_type( $attachment_id );
        if ( '' === $mime || ! self::mime_matches( $rule, $action, $mime ) ) {
            return __( 'The file is not a kind this rule is for.', 'davix-h2i' );
        }
        $file    = get_attached_file( $attachment_id );
        $size_kb = $file && is_file( $file ) ? filesize( $file ) / 1024 : 0;
        if ( $size_kb < (int) $rule['min_kb'] ) {
            return __( 'The file is smaller than the rule asks for.', 'davix-h2i' );
        }
        $fits = AutoConditions::check( $rule, $attachment_id, $origin );
        if ( true !== $fits ) {
            return $fits;
        }
        if ( is_callable( $action['skip'] ) && call_user_func( $action['skip'], $attachment_id, $rule['params'] ) ) {
            return __( 'Nothing to do: it is already there.', 'davix-h2i' );
        }
        $plan = is_callable( $action['plan'] )
            ? call_user_func( $action['plan'], $rule['params'], $attachment_id )
            : array( 'operation' => $rule['action'], 'params' => $rule['params'] );
        if ( ! $plan || empty( $plan['operation'] ) ) {
            return __( 'Nothing to do for this file.', 'davix-h2i' );
        }
        $params = isset( $plan['params'] ) ? (array) $plan['params'] : array();
        if ( StateMarker::is_done( $attachment_id, $plan['operation'], self::without_internal( $params ) ) ) {
            return __( 'Already done.', 'davix-h2i' );
        }
        if ( ! empty( $plan['then'] ) ) {
            $params['_then'] = $plan['then']; // a second step on the result of this one (for example removing location data)
        }
        return array( 'operation' => $plan['operation'], 'params' => $params );
    }

    /** New uploads only add rows to the queue: nothing here talks to the network, so an upload never waits. The rules run as one chain, in list order. */
    public static function on_metadata( $metadata, $attachment_id ) {
        if ( Guard::active() || ! KeyStore::has() || '' === (string) get_post_mime_type( $attachment_id ) ) {
            return $metadata;
        }
        $generated = StateMarker::is_touched( $attachment_id );
        $ids       = self::upload_rule_ids( $attachment_id, $generated );
        Chain::start( $attachment_id, $ids, get_current_user_id() );
        return $metadata;
    }

    /**
     * The rules that start from this new file, in list order. A rule marked "stop after this" ends the list for the file when it is sure to apply
     * (its kind, its place and its conditions fit now); the later rules are not even queued. Everything else is decided at each rule's turn.
     *
     * @return string[]
     */
    public static function upload_rule_ids( $attachment_id, $generated = false, $origin = null ) {
        $mime = (string) get_post_mime_type( $attachment_id );
        $ids  = array();
        foreach ( self::rules() as $rule ) {
            $action = self::action( $rule['action'] );
            if ( ! $action || empty( $rule['enabled'] ) || 'file' !== $rule['target'] || 'upload' !== $action['trigger'] || ( $generated && empty( $rule['generated'] ) ) ) {
                continue;
            }
            $ids[] = $rule['id'];
            if ( ! empty( $rule['stop'] ) && '' !== $mime && self::mime_matches( $rule, $action, $mime ) && true === AutoConditions::check( $rule, $attachment_id, $origin ) ) {
                break;
            }
        }
        return $ids;
    }

    /**
     * What would happen to this file if it were uploaded now (from the place given, or the one it really came from): for every rule that starts from an
     * upload, in list order, whether it runs, and if not why. Nothing is queued and nothing is sent. Later rules are judged on the file as it is now:
     * when an earlier rule changes it (a PNG that becomes WebP), their turn can come out differently.
     *
     * @param int        $attachment_id The file.
     * @param array|null $origin        A made-up origin (source, post_type, role) or null for the real one.
     * @return array<int,array{id:string,label:string,status:string,reason:string,position:int,stop:bool,from:string}>
     */
    public static function explain( $attachment_id, $origin = null ) {
        $rows    = array();
        $stopped = false;
        $n       = 0;
        $mime    = (string) get_post_mime_type( $attachment_id );
        foreach ( self::rules() as $rule ) {
            $action = self::action( $rule['action'] );
            if ( 'file' !== $rule['target'] || ( $action && 'upload' !== $action['trigger'] ) ) {
                continue;
            }
            $n++;
            $row = array(
                'id'       => $rule['id'],
                'label'    => self::label( $rule ),
                'position' => $n,
                'stop'     => ! empty( $rule['stop'] ),
                'from'     => AutoConditions::describe( $rule ),
                'status'   => 'skips',
                'reason'   => '',
            );
            if ( $stopped ) {
                $row['status'] = 'not_reached';
                $row['reason'] = __( 'An earlier rule is set to stop the rules after it.', 'davix-h2i' );
            } else {
                $plan = self::plan_for( $rule, $attachment_id, $origin );
                if ( is_string( $plan ) ) {
                    $row['reason'] = $plan;
                } else {
                    $row['status'] = 'runs';
                    if ( ! empty( $rule['stop'] ) && '' !== $mime ) {
                        $stopped = true;
                    }
                }
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private static function without_internal( array $params ) {
        foreach ( array_keys( $params ) as $k ) {
            if ( is_string( $k ) && '_' === substr( $k, 0, 1 ) ) {
                unset( $params[ $k ] );
            }
        }
        return $params;
    }

    public static function mime_matches( array $rule, array $action, $mime ) {
        if ( ! empty( $rule['kind'] ) && AutoKinds::of_mime( $mime ) !== $rule['kind'] ) {
            return false;
        }
        if ( ! empty( $rule['types'] ) ) {
            return in_array( $mime, $rule['types'], true );
        }
        foreach ( (array) $action['accepts'] as $prefix ) {
            if ( '' !== $prefix && 0 === strpos( $mime, $prefix ) ) {
                return true;
            }
        }
        return false;
    }

    // --------------------------------------------------------- legacy settings
    /**
     * Earlier versions had a separate upload switch in every module (optimize images, strip location, watermark, alt text,
     * compress PDFs ...). They become rules, once, and the old values are removed.
     */
    public static function maybe_migrate() {
        if ( get_option( 'davix_h2i_auto_migrated' ) ) {
            return;
        }
        $rules  = array();
        $images = get_option( 'davix_h2i_images' );
        $ai     = get_option( 'davix_h2i_ai' );
        $pdf    = get_option( 'davix_h2i_pdf' );
        $mode   = is_array( $images ) && isset( $images['output']['mode'] ) && 'copy' === $images['output']['mode'] ? 'copy' : 'replace';

        if ( is_array( $images ) ) {
            $a = isset( $images['auto'] ) && is_array( $images['auto'] ) ? $images['auto'] : array();
            $w = isset( $images['watermark'] ) && is_array( $images['watermark'] ) ? $images['watermark'] : array();
            $chips  = ! empty( $a['enabled'] ) && ! empty( $a['chips'] ) ? array_values( (array) $a['chips'] ) : array();
            $fields = isset( $a['fields'] ) && is_array( $a['fields'] ) ? $a['fields'] : array();
            $p = isset( $images['privacy'] ) && is_array( $images['privacy'] ) ? $images['privacy'] : array();
            if ( ! empty( $p['strip_gps'] ) || ! empty( $p['author'] ) || ! empty( $p['copyright'] ) ) {
                array_unshift( $chips, 'privacy' );
                $fields['privacy'] = array_filter( array( 'strip_gps' => ! empty( $p['strip_gps'] ), 'author' => isset( $p['author'] ) ? (string) $p['author'] : '', 'copyright' => isset( $p['copyright'] ) ? (string) $p['copyright'] : '' ), function ( $x ) {
                    return '' !== $x && false !== $x;
                } );
            }
            if ( ! empty( $w['on_upload'] ) ) {
                $chips[] = 'watermark';
                $fields['watermark'] = array_filter(
                    array(
                        'text'     => isset( $w['text'] ) ? $w['text'] : '',
                        'position' => isset( $w['position'] ) ? $w['position'] : '',
                        'opacity'  => isset( $w['opacity'] ) ? $w['opacity'] : '',
                        'margin'   => isset( $w['margin'] ) ? $w['margin'] : '',
                        'fontSize' => isset( $w['font_size'] ) ? $w['font_size'] : '',
                        'color'    => isset( $w['color'] ) ? $w['color'] : '',
                    ),
                    function ( $x ) {
                        return '' !== $x && null !== $x;
                    }
                );
            }
            if ( $chips ) {
                $rules[] = array(
                    'action'    => 'images.chips',
                    'enabled'   => true,
                    'types'     => ! empty( $a['types'] ) ? array_values( (array) $a['types'] ) : array( 'image/jpeg', 'image/png', 'image/webp' ),
                    'min_kb'    => isset( $a['min_kb'] ) ? (int) $a['min_kb'] : 0,
                    'generated' => ! isset( $a['apply_to_generated'] ) || ! empty( $a['apply_to_generated'] ),
                    'mode'      => $mode,
                    'params'    => array( 'chips' => array_values( array_unique( array_filter( $chips ) ) ), 'fields' => $fields ),
                );
            }
        }
        $render = get_option( 'davix_h2i_render' );
        if ( is_array( $render ) && ! empty( $render['social']['enabled'] ) ) {
            $rules[] = array(
                'action'  => 'render.social-card',
                'enabled' => true,
                'types'   => ! empty( $render['social']['post_types'] ) ? array_values( (array) $render['social']['post_types'] ) : array( 'post' ),
                'params'  => array_filter( array( 'html' => isset( $render['html'] ) ? (string) $render['html'] : '', 'css' => isset( $render['css'] ) ? (string) $render['css'] : '', 'width' => isset( $render['width'] ) ? (int) $render['width'] : 0, 'height' => isset( $render['height'] ) ? (int) $render['height'] : 0, 'format' => isset( $render['format'] ) ? (string) $render['format'] : '', 'set_featured' => ! empty( $render['social']['set_featured'] ) ) ),
            );
        }
        if ( is_array( $ai ) && isset( $ai['upload'] ) && is_array( $ai['upload'] ) ) {
            if ( ! empty( $ai['upload']['alt'] ) ) {
                $rules[] = array( 'action' => 'ai.content.alt-text', 'enabled' => true, 'types' => array(), 'params' => array() );
            }
            if ( ! empty( $ai['upload']['moderate'] ) ) {
                $rules[] = array( 'action' => 'ai.images.moderate', 'enabled' => true, 'types' => array(), 'params' => array() );
            }
        }
        if ( is_array( $pdf ) ) {
            $o = isset( $pdf['output']['mode'] ) && 'copy' === $pdf['output']['mode'] ? 'copy' : 'replace';
            if ( ! empty( $pdf['optimize']['on_upload'] ) ) {
                $rules[] = array( 'action' => 'pdfs.optimize', 'enabled' => true, 'types' => array( 'application/pdf' ), 'mode' => $o, 'params' => array( 'profile' => isset( $pdf['optimize']['profile'] ) ? (string) $pdf['optimize']['profile'] : 'ebook' ) );
            }
            if ( ! empty( $pdf['thumbnails']['on_upload'] ) ) {
                $rules[] = array(
                    'action'  => 'pdfs.to-images',
                    'enabled' => true,
                    'types'   => array( 'application/pdf' ),
                    'params'  => array_filter(
                        array(
                            'pages'  => isset( $pdf['thumbnails']['pages'] ) ? (string) $pdf['thumbnails']['pages'] : '1',
                            'format' => isset( $pdf['thumbnails']['format'] ) ? (string) $pdf['thumbnails']['format'] : 'jpeg',
                            'width'  => isset( $pdf['thumbnails']['width'] ) ? (int) $pdf['thumbnails']['width'] : 0,
                        )
                    ),
                );
            }
        }
        if ( $rules && ! self::rules() ) {
            // Settings are read as saved: the actions are registered by now (init), so the rules pass the sanitizer.
            self::save( $rules );
        }
        // The old switches are gone from every module.
        foreach ( array( 'davix_h2i_images' => array( 'auto', 'privacy', 'watermark', 'defaults', 'sizes' ), 'davix_h2i_ai' => array( 'upload' ), 'davix_h2i_pdf' => array( 'optimize', 'thumbnails' ), 'davix_h2i_render' => array( 'html', 'css', 'width', 'height', 'format', 'social' ) ) as $option => $keys ) {
            $raw = get_option( $option );
            if ( is_array( $raw ) ) {
                foreach ( $keys as $k ) {
                    unset( $raw[ $k ] );
                }
                update_option( $option, $raw, false );
            }
        }
        update_option( 'davix_h2i_auto_migrated', 1, false );
        Options::flush_cache();
    }
}
