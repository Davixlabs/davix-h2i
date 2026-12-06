<?php
/**
 * Recipes: a named, saved piece of work (an action with its settings, for example "Web-ready: WebP, 1600 px wide, watermark"). The same recipe is used
 * by hand (run it on the files you choose in the Media Library) and by automatic rules (a rule can say "run this recipe", so changing the recipe
 * changes every rule that uses it).
 *
 * A recipe: id (rcp_ + 8 characters), name, action (an automatic action id, for example images.chips), params (that action's settings), mode (replace|copy|""), kind (image|pdf|other).
 */

namespace DavixWP\Core;

use DavixWP\Jobs\Chain;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Recipes {

    const SECTION = 'recipes';
    const MAX     = 100;

    public static function register_settings() {
        Options::register( self::SECTION, array( 'list' => array() ), array( __CLASS__, 'sanitize' ) );
    }

    /** @return array<int,array> */
    public static function all() {
        $list = Options::get( self::SECTION . '.list', array() );
        return is_array( $list ) ? array_values( $list ) : array();
    }

    public static function find( $id ) {
        foreach ( self::all() as $recipe ) {
            if ( $recipe['id'] === $id ) {
                return $recipe;
            }
        }
        return null;
    }

    public static function is_id( $id ) {
        return is_string( $id ) && 0 === strpos( $id, 'rcp_' ) && strlen( $id ) > 4;
    }

    public static function new_id() {
        return 'rcp_' . substr( md5( uniqid( '', true ) ), 0, 8 );
    }

    public static function sanitize( array $v, array $d ) {
        $out   = array();
        $seen  = array();
        $known = AutoRules::action_ids();
        foreach ( array_slice( isset( $v['list'] ) && is_array( $v['list'] ) ? $v['list'] : array(), 0, self::MAX ) as $r ) {
            if ( ! is_array( $r ) || empty( $r['action'] ) || empty( $r['name'] ) ) {
                continue;
            }
            $action = (string) preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) $r['action'] );
            if ( '' === $action || ( $known && ! in_array( $action, $known, true ) ) ) {
                continue;
            }
            $id = isset( $r['id'] ) ? sanitize_key( $r['id'] ) : '';
            if ( ! self::is_id( $id ) || isset( $seen[ $id ] ) ) {
                $id = self::new_id();
            }
            $seen[ $id ] = true;
            $def         = AutoRules::action( $action );
            $params      = isset( $r['params'] ) && is_array( $r['params'] ) ? $r['params'] : array();
            $out[]       = array(
                'id'     => $id,
                'name'   => substr( sanitize_text_field( (string) $r['name'] ), 0, 80 ),
                'action' => $action,
                'params' => $def && is_callable( $def['sanitize'] ) ? (array) call_user_func( $def['sanitize'], $params ) : AutoRules::clean_params( $params ),
                'mode'   => isset( $r['mode'] ) && in_array( $r['mode'], array( 'replace', 'copy' ), true ) ? $r['mode'] : '',
                'kind'   => isset( $r['kind'] ) && in_array( $r['kind'], AutoKinds::all(), true ) ? $r['kind'] : ( $def ? AutoKinds::of_action( $def ) : AutoKinds::IMAGE ),
            );
        }
        return array( 'list' => $out );
    }

    /** Saves a recipe (new when it has no known id) and returns it. */
    public static function save( array $recipe ) {
        $list = self::all();
        $id   = isset( $recipe['id'] ) ? (string) $recipe['id'] : '';
        $hit  = false;
        foreach ( $list as $i => $r ) {
            if ( $r['id'] === $id ) {
                $list[ $i ] = array_merge( $r, $recipe );
                $hit        = true;
            }
        }
        if ( ! $hit ) {
            $recipe['id'] = self::new_id();
            $list[]       = $recipe;
        }
        Options::update( self::SECTION, array( 'list' => $list ) );
        $saved = self::all();
        foreach ( $saved as $r ) {
            if ( $hit ? $r['id'] === $id : $r['name'] === substr( sanitize_text_field( (string) $recipe['name'] ), 0, 80 ) ) {
                return $r;
            }
        }
        return null;
    }

    public static function delete( $id ) {
        $list = array_values( array_filter( self::all(), function ( $r ) use ( $id ) {
            return $r['id'] !== $id;
        } ) );
        Options::update( self::SECTION, array( 'list' => $list ) );
        // A rule that used it keeps working with what the recipe said last time.
        $rules = AutoRules::rules();
        foreach ( $rules as $i => $rule ) {
            if ( isset( $rule['recipe'] ) && $rule['recipe'] === $id ) {
                $rules[ $i ]['recipe'] = '';
            }
        }
        AutoRules::save( $rules );
    }

    /** What a recipe looks like to the rule engine (so a chain can run it): a rule that is not started by anything. */
    public static function as_rule( $id ) {
        $r = self::find( $id );
        if ( ! $r ) {
            return null;
        }
        return array_merge(
            AutoConditions::defaults(),
            array(
                'id' => $r['id'], 'action' => $r['action'], 'enabled' => true, 'origin' => 'recipe', 'target' => 'file', 'on' => array( 'upload' ), 'kind' => $r['kind'], 'post_types' => array(),
                'types' => array(), 'min_kb' => 0, 'generated' => true, 'mode' => $r['mode'], 'params' => $r['params'],
            )
        );
    }

    /**
     * Runs recipes on files by hand: the same chain that runs after an upload, in the order given. Files that do not fit a recipe are noted and passed.
     *
     * @param string[] $recipe_ids
     * @param int[]    $attachment_ids
     * @return int Files queued.
     */
    public static function run( array $recipe_ids, array $attachment_ids, $user_id = 0 ) {
        $ids = array();
        foreach ( $recipe_ids as $id ) {
            if ( self::find( $id ) ) {
                $ids[] = $id;
            }
        }
        $n = 0;
        if ( ! $ids ) {
            return 0;
        }
        foreach ( array_unique( array_map( 'intval', $attachment_ids ) ) as $file ) {
            if ( $file && 'attachment' === get_post_type( $file ) ) {
                Chain::start( $file, $ids, (int) $user_id );
                $n++;
            }
        }
        return $n;
    }
}
