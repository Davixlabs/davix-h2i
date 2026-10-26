<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The body text of a post or page, as the words of its paragraphs and headings, one after the other, and a way to put new words back in the same places.
 * Everything that is not a paragraph or a heading (pictures, columns, buttons, galleries, embeds) is left exactly as it is, so the layout stays.
 * Words are put back only when there are as many paragraphs as there were; otherwise nothing is changed.
 */
final class Body {

    const BLOCKS = array( 'core/paragraph', 'core/heading' );

    /** @return string[] the plain text of each paragraph and heading, in reading order */
    public static function units( $content ) {
        $out = array();
        foreach ( self::collect( (string) $content ) as $u ) {
            $out[] = $u['text'];
        }
        return $out;
    }

    /** The body as one text (paragraphs separated by a blank line): what the writing actions work from. */
    public static function text( $content ) {
        return implode( "\n\n", self::units( $content ) );
    }

    /**
     * @param string $content the post content
     * @param string $text    new words, paragraphs separated by a blank line
     * @return string|null the new post content, or null when the number of paragraphs differs
     */
    public static function replace( $content, $text ) {
        $content = (string) $content;
        $parts   = preg_split( '/\R{2,}/', trim( (string) $text ) );
        $parts   = false === $parts ? array() : array_values( array_map( 'trim', $parts ) );
        if ( has_blocks( $content ) ) {
            $blocks = parse_blocks( $content );
            $refs   = array();
            self::refs( $blocks, $refs );
            if ( count( $refs ) !== count( $parts ) ) {
                return null;
            }
            foreach ( $refs as $i => &$block ) {
                $block['innerHTML']       = self::inner( (string) $block['innerHTML'], $parts[ $i ] );
                $block['innerContent']    = array( $block['innerHTML'] );
            }
            unset( $block );
            return serialize_blocks( $blocks );
        }
        // an ordinary text without blocks: paragraphs are split by blank lines
        $chunks = preg_split( '/(\R{2,})/', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
        $slots  = array();
        foreach ( $chunks as $i => $chunk ) {
            if ( 0 === $i % 2 && self::is_words( $chunk ) ) {
                $slots[] = $i;
            }
        }
        if ( count( $slots ) !== count( $parts ) ) {
            return null;
        }
        foreach ( $slots as $n => $i ) {
            $chunks[ $i ] = self::inner( $chunks[ $i ], $parts[ $n ] );
        }
        return implode( '', $chunks );
    }

    /** @return array[] text, for each paragraph or heading */
    private static function collect( $content ) {
        $out = array();
        if ( has_blocks( $content ) ) {
            $blocks = parse_blocks( $content );
            $refs   = array();
            self::refs( $blocks, $refs );
            foreach ( $refs as $block ) {
                $out[] = array( 'text' => self::plain( (string) $block['innerHTML'] ) );
            }
            return $out;
        }
        foreach ( preg_split( '/\R{2,}/', $content ) as $chunk ) {
            if ( self::is_words( $chunk ) ) {
                $out[] = array( 'text' => self::plain( $chunk ) );
            }
        }
        return $out;
    }

    /** References to the paragraph and heading blocks that hold words, however deep they are. */
    private static function refs( array &$blocks, array &$refs ) {
        foreach ( $blocks as &$block ) {
            if ( ! empty( $block['innerBlocks'] ) ) {
                self::refs( $block['innerBlocks'], $refs );
            }
            if ( isset( $block['blockName'] ) && in_array( $block['blockName'], self::BLOCKS, true ) && '' !== self::plain( (string) $block['innerHTML'] ) ) {
                $refs[] = &$block;
            }
        }
        unset( $block );
    }

    /** Whether a piece of an ordinary text is words (not a picture, a list, a table or a block of markup). */
    private static function is_words( $chunk ) {
        $chunk = trim( (string) $chunk );
        if ( '' === self::plain( $chunk ) ) {
            return false;
        }
        return ! preg_match( '/^<(?:ul|ol|table|figure|img|div|iframe|blockquote|pre|!--)/i', $chunk );
    }

    private static function plain( $html ) {
        return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
    }

    /** The same piece of markup with new words inside its paragraph or heading tag. */
    private static function inner( $html, $words ) {
        $safe = esc_html( $words );
        if ( preg_match( '/^(\s*<(p|h[1-6])\b[^>]*>)(.*)(<\/\2>\s*)$/is', $html, $m ) ) {
            return $m[1] . $safe . $m[4];
        }
        return $safe;
    }
}
