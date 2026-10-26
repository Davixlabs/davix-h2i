<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The pictures a post uses: the images among the files it really uses (see Files). */
final class Images {

    const MAX_PER_POST = 60;

    /** @return int[] attachment ids of images */
    public static function of( $post_id ) {
        return self::images_only( Files::ids( $post_id ) );
    }

    /** @param int[] $ids */
    public static function images_only( array $ids ) {
        $out = array();
        foreach ( array_unique( array_filter( $ids ) ) as $id ) {
            if ( 'attachment' === get_post_type( $id ) && 0 === strpos( (string) get_post_mime_type( $id ), 'image/' ) ) {
                $out[] = (int) $id;
            }
            if ( count( $out ) >= self::MAX_PER_POST ) {
                break;
            }
        }
        return $out;
    }
}
