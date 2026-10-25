<?php
/**
 * Integration tests for the integrations: the images of a post, the Posts list actions, and the SEO plugin fill. No network. Included by run.php.
 */

use DavixWP\Jobs\Queue;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Modules\Integrations\Posts\Images;
use DavixWP\Media\TextWriter;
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
$res    = ListActions::queue( ListActions::ALT, array( $int_post ) );
$after  = Queue::counts();
dvx_ok( 2 === $res['queued'] && 1 === $res['skipped'], 'integrations: alt text is queued for the images without it, the others are skipped' );
dvx_ok( $after['queued'] - $before['queued'] === 2, 'integrations: two jobs were queued' );
$bulk = ListActions::offer( array( 'trash' => 'Move to Trash' ) );
dvx_ok( isset( $bulk['trash'] ) && 'Davix H2I' === $bulk[ ListActions::OPEN ], 'integrations: the lists get one bulk action, Davix H2I, next to the others' );

// the SEO fill: only when a supported plugin is active
$seo = Seo::detect();
if ( $seo ) {
    $res = Seo::apply( $int_post, array( 'title' => 'A <b>title</b>', 'description' => 'A description', 'keywords' => 'one, two, three, four' ) );
    dvx_ok( ! is_wp_error( $res ) && 'A title' === get_post_meta( $int_post, $seo['title'], true ), 'integrations: the SEO title is saved in ' . $seo['label'] . ' (tags removed)' );
    dvx_ok( count( explode( ',', (string) get_post_meta( $int_post, $seo['keywords'], true ) ) ) === $seo['keywords_max'], 'integrations: only as many keywords as the plugin takes' );
} else {
    dvx_ok( is_wp_error( Seo::apply( $int_post, array( 'title' => 'T' ) ) ), 'integrations: without an SEO plugin the fill is refused' );
}

// saving into a post: each field is read before, written, read again, and the answer says what it was, what it is and whether it holds
$fields = \DavixWP\Modules\Integrations\Posts\Fields::write( $int_post, array( 'title' => 'A new <b>title</b>', 'excerpt' => 'A short excerpt', 'nothing' => 'ignored' ) );
dvx_ok( ! is_wp_error( $fields ) && 2 === count( $fields ), 'integrations: only the fields a post has are written' );
dvx_ok( 'Integration list' === $fields[0]['before'] && 'A new title' === $fields[0]['after'] && $fields[0]['ok'] && 'A new title' === get_post( $int_post )->post_title, 'integrations: a saved field reports what it was and what it is now' );
$hold = function ( $data ) {
    $data['post_title'] = 'Held back';
    return $data;
};
add_filter( 'wp_insert_post_data', $hold );
$fields = \DavixWP\Modules\Integrations\Posts\Fields::write( $int_post, array( 'title' => 'Another title' ) );
remove_filter( 'wp_insert_post_data', $hold );
dvx_ok( ! $fields[0]['ok'] && 'Held back' === $fields[0]['after'], 'integrations: a field that did not take the new text is reported as not saved' );

// text saved on a file is checked the same way
$before = TextWriter::snapshot( 'ai.content.caption', $int_c );
$applied = TextWriter::apply_approved( 'ai.content.caption', $int_c, array( 'caption' => 'A new caption', 'hashtags' => array() ) );
$rows = TextWriter::changes( $before, TextWriter::snapshot( 'ai.content.caption', $int_c ), $applied['applied'] );
dvx_ok( 1 === count( $rows ) && $rows[0]['ok'] && 'A new caption' === $rows[0]['after'], 'integrations: a saved caption is read back and matches' );
$current = TextWriter::current( 'ai.content.caption', $int_c );
dvx_ok( 'A new caption' === $current['caption'], 'integrations: the review can show what the file holds now' );

global $wpdb;
$wpdb->query( 'DELETE FROM ' . \DavixWP\Core\Installer::jobs_table() . ' WHERE object_id IN (' . implode( ',', array_map( 'intval', $int_ids ) ) . ')' ); // phpcs:ignore WordPress.DB
foreach ( array_merge( $int_ids, array( $int_post ) ) as $int_id ) {
    wp_delete_post( $int_id, true );
}
