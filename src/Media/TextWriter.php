<?php
/**
 * Writes AI text results into WordPress (alt text, caption, title, description, tags, SEO). A person's text is never replaced
 * unless they approved the suggestion; the automatic rules only fill what is empty.
 */

namespace DavixWP\Media;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class TextWriter {

    /**
     * Reduces an AI result to plain, flat text fields the UI can show.
     *
     * @param string $operation
     * @param mixed  $result    The envelope's `result`.
     * @return array<string,mixed>
     */
    /** What the model said, cleaned: no code fences, no quotes around the whole, no leading label. */
    public static function clean_written( $text ) {
        $text = trim( (string) $text );
        $text = preg_replace( '/^```[a-z]*\s*|\s*```$/i', '', $text );
        $text = preg_replace( '/^(?:here(?:\'s| is)[^:\n]*|text|answer|result)\s*:\s*/i', '', $text );
        if ( preg_match( '/^(["\x{201C}\'])(.*)(["\x{201D}\'])$/su', $text, $m ) && false === strpos( $m[2], $m[1] ) ) {
            $text = $m[2];
        }
        return trim( $text );
    }

    public static function normalize( $operation, $result ) {
        if ( ! is_array( $result ) ) {
            return array( 'text' => is_scalar( $result ) ? (string) $result : '' );
        }
        $out = array();
        switch ( $operation ) {
            case 'ai.content.alt-text':
                $out = array(
                    'alt_text'         => isset( $result['alt_text'] ) ? (string) $result['alt_text'] : '',
                    'long_description' => isset( $result['long_description'] ) ? (string) $result['long_description'] : '',
                );
                break;
            case 'ai.content.caption':
                $out = array(
                    'caption'  => isset( $result['caption'] ) ? (string) $result['caption'] : '',
                    'hashtags' => isset( $result['hashtags'] ) ? array_map( 'strval', (array) $result['hashtags'] ) : array(),
                );
                break;
            case 'ai.content.tags':
                $tags = array();
                foreach ( isset( $result['tags'] ) ? (array) $result['tags'] : array() as $t ) {
                    $tags[] = is_array( $t ) && isset( $t['tag'] ) ? (string) $t['tag'] : (string) $t;
                }
                $out = array( 'tags' => $tags );
                break;
            case 'ai.content.seo':
                $out = array(
                    'title'            => isset( $result['title'] ) ? (string) $result['title'] : '',
                    'meta_description' => isset( $result['meta_description'] ) ? (string) $result['meta_description'] : '',
                    'keywords'         => isset( $result['keywords'] ) ? array_map( 'strval', (array) $result['keywords'] ) : array(),
                    'slug'             => isset( $result['slug'] ) ? (string) $result['slug'] : '',
                );
                break;
            case 'ai.content.title':
                $out = array(
                    'title'        => isset( $result['title'] ) ? (string) $result['title'] : '',
                    'alternatives' => isset( $result['alternatives'] ) ? array_map( 'strval', (array) $result['alternatives'] ) : array(),
                );
                break;
            case 'ai.content.social-post':
                $out = array(
                    'post_text' => isset( $result['post_text'] ) ? (string) $result['post_text'] : '',
                    'hashtags'  => isset( $result['hashtags'] ) ? array_map( 'strval', (array) $result['hashtags'] ) : array(),
                );
                break;
            case 'ai.content.product-description':
                $out = array(
                    'name'              => isset( $result['name'] ) ? (string) $result['name'] : '',
                    'short_description' => isset( $result['short_description'] ) ? (string) $result['short_description'] : '',
                    'long_description'  => isset( $result['long_description'] ) ? (string) $result['long_description'] : '',
                    'features'          => isset( $result['features'] ) ? array_map( 'strval', (array) $result['features'] ) : array(),
                );
                break;
            case 'ai.documents.summarize':
                $out = array(
                    'summary'    => isset( $result['summary'] ) ? (string) $result['summary'] : '',
                    'key_points' => isset( $result['key_points'] ) ? array_map( 'strval', (array) $result['key_points'] ) : array(),
                );
                break;
            case 'ai.documents.translate':
                $out = array(
                    'translated_text'          => isset( $result['translated_text'] ) ? (string) $result['translated_text'] : '',
                    'detected_source_language' => isset( $result['detected_source_language'] ) ? (string) $result['detected_source_language'] : '',
                );
                break;
            case 'ai.documents.classify':
                $labels = isset( $result['label'] ) ? array( (string) $result['label'] ) : array();
                foreach ( isset( $result['alternatives'] ) ? (array) $result['alternatives'] : array() as $alt ) {
                    if ( is_array( $alt ) && isset( $alt['label'] ) && isset( $alt['confidence'] ) && (float) $alt['confidence'] >= 0.5 ) {
                        $labels[] = (string) $alt['label'];
                    }
                }
                $out = array( 'categories' => array_slice( array_values( array_unique( array_filter( $labels ) ) ), 0, 3 ) );
                break;
            case 'ai.write':
                $message = isset( $result['message']['content'] ) ? $result['message']['content'] : ( isset( $result['text'] ) ? $result['text'] : '' );
                $out     = array( 'written_text' => self::clean_written( $message ) );
                break;
            case 'ai.documents.rewrite':
                $out = array( 'rewritten_text' => isset( $result['rewritten_text'] ) ? (string) $result['rewritten_text'] : '' );
                break;
            case 'ai.documents.keywords':
                $words = array();
                foreach ( isset( $result['keywords'] ) ? (array) $result['keywords'] : array() as $k ) {
                    $words[] = is_array( $k ) && isset( $k['keyword'] ) ? (string) $k['keyword'] : (string) $k;
                }
                $out = array( 'keywords' => array_values( array_filter( $words ) ) );
                break;
            case 'ai.documents.extract':
                $lines = array();
                foreach ( isset( $result['fields'] ) ? (array) $result['fields'] : array() as $f ) {
                    if ( is_array( $f ) && isset( $f['name'] ) && isset( $f['value'] ) && '' !== trim( (string) $f['value'] ) ) {
                        $lines[] = trim( (string) $f['name'] ) . ': ' . trim( (string) $f['value'] );
                    }
                }
                $out = array( 'attributes' => implode( "\n", $lines ) );
                break;
            case 'ai.content.document-description':
                $out = array(
                    'description' => isset( $result['description'] ) ? (string) $result['description'] : '',
                    'one_liner'   => isset( $result['one_liner'] ) ? (string) $result['one_liner'] : '',
                );
                break;
            case 'ai.ocr.text':
                $out = array( 'ocr_text' => isset( $result['text'] ) ? trim( (string) $result['text'] ) : '' );
                break;
            case 'ai.documents.correct':
                $out = array(
                    'corrected_text' => isset( $result['corrected_text'] ) ? (string) $result['corrected_text'] : '',
                    'corrections'    => isset( $result['corrections'] ) ? (array) $result['corrections'] : array(),
                );
                break;
            case 'ai.images.moderate':
                $out = array(
                    'safe'       => ! empty( $result['safe'] ),
                    'summary'    => isset( $result['summary'] ) ? (string) $result['summary'] : '',
                    'categories' => isset( $result['categories'] ) ? (array) $result['categories'] : array(),
                );
                break;
            default:
                $out = $result;
        }
        return $out;
    }

    /**
     * Applies normalized text to an attachment.
     *
     * @param string $operation
     * @param int    $attachment_id
     * @param array  $text      Normalized text.
     * @param bool   $overwrite True when the person approved this text: it replaces what is there. Otherwise only empty fields are filled.
     * @return array{applied:array<string,mixed>}
     */
    public static function apply( $operation, $attachment_id, array $text, $overwrite = false ) {
        $result = array( 'applied' => array() );
        if ( ! $attachment_id ) {
            return $result;
        }
        $post = get_post( $attachment_id );
        if ( ! $post ) {
            return $result;
        }
        // what is there now is kept for a while, so the change can be undone from History
        Recovery::keep_text( $attachment_id );

        switch ( $operation ) {
            case 'ai.content.alt-text':
                $current = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
                if ( '' !== $text['alt_text'] && ( $overwrite || '' === $current ) ) {
                    update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $text['alt_text'] ) );
                    $result['applied']['alt'] = $text['alt_text'];
                }
                if ( ! empty( $text['long_description'] ) && ( $overwrite || '' === trim( $post->post_content ) ) ) {
                    wp_update_post( array( 'ID' => $attachment_id, 'post_content' => wp_kses_post( $text['long_description'] ) ) );
                    $result['applied']['description'] = $text['long_description'];
                }
                break;
            case 'ai.content.caption':
                if ( '' !== $text['caption'] && ( $overwrite || '' === trim( $post->post_excerpt ) ) ) {
                    wp_update_post( array( 'ID' => $attachment_id, 'post_excerpt' => sanitize_text_field( $text['caption'] ) ) );
                    $result['applied']['caption'] = $text['caption'];
                }
                break;
            case 'ai.content.title':
                if ( '' !== $text['title'] && ( $overwrite || self::has_file_name_title( $post, $attachment_id ) ) ) {
                    wp_update_post( array( 'ID' => $attachment_id, 'post_title' => sanitize_text_field( $text['title'] ) ) );
                    $result['applied']['title'] = $text['title'];
                }
                break;
            case 'ai.content.tags':
                if ( ! empty( $text['tags'] ) && ( $overwrite || ! get_post_meta( $attachment_id, '_davix_h2i_tags', true ) ) ) {
                    update_post_meta( $attachment_id, '_davix_h2i_tags', array_map( 'sanitize_text_field', $text['tags'] ) );
                    $result['applied']['tags'] = $text['tags'];
                }
                break;
            case 'ai.content.seo':
                if ( $overwrite || ! get_post_meta( $attachment_id, '_davix_h2i_seo', true ) ) {
                    update_post_meta( $attachment_id, '_davix_h2i_seo', $text );
                    $result['applied']['seo'] = true;
                }
                break;
            case 'ai.documents.summarize':
                if ( '' !== $text['summary'] && ( $overwrite || ! get_post_meta( $attachment_id, '_davix_h2i_summary', true ) ) ) {
                    update_post_meta( $attachment_id, '_davix_h2i_summary', array( 'summary' => $text['summary'], 'key_points' => $text['key_points'] ) );
                    $result['applied']['summary'] = $text['summary'];
                    if ( $overwrite || '' === trim( $post->post_content ) ) {
                        wp_update_post( array( 'ID' => $attachment_id, 'post_content' => wp_kses_post( $text['summary'] ) ) );
                    }
                }
                break;
            case 'ai.ocr.text':
                if ( '' !== $text['ocr_text'] && ( $overwrite || '' === trim( $post->post_content ) ) ) {
                    wp_update_post( array( 'ID' => $attachment_id, 'post_content' => wp_kses_post( $text['ocr_text'] ) ) );
                    $result['applied']['description'] = $text['ocr_text'];
                }
                break;
            case 'ai.images.moderate':
                update_post_meta( $attachment_id, '_davix_h2i_flags', array( 'safe' => ! empty( $text['safe'] ), 'summary' => $text['summary'], 'time' => time() ) );
                $result['applied']['flags'] = true;
                break;
            default:
                break;
        }
        return $result;
    }

    /** What the file holds now, by the names of the text a result has (what the review shows next to each suggestion). */
    public static function current( $operation, $attachment_id ) {
        $post = get_post( $attachment_id );
        if ( ! $post ) {
            return array();
        }
        switch ( $operation ) {
            case 'ai.content.alt-text':
                return array( 'alt_text' => (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ), 'long_description' => (string) $post->post_content );
            case 'ai.content.caption':
                return array( 'caption' => (string) $post->post_excerpt );
            case 'ai.content.title':
                return array( 'title' => (string) $post->post_title );
            case 'ai.content.tags':
                return array( 'tags' => implode( ', ', array_map( 'strval', (array) get_post_meta( $attachment_id, '_davix_h2i_tags', true ) ) ) );
            case 'ai.content.seo':
                $seo = get_post_meta( $attachment_id, '_davix_h2i_seo', true );
                return is_array( $seo ) ? array_map( function ( $v ) {
                    return is_array( $v ) ? implode( ', ', array_map( 'strval', $v ) ) : (string) $v;
                }, $seo ) : array();
            case 'ai.documents.summarize':
                $s = get_post_meta( $attachment_id, '_davix_h2i_summary', true );
                return array( 'summary' => is_array( $s ) && isset( $s['summary'] ) ? (string) $s['summary'] : '' );
            default:
                return array();
        }
    }

    /** What a file holds now in the fields an operation writes, by the same names as `apply()` reports them. */
    public static function snapshot( $operation, $attachment_id ) {
        $post = get_post( $attachment_id );
        if ( ! $post ) {
            return array();
        }
        switch ( $operation ) {
            case 'ai.content.alt-text':
                return array( 'alt' => (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ), 'description' => (string) $post->post_content );
            case 'ai.content.caption':
                return array( 'caption' => (string) $post->post_excerpt );
            case 'ai.content.title':
                return array( 'title' => (string) $post->post_title );
            case 'ai.ocr.text':
                return array( 'description' => (string) $post->post_content );
            case 'ai.content.tags':
                return array( 'tags' => (array) get_post_meta( $attachment_id, '_davix_h2i_tags', true ) );
            case 'ai.content.seo':
                return array( 'seo' => get_post_meta( $attachment_id, '_davix_h2i_seo', true ) );
            case 'ai.documents.summarize':
                $s = get_post_meta( $attachment_id, '_davix_h2i_summary', true );
                return array( 'summary' => is_array( $s ) && isset( $s['summary'] ) ? (string) $s['summary'] : '' );
            default:
                return array();
        }
    }

    /**
     * What changed, field by field, and whether it really holds what was meant to be written.
     *
     * @param array $before  snapshot() before the write
     * @param array $after   snapshot() after the write
     * @param array $applied what apply() said it wrote (field => the value it meant)
     * @return array[] field, before, after, ok
     */
    public static function changes( array $before, array $after, array $applied ) {
        $plain = function ( $v ) {
            return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( is_array( $v ) ? implode( ', ', array_map( 'strval', $v ) ) : (string) $v ) ) );
        };
        $rows = array();
        foreach ( $applied as $field => $meant ) {
            $now  = isset( $after[ $field ] ) ? $after[ $field ] : '';
            $rows[] = array(
                'field'  => $field,
                'before' => $plain( isset( $before[ $field ] ) ? $before[ $field ] : '' ),
                'after'  => $plain( $now ),
                'ok'     => is_bool( $meant ) ? ! empty( $now ) : $plain( $now ) === $plain( sanitize_text_field( is_array( $meant ) ? implode( ', ', $meant ) : (string) $meant ) ) || $plain( $now ) === $plain( $meant ),
            );
        }
        return $rows;
    }

    /** An uploaded file's title is its file name until someone writes a better one: that counts as empty. */
    private static function has_file_name_title( $post, $attachment_id ) {
        $file = get_attached_file( $attachment_id );
        $base = $file ? pathinfo( $file, PATHINFO_FILENAME ) : '';
        return '' === trim( $post->post_title ) || sanitize_title( $post->post_title ) === sanitize_title( $base );
    }

    /** Applies a suggestion the person approved: it replaces what is there. */
    public static function apply_approved( $operation, $attachment_id, array $text ) {
        return self::apply( $operation, $attachment_id, $text, true );
    }
}
