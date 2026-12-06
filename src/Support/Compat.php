<?php
/**
 * Other plugins that work on the same files. Two optimizers that both change every upload repeat each other's work (and you pay twice for it), and a
 * plugin that moves the Media Library to cloud storage removes the local file that "replace the original" needs. This finds them, so the plugin can say so
 * where the site owner decides (Overview, Automatic) instead of leaving them to find out from broken pictures.
 */

namespace DavixWP\Support;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Compat {

    /**
     * Plugin file => [label, kind]. kind: optimizer (changes or converts uploads), offload (keeps the files somewhere else), cdn (serves and changes pictures).
     *
     * @return array<string,array{0:string,1:string}>
     */
    public static function known() {
        $list = array(
            'wp-smushit/wp-smush.php'                                  => array( 'Smush', 'optimizer' ),
            'wp-smush-pro/wp-smush.php'                                => array( 'Smush Pro', 'optimizer' ),
            'shortpixel-image-optimiser/wp-shortpixel.php'             => array( 'ShortPixel', 'optimizer' ),
            'imagify/imagify.php'                                      => array( 'Imagify', 'optimizer' ),
            'ewww-image-optimizer/ewww-image-optimizer.php'            => array( 'EWWW Image Optimizer', 'optimizer' ),
            'ewww-image-optimizer-cloud/ewww-image-optimizer-cloud.php' => array( 'EWWW Image Optimizer Cloud', 'optimizer' ),
            'tiny-compress-images/tiny-compress-images.php'            => array( 'TinyPNG', 'optimizer' ),
            'resmushit-image-optimizer/resmushit.php'                  => array( 'reSmush.it', 'optimizer' ),
            'webp-express/webp-express.php'                            => array( 'WebP Express', 'optimizer' ),
            'webp-converter-for-media/webp-converter-for-media.php'    => array( 'WebP Converter for Media', 'optimizer' ),
            'imsanity/imsanity.php'                                    => array( 'Imsanity', 'optimizer' ),
            'optimole-wp/optimole-wp.php'                              => array( 'Optimole', 'cdn' ),
            'amazon-s3-and-cloudfront/wordpress-s3.php'                => array( 'WP Offload Media', 'offload' ),
            'amazon-s3-and-cloudfront-pro/amazon-s3-and-cloudfront-pro.php' => array( 'WP Offload Media', 'offload' ),
            'wp-stateless/wp-stateless-media.php'                      => array( 'WP-Stateless', 'offload' ),
            'ilab-media-tools/ilab-media-tools.php'                    => array( 'Media Cloud', 'offload' ),
            'cloudinary-image-management-and-manipulation-in-the-cloud-cdn/cloudinary.php' => array( 'Cloudinary', 'offload' ),
        );
        return (array) apply_filters( 'davix_h2i_known_plugins', $list );
    }

    /** @return string[] the plugin files that are active (this site, and the whole network on multisite) */
    private static function active() {
        $active = (array) get_option( 'active_plugins', array() );
        if ( function_exists( 'is_multisite' ) && is_multisite() ) {
            $active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
        }
        return $active;
    }

    /**
     * @return array<int,array{file:string,label:string,kind:string}> The plugins in the list that are active now.
     */
    public static function detected() {
        $active = self::active();
        $out    = array();
        foreach ( self::known() as $file => $row ) {
            if ( in_array( $file, $active, true ) ) {
                $out[] = array( 'file' => $file, 'label' => $row[0], 'kind' => $row[1] );
            }
        }
        return $out;
    }

    /**
     * What to tell the site owner, one sentence for each thing found (an optimizer, a cloud store). Empty when there is nothing to say.
     *
     * @return array<int,array{id:string,tone:string,text:string}>
     */
    public static function notes() {
        $found = self::detected();
        $notes = array();
        $names = function ( $kind ) use ( $found ) {
            return array_values( array_unique( array_map( function ( $f ) {
                return $f['label'];
            }, array_filter( $found, function ( $f ) use ( $kind ) {
                return $f['kind'] === $kind;
            } ) ) ) );
        };
        $opt = $names( 'optimizer' );
        if ( $opt ) {
            $notes[] = array(
                'id'   => 'optimizer',
                'tone' => 'warning',
                'text' => sprintf(
                    /* translators: %s: plugin names */
                    __( '%s also changes new pictures. If both work on every upload, the second one repeats or undoes the work of the first, and you pay for it twice. Turn off the automatic optimization of one of them: either on upload in that plugin, or the rules that optimize pictures here.', 'davix-h2i' ),
                    implode( ', ', $opt )
                ),
            );
        }
        $cdn = $names( 'cdn' );
        if ( $cdn ) {
            $notes[] = array(
                'id'   => 'cdn',
                'tone' => 'info',
                'text' => sprintf(
                    /* translators: %s: plugin names */
                    __( '%s serves and resizes your pictures from its own servers. Your pictures here are used as its source, so a smaller, cleaner original is still a good thing; do not run a second conversion on top of its own.', 'davix-h2i' ),
                    implode( ', ', $cdn )
                ),
            );
        }
        $off = $names( 'offload' );
        if ( $off ) {
            $notes[] = array(
                'id'   => 'offload',
                'tone' => 'warning',
                'text' => sprintf(
                    /* translators: %s: plugin names */
                    __( '%s keeps your files in cloud storage. "Replace the original" needs the file on this site: switch on the option that keeps a copy of the file on the server in that plugin, or choose "Save as a new copy" in your rules.', 'davix-h2i' ),
                    implode( ', ', $off )
                ),
            );
        }
        return $notes;
    }

    /** Prints the notes as boxes (an admin screen). */
    public static function render() {
        foreach ( self::notes() as $note ) {
            echo '<div class="dvx-callout ' . ( 'warning' === $note['tone'] ? 'is-warning' : 'is-info' ) . '" data-davix-compat="' . esc_attr( $note['id'] ) . '"><p>' . esc_html( $note['text'] ) . '</p></div>';
        }
    }
}
