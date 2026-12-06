<?php

namespace DavixWP\Modules\Images;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The hint mark and the example of every setting of a chip (the steps of the Image tab and of "Several steps" rules): what it does, what to type, and
 * what happens when it is left empty. Looked up by "chip.field".
 */
final class ChipHelp {

    /** @return array<string,array{0:string,1:string}> key => [hint, example] */
    private static function table() {
        return array(
            'smart.maxSizeKB'          => array( __( 'The largest the file may be, in kilobytes. The service lowers the quality only as far as needed to get under it. Leave it empty for the best balance of size and quality.', 'davix-h2i' ), '300' ),
            'smart.colorSpace'         => array( __( 'sRGB suits every screen. Grayscale makes the picture black and white and smaller. Leave it on the default to keep the picture\'s own colours.', 'davix-h2i' ), '' ),
            'smart.keepMetadata'       => array( __( 'Keeps the information stored in the file (camera, date, copyright). Off makes the file a little smaller and removes it.', 'davix-h2i' ), '' ),
            'smart.progressive'        => array( __( 'JPEG and PNG pictures load in steps, blurry first and sharp after, instead of from the top down. The file size is about the same.', 'davix-h2i' ), '' ),
            'smart.lossless'           => array( __( 'WebP and AVIF keep every pixel exactly. The files are bigger. Leave it off for normal, smaller files.', 'davix-h2i' ), '' ),
            'smart.effort'             => array( __( 'How hard the encoder tries to make the file small, from 0 (fast) to 10 (slowest, smallest). Leave it empty for the default.', 'davix-h2i' ), '4' ),
            'smart.chromaSubsampling'  => array( __( 'How much colour detail a JPEG keeps. 4:4:4 keeps all of it (bigger file), 4:2:0 is the usual choice for photos.', 'davix-h2i' ), '' ),
            'format.format'            => array( __( 'The kind of file to make. WebP and AVIF are small and modern, JPEG is the safe choice for photos, PNG keeps sharp edges and transparency. Leave it on the default to keep the format of the file.', 'davix-h2i' ), '' ),
            'format.quality'           => array( __( 'How much detail to keep, from 1 (smallest file) to 100 (best picture). 80 to 85 is a good balance for photos.', 'davix-h2i' ), '82' ),
            'format.lossless'          => array( __( 'WebP and AVIF keep every pixel exactly. The files are bigger. Leave it off for normal, smaller files.', 'davix-h2i' ), '' ),
            'resize.width'             => array( __( 'The width in pixels. Leave the height empty to keep the picture\'s proportions.', 'davix-h2i' ), '1600' ),
            'resize.height'            => array( __( 'The height in pixels. Leave the width empty to keep the picture\'s proportions. When you set both, the resize mode decides what happens to the shape.', 'davix-h2i' ), '1200' ),
            'resize.fit'               => array( __( 'What to do when the width and height do not have the picture\'s shape: fit keeps the whole picture inside, cover fills the box and cuts the edges, pad fills the box and adds space, force stretches the picture.', 'davix-h2i' ), '' ),
            'resize.enlarge'           => array( __( 'Off: a picture that is already smaller is left at its size. On: it is made bigger, which makes it look soft.', 'davix-h2i' ), '' ),
            'resize.gravity'           => array( __( 'Which part of the picture to keep when it is cut (cover) or where it sits when space is added (pad). Entropy and attention find the interesting part by themselves.', 'davix-h2i' ), '' ),
            'crop.x'                   => array( __( 'How far from the left edge the cut starts, in pixels.', 'davix-h2i' ), '0' ),
            'crop.y'                   => array( __( 'How far from the top edge the cut starts, in pixels.', 'davix-h2i' ), '0' ),
            'crop.width'               => array( __( 'The width of the part to keep, in pixels.', 'davix-h2i' ), '800' ),
            'crop.height'              => array( __( 'The height of the part to keep, in pixels.', 'davix-h2i' ), '600' ),
            'transform.angle'          => array( __( 'Turns the picture clockwise by this many degrees. 90 turns a picture that lies on its side. A negative number turns it the other way.', 'davix-h2i' ), '90' ),
            'transform.axis'           => array( __( 'Mirrors the picture left to right (horizontal) or top to bottom (vertical). Leave it empty for no mirror.', 'davix-h2i' ), '' ),
            'effects.blur'             => array( __( 'Softens the picture. 0 is none, 1 to 3 is slight, 10 or more is strong.', 'davix-h2i' ), '3' ),
            'effects.sharpen'          => array( __( 'Makes edges crisper. 0 is none, 1 is slight, 5 or more is strong and can look rough.', 'davix-h2i' ), '1' ),
            'effects.brightness'       => array( __( 'How light the picture is. 1 is unchanged, below 1 is darker, above 1 is lighter (up to 2).', 'davix-h2i' ), '1.2' ),
            'effects.saturation'       => array( __( 'How strong the colours are. 1 is unchanged, 0 is black and white, above 1 is more vivid (up to 2).', 'davix-h2i' ), '1.2' ),
            'effects.contrast'         => array( __( 'The difference between light and dark. 1 is unchanged, below 1 is flatter, above 1 is stronger (up to 2).', 'davix-h2i' ), '1.1' ),
            'effects.grayscale'        => array( __( 'Makes the picture black and white.', 'davix-h2i' ), '' ),
            'effects.sepia'            => array( __( 'Gives the picture a warm, brown, old-photograph tone.', 'davix-h2i' ), '' ),
            'effects.hue'              => array( __( 'Turns all colours around the colour wheel by this many degrees. 180 swaps warm and cool colours.', 'davix-h2i' ), '30' ),
            'effects.gamma'            => array( __( 'Changes how the middle tones look without touching black and white. 1 is unchanged, up to 3.', 'davix-h2i' ), '2.2' ),
            'effects.exposure'         => array( __( 'Makes the picture lighter or darker in photographic stops. 1 is one stop lighter, -1 is one stop darker.', 'davix-h2i' ), '0.5' ),
            'effects.threshold'        => array( __( 'Turns the picture into pure black and white: lighter than this number (0 to 255) becomes white, darker becomes black.', 'davix-h2i' ), '128' ),
            'effects.tint'             => array( __( 'Colours the whole picture with one colour. Type a colour code such as #ff9933.', 'davix-h2i' ), '#ff9933' ),
            'effects.negate'           => array( __( 'Turns every colour into its opposite, like a photographic negative.', 'davix-h2i' ), '' ),
            'effects.median'           => array( __( 'Smooths away specks and noise. The number is the size of the area looked at: 3 is slight, 7 is strong.', 'davix-h2i' ), '3' ),
            'effects.noise'            => array( __( 'Adds grain like old film, from 1 (slight) to 100 (strong).', 'davix-h2i' ), '20' ),
            'effects.vignette'         => array( __( 'Darkens the corners. 0 is none, 1 is the strongest.', 'davix-h2i' ), '0.4' ),
            'effects.vignetteColor'    => array( __( 'The colour of the darkened corners. Type a colour code. Black is the usual choice.', 'davix-h2i' ), '#000000' ),
            'effects.pixelate'         => array( __( 'Turns the picture into big blocks. The number is the size of a block in pixels.', 'davix-h2i' ), '8' ),
            'effects.posterize'        => array( __( 'Reduces the picture to this many colour levels (2 to 256), like a poster. Fewer levels look more graphic.', 'davix-h2i' ), '4' ),
            'effects.duotoneShadow'    => array( __( 'Duotone paints the picture with two colours. This is the colour of the dark parts. Type a colour code. Fill in the light colour too.', 'davix-h2i' ), '#001a33' ),
            'effects.duotoneHighlight' => array( __( 'The colour of the light parts of a duotone. Type a colour code. Fill in the dark colour too.', 'davix-h2i' ), '#ffcc66' ),
            'effects.emboss'           => array( __( 'Gives the picture a relief look, as if it were stamped into metal.', 'davix-h2i' ), '' ),
            'effects.edgeDetect'       => array( __( 'Shows only the outlines of the shapes in the picture.', 'davix-h2i' ), '' ),
            'padding.all'              => array( __( 'Adds this much empty space around the picture, in pixels. Use the boxes below to give one side a different amount.', 'davix-h2i' ), '20' ),
            'padding.top'              => array( __( 'Empty space above the picture, in pixels. It replaces "All sides" for the top.', 'davix-h2i' ), '20' ),
            'padding.right'            => array( __( 'Empty space to the right of the picture, in pixels. It replaces "All sides" for this side.', 'davix-h2i' ), '20' ),
            'padding.bottom'           => array( __( 'Empty space below the picture, in pixels. It replaces "All sides" for the bottom.', 'davix-h2i' ), '20' ),
            'padding.left'             => array( __( 'Empty space to the left of the picture, in pixels. It replaces "All sides" for this side.', 'davix-h2i' ), '20' ),
            'padding.color'            => array( __( 'The colour of the added space. Type a colour code such as #ffffff for white.', 'davix-h2i' ), '#ffffff' ),
            'frame.width'              => array( __( 'The thickness of the border around the picture, in pixels.', 'davix-h2i' ), '10' ),
            'frame.color'              => array( __( 'The colour of the border. Type a colour code such as #222222.', 'davix-h2i' ), '#222222' ),
            'frame.radius'             => array( __( 'Rounds the corners of the picture, in pixels. A big number makes a circle of a square picture.', 'davix-h2i' ), '12' ),
            'background.color'         => array( __( 'The colour that fills the see-through parts of the picture. Type a colour code such as #ffffff.', 'davix-h2i' ), '#ffffff' ),
            'background.blur'          => array( __( 'Softens the background only. 0 is none, 10 or more is strong.', 'davix-h2i' ), '8' ),
            'trim.trimThreshold'       => array( __( 'Cuts away a plain border. How different the border may be from the corner colour, from 1 to 255: a small number cuts only an exactly even border, a big one cuts more.', 'davix-h2i' ), '10' ),
            'colorspace.value'         => array( __( 'The colour model of the file: sRGB for screens, grayscale for black and white, CMYK for print.', 'davix-h2i' ), '' ),
            'privacy.strip_gps'        => array( __( 'Takes the place where the picture was taken (its GPS position) out of the file, so nobody who downloads it can see it. The other information stays.', 'davix-h2i' ), '' ),
            'privacy.author'           => array( __( 'The name of the photographer or author, stored inside the file. Leave it empty to keep what is there.', 'davix-h2i' ), 'Ada Lovelace' ),
            'privacy.copyright'        => array( __( 'A copyright line stored inside the file. Leave it empty to keep what is there.', 'davix-h2i' ), '© 2026 My Company' ),
            'privacy.description'      => array( __( 'A short description stored inside the file. Leave it empty to keep what is there.', 'davix-h2i' ), 'A harbour at sunrise' ),
            'watermark.text'           => array( __( 'The words stamped on the picture. Use this, a logo, or both.', 'davix-h2i' ), '© My site' ),
            'watermark.image'          => array( __( 'A logo from your Media Library to stamp on the picture, instead of text or together with it. A PNG with a see-through background looks best.', 'davix-h2i' ), '' ),
            'watermark.position'       => array( __( 'Where on the picture the mark sits.', 'davix-h2i' ), '' ),
            'watermark.opacity'        => array( __( 'How see-through the mark is, from 0 (invisible) to 1 (solid). 0.3 to 0.5 is subtle.', 'davix-h2i' ), '0.4' ),
            'watermark.scale'          => array( __( 'How big the logo is, as a share of the picture: 0.2 is a fifth of its width. From 0.01 to 1.', 'davix-h2i' ), '0.2' ),
            'watermark.margin'         => array( __( 'The distance between the mark and the edge of the picture, in pixels.', 'davix-h2i' ), '24' ),
            'watermark.fontSize'       => array( __( 'The size of the text, in pixels, from 6 to 400. Leave it empty to let the service choose a size that fits the picture.', 'davix-h2i' ), '32' ),
            'watermark.color'          => array( __( 'The colour of the text. Type a colour code such as #ffffff for white.', 'davix-h2i' ), '#ffffff' ),
            'watermark.rotation'       => array( __( 'Turns the mark by this many degrees. -30 runs the text upwards from left to right.', 'davix-h2i' ), '-30' ),
            'watermark.tile'           => array( __( 'Repeats the mark over the whole picture, which makes it much harder to cut away.', 'davix-h2i' ), '' ),
            'watermark.tileSpacing'    => array( __( 'The space between the repeats, in pixels. Only used when the mark is repeated.', 'davix-h2i' ), '40' ),
            'watermark.blendMode'      => array( __( 'How the mark mixes with the picture under it. Leave it on the default for a normal mark; multiply, screen and overlay give special looks.', 'davix-h2i' ), '' ),
            'watermark.fontWeight'     => array( __( 'How bold the text is: 400 is normal, 700 is bold.', 'davix-h2i' ), '700' ),
            'watermark.italic'         => array( __( 'Slants the text.', 'davix-h2i' ), '' ),
            'watermark.letterSpacing'  => array( __( 'The space between letters, in pixels. Leave it empty for normal spacing.', 'davix-h2i' ), '1' ),
        );
    }

    /** The hint text of a chip setting ('' when there is none). */
    public static function hint( $chip, $field ) {
        $t = self::table();
        return isset( $t[ $chip . '.' . $field ] ) ? $t[ $chip . '.' . $field ][0] : '';
    }

    /** The example of a chip setting ('' when it is a choice or a switch). */
    public static function example( $chip, $field ) {
        $t = self::table();
        return isset( $t[ $chip . '.' . $field ] ) ? $t[ $chip . '.' . $field ][1] : '';
    }

    /** Every key the table knows: the tests check that every chip setting is in it. */
    public static function keys() {
        return array_keys( self::table() );
    }
}
