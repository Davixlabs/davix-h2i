<?php

namespace DavixWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The kinds of file an automatic rule can be limited to, by the file kinds an operation accepts. */
final class AutoTypes {

    const IMAGES = array( 'image/jpeg' => 'JPEG', 'image/png' => 'PNG', 'image/webp' => 'WebP', 'image/gif' => 'GIF', 'image/avif' => 'AVIF' );

    const DOCUMENTS = array(
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'   => 'Word (.docx)',
        'application/msword'                                                        => 'Word (.doc)',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'         => 'Excel (.xlsx)',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'PowerPoint (.pptx)',
        'application/rtf'                                                           => 'RTF',
        'text/plain'                                                                => 'Text',
        'text/csv'                                                                  => 'CSV',
    );

    /**
     * @param string[] $accepts Mime prefixes.
     * @return array<string,string> mime => label
     */
    public static function for_accepts( array $accepts ) {
        $out = array();
        foreach ( $accepts as $prefix ) {
            if ( 'image/' === $prefix ) {
                $out += self::IMAGES;
            } elseif ( 'application/pdf' === $prefix ) {
                $out['application/pdf'] = 'PDF';
            } elseif ( 0 === strpos( $prefix, 'application/vnd.' ) || in_array( $prefix, array( 'application/msword', 'application/rtf', 'text/rtf', 'text/plain', 'text/csv', 'text/' ), true ) ) {
                $out += self::DOCUMENTS;
            } elseif ( 'image/jpeg' === $prefix || 'image/png' === $prefix ) {
                $out[ $prefix ] = self::IMAGES[ $prefix ];
            }
        }
        return $out;
    }
}
