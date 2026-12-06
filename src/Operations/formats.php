<?php
/**
 * What the Davix H2I service answered when each action was asked about a sample of each kind of file (validate only: nothing was processed).
 * Built by bin/probe-formats.php against a running service; read by Operations\FormatFit. An action that is not listed has no exact answer yet:
 * the contract's own list of file kinds (or the broad kind of the action) decides for it.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'probed' => '2026-12-06',
    'ops'    => array(
        'documents.metadata' => array( 'ok' => array( 'csv', 'docx', 'rtf', 'txt' ), 'no' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'pdf', 'png', 'svg', 'tiff', 'webp' ) ),
        'documents.metadata-edit' => array( 'ok' => array( 'csv', 'docx', 'rtf', 'txt' ), 'no' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'pdf', 'png', 'svg', 'tiff', 'webp' ) ),
        'documents.preview' => array( 'ok' => array( 'docx', 'pdf', 'rtf', 'txt' ), 'no' => array( 'avif', 'bmp', 'csv', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ) ),
        'documents.text' => array( 'ok' => array( 'docx', 'pdf', 'rtf', 'txt' ), 'no' => array( 'avif', 'bmp', 'csv', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ) ),
        'images.auto-optimize' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.beautify' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.blur-background' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.blur-regions' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.crop-photos' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.filters' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.invisible-watermark' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.metadata' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.metadata-edit' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.optimize' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.palette' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.profile-picture' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.redact-text' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.remove-background' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.replace-color' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.resize' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.resize-physical' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.scan-cleanup' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.social-pack' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.sticker' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.svg-optimize' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.transform' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.vectorize' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'images.watermark' => array( 'ok' => array( 'avif', 'bmp', 'gif', 'ico', 'jpeg', 'png', 'svg', 'tiff', 'webp' ), 'no' => array( 'csv', 'docx', 'pdf', 'rtf', 'txt' ) ),
        'pdfs.auto-rotate' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.dedupe-pages' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.extract' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.merge' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.metadata' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.metadata-edit' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.optimize' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.remove-blank' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.sanitize' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.to-images' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.to-long-image' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
        'pdfs.validate' => array( 'ok' => array( 'pdf' ), 'no' => array( 'avif', 'bmp', 'csv', 'docx', 'gif', 'ico', 'jpeg', 'png', 'rtf', 'svg', 'tiff', 'txt', 'webp' ) ),
    ),
);
