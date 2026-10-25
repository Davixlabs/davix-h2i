<?php

namespace DavixWP\Modules\Integrations\Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** What a person calls one thing of a post type: "post", "page", "product", "Elementor template" ... The sidebar says it so it always names the screen it is opened from. */
final class Noun {

    /** Types whose own name does not say which tool they belong to. */
    const NAMED = array(
        'elementor_library' => 'Elementor template',
        'bricks_template'   => 'Bricks template',
    );

    public static function of( $type ) {
        if ( isset( self::NAMED[ $type ] ) ) {
            return self::NAMED[ $type ];
        }
        $object = get_post_type_object( $type );
        return $object && ! empty( $object->labels->singular_name ) ? strtolower( $object->labels->singular_name ) : 'item';
    }
}
