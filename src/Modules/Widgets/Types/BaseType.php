<?php

namespace DavixWP\Modules\Widgets\Types;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * One kind of widget. It describes itself once (a list of fields) and every builder (the block editor, Bricks, Elementor) and the REST routes read that
 * description, so the settings are the same everywhere.
 *
 * A field: name, label, type (text, textarea, number, select, switch, color, media), default, options, help, group, placeholder, min, max, step, rows,
 * requires (another field and the values it must have for this one to show).
 * The fields that change what the service makes are the ones that end up in params(); the others only change how the result is shown, so changing them
 * never makes a widget "out of date".
 */
abstract class BaseType {

    abstract public function id();

    abstract public function label();

    abstract public function description();

    /** Dashicon name. */
    abstract public function icon();

    /** The operation id that makes it (see Operations). */
    abstract public function operation();

    /** @return array[] */
    abstract public function fields();

    /**
     * What is sent to the service, or a WP_Error that says what is missing. A key "_extra" names Media Library files to send (field => attachment id).
     *
     * @param array $s   Clean settings.
     * @param array $ctx post_id
     * @return array|\WP_Error
     */
    abstract public function params( array $s, array $ctx );

    /** Things that are not sent but make the made file out of date when they change (the date a page was changed ...). */
    public function version( array $s, array $ctx ) {
        return array();
    }

    /** How many files one Generate makes (the cost is this many calls). */
    public function count( array $s ) {
        return 1;
    }

    /** The name of the file, without extension. */
    public function filename( array $s ) {
        return 'davix-' . $this->id();
    }

    /** The text alternative of the generated image, when the editor wrote none. */
    public function default_alt( array $s ) {
        return $this->label();
    }

    public function defaults() {
        $out = array();
        foreach ( $this->fields() as $f ) {
            $out[ $f['name'] ] = isset( $f['default'] ) ? $f['default'] : '';
        }
        return $out;
    }

    /** The settings, cleaned: every field present, every value of the right kind and inside its limits. */
    public function sanitize( array $raw ) {
        $out = array();
        foreach ( $this->fields() as $f ) {
            $name        = $f['name'];
            $default     = isset( $f['default'] ) ? $f['default'] : '';
            $out[ $name ] = self::clean( $f, array_key_exists( $name, $raw ) ? $raw[ $name ] : $default, $default );
        }
        return $out;
    }

    public static function clean( array $f, $value, $default ) {
        $type = isset( $f['type'] ) ? $f['type'] : 'text';
        switch ( $type ) {
            case 'number':
                if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
                    return $default;
                }
                $n = $value + 0;
                if ( isset( $f['min'] ) ) {
                    $n = max( $f['min'], $n );
                }
                if ( isset( $f['max'] ) ) {
                    $n = min( $f['max'], $n );
                }
                return ( isset( $f['step'] ) && is_float( $f['step'] ) ) ? (float) $n : (int) round( $n );
            case 'switch':
                return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
            case 'select':
                $options = isset( $f['options'] ) ? array_keys( $f['options'] ) : array();
                return in_array( (string) $value, array_map( 'strval', $options ), true ) ? (string) $value : $default;
            case 'color':
                return is_string( $value ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ? strtolower( $value ) : $default;
            case 'media':
                return absint( $value );
            case 'textarea':
                return substr( sanitize_textarea_field( (string) $value ), 0, isset( $f['max_length'] ) ? (int) $f['max_length'] : 20000 );
            default:
                return substr( sanitize_text_field( (string) $value ), 0, isset( $f['max_length'] ) ? (int) $f['max_length'] : 1000 );
        }
    }

    /** The description of the type as plain data (for the builders and the REST answer). */
    public function describe() {
        return array(
            'id'          => $this->id(),
            'label'       => $this->label(),
            'description' => $this->description(),
            'icon'        => $this->icon(),
            'operation'   => $this->operation(),
            'fields'      => $this->fields(),
            'defaults'    => $this->defaults(),
        );
    }
}
