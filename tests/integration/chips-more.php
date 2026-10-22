<?php
/**
 * Integration tests for the extra chip settings (every pipeline step and setting the service has). No network. Included by run.php.
 */

use DavixWP\Modules\Images\Chips;

$defs = Chips::definitions();
dvx_ok( isset( $defs['orient'], $defs['trim'], $defs['colorspace'] ), 'chips: the pipeline steps that had no chip now have one' );
$names = array_column( $defs['effects']['fields'], 'name' );
dvx_ok( count( array_intersect( array( 'hue', 'gamma', 'exposure', 'threshold', 'tint', 'negate', 'median', 'noise', 'vignette', 'pixelate', 'posterize', 'duotoneShadow', 'emboss', 'edgeDetect' ), $names ) ) === 14, 'chips: effects has every adjustment and filter' );

$p = Chips::build( array( 'smart' ), array( 'smart' => array( 'maxSizeKB' => '200', 'progressive' => '1' ) ) );
dvx_ok( 'images.optimize' === $p['operation'] && 200 === $p['params']['targetSizeKB'] && true === $p['params']['progressive'], 'chips: encoder settings use the full Optimize endpoint' );
$p = Chips::build( array( 'smart' ), array( 'smart' => array( 'maxSizeKB' => '200' ) ) );
dvx_ok( 'images.auto-optimize' === $p['operation'], 'chips: plain smart optimization keeps the smart endpoint' );

$p = Chips::build( array( 'resize' ), array( 'resize' => array( 'width' => '400', 'fit' => 'cover', 'gravity' => 'attention' ) ) );
dvx_ok( 'images.resize' === $p['operation'] && 'attention' === $p['params']['gravity'], 'chips: resize keeps its anchor' );

$p = Chips::build( array( 'resize', 'effects' ), array( 'effects' => array( 'brightness' => '1.2', 'noise' => '20', 'vignette' => '0.5', 'vignetteColor' => '#111111', 'emboss' => '1' ), 'resize' => array( 'width' => '800' ) ) );
$ops = array_column( $p['params']['operations'], 'op' );
dvx_ok( 'images.pipeline' === $p['operation'] && array( 'resize', 'enhance', 'noise', 'vignette', 'emboss' ) === $ops, 'chips: effects become an enhance step plus one step per filter, in the pipeline' );
$step = $p['params']['operations'][3];
dvx_ok( 0.5 === $step['intensity'] && '#111111' === $step['color'], 'chips: a filter step uses the service\'s own setting names' );
$enh = $p['params']['operations'][1];
dvx_ok( isset( $enh['brightness'] ) && ! isset( $enh['noise'] ) && ! isset( $enh['vignette'] ), 'chips: the filters are not repeated inside the enhance step' );

$p = Chips::build( array( 'orient', 'trim', 'colorspace' ), array( 'trim' => array( 'trimThreshold' => '20' ), 'colorspace' => array( 'value' => 'grayscale' ) ) );
$ops = $p['params']['operations'];
dvx_ok( 'autoOrient' === $ops[0]['op'] && 'trim' === $ops[1]['op'] && 20 === $ops[1]['trimThreshold'] && 'colorSpace' === $ops[2]['op'] && 'grayscale' === $ops[2]['value'], 'chips: auto-rotate, trim and color space are pipeline steps' );

$p = Chips::build( array( 'padding' ), array( 'padding' => array( 'top' => '4', 'left' => '8', 'color' => '#fff' ) ) );
dvx_ok( 4 === $p['params']['operations'][0]['top'] && 8 === $p['params']['operations'][0]['left'], 'chips: padding can be set for each side' );

// a saved pipeline (a preset) becomes chips again
$built = Chips::build( array( 'resize', 'effects', 'smart' ), array( 'resize' => array( 'width' => '640', 'fit' => 'cover' ), 'effects' => array( 'brightness' => '1.1', 'vignette' => '0.4' ), 'smart' => array( 'maxSizeKB' => '200' ) ) );
$back  = Chips::from_pipeline( $built['params']['operations'] );
dvx_ok( array( 'resize', 'effects', 'smart' ) === $back['chips'], 'preset: a saved pipeline gives back its chips, in order' );
dvx_ok( 640 === $back['fields']['resize']['width'] && 0.4 === $back['fields']['effects']['vignette'] && 200 === $back['fields']['smart']['maxSizeKB'], 'preset: and the settings of each chip' );
$back = Chips::from_pipeline( array( array( 'op' => 'resize', 'width' => 100 ), array( 'op' => 'slice' ), array( 'op' => 'optimize', 'format' => 'webp', 'quality' => 70 ) ) );
dvx_ok( array( 'resize', 'format' ) === $back['chips'] && array( 'slice' ) === $back['skipped'], 'preset: a step that has no chip is named, not lost silently' );
