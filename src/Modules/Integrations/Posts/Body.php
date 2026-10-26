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
                $out[] = array( 'text' => self::marked( (string) $block['innerHTML'] ) );
            }
            return $out;
        }
        foreach ( preg_split( '/\R{2,}/', $content ) as $chunk ) {
            if ( self::is_words( $chunk ) ) {
                $out[] = array( 'text' => self::marked( $chunk ) );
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

    /** The inline tags that are kept (a link, bold, italic ...): in the text they are marks like [[1]]word[[/1]], so the words can be written again and the tags put back. */
    const INLINE = 'a|strong|b|em|i|u|s|del|ins|mark|code|sub|sup|small|span|kbd|abbr|cite|q';

    /**
     * The inline tags of a piece of markup, in order: kind (open, close, br, or drop for a tag with no partner), number, the tag as it was, where it is, how long.
     *
     * @return array[]
     */
    private static function scan( $html ) {
        $out   = array();
        $stack = array();
        $n     = 0;
        preg_match_all( '/<(\/?)(' . self::INLINE . ')\b[^>]*>|<br\s*\/?>/i', $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
        foreach ( $m as $hit ) {
            $tag = $hit[0][0];
            $row = array( 'kind' => 'br', 'id' => 0, 'tag' => $tag, 'pos' => $hit[0][1], 'len' => strlen( $tag ) );
            if ( 0 !== stripos( $tag, '<br' ) ) {
                if ( '' !== $hit[1][0] ) {
                    $open = array_pop( $stack );
                    if ( null === $open ) {
                        $row['kind'] = 'drop';
                    } else {
                        $row['kind'] = 'close';
                        $row['id']   = $open;
                        $row['tag']  = '</' . strtolower( $hit[2][0] ) . '>';
                    }
                } else {
                    $n++;
                    $stack[]    = $n;
                    $row['kind'] = 'open';
                    $row['id']   = $n;
                }
            }
            $out[] = $row;
        }
        // an opening tag that was never closed is not a mark
        foreach ( $out as $i => $row ) {
            if ( 'open' === $row['kind'] && in_array( $row['id'], $stack, true ) ) {
                $out[ $i ]['kind'] = 'drop';
            }
        }
        // closes of a dropped open (cannot happen once the stack is balanced) stay as they are
        return $out;
    }

    private static function mark_of( $row ) {
        return 'br' === $row['kind'] ? 'br' : ( 'close' === $row['kind'] ? '/' . $row['id'] : (string) $row['id'] );
    }

    /** The words of a paragraph with its inline tags as marks. */
    private static function marked( $html ) {
        $rows = self::scan( $html );
        if ( ! $rows ) {
            return self::plain( $html );
        }
        $text = '';
        $at   = 0;
        foreach ( $rows as $row ) {
            $text .= substr( $html, $at, $row['pos'] - $at );
            $text .= 'drop' === $row['kind'] ? '' : "\x01" . self::mark_of( $row ) . "\x02";
            $at    = $row['pos'] + $row['len'];
        }
        $text .= substr( $html, $at );
        return preg_replace( '/\x01(\/?\w+)\x02/', '[[$1]]', self::plain( $text ) );
    }

    /** The same piece of markup with new words inside its paragraph or heading tag. */
    private static function inner( $html, $words ) {
        $wrap = array( '', '' );
        $in   = $html;
        if ( preg_match( '/^(\s*<(p|h[1-6])\b[^>]*>)(.*)(<\/\2>\s*)$/is', $html, $m ) ) {
            $wrap = array( $m[1], $m[4] );
            $in   = $m[3];
        }
        return $wrap[0] . self::words( $in, $words ) . $wrap[1];
    }

    /** New words as markup: the marks go back to the tags they were made from, when they are all there; otherwise the words are plain. */
    private static function words( $original, $words ) {
        $by   = array();
        $want = array();
        foreach ( self::scan( $original ) as $row ) {
            if ( 'drop' !== $row['kind'] ) {
                $by[ self::mark_of( $row ) ] = $row['tag'];
                $want[]                      = self::mark_of( $row );
            }
        }
        $pieces = preg_split( '/(\[\[\/?(?:\d+|br)\]\])/', (string) $words, -1, PREG_SPLIT_DELIM_CAPTURE );
        $marks  = array();
        foreach ( $pieces as $piece ) {
            if ( preg_match( '/^\[\[(\/?(?:\d+|br))\]\]$/', $piece, $mm ) ) {
                $marks[] = $mm[1];
            }
        }
        $a = $marks;
        $b = $want;
        sort( $a );
        sort( $b );
        $ok = $a === $b;
        if ( $ok ) {
            // every tag opens before it closes
            $seen = array();
            foreach ( $marks as $mk ) {
                if ( '/' === $mk[0] && empty( $seen[ substr( $mk, 1 ) ] ) ) {
                    $ok = false;
                }
                $seen[ $mk ] = true;
            }
        }
        $html = '';
        foreach ( $pieces as $piece ) {
            if ( preg_match( '/^\[\[(\/?(?:\d+|br))\]\]$/', $piece, $mm ) ) {
                $html .= $ok ? $by[ $mm[1] ] : '';
            } else {
                $html .= esc_html( $piece );
            }
        }
        return $html;
    }
}
