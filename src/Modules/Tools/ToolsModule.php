<?php

namespace DavixWP\Modules\Tools;

use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Operations\Contract;
use DavixWP\Operations\Definition;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * More tools: one table (catalog.php) says which Davix H2I tools to offer and in what words; the file field, the settings and the "More options" of each
 * come from the SDK's contract. They are in the Media Library sidebar under "More tools" (for the kind of file you picked), and the safe ones that can
 * work on every upload are offered to the automatic rules too.
 */
final class ToolsModule extends Module {

    /** @var string[] file types of Office documents */
    const OFFICE = array( 'application/vnd.', 'application/msword', 'application/rtf', 'text/rtf', 'text/plain', 'text/csv' );

    public function register( Context $c ) {
        $catalog = include __DIR__ . '/catalog.php';
        $tabs    = array( 'image' => array(), 'pdf' => array(), 'doc' => array(), 'ai' => array() );
        $auto    = array();

        foreach ( $catalog as $id => $t ) {
            if ( ! Contract::has( $id ) ) {
                continue; // a contract without this tool (an older SDK): it is simply not offered
            }
            $file_field = self::file_field( $id );
            if ( ! $file_field ) {
                continue;
            }
            $kind  = $t['kind'];
            $group = 0 === strpos( $id, 'pdfs.' ) ? 'pdf' : ( 0 === strpos( $id, 'documents.' ) ? 'documents' : ( 0 === strpos( $id, 'ai.' ) ? 'ai' : 'images' ) );
            $accepts = isset( $t['accepts'] ) ? $t['accepts'] : ( 'pdf' === $kind ? array( 'application/pdf' ) : ( 'doc' === $kind ? self::OFFICE : array( 'image/' ) ) );
            $result  = isset( $t['result'] ) ? $t['result'] : 'files';
            $c->add_operation(
                array(
                    'id'         => $id,
                    'label'      => $this->say( $t['label'] ),
                    'description' => $this->say( $t['description'] ),
                    'group'      => $group,
                    'release'    => '2.3',
                    'file_field' => $file_field,
                    'multiple'   => isset( $t['multiple'] ) ? (bool) $t['multiple'] : ( 'image' === $kind ),
                    'accepts'    => $accepts,
                    'store'      => $t['store'],
                    'result'     => $result,
                    'fields'     => self::main_fields( $id ),
                    'async'      => true,
                )
            );
            $tabs[ $kind ][] = $id;
            if ( ! empty( $t['auto'] ) ) {
                $auto[ $group ][] = $id;
            }
        }
        foreach ( $auto as $group => $ids ) {
            $c->auto_operations( $ids, array( 'group' => $group, 'order' => 80 ) );
        }
        $spec = array(
            'image' => array( __( 'More tools', 'davix-h2i' ), array( 'image/' ), 40 ),
            'pdf'   => array( __( 'More tools', 'davix-h2i' ), array( 'application/pdf' ), 40 ),
            'doc'   => array( __( 'More tools', 'davix-h2i' ), self::OFFICE, 40 ),
            'ai'    => array( __( 'AI tools', 'davix-h2i' ), array( 'image/', 'application/pdf', 'text/' ), 45 ),
        );
        foreach ( $tabs as $kind => $ids ) {
            if ( ! $ids ) {
                continue;
            }
            $c->add_drawer_tab(
                array(
                    'id'         => 'tools-' . $kind,
                    'label'      => $spec[ $kind ][0],
                    'order'      => $spec[ $kind ][2],
                    'kind'       => 'ops',
                    'mimes'      => $spec[ $kind ][1],
                    'operations' => $ids,
                )
            );
        }
    }

    /** Translated text from the catalog (the words are in strings.php so they are found for translation). */
    private function say( $text ) {
        return __( $text, 'davix-h2i' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the catalog words are listed in strings.php
    }

    /** The name of the multipart field that carries the file. */
    public static function file_field( $id ) {
        $optional = '';
        foreach ( Contract::request_fields( $id ) as $field ) {
            if ( isset( $field['type'] ) && 'file' === $field['type'] ) {
                if ( ! empty( $field['required'] ) ) {
                    return $field['name'];
                }
                $optional = '' === $optional ? $field['name'] : $optional; // a tool that also takes text: the file is one of two ways in
            }
        }
        return $optional;
    }

    /**
     * The settings shown up front: the ones that must be filled in, then the first few the service lists. Everything else is under "More options".
     *
     * @return string[]
     */
    public static function main_fields( $id ) {
        $required = array();
        $others   = array();
        foreach ( Contract::request_fields( $id ) as $field ) {
            $name = $field['name'];
            $type = isset( $field['type'] ) ? $field['type'] : 'string';
            if ( 'file' === $type || in_array( $name, array_merge( Definition::SYSTEM_FIELDS, array( 'source_urls', 'on_unsupported', 'fallback', 'model' ) ), true ) || '_url' === substr( $name, -4 ) ) {
                continue;
            }
            if ( ! empty( $field['required'] ) ) {
                $required[] = $name;
            } elseif ( count( $others ) < 6 ) {
                $others[] = $name;
            }
        }
        return array_merge( $required, $others );
    }
}
