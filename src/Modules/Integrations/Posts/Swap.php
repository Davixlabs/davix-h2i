<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Puts one file of the Media Library in the place of another everywhere a post uses it: its text, its page builder data, its featured image, a product's
 * gallery and variations, SEO plugin images, and the custom fields that hold the file. The old file stays in the Media Library, untouched, so nothing is
 * lost and the change can be undone by swapping back.
 */
final class Swap {

    /** @var array<string,string> old address => new address */
    private $urls = array();
    private $old;
    private $new;
    private $changed = 0;

    /**
     * @return int|\WP_Error how many places were changed
     */
    public static function replace( $post_id, $old, $new ) {
        $old = (int) $old;
        $new = (int) $new;
        if ( ! $old || ! $new || $old === $new || 'attachment' !== get_post_type( $old ) || 'attachment' !== get_post_type( $new ) || ! get_post( $post_id ) ) {
            return new \WP_Error( 'davix_swap', __( 'These two files cannot be swapped.', 'davix-h2i' ) );
        }
        $swap = new self( $old, $new );
        $swap->run( (int) $post_id );
        return $swap->changed;
    }

    private function __construct( $old, $new ) {
        $this->old  = $old;
        $this->new  = $new;
        $this->urls = self::addresses( $old, $new );
    }

    /** Every address the old file has (the full size and each smaller one) with the address of the new file that stands for it. */
    private static function addresses( $old, $new ) {
        $out      = array();
        $new_full = (string) wp_get_attachment_url( $new );
        $old_full = (string) wp_get_attachment_url( $old );
        $meta_old = wp_get_attachment_metadata( $old );
        $meta_new = wp_get_attachment_metadata( $new );
        $dir_old  = $old_full ? trailingslashit( dirname( $old_full ) ) : '';
        $dir_new  = $new_full ? trailingslashit( dirname( $new_full ) ) : '';
        $sizes    = is_array( $meta_old ) && ! empty( $meta_old['sizes'] ) ? $meta_old['sizes'] : array();
        foreach ( $sizes as $name => $size ) {
            if ( empty( $size['file'] ) ) {
                continue;
            }
            $has                            = is_array( $meta_new ) && ! empty( $meta_new['sizes'][ $name ]['file'] );
            $out[ $dir_old . $size['file'] ] = $has ? $dir_new . $meta_new['sizes'][ $name ]['file'] : $new_full;
        }
        if ( $old_full && $new_full ) {
            $out[ $old_full ] = $new_full;
            // a large picture is kept as "name-scaled.ext", and the text may point at the name without it
            $plain = preg_replace( '/-scaled(\.[A-Za-z0-9]+)$/', '$1', $old_full );
            if ( $plain !== $old_full ) {
                $out[ $plain ] = $new_full;
            }
        }
        $with = array();
        foreach ( $out as $from => $to ) {
            $with[ $from ]                                    = $to;
            $with[ preg_replace( '#^https?:#', '', $from ) ] = preg_replace( '#^https?:#', '', $to );
        }
        // the same addresses written with escaped slashes (inside the JSON of a block)
        foreach ( $with as $from => $to ) {
            $with[ str_replace( '/', '\\/', $from ) ] = str_replace( '/', '\\/', $to );
        }
        return $with;
    }

    private function run( $post_id ) {
        $post    = get_post( $post_id );
        $content = $this->text( (string) $post->post_content, true );
        if ( $content !== $post->post_content ) {
            wp_update_post( array( 'ID' => $post_id, 'post_content' => wp_slash( $content ) ) );
            $this->changed++;
        }
        // every custom field: the builders' data, the SEO plugins' images, a product's gallery, field plugins
        $all = get_post_meta( $post_id );
        foreach ( is_array( $all ) ? $all : array() as $key => $rows ) {
            if ( in_array( $key, MetaFiles::SKIP, true ) || 0 === strpos( $key, '_wp_attachment' ) ) {
                continue;
            }
            $holds_id = in_array( $key, MetaFiles::ID_KEYS, true ) || ( '' !== $key && '_' !== $key[0] && isset( $all[ '_' . $key ][0] ) && 0 === strpos( (string) $all[ '_' . $key ][0], 'field_' ) );
            foreach ( (array) $rows as $raw ) {
                $value = maybe_unserialize( $raw );
                $prev  = $value;
                $json  = false;
                if ( is_string( $value ) && '' !== $value && ( '{' === $value[0] || '[' === $value[0] ) ) {
                    $decoded = json_decode( $value, true );
                    if ( is_array( $decoded ) ) {
                        $value = $decoded;
                        $json  = true;
                    }
                }
                $before = $value;
                $value  = $this->walk( $value, $holds_id );
                if ( $value !== $before ) {
                    $this->changed++;
                    update_post_meta( $post_id, $key, wp_slash( $json ? wp_json_encode( $value ) : $value ), $prev );
                }
            }
        }
        if ( (int) get_post_thumbnail_id( $post_id ) === $this->old ) {
            set_post_thumbnail( $post_id, $this->new );
            $this->changed++;
        }
        $variations = get_children( array( 'post_parent' => $post_id, 'post_type' => 'product_variation', 'fields' => 'ids', 'numberposts' => 50 ) );
        foreach ( $variations as $variation ) {
            if ( (int) get_post_thumbnail_id( $variation ) === $this->old ) {
                set_post_thumbnail( $variation, $this->new );
                $this->changed++;
            }
        }
        if ( $this->changed ) {
            clean_post_cache( $post_id );
            do_action( 'davix_h2i_file_swapped', $post_id, $this->old, $this->new );
        }
    }

    /** A text (post content, or any string): addresses, and the ids a block or a shortcode keeps. */
    private function text( $text, $ids ) {
        $out = $this->urls ? strtr( $text, $this->urls ) : $text;
        if ( $ids ) {
            $o   = (string) $this->old;
            $n   = (string) $this->new;
            $out = preg_replace( '/\bwp-image-' . $o . '\b/', 'wp-image-' . $n, $out );
            $out = preg_replace( '/("(?:id|mediaId|attachmentId|imageId)":\s*)' . $o . '\b/', '${1}' . $n, $out );
            $out = preg_replace_callback( '/("ids":\s*\[)([\d,\s"]+)(\])/', function ( $m ) use ( $o, $n ) {
                return $m[1] . preg_replace( '/(?<![\d])' . $o . '(?![\d])/', $n, $m[2] ) . $m[3];
            }, $out );
            $out = preg_replace_callback( '/(\[gallery[^\]]*ids=["\'])([\d,\s]+)(["\'])/', function ( $m ) use ( $o, $n ) {
                return $m[1] . preg_replace( '/(?<![\d])' . $o . '(?![\d])/', $n, $m[2] ) . $m[3];
            }, $out );
        }
        return $out;
    }

    /** A custom field's value, with the file swapped wherever it is. */
    private function walk( $value, $holds_id ) {
        if ( is_array( $value ) ) {
            // a picture setting of a builder: { id, url ... }
            if ( isset( $value['id'] ) && is_numeric( $value['id'] ) && (int) $value['id'] === $this->old && ( array_key_exists( 'url', $value ) || array_key_exists( 'size', $value ) ) ) {
                $value['id'] = is_int( $value['id'] ) ? $this->new : (string) $this->new;
                if ( array_key_exists( 'url', $value ) ) {
                    $value['url'] = (string) wp_get_attachment_url( $this->new );
                }
            }
            // the new Elementor widgets keep it as { $$type: image-attachment-id, value: 12 }
            if ( isset( $value['$$type'], $value['value'] ) && 'image-attachment-id' === $value['$$type'] && (int) $value['value'] === $this->old ) {
                $value['value'] = $this->new;
            }
            foreach ( $value as $k => $v ) {
                if ( 'ID' === $k && $holds_id && is_numeric( $v ) && (int) $v === $this->old ) {
                    $value[ $k ] = is_int( $v ) ? $this->new : (string) $this->new;
                } else {
                    $value[ $k ] = $this->walk( $v, $holds_id );
                }
            }
            return $value;
        }
        if ( is_int( $value ) ) {
            return $holds_id && $value === $this->old ? $this->new : $value;
        }
        if ( is_string( $value ) ) {
            if ( $holds_id && preg_match( '/^\d+(?:\s*,\s*\d+)*$/', trim( $value ) ) ) {
                $parts = preg_split( '/\s*,\s*/', trim( $value ) );
                foreach ( $parts as $i => $p ) {
                    $parts[ $i ] = (int) $p === $this->old ? (string) $this->new : $p;
                }
                return implode( ',', $parts );
            }
            return $this->text( $value, false );
        }
        return $value;
    }
}
