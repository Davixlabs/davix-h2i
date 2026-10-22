<?php

namespace DavixWP\Modules\Widgets\Types;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * A "Download PDF" button. Two ways to work: the editor makes the PDF once (Generate) and the button hands out that file, or the PDF is made when a
 * visitor presses the button (live; the answer is kept for a while so the same PDF is not paid for again and again).
 */
final class PdfType extends BaseType {

    /** Set while a PDF of a page is being made: widgets inside the page must not draw a button into the PDF itself. */
    public static $making = false;

    public function id() {
        return 'pdf';
    }

    public function label() {
        return __( 'PDF button', 'davix-h2i' );
    }

    public function description() {
        return __( 'A button that downloads this page (or any address) as a PDF.', 'davix-h2i' );
    }

    public function icon() {
        return 'dashicons-media-document';
    }

    public function operation() {
        return 'widget.pdf';
    }

    public function fields() {
        $c = __( 'PDF', 'davix-h2i' );
        $m = __( 'When it is made', 'davix-h2i' );
        $b = __( 'Button', 'davix-h2i' );
        return array(
            array( 'name' => 'source', 'label' => __( 'What becomes the PDF', 'davix-h2i' ), 'type' => 'select', 'default' => 'content', 'group' => $c, 'options' => array(
                'content' => __( 'The text and images of this page', 'davix-h2i' ),
                'page'    => __( 'This page as visitors see it (needs the page to be published)', 'davix-h2i' ),
                'url'     => __( 'Another public address', 'davix-h2i' ),
            ), 'help' => __( 'The first works for drafts too. The second keeps your theme\'s look.', 'davix-h2i' ) ),
            array( 'name' => 'url', 'label' => __( 'Address', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'placeholder' => 'https://example.com/page', 'requires' => array( 'source' => array( 'url' ) ) ),
            array( 'name' => 'paper', 'label' => __( 'Paper', 'davix-h2i' ), 'type' => 'select', 'default' => 'A4', 'group' => $c, 'options' => array( 'A4' => 'A4', 'Letter' => 'Letter', 'A5' => 'A5', 'A3' => 'A3', 'Legal' => 'Legal' ) ),
            array( 'name' => 'landscape', 'label' => __( 'Landscape', 'davix-h2i' ), 'type' => 'switch', 'default' => false, 'group' => $c ),
            array( 'name' => 'margin', 'label' => __( 'Page margin (px)', 'davix-h2i' ), 'type' => 'number', 'default' => 40, 'min' => 0, 'max' => 300, 'group' => $c ),
            array( 'name' => 'background', 'label' => __( 'Print colours and backgrounds', 'davix-h2i' ), 'type' => 'switch', 'default' => true, 'group' => $c ),
            array( 'name' => 'bookmarks', 'label' => __( 'Bookmarks from the headings', 'davix-h2i' ), 'type' => 'switch', 'default' => true, 'group' => $c ),

            array( 'name' => 'mode', 'label' => __( 'The PDF is made', 'davix-h2i' ), 'type' => 'select', 'default' => 'stored', 'group' => $m, 'gen' => false, 'options' => array(
                'stored' => __( 'Once, by you (press Generate). Visitors get that file.', 'davix-h2i' ),
                'live'   => __( 'When a visitor presses the button', 'davix-h2i' ),
            ), 'help' => __( 'Once is free for visitors and never surprises your plan. Live is always fresh but uses your plan when a new PDF is needed.', 'davix-h2i' ) ),
            array( 'name' => 'keep', 'label' => __( 'A live PDF is reused', 'davix-h2i' ), 'type' => 'select', 'default' => 'update', 'group' => $m, 'gen' => false, 'options' => array(
                'update' => __( 'Until the page is changed', 'davix-h2i' ),
                'day'    => __( 'For 24 hours', 'davix-h2i' ),
                'never'  => __( 'Never: make a new one every time', 'davix-h2i' ),
            ), 'requires' => array( 'mode' => array( 'live' ) ), 'help' => __( 'Reusing it means many visitors cost one call, not many.', 'davix-h2i' ) ),

            array( 'name' => 'label', 'label' => __( 'Button text', 'davix-h2i' ), 'type' => 'text', 'default' => __( 'Download PDF', 'davix-h2i' ), 'group' => $b, 'gen' => false ),
            array( 'name' => 'style', 'label' => __( 'Style', 'davix-h2i' ), 'type' => 'select', 'default' => 'solid', 'group' => $b, 'gen' => false, 'options' => array( 'solid' => __( 'Filled', 'davix-h2i' ), 'outline' => __( 'Outline', 'davix-h2i' ), 'link' => __( 'Plain link', 'davix-h2i' ) ) ),
            array( 'name' => 'align', 'label' => __( 'Alignment', 'davix-h2i' ), 'type' => 'select', 'default' => 'left', 'group' => $b, 'gen' => false, 'options' => array( 'left' => __( 'Left', 'davix-h2i' ), 'center' => __( 'Centre', 'davix-h2i' ), 'right' => __( 'Right', 'davix-h2i' ) ) ),
            array( 'name' => 'color', 'label' => __( 'Button colour', 'davix-h2i' ), 'type' => 'color', 'default' => '#ff64b4', 'group' => $b, 'gen' => false ),
            array( 'name' => 'text_color', 'label' => __( 'Text colour', 'davix-h2i' ), 'type' => 'color', 'default' => '#0b0d10', 'group' => $b, 'gen' => false ),
            array( 'name' => 'icon', 'label' => __( 'Show a download icon', 'davix-h2i' ), 'type' => 'switch', 'default' => true, 'group' => $b, 'gen' => false ),
            array( 'name' => 'filename', 'label' => __( 'File name of the download', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $b, 'gen' => false, 'placeholder' => __( 'The title of the page', 'davix-h2i' ) ),
        );
    }

    public function version( array $s, array $ctx ) {
        $post = ! empty( $ctx['post_id'] ) ? get_post( (int) $ctx['post_id'] ) : null;
        return $post && 'url' !== $s['source'] ? array( 'modified' => $post->post_modified_gmt, 'title' => $post->post_title ) : array();
    }

    /** The page as a small, self-contained HTML document: its title, text and images. */
    public static function document( $post ) {
        self::$making = true;
        try {
            $content = apply_filters( 'the_content', $post->post_content );
        } finally {
            self::$making = false;
        }
        $title = get_the_title( $post );
        return '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="utf-8"><base href="' . esc_url( home_url( '/' ) ) . '"><title>' . esc_html( $title ) . '</title>'
            . '<style>body{font:16px/1.65 Georgia,serif;color:#111;margin:0}h1,h2,h3,h4{font-family:Arial,Helvetica,sans-serif;line-height:1.25}img,video,iframe{max-width:100%;height:auto}figure{margin:1em 0}'
            . 'figcaption{font-size:.85em;color:#555}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:6px}a{color:#0b5fff}blockquote{border-left:3px solid #ccc;margin:1em 0;padding-left:1em;color:#444}</style></head>'
            . '<body><h1>' . esc_html( $title ) . '</h1>' . $content . '</body></html>';
    }

    public function params( array $s, array $ctx ) {
        $post = ! empty( $ctx['post_id'] ) ? get_post( (int) $ctx['post_id'] ) : null;
        $p    = array(
            'format'          => $s['paper'],
            'landscape'       => (bool) $s['landscape'],
            'margin'          => (int) $s['margin'],
            'printBackground' => (bool) $s['background'],
            'printMode'       => true,
            'outline'         => (bool) $s['bookmarks'],
        );
        if ( 'url' === $s['source'] ) {
            $url = esc_url_raw( $s['url'] );
            if ( '' === $url ) {
                return new \WP_Error( 'davix_h2i_widget', __( 'Type the address that should become the PDF.', 'davix-h2i' ) );
            }
            $p['url'] = $url;
            return $p;
        }
        if ( ! $post ) {
            return new \WP_Error( 'davix_h2i_widget', __( 'Save the page first, so there is something to make a PDF of.', 'davix-h2i' ) );
        }
        $p['metadata'] = array( 'title' => get_the_title( $post ) );
        if ( 'page' === $s['source'] ) {
            if ( 'publish' !== $post->post_status || '' !== $post->post_password ) {
                return new \WP_Error( 'davix_h2i_widget', __( 'Publish the page first (and remove its password), or choose "The text and images of this page".', 'davix-h2i' ) );
            }
            $p['url'] = get_permalink( $post );
            return $p;
        }
        $p['html'] = self::document( $post );
        return $p;
    }

    public function filename( array $s ) {
        return 'page-pdf';
    }

    public function default_alt( array $s ) {
        return __( 'PDF', 'davix-h2i' );
    }
}
