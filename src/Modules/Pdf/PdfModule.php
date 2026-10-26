<?php

namespace DavixWP\Modules\Pdf;

use DavixWP\Admin\Components\AutoPanel;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PdfModule extends Module {

    public function register( Context $c ) {
        Options::register(
            'pdf',
            array(
                'output' => array( 'mode' => 'replace', 'suffix' => '_optimized', 'backup' => true ),
            ),
            array( __CLASS__, 'sanitize' )
        );

        $pdf = array( 'group' => 'pdf', 'file_field' => 'file', 'multiple' => false, 'accepts' => array( 'application/pdf' ), 'release' => '2.1' );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.optimize', 'label' => __( 'Compress PDF', 'davix-h2i' ), 'description' => __( 'Make PDFs smaller for faster downloads.', 'davix-h2i' ),
            'store' => 'replace', 'optimize' => true,
            'fields' => array( 'profile', 'imageQuality', 'downsample_dpi', 'grayscale', 'target_size_kb', 'linearize' ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.to-images', 'label' => __( 'PDF to images', 'davix-h2i' ), 'description' => __( 'Thumbnails and page images.', 'davix-h2i' ),
            'store' => 'new', 'fields' => array( 'pages', 'format', 'width', 'dpi' ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.merge', 'label' => __( 'Merge PDFs', 'davix-h2i' ), 'description' => __( 'Combine several PDFs into one.', 'davix-h2i' ),
            'file_field' => 'files', 'multiple' => true, 'batch' => 'all', 'store' => 'new', 'release' => '2.2',
            'fields' => array( 'sortByName', 'mode', 'blankSeparator' ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.split', 'label' => __( 'Split a PDF', 'davix-h2i' ), 'description' => __( 'Cut a PDF into several files.', 'davix-h2i' ),
            'store' => 'new', 'release' => '2.2', 'fields' => array( 'mode', 'every', 'max_size_mb', 'prefix' ), 'defaults' => array( 'mode' => 'every', 'every' => 1 ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.extract', 'label' => __( 'Extract pages', 'davix-h2i' ), 'description' => __( 'Keep only the pages you choose.', 'davix-h2i' ),
            'store' => 'new', 'release' => '2.2', 'fields' => array( 'pages', 'output', 'prefix' ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.watermark', 'label' => __( 'Watermark a PDF', 'davix-h2i' ), 'description' => __( 'Stamp text on every page.', 'davix-h2i' ),
            'store' => 'copy', 'release' => '2.2', 'fields' => array( 'watermarkText', 'pages', 'opacity', 'position', 'fontSize', 'color' ),
            'defaults' => array( 'watermarkText' => get_bloginfo( 'name' ) ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.metadata', 'label' => __( 'Read PDF metadata', 'davix-h2i' ), 'description' => __( 'List every tag of a PDF.', 'davix-h2i' ),
            'store' => 'none', 'result' => 'json', 'hidden' => true, 'release' => '2.2', 'fields' => array(),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.metadata-edit', 'endpoint' => 'pdfs.metadata', 'label' => __( 'Metadata', 'davix-h2i' ), 'description' => __( 'See every tag of the PDF, then remove or change what you like.', 'davix-h2i' ),
            'store' => 'replace', 'release' => '2.2', 'flow' => 'metadata', 'read' => 'pdfs.metadata', 'fields' => array( 'mode', 'clean' ), 'defaults' => array( 'mode' => 'merge' ),
        ) ) );
        $c->add_operation( array_merge( $pdf, array(
            'id' => 'pdfs.security', 'label' => __( 'Protect or unlock', 'davix-h2i' ), 'description' => __( 'Add or remove a password.', 'davix-h2i' ),
            'store' => 'copy', 'release' => '2.2', 'fields' => array( 'operation', 'userPassword', 'ownerPassword', 'password', 'keyLength' ),
            'defaults' => array( 'operation' => 'encrypt' ),
        ) ) );

        $c->add_auto_action(
            array(
                'id'      => 'pdfs.optimize',
                'description' => __( 'Make new PDFs smaller for faster downloads.', 'davix-h2i' ),
                'group'   => 'pdf',
                'order'   => 20,
                'accepts' => array( 'application/pdf' ),
                'types'   => array( 'application/pdf' => 'PDF' ),
            )
        );
        $c->add_auto_action(
            array(
                'id'      => 'pdfs.to-images',
                'description' => __( 'Make a picture of the first page (or the pages you choose) of every new PDF.', 'davix-h2i' ),
                'group'   => 'pdf',
                'order'   => 30,
                'accepts' => array( 'application/pdf' ),
                'types'   => array( 'application/pdf' => 'PDF' ),
            )
        );
        $c->add_auto_action(
            array(
                'id'          => 'pdfs.watermark',
                'description' => __( 'Stamp your text on every page of new PDFs. A copy is saved; the original is kept.', 'davix-h2i' ),
                'group'       => 'pdf',
                'order'       => 40,
                'accepts'     => array( 'application/pdf' ),
                'types'       => array( 'application/pdf' => 'PDF' ),
            )
        );
        $c->auto_operations( array( 'pdfs.split', 'pdfs.extract', 'pdfs.security' ), array( 'group' => 'pdf', 'order' => 50 ) );
        $c->add_drawer_tab(
            array(
                'id'         => 'pdf',
                'label'      => __( 'PDF', 'davix-h2i' ),
                'order'      => 10,
                'kind'       => 'ops',
                'mimes'      => array( 'application/pdf' ),
                'operations' => array_merge( array_diff( $this->manifest['operations'], array( 'pdfs.metadata', 'pdfs.metadata-edit' ) ), array( 'documents.convert' ) ), // the metadata is read in Analyze
            )
        );
    }

    public static function sanitize( array $v, array $d ) {
        $mode = isset( $v['output']['mode'] ) && 'copy' === $v['output']['mode'] ? 'copy' : 'replace';
        return array(
            'output' => array(
                'mode'   => $mode,
                'suffix' => isset( $v['output']['suffix'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $v['output']['suffix'] ) : '_optimized',
                'backup' => ! isset( $v['output']['backup'] ) || ! empty( $v['output']['backup'] ),
            ),
        );
    }
}
