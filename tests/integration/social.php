<?php
/**
 * Integration test for the social image of a post: with an SEO plugin active, a new image can be put there. Included by run.php as the last file,
 * because it defines the constants those plugins define (which switches the SEO detection of every test after it).
 */

use DavixWP\Media\AttachmentWriter;
use DavixWP\Modules\Integrations\Posts\Placement;

wp_set_current_user( 1 );

$post = wp_insert_post( array( 'post_title' => 'Dvx social post', 'post_status' => 'publish' ) );
$img  = AttachmentWriter::import( dvx_make_jpeg( 300, 200, 90 ), array( 'filename' => 'dvx-social.jpg', 'mime' => 'image/jpeg' ) );
$out  = array( 'attachment_ids' => array( $img['id'] ) );

dvx_ok( ! in_array( 'social', wp_list_pluck( Placement::places( get_post( $post ) ), 'id' ), true ), 'social: without an SEO plugin there is no social image place' );
Placement::apply( $out, array( 'post_id' => $post, 'place' => 'social' ) );
dvx_ok( '' === get_post_meta( $post, '_yoast_wpseo_opengraph-image', true ), 'social: and nothing is written' );

define( 'WPSEO_VERSION', '99' );
dvx_ok( in_array( 'social', wp_list_pluck( Placement::places( get_post( $post ) ), 'id' ), true ), 'social: with Yoast the post can have a social image' );
Placement::apply( $out, array( 'post_id' => $post, 'place' => 'social' ) );
dvx_ok( wp_get_attachment_url( $img['id'] ) === get_post_meta( $post, '_yoast_wpseo_opengraph-image', true ) && (int) $img['id'] === (int) get_post_meta( $post, '_yoast_wpseo_opengraph-image-id', true ), 'social: the new image is Yoast\'s social image (address and id)' );
dvx_ok( 0 === (int) get_post_thumbnail_id( $post ), 'social: and the featured image is left alone' );

wp_delete_post( $post, true );
wp_delete_attachment( $img['id'], true );
