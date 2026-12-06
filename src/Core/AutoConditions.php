<?php
/**
 * The "where from" and "only if" part of an automatic rule.
 *
 *   from        where the file came from (see UploadOrigin::sources); empty: from anywhere
 *   from_types  for files that came from a post, page or product editor: only these content types; empty: any
 *   only        more conditions on the file: max_kb, min_w, max_w, min_h, max_h, shape (landscape|portrait|square), name_has, name_not, roles (who uploaded it)
 *   stop        when this rule applies to a file, the rules after it do not run for that file
 *
 * A rule with none of these behaves as it always did. `check()` says true, or the reason (a sentence) why the rule does not apply to this file.
 */

namespace DavixWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutoConditions {

    /** @return string[] */
    public static function shapes() {
        return array( 'landscape', 'portrait', 'square' );
    }

    /** The condition keys of a rule, cleaned. */
    public static function sanitize( array $r ) {
        $sources = array_keys( UploadOrigin::sources() );
        $from    = array();
        foreach ( (array) ( isset( $r['from'] ) ? $r['from'] : array() ) as $s ) {
            $s = sanitize_key( $s );
            if ( in_array( $s, $sources, true ) ) {
                $from[] = $s;
            }
        }
        $types = array();
        foreach ( (array) ( isset( $r['from_types'] ) ? $r['from_types'] : array() ) as $t ) {
            $t = sanitize_key( $t );
            if ( '' !== $t && ( ! function_exists( 'post_type_exists' ) || post_type_exists( $t ) ) ) {
                $types[] = $t;
            }
        }
        $o    = isset( $r['only'] ) && is_array( $r['only'] ) ? $r['only'] : array();
        $only = array();
        foreach ( array( 'max_kb', 'min_w', 'max_w', 'min_h', 'max_h' ) as $k ) {
            if ( isset( $o[ $k ] ) && (int) $o[ $k ] > 0 ) {
                $only[ $k ] = min( 1000000, (int) $o[ $k ] );
            }
        }
        if ( isset( $o['shape'] ) && in_array( $o['shape'], self::shapes(), true ) ) {
            $only['shape'] = $o['shape'];
        }
        foreach ( array( 'name_has', 'name_not' ) as $k ) {
            $v = isset( $o[ $k ] ) ? trim( sanitize_text_field( (string) $o[ $k ] ) ) : '';
            if ( '' !== $v ) {
                $only[ $k ] = substr( $v, 0, 80 );
            }
        }
        $roles = array();
        foreach ( (array) ( isset( $o['roles'] ) ? $o['roles'] : array() ) as $role ) {
            $role = sanitize_key( $role );
            if ( '' !== $role ) {
                $roles[] = $role;
            }
        }
        if ( $roles ) {
            $only['roles'] = array_values( array_unique( $roles ) );
        }
        return array(
            'from'       => array_values( array_unique( $from ) ),
            'from_types' => array_values( array_unique( $types ) ),
            'only'       => $only,
            'stop'       => ! empty( $r['stop'] ),
            'recipe'     => isset( $r['recipe'] ) ? sanitize_key( $r['recipe'] ) : '',
            'name'       => isset( $r['name'] ) ? substr( trim( sanitize_text_field( (string) $r['name'] ) ), 0, 80 ) : '',
        );
    }

    /** The condition keys with their defaults, for a rule saved before they existed. */
    public static function defaults() {
        return array( 'from' => array(), 'from_types' => array(), 'only' => array(), 'stop' => false, 'recipe' => '', 'name' => '' );
    }

    /** A sentence that says what the conditions of a rule are (empty when it has none). */
    public static function describe( array $rule ) {
        $rule  += self::defaults();
        $bits   = array();
        $labels = UploadOrigin::sources();
        if ( $rule['from'] ) {
            $bits[] = sprintf(
                /* translators: %s: a list of places */
                __( 'From %s', 'davix-h2i' ),
                implode( ', ', array_map( function ( $s ) use ( $labels ) {
                    return isset( $labels[ $s ] ) ? $labels[ $s ] : $s;
                }, $rule['from'] ) )
            );
        }
        $o = $rule['only'];
        if ( ! empty( $o['max_kb'] ) ) {
            /* translators: %d: kilobytes */
            $bits[] = sprintf( __( 'up to %d KB', 'davix-h2i' ), $o['max_kb'] );
        }
        if ( ! empty( $o['min_w'] ) || ! empty( $o['max_w'] ) || ! empty( $o['min_h'] ) || ! empty( $o['max_h'] ) ) {
            $bits[] = __( 'with size limits', 'davix-h2i' );
        }
        if ( ! empty( $o['shape'] ) ) {
            $bits[] = $o['shape'];
        }
        if ( ! empty( $o['name_has'] ) ) {
            /* translators: %s: text in a file name */
            $bits[] = sprintf( __( 'name has "%s"', 'davix-h2i' ), $o['name_has'] );
        }
        if ( ! empty( $o['name_not'] ) ) {
            /* translators: %s: text in a file name */
            $bits[] = sprintf( __( 'name has no "%s"', 'davix-h2i' ), $o['name_not'] );
        }
        if ( ! empty( $o['roles'] ) ) {
            $bits[] = sprintf(
                /* translators: %s: roles */
                __( 'uploaded by %s', 'davix-h2i' ),
                implode( ', ', $o['roles'] )
            );
        }
        return implode( ' · ', $bits );
    }

    /**
     * Does the rule apply to this file?
     *
     * @param array      $rule          The rule.
     * @param int        $attachment_id The file as it is now.
     * @param array|null $origin        Where it came from (a test says it; otherwise it is read from the file).
     * @return true|string True, or why not.
     */
    public static function check( array $rule, $attachment_id, $origin = null ) {
        $rule  += self::defaults();
        $origin = is_array( $origin ) ? $origin + UploadOrigin::of( 0 ) : UploadOrigin::of( $attachment_id );

        // Files from visitors are only worked on when the site owner has said so (Settings > Privacy & data).
        if ( 'frontend' === $origin['source'] && ! self::visitors_allowed() ) {
            return __( 'The file came from a visitor, and files from visitors are not processed (Settings, Privacy & data).', 'davix-h2i' );
        }
        if ( $rule['from'] ) {
            if ( ! in_array( $origin['source'], $rule['from'], true ) ) {
                return __( 'The file did not come from a place this rule is for.', 'davix-h2i' );
            }
            if ( $rule['from_types'] && in_array( $origin['source'], array( 'editor', 'product', 'elementor', 'bricks', 'builder' ), true ) && $origin['post_type'] && ! in_array( $origin['post_type'], $rule['from_types'], true ) ) {
                return __( 'The file came from another kind of content than this rule is for.', 'davix-h2i' );
            }
        }
        $o = $rule['only'];
        if ( ! $o ) {
            return true;
        }
        if ( ! empty( $o['roles'] ) && ! in_array( $origin['role'], $o['roles'], true ) ) {
            return __( 'It was not uploaded by a user this rule is for.', 'davix-h2i' );
        }
        $file = $attachment_id ? get_attached_file( $attachment_id ) : '';
        $name = strtolower( $file ? wp_basename( $file ) : (string) ( isset( $o['_name'] ) ? $o['_name'] : '' ) );
        if ( ! empty( $o['max_kb'] ) && $file && is_file( $file ) && filesize( $file ) / 1024 > (int) $o['max_kb'] ) {
            return __( 'The file is larger than the rule asks for.', 'davix-h2i' );
        }
        if ( ! empty( $o['name_has'] ) && false === strpos( $name, strtolower( $o['name_has'] ) ) ) {
            return __( 'The file name does not contain the text the rule asks for.', 'davix-h2i' );
        }
        if ( ! empty( $o['name_not'] ) && false !== strpos( $name, strtolower( $o['name_not'] ) ) ) {
            return __( 'The file name contains text the rule leaves out.', 'davix-h2i' );
        }
        $needs_size = ! empty( $o['min_w'] ) || ! empty( $o['max_w'] ) || ! empty( $o['min_h'] ) || ! empty( $o['max_h'] ) || ! empty( $o['shape'] );
        if ( $needs_size ) {
            $dim = self::dimensions( $attachment_id );
            if ( ! $dim ) {
                return __( 'The size of the picture is not known, so the size conditions of the rule cannot be checked.', 'davix-h2i' );
            }
            list( $w, $h ) = $dim;
            if ( ( ! empty( $o['min_w'] ) && $w < $o['min_w'] ) || ( ! empty( $o['min_h'] ) && $h < $o['min_h'] ) ) {
                return __( 'The picture is smaller than the rule asks for.', 'davix-h2i' );
            }
            if ( ( ! empty( $o['max_w'] ) && $w > $o['max_w'] ) || ( ! empty( $o['max_h'] ) && $h > $o['max_h'] ) ) {
                return __( 'The picture is larger than the rule asks for.', 'davix-h2i' );
            }
            if ( ! empty( $o['shape'] ) && self::shape_of( $w, $h ) !== $o['shape'] ) {
                return __( 'The picture does not have the shape the rule asks for.', 'davix-h2i' );
            }
        }
        return true;
    }

    public static function shape_of( $w, $h ) {
        if ( abs( $w - $h ) <= max( 2, 0.02 * max( $w, $h ) ) ) {
            return 'square';
        }
        return $w > $h ? 'landscape' : 'portrait';
    }

    /** @return array{0:int,1:int}|null */
    public static function dimensions( $attachment_id ) {
        $meta = wp_get_attachment_metadata( $attachment_id );
        if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
            return array( (int) $meta['width'], (int) $meta['height'] );
        }
        $file = get_attached_file( $attachment_id );
        if ( $file && is_file( $file ) && 0 === strpos( (string) get_post_mime_type( $attachment_id ), 'image/' ) ) {
            $size = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- an unreadable file is simply "not known"
            if ( $size && $size[0] && $size[1] ) {
                return array( (int) $size[0], (int) $size[1] );
            }
        }
        return null;
    }

    /** Has the site owner said that files from visitors may be sent to Davix H2I? */
    public static function visitors_allowed() {
        return (bool) Options::get( 'runtime.visitor_uploads', false );
    }
}
