<?php
/**
 * Read access to the contract that ships with the Davix H2I SDK (vendor/davix-h2i-sdk/resources/contract.json).
 * It needs no API key and no network: forms, limits and tests read endpoint fields from here, so replacing the SDK
 * folder with a newer copy is all that is needed to pick up a new contract.
 */

namespace DavixWP\Operations;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Contract {

    /** Where the list of endpoint positions is kept (not autoloaded). */
    const INDEX_OPTION = 'davix_h2i_contract_idx';

    /** @var array<string,array{0:int,1:int}>|null endpoint id => [byte offset, length] inside contract.json */
    private static $map = null;

    /** @var string */
    private static $version = '';

    /** @var array<string,array> the endpoints read so far */
    private static $cache = array();

    /** @var array|null the whole contract, only when the positions could not be found (never normally) */
    private static $full = null;

    /** @var resource|null */
    private static $handle = null;

    public static function path() {
        $dir = '';
        if ( class_exists( '\Davix\H2I\Client', false ) ) {
            $ref = new \ReflectionClass( '\Davix\H2I\Client' );
            $dir = dirname( dirname( $ref->getFileName() ) );
        } elseif ( defined( 'DAVIX_H2I_DIR' ) ) {
            $dir = DAVIX_H2I_DIR . 'vendor/davix-h2i-sdk';
        }
        return $dir . '/resources/contract.json';
    }

    /**
     * The contract is several megabytes: decoding all of it into PHP arrays takes about 30 MB on every request, and sites often have 128 MB in all.
     * So the position of each endpoint inside the file is found once (and kept), and an endpoint is read from the file only when it is asked for.
     * Replacing the SDK folder changes the file, which makes the positions be found again.
     */
    private static function index() {
        if ( null !== self::$map ) {
            return self::$map;
        }
        self::$map = array();
        $path      = self::path();
        if ( ! is_readable( $path ) ) {
            return self::$map;
        }
        $sig   = (string) filesize( $path ) . '-' . (string) filemtime( $path );
        $saved = function_exists( 'get_option' ) ? get_option( self::INDEX_OPTION ) : false;
        if ( is_array( $saved ) && isset( $saved['sig'], $saved['map'] ) && $saved['sig'] === $sig && is_array( $saved['map'] ) && $saved['map'] ) {
            self::$map     = $saved['map'];
            self::$version = isset( $saved['version'] ) ? (string) $saved['version'] : '';
            return self::$map;
        }
        $built = self::scan( $path );
        if ( $built ) {
            self::$map     = $built['map'];
            self::$version = $built['version'];
            if ( function_exists( 'update_option' ) ) {
                update_option( self::INDEX_OPTION, array( 'sig' => $sig, 'version' => $built['version'], 'map' => $built['map'] ), false );
            }
            return self::$map;
        }
        // Positions not found (a contract written in another shape): read everything, as before.
        $full = self::full();
        foreach ( $full['endpoints'] as $endpoint ) {
            self::$map[ $endpoint['id'] ] = array( 0, 0 );
        }
        self::$version = isset( $full['contractVersion'] ) ? (string) $full['contractVersion'] : '';
        return self::$map;
    }

    /**
     * Finds where each endpoint object starts and ends, and checks every one by decoding it.
     *
     * @return array{map:array,version:string}|null
     */
    private static function scan( $path ) {
        $json = file_get_contents( $path );
        if ( ! is_string( $json ) || '' === $json ) {
            return null;
        }
        $start = strpos( $json, '"endpoints":[' );
        if ( false === $start ) {
            return null;
        }
        $version = preg_match( '/"contractVersion":"([^"]*)"/', substr( $json, 0, 400 ), $v ) ? $v[1] : '';
        if ( ! preg_match_all( '/(?:\[|\},)\{"id":"([^"]+)","method":"/', $json, $m, PREG_OFFSET_CAPTURE ) ) {
            return null;
        }
        $starts = array();
        foreach ( $m[0] as $i => $hit ) {
            if ( $hit[1] < $start ) {
                continue;
            }
            $starts[] = array( $m[1][ $i ][0], $hit[1] + strlen( $hit[0] ) - strlen( '{"id":"' ) - strlen( $m[1][ $i ][0] ) - strlen( '","method":"' ) );
        }
        if ( ! $starts ) {
            return null;
        }
        $map = array();
        $n   = count( $starts );
        foreach ( $starts as $k => $row ) {
            $from = $row[1];
            if ( $k + 1 < $n ) {
                $to = $starts[ $k + 1 ][1] - 1; // the comma before the next object
            } else {
                $end = strpos( $json, '}],"', $from );
                if ( false === $end ) {
                    return null;
                }
                $to = $end + 1;
            }
            $one = json_decode( substr( $json, $from, $to - $from ), true );
            if ( ! is_array( $one ) || ! isset( $one['id'] ) || $one['id'] !== $row[0] ) {
                return null;
            }
            $map[ $row[0] ] = array( $from, $to - $from );
        }
        return array( 'map' => $map, 'version' => $version );
    }

    private static function full() {
        if ( null === self::$full ) {
            $json       = is_readable( self::path() ) ? file_get_contents( self::path() ) : false;
            $parsed     = $json ? json_decode( $json, true ) : null;
            self::$full = is_array( $parsed ) ? $parsed : array( 'endpoints' => array() );
        }
        return self::$full;
    }

    public static function version() {
        self::index();
        return self::$version;
    }

    public static function has( $id ) {
        return isset( self::index()[ $id ] );
    }

    public static function endpoint( $id ) {
        $map = self::index();
        if ( ! isset( $map[ $id ] ) ) {
            return null;
        }
        if ( isset( self::$cache[ $id ] ) ) {
            return self::$cache[ $id ];
        }
        $one = null;
        if ( null === self::$full && $map[ $id ][1] > 0 ) {
            if ( null === self::$handle ) {
                self::$handle = @fopen( self::path(), 'rb' );
            }
            if ( self::$handle && 0 === fseek( self::$handle, $map[ $id ][0] ) ) {
                $raw = fread( self::$handle, $map[ $id ][1] );
                $one = is_string( $raw ) ? json_decode( $raw, true ) : null;
            }
        }
        if ( ! is_array( $one ) ) {
            foreach ( self::full()['endpoints'] as $endpoint ) {
                if ( $endpoint['id'] === $id ) {
                    $one = $endpoint;
                    break;
                }
            }
        }
        self::$cache[ $id ] = is_array( $one ) ? $one : null;
        return self::$cache[ $id ];
    }

    public static function ids() {
        return array_keys( self::index() );
    }

    /**
     * One request field as a form-ready spec.
     *
     * @return array|null name, type (text|number|switch|select|json|file), label, options, min, max, default, required, help
     */
    public static function field( $id, $name ) {
        $endpoint = self::endpoint( $id );
        if ( ! $endpoint ) {
            return null;
        }
        foreach ( $endpoint['request']['fields'] as $field ) {
            if ( $field['name'] === $name ) {
                return self::spec( $field );
            }
        }
        // "watermark.text": a property of an object field.
        if ( false !== strpos( $name, '.' ) ) {
            $object = substr( $name, 0, strpos( $name, '.' ) );
            foreach ( self::object_fields( $id, $object ) as $spec ) {
                if ( $spec['name'] === $name ) {
                    return $spec;
                }
            }
        }
        return null;
    }

    /** Every request field of an endpoint, as the contract lists them. */
    public static function request_fields( $id ) {
        $endpoint = self::endpoint( $id );
        return $endpoint && isset( $endpoint['request']['fields'] ) ? $endpoint['request']['fields'] : array();
    }

    /**
     * The properties of an object field (the watermark: text, position, opacity ...) as form specs named "watermark.text".
     * The form puts them back together into one object before it is sent.
     *
     * @return array<int,array>
     */
    public static function object_fields( $id, $name ) {
        $out = array();
        foreach ( self::request_fields( $id ) as $field ) {
            if ( $field['name'] !== $name || empty( $field['properties'] ) ) {
                continue;
            }
            foreach ( $field['properties'] as $prop ) {
                $spec           = self::spec( $prop );
                $spec['object'] = $name;
                $spec['key']    = $prop['name'];
                $spec['name']   = $name . '.' . $prop['name'];
                $out[]          = $spec;
            }
        }
        return $out;
    }

    /** True when the endpoint has a request field of that name. */
    public static function has_field( $id, $name ) {
        return null !== self::field( $id, $name );
    }

    public static function spec( array $field ) {
        $type = isset( $field['type'] ) ? $field['type'] : 'string';
        $spec = array(
            'name'     => $field['name'],
            'label'    => self::humanize( $field['name'] ),
            'required' => ! empty( $field['required'] ),
            'help'     => isset( $field['description'] ) ? (string) $field['description'] : '',
            'default'  => array_key_exists( 'default', $field ) ? $field['default'] : null,
        );
        if ( isset( $field['enum'] ) && is_array( $field['enum'] ) ) {
            $spec['type']    = 'select';
            $spec['options'] = array_combine( array_map( 'strval', $field['enum'] ), array_map( 'strval', $field['enum'] ) );
        } elseif ( 'boolean' === $type ) {
            $spec['type'] = 'switch';
        } elseif ( 'integer' === $type || 'number' === $type ) {
            $spec['type'] = 'number';
            $spec['step'] = 'integer' === $type ? '1' : 'any';
        } elseif ( 'object' === $type || 'array' === $type ) {
            $spec['type'] = 'json';
        } elseif ( 'file' === $type ) {
            $spec['type'] = 'file';
        } else {
            $spec['type'] = 'text';
        }
        if ( isset( $field['minimum'] ) ) {
            $spec['min'] = $field['minimum'];
        }
        if ( isset( $field['maximum'] ) ) {
            $spec['max'] = $field['maximum'];
        }
        // the example the contract gives for the setting: shown in the empty box (a setting without one gets one from assets/js/core/placeholders.js)
        $example = '';
        if ( isset( $field['placeholder'] ) && '' !== (string) $field['placeholder'] ) {
            $example = (string) $field['placeholder'];
        } elseif ( isset( $field['example'] ) && ( is_string( $field['example'] ) || is_numeric( $field['example'] ) ) ) {
            $example = (string) $field['example'];
        } elseif ( isset( $field['example'] ) && is_array( $field['example'] ) && 'json' === $spec['type'] ) {
            $example = (string) wp_json_encode( $field['example'] );
        }
        if ( '' === $example && preg_match( '/password|passphrase/i', (string) $field['name'] ) ) {
            $example = __( 'Type the password', 'davix-h2i' );
        }
        if ( '' !== $example && ! in_array( $spec['type'], array( 'select', 'switch', 'file' ), true ) ) {
            $spec['placeholder'] = trim( (string) strtok( $example, "\n" ) );
        }
        return $spec;
    }

    public static function humanize( $name ) {
        $name = preg_replace( '/([a-z])([A-Z])/', '$1 $2', (string) $name );
        $name = str_replace( array( '_', '.', '-' ), ' ', $name );
        $name = ucfirst( strtolower( trim( $name ) ) );
        // Words that are written in capitals: Max size KB, Output DPI.
        return preg_replace_callback( '/\b(kb|mb|dpi|gps|exif|icc|url|urls|seo|pdf|ocr|html|css|json|qr|jpeg|png|webp|avif|gif|tiff|svg|ai)\b/i', function ( $m ) {
            return 'urls' === strtolower( $m[1] ) ? 'URLs' : strtoupper( $m[1] );
        }, $name );
    }

    /** Test helper: forget what was loaded. */
    public static function reset() {
        self::$map     = null;
        self::$version = '';
        self::$cache   = array();
        self::$full    = null;
        if ( self::$handle ) {
            fclose( self::$handle );
        }
        self::$handle = null;
    }
}
