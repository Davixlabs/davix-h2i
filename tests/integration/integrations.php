<?php
/**
 * Integration tests for the integrations: the images of a post, the Posts list actions, and the SEO plugin fill. No network. Included by run.php.
 */

use DavixWP\Jobs\Queue;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Modules\Integrations\Posts\Images;
use DavixWP\Modules\Integrations\Posts\ListActions;
use DavixWP\Modules\Integrations\Seo\Seo;

$int_ids = array();
foreach ( array( 1, 2, 3 ) as $n ) {
    $r = AttachmentWriter::import( dvx_make_jpeg( 120, 90 ), array( 'filename' => "dvx-int-list-$n.jpg", 'mime' => 'image/jpeg' ) );
    delete_post_meta( $r['id'], '_wp_attachment_image_alt' );
    $int_ids[] = $r['id'];
}
list( $int_a, $int_b, $int_c ) = $int_ids;
$int_post = wp_insert_post( array( 'post_title' => 'Integration list', 'post_status' => 'publish', 'post_content' => '<!-- wp:image {"id":' . $int_b . '} --><img class="wp-image-' . $int_b . '" src="x"/><!-- /wp:image -->' ) );
set_post_thumbnail( $int_post, $int_a );
wp_update_post( array( 'ID' => $int_c, 'post_parent' => $int_post ) );

$found = Images::of( $int_post );
sort( $found );
dvx_ok( $int_ids === $found, 'integrations: the featured image, the one in the text and the attached one are all found' );
dvx_ok( array() === Images::of( 999999 ), 'integrations: a post that is not there has no images' );
dvx_ok( array() === Images::images_only( array( $int_post, 0 ) ), 'integrations: only images count' );

update_post_meta( $int_c, '_wp_attachment_image_alt', 'Has alt' );
$before = Queue::counts();
$url    = ListActions::handle( 'http://example.test/edit.php', ListActions::ALT, array( $int_post ) );
$after  = Queue::counts();
dvx_ok( false !== strpos( $url, 'davix_h2i_queued=2' ) && false !== strpos( $url, 'davix_h2i_skipped=1' ), 'integrations: alt text is queued for the images without it, the others are skipped' );
dvx_ok( $after['queued'] - $before['queued'] === 2, 'integrations: two jobs were queued' );
dvx_ok( 'http://example.test/edit.php' === ListActions::handle( 'http://example.test/edit.php', 'trash', array( $int_post ) ), 'integrations: other bulk actions are left alone' );

// the SEO fill: only when a supported plugin is active
$seo = Seo::detect();
if ( $seo ) {
    $res = Seo::apply( $int_post, array( 'title' => 'A <b>title</b>', 'description' => 'A description', 'keywords' => 'one, two, three, four' ) );
    dvx_ok( ! is_wp_error( $res ) && 'A title' === get_post_meta( $int_post, $seo['title'], true ), 'integrations: the SEO title is saved in ' . $seo['label'] . ' (tags removed)' );
    dvx_ok( count( explode( ',', (string) get_post_meta( $int_post, $seo['keywords'], true ) ) ) === $seo['keywords_max'], 'integrations: only as many keywords as the plugin takes' );
} else {
    dvx_ok( is_wp_error( Seo::apply( $int_post, array( 'title' => 'T' ) ) ), 'integrations: without an SEO plugin the fill is refused' );
}

global $wpdb;
$wpdb->query( 'DELETE FROM ' . \DavixWP\Core\Installer::jobs_table() . ' WHERE object_id IN (' . implode( ',', array_map( 'intval', $int_ids ) ) . ')' ); // phpcs:ignore WordPress.DB
foreach ( array_merge( $int_ids, array( $int_post ) ) as $int_id ) {
    wp_delete_post( $int_id, true );
}
