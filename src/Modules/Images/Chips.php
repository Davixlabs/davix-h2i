<?php
/**
 * The optimization chips (Smart, Format, Resize, ...) and how a chosen set becomes an API call: one chip uses its own
 * endpoint; two or more become a single images.pipeline call with the steps in order.
 */

namespace DavixWP\Modules\Images;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Chips {

    const FORMATS  = array( 'jpeg' => 'JPEG', 'png' => 'PNG', 'webp' => 'WebP', 'avif' => 'AVIF', 'gif' => 'GIF', 'tiff' => 'TIFF' );
    const POSITION = array( 'center' => 'Center', 'top-left' => 'Top left', 'top-right' => 'Top right', 'bottom-left' => 'Bottom left', 'bottom-right' => 'Bottom right', 'top' => 'Top', 'bottom' => 'Bottom', 'left' => 'Left', 'right' => 'Right' );

    /** @return array<string,array{label:string,fields:array}> */
    public static function definitions() {
        $fit = array( 'fit' => __( 'Fit inside', 'davix-h2i' ), 'cover' => __( 'Fill and crop', 'davix-h2i' ), 'pad' => __( 'Pad to exact size', 'davix-h2i' ), 'force' => __( 'Force exact size', 'davix-h2i' ) );
        return array(
            'smart'      => array(
                'label'  => __( 'Smart Optimization', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'maxSizeKB', 'label' => __( 'Largest size (KB)', 'davix-h2i' ), 'type' => 'number', 'placeholder' => '300' ),
                    array( 'name' => 'colorSpace', 'label' => __( 'Color space', 'davix-h2i' ), 'type' => 'select', 'options' => array( '' => __( 'Automatic', 'davix-h2i' ), 'srgb' => 'sRGB', 'grayscale' => __( 'Grayscale', 'davix-h2i' ) ) ),
                    array( 'name' => 'keepMetadata', 'label' => __( 'Keep metadata', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'progressive', 'label' => __( 'Progressive (JPEG, PNG)', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'lossless', 'label' => __( 'Lossless (WebP, AVIF)', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'effort', 'label' => __( 'Encoder effort', 'davix-h2i' ), 'type' => 'number', 'min' => 0, 'max' => 10, 'placeholder' => '4' ),
                    array( 'name' => 'chromaSubsampling', 'label' => __( 'JPEG chroma subsampling', 'davix-h2i' ), 'type' => 'select', 'options' => array( '' => __( 'Automatic', 'davix-h2i' ), '4:4:4' => '4:4:4', '4:2:0' => '4:2:0' ) ),
                ),
            ),
            'format'     => array(
                'label'  => __( 'Format Conversion', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'format', 'label' => __( 'Format', 'davix-h2i' ), 'type' => 'select', 'options' => self::FORMATS ),
                    array( 'name' => 'quality', 'label' => __( 'Quality (1-100)', 'davix-h2i' ), 'type' => 'number', 'min' => 1, 'max' => 100, 'placeholder' => '82' ),
                    array( 'name' => 'lossless', 'label' => __( 'Lossless (WebP, AVIF)', 'davix-h2i' ), 'type' => 'switch' ),
                ),
            ),
            'resize'     => array(
                'label'  => __( 'Resize', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'width', 'label' => __( 'Width', 'davix-h2i' ), 'type' => 'number', 'min' => 1, 'placeholder' => '1600' ),
                    array( 'name' => 'height', 'label' => __( 'Height', 'davix-h2i' ), 'type' => 'number', 'min' => 1, 'placeholder' => '' ),
                    array( 'name' => 'fit', 'label' => __( 'Resize mode', 'davix-h2i' ), 'type' => 'select', 'options' => $fit ),
                    array( 'name' => 'enlarge', 'label' => __( 'Allow enlarging', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'gravity', 'label' => __( 'Anchor when cropping or padding', 'davix-h2i' ), 'type' => 'select', 'options' => array( '' => __( 'Center', 'davix-h2i' ), 'north' => 'North', 'northeast' => 'North-east', 'east' => 'East', 'southeast' => 'South-east', 'south' => 'South', 'southwest' => 'South-west', 'west' => 'West', 'northwest' => 'North-west', 'entropy' => __( 'Most detail', 'davix-h2i' ), 'attention' => __( 'Most interesting part', 'davix-h2i' ) ) ),
                ),
            ),
            'crop'       => array(
                'label'  => __( 'Crop', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'x', 'label' => __( 'Left (x)', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'y', 'label' => __( 'Top (y)', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'width', 'label' => __( 'Width', 'davix-h2i' ), 'type' => 'number', 'min' => 1 ),
                    array( 'name' => 'height', 'label' => __( 'Height', 'davix-h2i' ), 'type' => 'number', 'min' => 1 ),
                ),
            ),
            'transform'  => array(
                'label'  => __( 'Transform', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'angle', 'label' => __( 'Rotate (degrees)', 'davix-h2i' ), 'type' => 'number', 'placeholder' => '90' ),
                    array( 'name' => 'axis', 'label' => __( 'Flip', 'davix-h2i' ), 'type' => 'select', 'options' => array( '' => __( 'None', 'davix-h2i' ), 'horizontal' => __( 'Horizontal', 'davix-h2i' ), 'vertical' => __( 'Vertical', 'davix-h2i' ) ) ),
                ),
            ),
            'effects'    => array(
                'label'  => __( 'Effects', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'blur', 'label' => __( 'Blur', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 0 ),
                    array( 'name' => 'sharpen', 'label' => __( 'Sharpen', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 0 ),
                    array( 'name' => 'brightness', 'label' => __( 'Brightness (1 = normal)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 0, 'max' => 2 ),
                    array( 'name' => 'saturation', 'label' => __( 'Saturation (1 = normal)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 0, 'max' => 2 ),
                    array( 'name' => 'contrast', 'label' => __( 'Contrast (1 = normal)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 0, 'max' => 2 ),
                    array( 'name' => 'grayscale', 'label' => __( 'Grayscale', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'sepia', 'label' => __( 'Sepia', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'hue', 'label' => __( 'Hue shift (degrees)', 'davix-h2i' ), 'type' => 'number', 'step' => '1' ),
                    array( 'name' => 'gamma', 'label' => __( 'Gamma', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 1, 'max' => 3 ),
                    array( 'name' => 'exposure', 'label' => __( 'Exposure (stops)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1' ),
                    array( 'name' => 'threshold', 'label' => __( 'Black and white threshold (0-255)', 'davix-h2i' ), 'type' => 'number', 'min' => 0, 'max' => 255 ),
                    array( 'name' => 'tint', 'label' => __( 'Tint color', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#ff9900' ),
                    array( 'name' => 'negate', 'label' => __( 'Invert colors', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'median', 'label' => __( 'Smooth noise (median window)', 'davix-h2i' ), 'type' => 'number', 'min' => 1 ),
                    array( 'name' => 'noise', 'label' => __( 'Film grain (1-100)', 'davix-h2i' ), 'type' => 'number', 'min' => 1, 'max' => 100 ),
                    array( 'name' => 'vignette', 'label' => __( 'Vignette (0-1)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.05', 'min' => 0, 'max' => 1 ),
                    array( 'name' => 'vignetteColor', 'label' => __( 'Vignette color', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#000000' ),
                    array( 'name' => 'pixelate', 'label' => __( 'Pixelate (block size)', 'davix-h2i' ), 'type' => 'number', 'min' => 1 ),
                    array( 'name' => 'posterize', 'label' => __( 'Posterize (color levels)', 'davix-h2i' ), 'type' => 'number', 'min' => 2, 'max' => 256 ),
                    array( 'name' => 'duotoneShadow', 'label' => __( 'Duotone: shadows', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#000000' ),
                    array( 'name' => 'duotoneHighlight', 'label' => __( 'Duotone: highlights', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#ffffff' ),
                    array( 'name' => 'emboss', 'label' => __( 'Emboss', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'edgeDetect', 'label' => __( 'Edge detection', 'davix-h2i' ), 'type' => 'switch' ),
                ),
            ),
            'padding'    => array(
                'label'  => __( 'Padding', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'all', 'label' => __( 'All sides', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'top', 'label' => __( 'Top', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'right', 'label' => __( 'Right', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'bottom', 'label' => __( 'Bottom', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'left', 'label' => __( 'Left', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'color', 'label' => __( 'Color', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#ffffff' ),
                ),
            ),
            'frame'      => array(
                'label'  => __( 'Frame', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'width', 'label' => __( 'Border width', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'color', 'label' => __( 'Border color', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#000000' ),
                    array( 'name' => 'radius', 'label' => __( 'Corner radius', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                ),
            ),
            'background' => array(
                'label'  => __( 'Background', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'color', 'label' => __( 'Color', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#ffffff' ),
                    array( 'name' => 'blur', 'label' => __( 'Blur', 'davix-h2i' ), 'type' => 'number', 'step' => '0.1', 'min' => 0 ),
                ),
            ),
            'orient'     => array(
                'label'  => __( 'Auto-rotate (from the camera)', 'davix-h2i' ),
                'fields' => array(),
            ),
            'trim'       => array(
                'label'  => __( 'Trim borders', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'trimThreshold', 'label' => __( 'How different the border must be (1-255)', 'davix-h2i' ), 'type' => 'number', 'min' => 1, 'max' => 255, 'placeholder' => '10' ),
                ),
            ),
            'colorspace' => array(
                'label'  => __( 'Color space', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'value', 'label' => __( 'Color space', 'davix-h2i' ), 'type' => 'select', 'options' => array( 'srgb' => 'sRGB', 'grayscale' => __( 'Grayscale', 'davix-h2i' ), 'cmyk' => 'CMYK' ) ),
                ),
            ),
            'privacy'    => array(
                'label'  => __( 'Privacy and metadata', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'strip_gps', 'label' => __( 'Remove location (GPS)', 'davix-h2i' ), 'type' => 'switch', 'help' => __( 'Takes the place where the picture was taken (its GPS position) out of the file, so nobody who downloads it can see it. The other information stays.', 'davix-h2i' ) ),
                    array( 'name' => 'author', 'label' => __( 'Author', 'davix-h2i' ), 'type' => 'text', 'placeholder' => 'Ada Lovelace', 'help' => __( 'The name of the photographer or author, stored inside the file. Leave it empty to keep what is there.', 'davix-h2i' ) ),
                    array( 'name' => 'copyright', 'label' => __( 'Copyright', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '© 2026 My Company', 'help' => __( 'A copyright line stored inside the file. Leave it empty to keep what is there.', 'davix-h2i' ) ),
                    array( 'name' => 'description', 'label' => __( 'Description', 'davix-h2i' ), 'type' => 'text', 'placeholder' => 'A harbour at sunrise', 'help' => __( 'A short description stored inside the file. Leave it empty to keep what is there.', 'davix-h2i' ) ),
                ),
            ),
            'watermark'  => array(
                'label'  => __( 'Watermark', 'davix-h2i' ),
                'fields' => array(
                    array( 'name' => 'text', 'label' => __( 'Text', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '© My site' ),
                    array( 'name' => 'image', 'label' => __( 'Logo image (instead of or with text)', 'davix-h2i' ), 'type' => 'media' ),
                    array( 'name' => 'position', 'label' => __( 'Position', 'davix-h2i' ), 'type' => 'select', 'options' => self::POSITION ),
                    array( 'name' => 'opacity', 'label' => __( 'Opacity (0-1)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.05', 'min' => 0, 'max' => 1 ),
                    array( 'name' => 'scale', 'label' => __( 'Logo size (share of the image, 0.01-1)', 'davix-h2i' ), 'type' => 'number', 'step' => '0.01', 'min' => 0.01, 'max' => 1, 'placeholder' => '0.25' ),
                    array( 'name' => 'margin', 'label' => __( 'Margin', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'fontSize', 'label' => __( 'Text size', 'davix-h2i' ), 'type' => 'number', 'min' => 6, 'max' => 400 ),
                    array( 'name' => 'color', 'label' => __( 'Text color', 'davix-h2i' ), 'type' => 'text', 'placeholder' => '#ffffff' ),
                    array( 'name' => 'rotation', 'label' => __( 'Rotate (degrees)', 'davix-h2i' ), 'type' => 'number', 'step' => '1' ),
                    array( 'name' => 'tile', 'label' => __( 'Repeat across the whole image', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'tileSpacing', 'label' => __( 'Space between repeats', 'davix-h2i' ), 'type' => 'number', 'min' => 0 ),
                    array( 'name' => 'blendMode', 'label' => __( 'Blend mode', 'davix-h2i' ), 'type' => 'select', 'options' => self::blend_modes() ),
                    array( 'name' => 'fontWeight', 'label' => __( 'Text weight', 'davix-h2i' ), 'type' => 'text', 'placeholder' => 'bold' ),
                    array( 'name' => 'italic', 'label' => __( 'Italic text', 'davix-h2i' ), 'type' => 'switch' ),
                    array( 'name' => 'letterSpacing', 'label' => __( 'Letter spacing', 'davix-h2i' ), 'type' => 'number', 'step' => '0.5' ),
                ),
            ),
        );
    }

    /** The blend modes the service offers for a watermark, read from its contract. */
    public static function blend_modes() {
        $out = array( '' => __( 'Normal', 'davix-h2i' ) );
        foreach ( \DavixWP\Operations\Contract::object_fields( 'images.watermark', 'watermark' ) as $spec ) {
            if ( 'blendMode' === $spec['key'] && ! empty( $spec['options'] ) ) {
                foreach ( $spec['options'] as $v ) {
                    $out[ $v ] = ucfirst( str_replace( '-', ' ', $v ) );
                }
                unset( $out['over'] );
            }
        }
        return $out;
    }

    public static function labels() {
        $out = array();
        foreach ( self::definitions() as $key => $def ) {
            $out[ $key ] = $def['label'];
        }
        return $out;
    }

    /** Which chips only ever make sense as the final encoding step. */
    private static function is_encoding( $chip ) {
        return in_array( $chip, array( 'smart', 'format' ), true );
    }

    /**
     * @param string[] $chips  chosen chips in order
     * @param array    $fields fields by chip: array( 'resize' => array( 'width' => 1200 ) )
     * @return array|null array( 'operation' => id, 'params' => array ) or null when nothing is chosen
     */
    public static function build( array $chips, array $fields ) {
        $chips = array_values( array_unique( array_filter( $chips, 'is_string' ) ) );
        $defs  = self::definitions();
        $chips = array_values( array_filter( $chips, function ( $c ) use ( $defs ) {
            return isset( $defs[ $c ] );
        } ) );
        if ( ! $chips ) {
            return null;
        }
        $get = function ( $chip ) use ( $fields ) {
            return isset( $fields[ $chip ] ) && is_array( $fields[ $chip ] ) ? self::clean( $fields[ $chip ] ) : array();
        };

        // Hidden information is not a pixel step: it runs as a second call on the result of the others (or alone).
        if ( in_array( 'privacy', $chips, true ) ) {
            $meta  = array( 'operation' => 'images.metadata-edit', 'params' => $get( 'privacy' ) );
            $rest  = array_values( array_diff( $chips, array( 'privacy' ) ) );
            if ( ! $rest ) {
                return $meta;
            }
            $plan = self::build( $rest, $fields );
            if ( $plan ) {
                $plan['then'] = $meta;
            }
            return $plan;
        }

        if ( 1 === count( $chips ) ) {
            $chip = $chips[0];
            $f    = $get( $chip );
            switch ( $chip ) {
                case 'smart':
                    // The encoder settings only exist on the full Optimize endpoint; the smart one picks them itself.
                    $encoder = array_intersect_key( $f, array_flip( array( 'progressive', 'lossless', 'effort', 'chromaSubsampling' ) ) );
                    if ( $encoder ) {
                        $p = array_diff_key( $f, array( 'maxSizeKB' => 1 ) );
                        if ( isset( $f['maxSizeKB'] ) ) {
                            $p['targetSizeKB'] = $f['maxSizeKB'];
                        }
                        return array( 'operation' => 'images.optimize', 'params' => $p );
                    }
                    return array( 'operation' => 'images.auto-optimize', 'params' => $f );
                case 'format':
                    $p = array( 'output_format' => isset( $f['format'] ) ? $f['format'] : 'webp' );
                    if ( isset( $f['quality'] ) ) {
                        $p['quality'] = $f['quality'];
                    }
                    return array( 'operation' => 'images.convert', 'params' => $p );
                case 'resize':
                    $p = array();
                    foreach ( array( 'width', 'height', 'enlarge', 'gravity' ) as $k ) {
                        if ( isset( $f[ $k ] ) ) {
                            $p[ $k ] = $f[ $k ];
                        }
                    }
                    if ( isset( $f['fit'] ) ) {
                        $p['resizeMode'] = $f['fit'];
                    }
                    return array( 'operation' => 'images.resize', 'params' => $p );
                case 'crop':
                    $p = array();
                    foreach ( array( 'x', 'y', 'width', 'height' ) as $k ) {
                        if ( isset( $f[ $k ] ) ) {
                            $p[ 'crop.' . $k ] = $f[ $k ];
                        }
                    }
                    return array( 'operation' => 'images.transform', 'params' => $p );
                case 'transform':
                    $p = array();
                    if ( isset( $f['angle'] ) ) {
                        $p['rotate.angle'] = $f['angle'];
                    }
                    if ( isset( $f['axis'] ) ) {
                        $p['flip.axis'] = $f['axis'];
                    }
                    return array( 'operation' => 'images.transform', 'params' => $p );
                case 'effects':
                    $p = array();
                    foreach ( $f as $k => $v ) {
                        $p[ 'enhance.' . $k ] = $v;
                    }
                    return array( 'operation' => 'images.transform', 'params' => $p );
                case 'watermark':
                    return self::with_logo( array( 'operation' => 'images.watermark', 'params' => array( 'watermark' => self::without_logo( $f ) ) ), $f );
                default:
                    // padding, frame, background have no dedicated endpoint: a one-step pipeline.
                    break;
            }
        }

        // Several chips (or one without its own endpoint): one pipeline call, encoding steps last.
        usort(
            $chips,
            function ( $a, $b ) {
                return (int) self::is_encoding( $a ) - (int) self::is_encoding( $b );
            }
        );
        $steps = array();
        foreach ( $chips as $chip ) {
            foreach ( self::steps( $chip, $get( $chip ) ) as $step ) {
                $steps[] = $step;
            }
        }
        if ( ! $steps ) {
            return null;
        }
        $plan = array( 'operation' => 'images.pipeline', 'params' => array( 'operations' => $steps ) );
        return self::with_logo( $plan, $get( 'watermark' ) );
    }

    /** The chosen logo (a Media Library file) goes out as the file "watermarkImage"; it is not part of the watermark settings. */
    private static function with_logo( array $plan, array $f ) {
        if ( ! empty( $f['image'] ) ) {
            $plan['params']['_extra'] = array( 'watermarkImage' => (int) $f['image'] );
        }
        return $plan;
    }

    private static function without_logo( array $f ) {
        unset( $f['image'] );
        return $f;
    }

    private static function steps( $chip, array $f ) {
        switch ( $chip ) {
            case 'privacy':
                return array();
            case 'smart':
                $s = array( 'op' => 'optimize' );
                if ( isset( $f['maxSizeKB'] ) ) {
                    $s['targetSizeKB'] = $f['maxSizeKB'];
                }
                foreach ( array( 'colorSpace', 'keepMetadata', 'progressive', 'lossless', 'effort', 'chromaSubsampling' ) as $k ) {
                    if ( isset( $f[ $k ] ) ) {
                        $s[ $k ] = $f[ $k ];
                    }
                }
                return array( $s );
            case 'format':
                $s = array( 'op' => 'optimize' );
                foreach ( array( 'format', 'quality', 'lossless' ) as $k ) {
                    if ( isset( $f[ $k ] ) ) {
                        $s[ $k ] = $f[ $k ];
                    }
                }
                return array( $s );
            case 'resize':
                return array( array_merge( array( 'op' => 'resize' ), $f ) );
            case 'crop':
                return array( array_merge( array( 'op' => 'crop' ), $f ) );
            case 'transform':
                $out = array();
                if ( isset( $f['angle'] ) ) {
                    $out[] = array( 'op' => 'rotate', 'angle' => $f['angle'] );
                }
                if ( isset( $f['axis'] ) ) {
                    $out[] = array( 'op' => 'flip', 'axis' => $f['axis'] );
                }
                return $out;
            case 'effects':
                return self::effect_steps( $f );
            case 'orient':
                return array( array( 'op' => 'autoOrient' ) );
            case 'trim':
                return array( array_merge( array( 'op' => 'trim', 'trim' => true ), $f ) );
            case 'colorspace':
                return isset( $f['value'] ) ? array( array( 'op' => 'colorSpace', 'value' => $f['value'] ) ) : array();
            case 'padding':
                return array( array_merge( array( 'op' => 'padding' ), $f ) );
            case 'frame':
                return array( array_merge( array( 'op' => 'border' ), $f ) );
            case 'background':
                return array( array_merge( array( 'op' => 'background' ), $f ) );
            case 'watermark':
                return array( array_merge( array( 'op' => 'watermark' ), self::without_logo( $f ) ) );
        }
        return array();
    }

    /**
     * The other way round: the steps of a saved pipeline (a preset) as the chips and settings that make them, so the person can see and change them.
     *
     * @param array $operations pipeline steps, each { op, ...settings }
     * @return array{chips:string[],fields:array,skipped:string[]}
     */
    public static function from_pipeline( array $operations ) {
        $chips   = array();
        $fields  = array();
        $skipped = array();
        $effect  = array(
            'noise' => array( 'amount' => 'noise' ), 'vignette' => array( 'intensity' => 'vignette', 'color' => 'vignetteColor' ), 'pixelate' => array( 'pixelSize' => 'pixelate' ),
            'posterize' => array( 'levels' => 'posterize' ), 'duotone' => array( 'shadowColor' => 'duotoneShadow', 'highlightColor' => 'duotoneHighlight' ),
        );
        $add = function ( $chip, array $values = array() ) use ( &$chips, &$fields ) {
            if ( ! in_array( $chip, $chips, true ) ) {
                $chips[] = $chip;
            }
            $fields[ $chip ] = array_merge( isset( $fields[ $chip ] ) ? $fields[ $chip ] : array(), $values );
        };
        foreach ( $operations as $step ) {
            $op = is_array( $step ) && isset( $step['op'] ) ? (string) $step['op'] : '';
            $v  = is_array( $step ) ? array_diff_key( $step, array( 'op' => 1 ) ) : array();
            switch ( $op ) {
                case 'optimize':
                    $enc = array_intersect_key( $v, array_flip( array( 'format', 'quality', 'lossless' ) ) );
                    if ( isset( $enc['format'] ) || isset( $enc['quality'] ) ) {
                        $add( 'format', $enc );
                    }
                    $smart = array_diff_key( $v, array_flip( array( 'format', 'quality' ) ) );
                    if ( isset( $smart['targetSizeKB'] ) ) {
                        $smart['maxSizeKB'] = $smart['targetSizeKB'];
                        unset( $smart['targetSizeKB'] );
                    }
                    if ( $smart || ! $enc ) {
                        $add( 'smart', $smart );
                    }
                    break;
                case 'resize':
                    $add( 'resize', $v );
                    break;
                case 'crop':
                    $add( 'crop', $v );
                    break;
                case 'rotate':
                    $add( 'transform', array_intersect_key( $v, array( 'angle' => 1 ) ) );
                    break;
                case 'flip':
                    $add( 'transform', array_intersect_key( $v, array( 'axis' => 1 ) ) );
                    break;
                case 'enhance':
                    $add( 'effects', $v );
                    break;
                case 'emboss':
                case 'edgeDetect':
                    $add( 'effects', array( $op => true ) );
                    break;
                case 'noise':
                case 'vignette':
                case 'pixelate':
                case 'posterize':
                case 'duotone':
                    $mapped = array();
                    foreach ( $effect[ $op ] as $from => $to ) {
                        if ( isset( $v[ $from ] ) ) {
                            $mapped[ $to ] = $v[ $from ];
                        }
                    }
                    $add( 'effects', $mapped );
                    break;
                case 'padding':
                    $add( 'padding', $v );
                    break;
                case 'border':
                    $add( 'frame', $v );
                    break;
                case 'background':
                    $add( 'background', $v );
                    break;
                case 'watermark':
                    $add( 'watermark', $v );
                    break;
                case 'autoOrient':
                    $add( 'orient' );
                    break;
                case 'trim':
                    $add( 'trim', array_intersect_key( $v, array( 'trimThreshold' => 1 ) ) );
                    break;
                case 'colorSpace':
                    $add( 'colorspace', array_intersect_key( $v, array( 'value' => 1 ) ) );
                    break;
                default:
                    $skipped[] = $op;
            }
        }
        return array( 'chips' => $chips, 'fields' => $fields, 'skipped' => array_values( array_unique( array_filter( $skipped ) ) ) );
    }

    /** The effects chip is several pipeline steps: the adjustments in one "enhance", and each filter as a step of its own. */
    private static function effect_steps( array $f ) {
        $filters = array(
            'noise'      => array( 'noise' => 'amount' ),
            'vignette'   => array( 'vignette' => 'intensity', 'vignetteColor' => 'color' ),
            'pixelate'   => array( 'pixelate' => 'pixelSize' ),
            'posterize'  => array( 'posterize' => 'levels' ),
            'duotone'    => array( 'duotoneShadow' => 'shadowColor', 'duotoneHighlight' => 'highlightColor' ),
            'emboss'     => array( 'emboss' => '' ),
            'edgeDetect' => array( 'edgeDetect' => '' ),
        );
        $enhance = $f;
        $filter_steps = array();
        foreach ( $filters as $op => $map ) {
            $step = array( 'op' => $op );
            $used = false;
            foreach ( $map as $key => $param ) {
                if ( isset( $f[ $key ] ) ) {
                    $used = true;
                    if ( '' !== $param ) {
                        $step[ $param ] = $f[ $key ];
                    }
                }
                unset( $enhance[ $key ] );
            }
            if ( $used ) {
                $filter_steps[] = $step;
            }
        }
        $out = array();
        if ( $enhance ) {
            $out[] = array_merge( array( 'op' => 'enhance' ), $enhance );
        }
        return array_merge( $out, $filter_steps );
    }

    /** Drops empty values and turns numeric strings and "1"/"0" into numbers and booleans. */
    private static function clean( array $fields ) {
        $out   = array();
        $bools = array( 'strip_gps', 'keepMetadata', 'enlarge', 'grayscale', 'sepia', 'tile', 'italic', 'progressive', 'lossless', 'negate', 'emboss', 'edgeDetect' );
        foreach ( $fields as $k => $v ) {
            if ( '' === $v || null === $v ) {
                continue;
            }
            if ( in_array( $k, $bools, true ) ) {
                if ( $v && '0' !== $v ) {
                    $out[ $k ] = true;
                }
                continue;
            }
            if ( is_string( $v ) && is_numeric( $v ) ) {
                $v = $v + 0;
            }
            $out[ $k ] = $v;
        }
        return $out;
    }
}
