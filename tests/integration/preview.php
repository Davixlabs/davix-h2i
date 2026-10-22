<?php
/**
 * Integration tests for the two-step run: look first (nothing is saved), then Save, or Retry (nothing was touched). Uses the fake service client.
 * Included by run.php.
 */

use DavixWP\Connection\ClientFactory;
use DavixWP\History\Repository;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Media\BackupStore;
use DavixWP\Operations\Executor;
use DavixWP\Operations\Preview;

$pv = new Dvx_Fake_Client();
ClientFactory::set_override( $pv );
$pv->answers['__bytes']          = dvx_small_jpeg_bytes();
$pv->answers['images.optimize']  = array( 200, array( 'results' => array( array( 'url' => 'http://fake.test/image/pv1.jpg', 'format' => 'jpeg', 'sizeBytes' => 10, 'width' => 800, 'height' => 600, 'file_id' => 91 ) ) ) );
$pv->answers['ai.content.alt-text'] = array( 200, array( 'result' => array( 'alt_text' => 'A red barn', 'long_description' => 'A barn by a lake.' ) ) );

$pv_att  = AttachmentWriter::import( dvx_make_jpeg( 1200, 900, 98 ), array( 'filename' => 'dvx-preview.jpg', 'mime' => 'image/jpeg' ) );
$pv_id   = $pv_att['id'];
$pv_size = filesize( get_attached_file( $pv_id ) );
$pv_rows = count( Repository::query( array( 'object_id' => $pv_id ) )['items'] );

// first step: the result is kept, nothing else happens
$o = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $pv_id, 'source' => 'drawer', 'preview' => true ) );
dvx_ok( $o['ok'] && 'files' === $o['preview']['kind'] && 1 === count( $o['preview']['files'] ), 'preview: the result is kept for the person to look at' );
dvx_ok( filesize( get_attached_file( $pv_id ) ) === $pv_size && ! BackupStore::has( $pv_id ), 'preview: the original is not touched' );
dvx_ok( count( Repository::query( array( 'object_id' => $pv_id ) )['items'] ) === $pv_rows, 'preview: nothing is written to History' );
dvx_ok( array() === $o['attachment_ids'], 'preview: nothing is added to the Media Library' );
$pv_file = $o['preview']['files'][0];
dvx_ok( $pv_file['size'] > 0 && 'image/jpeg' === $pv_file['mime'] && $pv_file['width'] > 0 && 0 === strpos( $pv_file['url'], 'http' ), 'preview: size, type, dimensions and an address to show it from' );
$pv_token = $o['preview']['token'];
dvx_ok( Preview::valid_token( $pv_token ) && null !== Preview::load( $pv_token ), 'preview: it can be found again by its token' );

// Retry: removed, and the original is exactly as it was
Preview::discard( $pv_token );
dvx_ok( null === Preview::load( $pv_token ), 'retry: the kept result is removed' );
dvx_ok( filesize( get_attached_file( $pv_id ) ) === $pv_size, 'retry: the original is exactly as it was' );

// a retry is a new call, not an answer to the earlier identical one
$pv->calls = array();
Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $pv_id, 'source' => 'drawer', 'preview' => true ) );
Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $pv_id, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
dvx_ok( $pv->calls[0][2]['idempotencyKey'] !== $pv->calls[1][2]['idempotencyKey'], 'retry: a deliberate retry carries its own idempotency key' );

// Save as a new copy
$o     = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $pv_id, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$saved = Executor::commit( $o['preview']['token'], array( 'mode' => 'copy', 'name' => 'dvx-preview-small' ) );
dvx_ok( $saved['ok'] && 1 === count( $saved['attachment_ids'] ) && $saved['attachment_ids'][0] !== $pv_id, 'save: a new copy is made' );
dvx_ok( false !== strpos( get_post_field( 'post_name', $saved['attachment_ids'][0] ) . get_attached_file( $saved['attachment_ids'][0] ), 'dvx-preview-small' ), 'save: the copy has the name that was chosen' );
dvx_ok( filesize( get_attached_file( $pv_id ) ) === $pv_size, 'save as copy: the original is not touched' );
dvx_ok( $saved['history_id'] > 0 && 'drawer' === Repository::find( $saved['history_id'] )['source'], 'save: History records it now' );
dvx_ok( null === Preview::load( $o['preview']['token'] ), 'save: the kept result is cleaned up' );

// Save and replace the original
$o     = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $pv_id, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$saved2 = Executor::commit( $o['preview']['token'], array( 'mode' => 'replace' ) );
dvx_ok( $saved2['ok'] && filesize( get_attached_file( $pv_id ) ) < $pv_size && BackupStore::has( $pv_id ), 'save as replace: the original is replaced and a backup is kept' );
dvx_ok( null === Executor::commit( str_repeat( '0', 32 ) )['history_id'] || false === Executor::commit( str_repeat( '0', 32 ) )['ok'], 'save: an unknown or expired result is refused' );

// text results: shown first, saved (possibly edited) afterwards
$o = Executor::run( array( 'operation' => 'ai.content.alt-text', 'object_id' => $pv_id, 'source' => 'drawer', 'preview' => true ) );
dvx_ok( $o['ok'] && 'text' === $o['preview']['kind'] && 'A red barn' === $o['text']['alt_text'], 'preview: a text result comes back to be read' );
dvx_ok( 'A red barn' !== get_post_meta( $pv_id, '_wp_attachment_image_alt', true ), 'preview: a text result is not saved before Save' );
$t = Executor::commit_text( 'ai.content.alt-text', $pv_id, array_merge( $o['text'], array( 'alt_text' => 'A red barn at dusk' ) ) );
dvx_ok( $t['ok'] && 'A red barn at dusk' === get_post_meta( $pv_id, '_wp_attachment_image_alt', true ), 'save: the edited text is saved' );
dvx_ok( Repository::find( $t['history_id'] )['status'] === 'success', 'save: a text result is recorded in History' );

foreach ( array_merge( $saved['attachment_ids'], array( $pv_id ) ) as $pv_del ) {
    wp_delete_post( $pv_del, true );
}
ClientFactory::set_override( null );
ClientFactory::reset();
