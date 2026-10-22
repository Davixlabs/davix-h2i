<?php

namespace DavixWP\Modules\Integrations\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Puts the AI's SEO title, description and keywords into the SEO plugin the site uses (Yoast, Rank Math or Davix SEO). */
final class Seo {

    /** @return array|null id, label, title, description, keywords (meta keys; keywords_join: how several are stored) */
    public static function detect() {
        if ( class_exists( 'Davix_SEO_Plugin' ) ) {
            return array( 'id' => 'davix-seo', 'label' => 'Davix SEO', 'title' => '_davix_seo_title', 'description' => '_davix_seo_description', 'keywords' => '_davix_seo_keyword', 'keywords_max' => 1 );
        }
        if ( defined( 'WPSEO_VERSION' ) ) {
            return array( 'id' => 'yoast', 'label' => 'Yoast SEO', 'title' => '_yoast_wpseo_title', 'description' => '_yoast_wpseo_metadesc', 'keywords' => '_yoast_wpseo_focuskw', 'keywords_max' => 1 );
        }
        if ( defined( 'RANK_MATH_VERSION' ) ) {
            return array( 'id' => 'rank-math', 'label' => 'Rank Math', 'title' => 'rank_math_title', 'description' => 'rank_math_description', 'keywords' => 'rank_math_focus_keyword', 'keywords_max' => 3 );
        }
        return null;
    }

    public static function js_config( $config ) {
        $seo = self::detect();
        $config['seo'] = $seo ? array( 'id' => $seo['id'], 'label' => $seo['label'] ) : null;
        return $config;
    }

    /**
     * @param array $v title, description, keywords (list or comma text)
     * @return array|\WP_Error what was saved
     */
    public static function apply( $post_id, array $v ) {
        $seo = self::detect();
        if ( ! $seo ) {
            return new \WP_Error( 'davix_h2i_seo', __( 'No supported SEO plugin is active (Yoast SEO, Rank Math or Davix SEO).', 'davix-h2i' ), array( 'status' => 400 ) );
        }
        $saved = array();
        if ( isset( $v['title'] ) && '' !== trim( (string) $v['title'] ) ) {
            update_post_meta( $post_id, $seo['title'], sanitize_text_field( (string) $v['title'] ) );
            $saved['title'] = true;
        }
        if ( isset( $v['description'] ) && '' !== trim( (string) $v['description'] ) ) {
            update_post_meta( $post_id, $seo['description'], sanitize_textarea_field( (string) $v['description'] ) );
            $saved['description'] = true;
        }
        if ( ! empty( $v['keywords'] ) ) {
            $list = is_array( $v['keywords'] ) ? $v['keywords'] : explode( ',', (string) $v['keywords'] );
            $list = array_slice( array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'trim', array_map( 'strval', $list ) ) ) ) ), 0, $seo['keywords_max'] );
            if ( $list ) {
                update_post_meta( $post_id, $seo['keywords'], implode( ',', $list ) );
                $saved['keywords'] = true;
            }
        }
        return array( 'plugin' => $seo['label'], 'saved' => $saved );
    }
}
