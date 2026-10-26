<?php
/**
 * Integration tests for the files of a post, found everywhere it keeps them, and for putting a new file in the place of an old one everywhere at once.
 * Included by run.php.
 */

use DavixWP\Media\AttachmentWriter;
use DavixWP\Modules\Integrations\Posts\Files;
use DavixWP\Modules\Integrations\Posts\Placement;
use DavixWP\Modules\Integrations\Posts\Swap;

wp_set_current_user( 1 );

$old  = AttachmentWriter::import( dvx_make_jpeg( 400, 300, 90 ), array( 'filename' => 'dvx-swap-old.jpg', 'mime' => 'image/jpeg' ) );
$new  = AttachmentWriter::import( dvx_make_jpeg( 500, 300, 90 ), array( 'filename' => 'dvx-swap-new.jpg', 'mime' => 'image/jpeg' ) );
$only = AttachmentWriter::import( dvx_make_jpeg( 200, 200, 90 ), array( 'filename' => 'dvx-swap-meta.jpg', 'mime' => 'image/jpeg' ) );
$oid  = (int) $old['id'];
$nid  = (int) $new['id'];
$mid  = (int) $only['id'];
$ourl = wp_get_attachment_url( $oid );
$nurl = wp_get_attachment_url( $nid );

$content = '<!-- wp:image {"id":' . $oid . ',"sizeSlug":"full"} --><figure class="wp-block-image size-full"><img src="' . $ourl . '" alt="" class="wp-image-' . $oid . '"/></figure><!-- /wp:image -->'
    . '<!-- wp:gallery {"ids":[' . $oid . ',' . $mid . ']} --><figure class="wp-block-gallery"></figure><!-- /wp:gallery -->'
    . '<p><a href="' . $ourl . '">download</a></p>';
$post = wp_insert_post( array( 'post_title' => 'Dvx swap', 'post_status' => 'publish', 'post_type' => 'post', 'post_content' => $content ) );
set_post_thumbnail( $post, $oid );
update_post_meta( $post, '_bricks_page_content_2', array( array( 'id' => 'a1', 'name' => 'image', 'settings' => array( 'image' => array( 'id' => $oid, 'url' => $ourl, 'size' => 'full' ) ) ) ) );
$atomic = array( array( 'id' => 'e1', 'elType' => 'widget', 'widgetType' => 'e-image', 'settings' => array( 'image' => array( '$$type' => 'image', 'value' => array( 'src' => array( '$$type' => 'image-src', 'value' => array( 'id' => array( '$$type' => 'image-attachment-id', 'value' => $oid ), 'url' => null ) ) ) ) ) ) );
update_post_meta( $post, '_elementor_data', wp_slash( wp_json_encode( $atomic ) ) );
update_post_meta( $post, 'hero_picture', $mid );
update_post_meta( $post, '_hero_picture', 'field_abc123' );
update_post_meta( $post, '_product_image_gallery', $oid . ',' . $mid );
update_post_meta( $post, 'plain_number', $oid );

$files = Files::ids( $post );
dvx_ok( in_array( $oid, $files, true ) && in_array( $mid, $files, true ), 'files: a post lists the files of its text, its builders and its custom fields' );
$only_meta = wp_insert_post( array( 'post_title' => 'Dvx meta only', 'post_status' => 'publish', 'post_type' => 'post', 'post_content' => 'No pictures in the text.' ) );
update_post_meta( $only_meta, 'hero_picture', $mid );
update_post_meta( $only_meta, '_hero_picture', 'field_abc123' );
update_post_meta( $only_meta, 'plain_number', $oid );
update_post_meta( $only_meta, 'seo_note', 'see ' . wp_get_attachment_url( $oid ) );
$found = Files::ids( $only_meta );
dvx_ok( in_array( $mid, $found, true ), 'files: a file kept in a field of a field plugin is found, with nothing in the text' );
dvx_ok( in_array( $oid, $found, true ), 'files: and so is a file whose address is kept in any field' );
$found2 = Files::ids( $only_meta );
dvx_ok( 2 === count( $found2 ), 'files: a plain number in a field that is not a file field is not taken for a file' );
wp_delete_post( $only_meta, true );

$labels = wp_list_pluck( Placement::places( get_post( $post ) ), 'id' );
dvx_ok( in_array( 'replace:' . $oid, $labels, true ), 'swap: a new image can be put in the place of any picture the post uses' );
Placement::apply( array( 'attachment_ids' => array( $nid ) ), array( 'post_id' => $post, 'place' => 'replace:' . $oid ) );

$after = (string) get_post_field( 'post_content', $post );
dvx_ok( false === strpos( $after, (string) $ourl ) && false !== strpos( $after, $nurl ) && false !== strpos( $after, 'wp-image-' . $nid ) && false === strpos( $after, 'wp-image-' . $oid ), 'swap: the text points at the new file (address and class)' );
dvx_ok( false !== strpos( $after, '"id":' . $nid ) && false !== strpos( $after, '"ids":[' . $nid . ',' . $mid . ']' ), 'swap: the block settings and the gallery list use the new file, and the other file stays' );
dvx_ok( $nid === (int) get_post_thumbnail_id( $post ), 'swap: the featured image is the new file' );
$b = get_post_meta( $post, '_bricks_page_content_2', true );
dvx_ok( $nid === (int) $b[0]['settings']['image']['id'] && $nurl === $b[0]['settings']['image']['url'], 'swap: a Bricks picture uses the new file' );
$e = json_decode( get_post_meta( $post, '_elementor_data', true ), true );
dvx_ok( $nid === (int) $e[0]['settings']['image']['value']['src']['value']['id']['value'], 'swap: a new Elementor image widget uses the new file' );
dvx_ok( $mid === (int) get_post_meta( $post, 'hero_picture', true ), 'swap: a field with another file is left alone' );
dvx_ok( $nid . ',' . $mid === get_post_meta( $post, '_product_image_gallery', true ), 'swap: a product gallery list has the new file in the same place' );
dvx_ok( $oid === (int) get_post_meta( $post, 'plain_number', true ), 'swap: a field that is not a file field is never changed' );
dvx_ok( 'attachment' === get_post_type( $oid ) && is_file( get_attached_file( $oid ) ), 'swap: the old file stays in the Media Library' );
dvx_ok( is_wp_error( Swap::replace( $post, $oid, $oid ) ) && is_wp_error( Swap::replace( $post, 0, $nid ) ), 'swap: a file cannot take its own place, or a missing one' );

Swap::replace( $post, $nid, $oid );
dvx_ok( $oid === (int) get_post_thumbnail_id( $post ) && false !== strpos( (string) get_post_field( 'post_content', $post ), 'wp-image-' . $oid ), 'swap: swapping back restores the first state' );

wp_delete_post( $post, true );
foreach ( array( $old, $new, $only ) as $f ) {
    wp_delete_attachment( $f['id'], true );
}

// only what a post really uses is listed
$u_used   = AttachmentWriter::import( dvx_make_jpeg( 120, 90, 90 ), array( 'filename' => 'dvx-used.jpg', 'mime' => 'image/jpeg' ) );
$u_attach = AttachmentWriter::import( dvx_make_jpeg( 121, 90, 90 ), array( 'filename' => 'dvx-attached-unused.jpg', 'mime' => 'image/jpeg' ) );
$u_other  = AttachmentWriter::import( dvx_make_jpeg( 122, 90, 90 ), array( 'filename' => 'dvx-other-number.jpg', 'mime' => 'image/jpeg' ) );
$uid = (int) $u_used['id'];
$aid = (int) $u_attach['id'];
$xid = (int) $u_other['id'];
$only = wp_insert_post( array(
    'post_title'   => 'Dvx used only',
    'post_status'  => 'publish',
    'post_content' => '<!-- wp:image {"id":' . $uid . '} --><figure class="wp-block-image"><img src="x.jpg" class="wp-image-' . $uid . '"/></figure><!-- /wp:image -->'
        . '<!-- wp:navigation-link {"id":' . $xid . ',"kind":"post-type","type":"page"} /-->'
        . '<!-- wp:block {"ref":' . $xid . '} /-->',
) );
wp_update_post( array( 'ID' => $aid, 'post_parent' => $only ) );
update_post_meta( $only, '_bricks_page_content_2', array( array( 'id' => (string) $xid, 'name' => 'section', 'parent' => 0, 'children' => array(), 'settings' => array() ) ) );
$listed = Files::ids( $only );
dvx_ok( array( $uid ) === $listed, 'files: only what the page uses is listed (not a file that was just uploaded to it, not a number of another block, not the id of a builder element)' );
update_post_meta( $only, '_bricks_page_header_2', array( array( 'id' => 'h1', 'name' => 'image', 'settings' => array( 'image' => array( 'id' => $aid, 'url' => wp_get_attachment_url( $aid ), 'size' => 'full' ) ) ) ) );
dvx_ok( in_array( $aid, Files::ids( $only ), true ), 'files: the header or footer template data of a builder page counts too' );
dvx_ok( array_values( \DavixWP\Modules\Integrations\Posts\Images::of( $only ) ) === array_values( array_intersect( Files::ids( $only ), \DavixWP\Modules\Integrations\Posts\Images::of( $only ) ) ), 'files: the pictures are the images among the files' );
wp_delete_post( $only, true );
foreach ( array( $u_used, $u_attach, $u_other ) as $f ) {
    wp_delete_attachment( $f['id'], true );
}
