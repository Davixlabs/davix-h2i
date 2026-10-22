<?php

namespace DavixWP\Modules\Widgets\Types;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** An image the AI makes from a description. */
final class AiImageType extends BaseType {

    public function id() {
        return 'ai-image';
    }

    public function label() {
        return __( 'AI image', 'davix-h2i' );
    }

    public function description() {
        return __( 'An image the AI makes from your description. Choose the one you like.', 'davix-h2i' );
    }

    public function icon() {
        return 'dashicons-format-image';
    }

    public function operation() {
        return 'widget.ai-image';
    }

    public function fields() {
        $c = __( 'Image', 'davix-h2i' );
        $d = __( 'Display', 'davix-h2i' );
        return array(
            array( 'name' => 'prompt', 'label' => __( 'Describe the image', 'davix-h2i' ), 'type' => 'textarea', 'default' => '', 'group' => $c, 'rows' => 4, 'max_length' => 3000, 'placeholder' => __( 'A red barn beside a quiet lake at sunrise, soft light', 'davix-h2i' ) ),
            array( 'name' => 'style', 'label' => __( 'Style (optional)', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'placeholder' => __( 'photograph, watercolor, flat illustration ...', 'davix-h2i' ) ),
            array( 'name' => 'negative', 'label' => __( 'Leave out (optional)', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $c, 'placeholder' => __( 'text, people, blur', 'davix-h2i' ) ),
            array( 'name' => 'aspect_ratio', 'label' => __( 'Shape', 'davix-h2i' ), 'type' => 'select', 'default' => '16:9', 'group' => $c, 'options' => array(
                '1:1' => __( 'Square 1:1', 'davix-h2i' ), '16:9' => __( 'Wide 16:9', 'davix-h2i' ), '9:16' => __( 'Tall 9:16', 'davix-h2i' ), '4:3' => '4:3', '3:4' => '3:4', '3:2' => '3:2', '2:3' => '2:3', '21:9' => __( 'Cinema 21:9', 'davix-h2i' ),
            ) ),
            array( 'name' => 'size', 'label' => __( 'Quality', 'davix-h2i' ), 'type' => 'select', 'default' => '1K', 'group' => $c, 'options' => array( '512' => __( 'Small (512)', 'davix-h2i' ), '1K' => __( 'Standard (1K)', 'davix-h2i' ), '2K' => __( 'Large (2K)', 'davix-h2i' ) ) ),
            array( 'name' => 'format', 'label' => __( 'File type', 'davix-h2i' ), 'type' => 'select', 'default' => 'webp', 'group' => $c, 'options' => array( 'webp' => 'WebP', 'jpeg' => 'JPEG', 'png' => 'PNG' ) ),
            array( 'name' => 'count', 'label' => __( 'How many to make', 'davix-h2i' ), 'type' => 'number', 'default' => 1, 'min' => 1, 'max' => 4, 'group' => $c, 'help' => __( 'Each image costs one call of your plan. You choose which one the page uses.', 'davix-h2i' ) ),

            array( 'name' => 'align', 'label' => __( 'Alignment', 'davix-h2i' ), 'type' => 'select', 'default' => 'center', 'group' => $d, 'gen' => false, 'options' => array( 'left' => __( 'Left', 'davix-h2i' ), 'center' => __( 'Centre', 'davix-h2i' ), 'right' => __( 'Right', 'davix-h2i' ) ) ),
            array( 'name' => 'display_width', 'label' => __( 'Largest width on the page (px, 0 = full width)', 'davix-h2i' ), 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 3000, 'group' => $d, 'gen' => false ),
            array( 'name' => 'caption', 'label' => __( 'Caption', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $d, 'gen' => false ),
            array( 'name' => 'alt', 'label' => __( 'Alternative text', 'davix-h2i' ), 'type' => 'text', 'default' => '', 'group' => $d, 'gen' => false, 'placeholder' => __( 'Defaults to your description', 'davix-h2i' ) ),
        );
    }

    public function count( array $s ) {
        return max( 1, (int) $s['count'] );
    }

    public function params( array $s, array $ctx ) {
        if ( '' === trim( $s['prompt'] ) ) {
            return new \WP_Error( 'davix_h2i_widget', __( 'Describe the image you want first.', 'davix-h2i' ) );
        }
        $p = array(
            'instructions'  => $s['prompt'],
            'n'             => $this->count( $s ),
            'aspect_ratio'  => $s['aspect_ratio'],
            'size'          => $s['size'],
            'output_format' => $s['format'],
        );
        if ( '' !== $s['style'] ) {
            $p['style'] = $s['style'];
        }
        if ( '' !== $s['negative'] ) {
            $p['negative_prompt'] = $s['negative'];
        }
        return $p;
    }

    public function filename( array $s ) {
        $words = array_slice( preg_split( '/\s+/', trim( preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $s['prompt'] ) ) ), 0, 5 );
        return 'ai-' . sanitize_title( implode( ' ', $words ) );
    }

    public function default_alt( array $s ) {
        return $s['prompt'];
    }
}
