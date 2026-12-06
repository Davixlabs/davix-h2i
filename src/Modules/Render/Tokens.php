<?php

namespace DavixWP\Modules\Render;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The {tokens} a template can use, and how they are filled in for a site, a post or a media item.
 */
final class Tokens {

    /** @return array<string,string> token => description */
    public static function supported( array $context = array() ) {
        $out = array();
        foreach ( self::groups( $context ) as $tokens ) {
            $out += $tokens;
        }
        return $out;
    }

    /** The same, in groups for the menu beside the HTML field. @return array<string,array<string,string>> group => token => description */
    public static function groups( array $context = array() ) {
        $groups = array(
            __( 'Site', 'davix-h2i' ) => array(
                '{site_name}'    => __( 'The site title', 'davix-h2i' ),
                '{site_tagline}' => __( 'The site tagline', 'davix-h2i' ),
                '{site_url}'     => __( 'The site address', 'davix-h2i' ),
                '{site_logo_url}' => __( 'The site logo address', 'davix-h2i' ),
                '{today}'        => __( 'Today\'s date', 'davix-h2i' ),
                '{year}'         => __( 'The current year', 'davix-h2i' ),
                '{user_name}'    => __( 'The name of the person who runs it', 'davix-h2i' ),
            ),
            __( 'Post or page', 'davix-h2i' ) => array(
                '{post_title}'         => __( 'The post title', 'davix-h2i' ),
                '{post_excerpt}'       => __( 'The post excerpt', 'davix-h2i' ),
                '{post_content}'       => __( 'The full text of the post', 'davix-h2i' ),
                '{post_url}'           => __( 'The post address', 'davix-h2i' ),
                '{author_name}'        => __( 'The author name', 'davix-h2i' ),
                '{date}'               => __( 'The post date', 'davix-h2i' ),
                '{post_categories}'    => __( 'The categories, separated by commas', 'davix-h2i' ),
                '{post_tags}'          => __( 'The tags, separated by commas', 'davix-h2i' ),
                '{featured_image_url}' => __( 'The featured image address', 'davix-h2i' ),
            ),
            __( 'Media', 'davix-h2i' ) => array(
                '{selected_image_url}' => __( 'The chosen image address', 'davix-h2i' ),
                '{selected_file_url}'  => __( 'The chosen file address (an image or a PDF)', 'davix-h2i' ),
                '{attachment_title}'   => __( 'The chosen media title', 'davix-h2i' ),
                '{selected_image_width}'  => __( 'The chosen image width in pixels', 'davix-h2i' ),
                '{selected_image_height}' => __( 'The chosen image height in pixels', 'davix-h2i' ),
            ),
        );
        if ( class_exists( 'WooCommerce' ) ) {
            $groups[ __( 'WooCommerce product', 'davix-h2i' ) ] = array(
                '{product_name}'              => __( 'The product name', 'davix-h2i' ),
                '{product_price}'             => __( 'The price', 'davix-h2i' ),
                '{product_sku}'               => __( 'The SKU', 'davix-h2i' ),
                '{product_short_description}' => __( 'The short description', 'davix-h2i' ),
                '{product_image_url}'         => __( 'The product image address', 'davix-h2i' ),
            );
            // one variable for each image of the gallery of the product being worked on
            foreach ( self::gallery_ids( $context ) as $i => $id ) {
                /* translators: %d: the number of the gallery image */
                $groups[ __( 'WooCommerce product', 'davix-h2i' ) ][ '{product_gallery_' . ( $i + 1 ) . '_url}' ] = sprintf( __( 'The address of gallery image %d', 'davix-h2i' ), $i + 1 );
            }
        }
        return apply_filters( 'davix_h2i_render_variables', $groups );
    }

    /** Whether a name (without braces) is a variable the plugin fills in: a fixed one, or the address of a gallery image of a product. */
    public static function is_variable( $name ) {
        return isset( self::supported()[ '{' . $name . '}' ] ) || (bool) preg_match( '/^product_gallery_[1-9][0-9]*_url$/', (string) $name );
    }

    /** The ids of the gallery images of the product in a context. */
    private static function gallery_ids( array $context ) {
        if ( empty( $context['post_id'] ) || ! function_exists( 'wc_get_product' ) || 'product' !== get_post_type( (int) $context['post_id'] ) ) {
            return array();
        }
        $product = wc_get_product( (int) $context['post_id'] );
        return $product ? array_values( $product->get_gallery_image_ids() ) : array();
    }

    /**
     * The variables that hold the address of an image of a post: a product's main image and each gallery image (one variable each), or the featured image.
     *
     * @return array[] token, label
     */
    public static function image_variables( $post_id ) {
        $out  = array();
        $post = get_post( (int) $post_id );
        if ( ! $post ) {
            return $out;
        }
        if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
            $product = wc_get_product( $post->ID );
            if ( $product && $product->get_image_id() ) {
                $out[] = array( 'token' => '{product_image_url}', 'label' => __( 'Main image', 'davix-h2i' ) );
            }
            foreach ( self::gallery_ids( array( 'post_id' => $post->ID ) ) as $i => $id ) {
                /* translators: %d: the number of the gallery image */
                $out[] = array( 'token' => '{product_gallery_' . ( $i + 1 ) . '_url}', 'label' => sprintf( __( 'Gallery image %d', 'davix-h2i' ), $i + 1 ) );
            }
        } elseif ( has_post_thumbnail( $post ) ) {
            $out[] = array( 'token' => '{featured_image_url}', 'label' => __( 'Featured image', 'davix-h2i' ) );
        }
        return $out;
    }

    /** Values for a context: array( 'post_id' => 12, 'attachment_id' => 5 ). */
    public static function values( array $context = array() ) {
        $logo_id = (int) get_theme_mod( 'custom_logo' );
        $values  = array(
            '{site_name}'     => get_bloginfo( 'name' ),
            '{site_logo_url}' => $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'full' ) : (string) get_site_icon_url(),
            '{site_tagline}'  => get_bloginfo( 'description' ),
            '{site_url}'      => home_url( '/' ),
            '{today}'         => wp_date( get_option( 'date_format' ) ),
            '{year}'          => wp_date( 'Y' ),
            '{user_name}'     => wp_get_current_user()->exists() ? wp_get_current_user()->display_name : '',
        );
        if ( ! empty( $context['post_id'] ) ) {
            $post = get_post( (int) $context['post_id'] );
            if ( $post ) {
                $values['{post_title}']         = get_the_title( $post );
                $values['{post_excerpt}']       = wp_strip_all_tags( get_the_excerpt( $post ) );
                $values['{author_name}']        = get_the_author_meta( 'display_name', $post->post_author );
                $values['{date}']               = get_the_date( '', $post );
                $values['{featured_image_url}'] = (string) get_the_post_thumbnail_url( $post, 'full' );
                $values['{post_url}']           = (string) get_permalink( $post );
                $values['{post_categories}']    = implode( ', ', wp_list_pluck( (array) get_the_terms( $post, 'category' ), 'name' ) );
                $values['{post_tags}']          = implode( ', ', wp_list_pluck( (array) get_the_terms( $post, 'post_tag' ), 'name' ) );
                if ( function_exists( 'wc_get_product' ) && 'product' === $post->post_type ) {
                    $product = wc_get_product( $post->ID );
                    if ( $product ) {
                        $values['{product_name}']              = $product->get_name();
                        $values['{product_price}']             = wp_strip_all_tags( html_entity_decode( wc_price( (float) $product->get_price() ) ) );
                        $values['{product_sku}']               = $product->get_sku();
                        $values['{product_short_description}'] = wp_strip_all_tags( $product->get_short_description() );
                        $values['{product_image_url}']         = (string) wp_get_attachment_image_url( $product->get_image_id(), 'full' );
                        foreach ( array_values( $product->get_gallery_image_ids() ) as $i => $gallery_id ) {
                            $values[ '{product_gallery_' . ( $i + 1 ) . '_url}' ] = (string) wp_get_attachment_image_url( $gallery_id, 'full' );
                        }
                    }
                }
                $values['{post_content}']       = wpautop( wp_kses_post( do_blocks( strip_shortcodes( (string) $post->post_content ) ) ) );
            }
        }
        if ( ! empty( $context['attachment_id'] ) ) {
            $values['{selected_image_url}'] = (string) wp_get_attachment_url( (int) $context['attachment_id'] );
            $values['{selected_file_url}']  = $values['{selected_image_url}'];
            $values['{attachment_title}']   = get_the_title( (int) $context['attachment_id'] );
            $size                           = wp_get_attachment_metadata( (int) $context['attachment_id'] );
            $values['{selected_image_width}']  = ! empty( $size['width'] ) ? (string) (int) $size['width'] : '';
            $values['{selected_image_height}'] = ! empty( $size['height'] ) ? (string) (int) $size['height'] : '';
        }
        foreach ( array_keys( self::supported( $context ) ) as $token ) {
            if ( ! isset( $values[ $token ] ) ) {
                $values[ $token ] = '';
            }
        }
        return $values;
    }

    /** Fills tokens into a template. Values are escaped for HTML. */
    public static function expand( $template, array $context = array() ) {
        $raw    = self::values( $context );
        $values = array_map( 'esc_html', $raw );
        $values['{post_content}'] = $raw['{post_content}']; // already cleaned HTML
        // URLs inside src/href/url() must not be HTML-escaped twice; they are plain addresses.
        foreach ( array_keys( $raw ) as $token ) {
            if ( '_url}' === substr( $token, -5 ) ) {
                $values[ $token ] = esc_url_raw( $raw[ $token ] ); // an address is not escaped as text
            }
        }
        // a gallery image the product does not have is an empty address, not the words of the variable
        return preg_replace( '/\{product_gallery_[1-9][0-9]*_url\}/', '', strtr( (string) $template, $values ) );
    }

    /** What a variable is about: the site (always there), a post or page, a product, or a media file. */
    private static function scope_of( $token ) {
        if ( 0 === strpos( $token, '{product_' ) ) {
            return 'product';
        }
        if ( in_array( $token, array( '{selected_image_url}', '{selected_file_url}', '{attachment_title}', '{selected_image_width}', '{selected_image_height}' ), true ) ) {
            return 'media';
        }
        if ( in_array( $token, array( '{post_title}', '{post_excerpt}', '{post_content}', '{post_url}', '{author_name}', '{date}', '{post_categories}', '{post_tags}', '{featured_image_url}' ), true ) ) {
            return 'post';
        }
        return 'site';
    }

    /** What a post must have for a variable to mean something. */
    const NEEDS = array(
        '{post_excerpt}'       => 'excerpt',
        '{post_categories}'    => 'tax:category',
        '{post_tags}'          => 'tax:post_tag',
        '{featured_image_url}' => 'featured',
        '{selected_image_url}' => 'image',
        '{selected_image_width}'  => 'image',
        '{selected_image_height}' => 'image',
    );

    /** The groups for the menu in the browser: list of { group, token, label, scope, needs }. The browser shows only the ones that exist for what is open. */
    public static function for_menu() {
        $out = array();
        foreach ( self::groups() as $group => $tokens ) {
            foreach ( $tokens as $token => $label ) {
                $row = array( 'group' => $group, 'token' => $token, 'label' => $label, 'scope' => self::scope_of( $token ) );
                if ( isset( self::NEEDS[ $token ] ) ) {
                    $row['needs'] = self::NEEDS[ $token ];
                }
                $out[] = $row;
            }
        }
        return $out;
    }
}
