<?php
/**
 * REST routes of the automatic rules screen: the list of rules and the actions that can be automatic, saving the list, and
 * the settings form of one action (the same form the Media Library sidebar shows).
 */

namespace DavixWP\Rest;

use DavixWP\Admin\Components\OpPanel;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Core\AutoKinds;
use DavixWP\Core\AutoConditions;
use DavixWP\Core\AutoRules;
use DavixWP\Core\Context;
use DavixWP\Core\Recipes;
use DavixWP\Core\Starters;
use DavixWP\Core\UploadOrigin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoRoutes {

    /** @var Context */
    private static $context;

    public static function register( Context $context ) {
        self::$context = $context;
        Api::route( '/auto/rules', 'GET', array( __CLASS__, 'index' ), 'manage' );
        Api::route( '/auto/rules', 'POST', array( __CLASS__, 'save' ), 'manage' );
        Api::route( '/auto/form', 'GET', array( __CLASS__, 'form' ), 'manage' );
        Api::route( '/auto/test', 'POST', array( __CLASS__, 'test' ), 'manage' );
        Api::route( '/auto/files', 'GET', array( __CLASS__, 'files' ), 'manage' );
        Api::route( '/auto/starters', 'GET', array( __CLASS__, 'starters' ), 'manage' );
        Api::route( '/auto/starters', 'POST', array( __CLASS__, 'starter_apply' ), 'manage' );
        Api::route( '/recipes', 'GET', array( __CLASS__, 'recipes' ), 'manage' );
        Api::route( '/recipes', 'POST', array( __CLASS__, 'recipe_save' ), 'manage' );
        Api::route( '/recipes/(?P<id>rcp_[a-z0-9]+)', 'DELETE', array( __CLASS__, 'recipe_delete' ), 'manage' );
        Api::route( '/recipes/run', 'POST', array( __CLASS__, 'recipe_run' ), 'use' );
    }

    /** The places a file can come from, the kinds of content, and the roles: what the "where from" and "only if" parts of the editor offer. */
    private static function choices() {
        $types = array();
        foreach ( get_post_types( array( 'public' => true, 'show_ui' => true ), 'objects' ) as $slug => $obj ) {
            // the pieces a page builder keeps for itself (templates, floating elements) are not content a picture is added to
            if ( 'attachment' !== $slug && ! preg_match( '/^(elementor|e-|bricks|et_|fl-|oxy|breakdance|wp_)/', $slug ) ) {
                $types[ $slug ] = $obj->labels->singular_name;
            }
        }
        $roles = array();
        foreach ( wp_roles()->roles as $slug => $role ) {
            $roles[ $slug ] = translate_user_role( $role['name'] );
        }
        return array(
            'sources'  => UploadOrigin::sources(),
            'post_types' => $types,
            'roles'    => $roles,
            'shapes'   => AutoConditions::shapes(),
            'visitors' => AutoConditions::visitors_allowed(),
        );
    }

    /** The most recent files (or the ones matching a search), for the test box. */
    public static function files( \WP_REST_Request $r ) {
        $kind = (string) $r->get_param( 'kind' );
        $mime = 'image' === $kind ? 'image' : ( 'pdf' === $kind ? 'application/pdf' : ( 'other' === $kind ? array( 'audio', 'video', 'text', 'application' ) : '' ) );
        $q    = new \WP_Query( array(
            'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 'other' === $kind ? 60 : 30, 'orderby' => 'date', 'order' => 'DESC',
            's' => sanitize_text_field( (string) $r->get_param( 's' ) ), 'no_found_rows' => true, 'post_mime_type' => $mime,
        ) );
        $out = array();
        foreach ( $q->posts as $p ) {
            if ( 'other' === $kind && 'application/pdf' === $p->post_mime_type ) {
                continue;
            }
            $out[] = array( 'id' => (int) $p->ID, 'title' => get_the_title( $p ), 'mime' => (string) $p->post_mime_type, 'thumb' => wp_get_attachment_image_url( $p->ID, 'thumbnail' ) ?: '' );
        }
        return array( 'files' => $out );
    }

    /** What the rules would do with a file, for a place and a person you choose. */
    public static function test( \WP_REST_Request $r ) {
        $id = (int) $r->get_param( 'attachment_id' );
        if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
            return Api::error( __( 'Choose a file from your Media Library.', 'davix-h2i' ), 404 );
        }
        $given  = (string) $r->get_param( 'source' );
        $origin = null;
        if ( '' !== $given && 'real' !== $given ) {
            $sources = UploadOrigin::sources();
            if ( ! isset( $sources[ $given ] ) ) {
                return Api::error( __( 'Unknown place.', 'davix-h2i' ) );
            }
            $origin = array( 'source' => $given, 'post_type' => sanitize_key( (string) $r->get_param( 'post_type' ) ), 'role' => sanitize_key( (string) $r->get_param( 'role' ) ) );
        }
        $dim  = AutoConditions::dimensions( $id );
        $file = get_attached_file( $id );
        return array(
            'file'   => array(
                'id' => $id, 'title' => get_the_title( $id ), 'mime' => (string) get_post_mime_type( $id ),
                'kb' => $file && is_file( $file ) ? (int) round( filesize( $file ) / 1024 ) : 0, 'width' => $dim ? $dim[0] : 0, 'height' => $dim ? $dim[1] : 0,
            ),
            'origin' => $origin ? $origin + UploadOrigin::of( 0 ) : UploadOrigin::of( $id ),
            'rules'  => AutoRules::explain( $id, $origin ),
        );
    }

    public static function starters() {
        $list = array();
        $have = Starters::installed();
        foreach ( Starters::all() as $id => $s ) {
            $list[] = array( 'id' => $id, 'title' => $s['title'], 'description' => $s['description'], 'group' => $s['group'], 'rules' => count( $s['rules'] ), 'installed' => in_array( $id, $have, true ) );
        }
        return array( 'starters' => $list );
    }

    public static function starter_apply( \WP_REST_Request $r ) {
        $id = sanitize_key( (string) $r->get_param( 'id' ) );
        if ( $r->get_param( 'remove' ) ) {
            Starters::remove( $id );
            return array( 'ok' => true, 'removed' => true );
        }
        $saved = Starters::apply( $id );
        return null === $saved ? Api::error( __( 'Unknown starter.', 'davix-h2i' ), 404 ) : array( 'ok' => true, 'rules' => count( $saved ) );
    }

    public static function recipes() {
        return array( 'recipes' => Recipes::all() );
    }

    public static function recipe_save( \WP_REST_Request $r ) {
        $name = trim( (string) $r->get_param( 'name' ) );
        if ( '' === $name ) {
            return Api::error( __( 'Give the recipe a name.', 'davix-h2i' ) );
        }
        $action = (string) $r->get_param( 'action' );
        if ( ! AutoRules::action( $action ) ) {
            return Api::error( __( 'Unknown action.', 'davix-h2i' ), 404 );
        }
        $saved = Recipes::save( array(
            'id'     => (string) $r->get_param( 'id' ),
            'name'   => $name,
            'action' => $action,
            'params' => is_array( $r->get_param( 'params' ) ) ? $r->get_param( 'params' ) : array(),
            'mode'   => (string) $r->get_param( 'mode' ),
            'kind'   => (string) $r->get_param( 'kind' ),
        ) );
        return $saved ? array( 'ok' => true, 'recipe' => $saved ) : Api::error( __( 'The recipe could not be saved.', 'davix-h2i' ), 500 );
    }

    public static function recipe_delete( \WP_REST_Request $r ) {
        Recipes::delete( (string) $r['id'] );
        return array( 'ok' => true );
    }

    /** Runs recipes on the files the person chose, by hand. */
    public static function recipe_run( \WP_REST_Request $r ) {
        $ids = array_map( 'intval', (array) $r->get_param( 'ids' ) );
        foreach ( $ids as $id ) {
            if ( ! Api::can_edit_attachment( $id ) ) {
                return Api::error( __( 'You cannot change one of these files.', 'davix-h2i' ), 403 );
            }
        }
        $n = Recipes::run( array_map( 'sanitize_key', (array) $r->get_param( 'recipes' ) ), $ids, get_current_user_id() );
        return array( 'ok' => true, 'queued' => $n );
    }

    /** What a screen needs to draw the list and the editor. */
    public static function index() {
        $actions = array();
        foreach ( self::$context->auto_actions() as $id => $a ) {
            $store = '';
            $op    = self::$context->operation( $a['operation'] ? $a['operation'] : $id );
            if ( $op ) {
                $store = $op['store'];
            }
            $actions[ $id ] = array(
                'id'          => $id,
                'label'       => $a['label'],
                'description' => $a['description'],
                'group'       => $a['group'],
                'trigger'     => $a['trigger'],
                'legacy'      => ! empty( $a['legacy'] ),
                'types'       => is_callable( $a['types'] ) ? (array) call_user_func( $a['types'] ) : $a['types'],
                'accepts'     => $a['accepts'],
                'sections'    => self::sections( $a ),
                'kinds'       => 'upload' === $a['trigger'] ? array_values( array_filter( AutoKinds::all(), function ( $k ) use ( $a ) {
                    return AutoKinds::fits( $a, $k );
                } ) ) : array(),
                'choose_mode' => in_array( $store, array( 'replace', 'copy' ), true ) || ! empty( $a['choose_mode'] ),
                'locked'      => $op && ! CapabilityGate::allows( $op['id'] ),
                // what one file (or one post) costs on this plan; the chips rule is one call, a pipeline when several chips are chosen
                'cost'        => $op ? CapabilityGate::cost( $op['id'] ) : ( 'images.chips' === $id ? CapabilityGate::cost( 'images.pipeline' ) : null ),
            );
        }
        return array( 'rules' => AutoRules::rules(), 'actions' => $actions, 'choices' => self::choices(), 'recipes' => Recipes::all() );
    }

    /**
     * Where the action sits in the Media Library sidebar for each kind of file it fits (the main tab, Write, Analyze, Render), so the lists of actions are
     * organized the way the sidebar is. Modules refine it with the filter davix_h2i_auto_section.
     *
     * @return array<string,array{id:string,label:string}>
     */
    private static function sections( array $a ) {
        $out = array();
        if ( 'upload' !== $a['trigger'] ) {
            return $out;
        }
        foreach ( AutoKinds::all() as $kind ) {
            if ( AutoKinds::fits( $a, $kind ) ) {
                $out[ $kind ] = apply_filters( 'davix_h2i_auto_section', array( 'id' => 'main', 'label' => AutoKinds::main_label( $kind ) ), $a, $kind );
            }
        }
        return $out;
    }

    public static function save( \WP_REST_Request $r ) {
        $rules = $r->get_param( 'rules' );
        if ( ! is_array( $rules ) ) {
            return Api::error( __( 'The rules are not valid.', 'davix-h2i' ) );
        }
        return array( 'ok' => true, 'rules' => AutoRules::save( $rules ) );
    }

    /** The settings of one action as a form, filled with the rule's own values when one is given. */
    public static function form( \WP_REST_Request $r ) {
        $id     = (string) $r->get_param( 'action' );
        $action = AutoRules::action( $id );
        if ( ! $action ) {
            return Api::error( __( 'Unknown action.', 'davix-h2i' ), 404 );
        }
        $params = array();
        $rule   = (string) $r->get_param( 'rule' );
        foreach ( AutoRules::rules() as $existing ) {
            if ( $existing['id'] === $rule ) {
                $params = $existing['params'];
            }
        }
        ob_start();
        if ( is_callable( $action['form'] ) ) {
            call_user_func( $action['form'], $params );
        } else {
            $def = self::$context->operation( $action['operation'] ? $action['operation'] : $id );
            if ( $def ) {
                OpPanel::render_form( $def );
            }
        }
        return array( 'html' => ob_get_clean(), 'params' => $params, 'virtual' => is_callable( $action['form'] ) );
    }
}
