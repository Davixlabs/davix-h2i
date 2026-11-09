<?php
/**
 * The debug log. The same one every Davix plugin has (includes/shared/debug/class-davix-debug-log-kit.php): one text file in
 * wp-content/uploads/davix-h2i-logs/ with a name nobody can guess, closed to the web. Errors and warnings are always written so a problem is never
 * lost; the detail lines only while "Write a debug log" is on. Keys, passwords and signed URLs are redacted before anything is written.
 */

namespace DavixWP\Support;

use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Logger {

    const SLUG = 'h2i';

    private static $registered = false;

    /** Tell the shared kit about this plugin (its buttons, viewer and file actions). Safe to call many times. */
    public static function register() {
        if ( self::$registered || ! class_exists( '\Davix_Debug_Log_Kit' ) ) {
            return;
        }
        self::$registered = true;
        \Davix_Debug_Log_Kit::register( self::SLUG, array(
            'name'       => 'Davix H2I',
            'form'       => false,
            'hint_html'  => static function ( $title, $text ) {
                ob_start();
                \DavixWP\Admin\Ui::tip( $text, null, $title );
                return (string) ob_get_clean();
            },
            'hint'       => static function () {
                return __( 'Logs for the calls Davix H2I makes, the jobs it runs and the automatic rules.', 'davix-h2i' );
            },
            'toggle_label' => static function () {
                return __( 'Enable Davix H2I debug mode', 'davix-h2i' );
            },
            'about'      => static function () {
                return __( 'Records each call to the Davix H2I service, the queue, automatic rules and notifications, and every problem. Keys and signed links are never written.', 'davix-h2i' );
            },
            'field_enabled' => 'runtime[log_enabled]',
            'field_max'  => 'runtime[log_max_kb]',
            'capability' => static function () {
                return current_user_can( 'manage_options' );
            },
            'back_url'   => admin_url( 'admin.php?page=davix-h2i&tab=debug' ),
            'components' => array( 'calls', 'queue', 'media', 'automatic', 'notify' ),
            'enabled'    => array( __CLASS__, 'enabled' ),
            'max_kb'     => static function () {
                return (int) Options::get( 'runtime.log_max_kb', 512 );
            },
        ) );
    }

    public static function enabled() {
        return (bool) Options::get( 'runtime.log_enabled', false );
    }

    /** The folder of the backups (not of the log). */
    public static function dir() {
        $uploads = wp_upload_dir( null, false );
        return trailingslashit( $uploads['basedir'] ) . 'davix-h2i';
    }

    public static function path() {
        return class_exists( '\Davix_Debug_Log_Kit' ) ? \Davix_Debug_Log_Kit::path( self::SLUG ) : self::dir() . '/debug.log';
    }

    public static function protect_dir( $dir ) {
        if ( ! is_dir( $dir ) ) {
            wp_mkdir_p( $dir );
        }
        if ( is_dir( $dir ) ) {
            if ( ! is_file( $dir . '/index.php' ) ) {
                file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
            }
            if ( ! is_file( $dir . '/.htaccess' ) ) {
                file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
            }
        }
    }

    /** @param string $level info | debug | warning | error. */
    public static function log( $level, $message, array $context = array() ) {
        if ( ! class_exists( '\Davix_Debug_Log_Kit' ) ) {
            return;
        }
        self::register();
        $level = in_array( $level, array( 'warning', 'error' ), true ) ? $level : 'info';
        \Davix_Debug_Log_Kit::log( self::SLUG, self::component( (string) $message ), self::redact_text( (string) $message ), self::redact( $context ), $level );
    }

    /** Which part wrote it, from the words of the message. */
    private static function component( $message ) {
        if ( 0 === strpos( $message, 'call ' ) || 0 === strpos( $message, 'failed ' ) ) {
            return 'calls';
        }
        if ( false !== strpos( $message, 'queue' ) ) {
            return 'queue';
        }
        if ( false !== strpos( $message, 'chain' ) ) {
            return 'automatic';
        }
        if ( false !== strpos( $message, 'webhook' ) ) {
            return 'notify';
        }
        return 'media';
    }

    public static function info( $message, array $context = array() ) {
        self::log( 'info', $message, $context );
    }

    public static function warning( $message, array $context = array() ) {
        self::log( 'warning', $message, $context );
    }

    public static function error( $message, array $context = array() ) {
        self::log( 'error', $message, $context );
    }

    public static function debug( $message, array $context = array() ) {
        self::log( 'info', $message, $context );
    }

    /** The last lines, newest last. */
    public static function tail( $lines = 300 ) {
        if ( ! class_exists( '\Davix_Debug_Log_Kit' ) ) {
            return array();
        }
        return array_reverse( \Davix_Debug_Log_Kit::tail( self::SLUG, max( 1, (int) $lines ) ) );
    }

    public static function clear() {
        if ( class_exists( '\Davix_Debug_Log_Kit' ) ) {
            \Davix_Debug_Log_Kit::clear( self::SLUG );
        }
        // The first versions wrote a file with a name that could be guessed: it goes away with the first Clear.
        foreach ( array( self::dir() . '/debug.log', self::dir() . '/debug.log.1' ) as $old ) {
            if ( is_file( $old ) ) {
                wp_delete_file( $old );
            }
        }
    }

    public static function redact( array $data ) {
        foreach ( $data as $key => $value ) {
            if ( is_string( $key ) && preg_match( '/key|token|secret|password|authorization/i', $key ) ) {
                $data[ $key ] = '[redacted]';
            } elseif ( is_array( $value ) ) {
                $data[ $key ] = self::redact( $value );
            } elseif ( is_string( $value ) ) {
                $data[ $key ] = self::redact_text( $value );
            }
        }
        return $data;
    }

    public static function redact_text( $text ) {
        $text = preg_replace( '/(sig|signature|token|key)=([^&\s"]+)/i', '$1=[redacted]', $text );
        return preg_replace( '/\bh2i_[A-Za-z0-9_\-]{8,}\b/', 'h2i_[redacted]', (string) $text );
    }
}
