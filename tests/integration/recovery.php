<?php
/**
 * Integration tests for recovering the original of a changed file: how long it is kept, putting it back from a row of History (the file and its text),
 * and what a row says once the time has passed. Included by run.php.
 */

use DavixWP\Connection\ClientFactory;
use DavixWP\Core\Options;
use DavixWP\History\Repository;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Media\BackupStore;
use DavixWP\Media\Recovery;
use DavixWP\Modules\History\Rest\Routes as HistoryRoutes;
use DavixWP\Operations\Executor;

$rc = new Dvx_Fake_Client();
ClientFactory::set_override( $rc );
$rc->answers['__bytes']             = dvx_small_jpeg_bytes();
$rc->answers['images.optimize']     = array( 200, array( 'results' => array( array( 'url' => 'http://fake.test/image/rc1.jpg', 'format' => 'jpeg', 'sizeBytes' => 10, 'width' => 800, 'height' => 600, 'file_id' => 'rc1' ) ) ) );
$rc->answers['ai.content.alt-text'] = array( 200, array( 'result' => array( 'alt_text' => 'A red barn', 'long_description' => 'A barn by a lake.' ) ) );

// the time is a setting: a number and a unit
Options::update( 'runtime', array( 'keep_originals' => 3, 'keep_originals_unit' => 'hours' ) );
dvx_ok( 3 * HOUR_IN_SECONDS === Recovery::window() && '3 hours' === Recovery::window_label(), 'recovery: the time to keep originals is 3 hours' );
Options::update( 'runtime', array( 'keep_originals' => 45, 'keep_originals_unit' => 'minutes' ) );
dvx_ok( 45 * MINUTE_IN_SECONDS === Recovery::window() && '45 minutes' === Recovery::window_label(), 'recovery: it can be set in minutes' );
Options::update( 'runtime', array( 'keep_originals' => 2, 'keep_originals_unit' => 'hours' ) );

$rc_att  = AttachmentWriter::import( dvx_make_jpeg( 1200, 900, 98 ), array( 'filename' => 'dvx-recovery.jpg', 'mime' => 'image/jpeg' ) );
$rc_id   = $rc_att['id'];
$rc_size = filesize( get_attached_file( $rc_id ) );
update_post_meta( $rc_id, '_wp_attachment_image_alt', 'Old alt' );

// a file changed: the row offers to recover it, and the time it is kept until
$o   = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $rc_id, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$res = Executor::commit( $o['preview']['token'], array( 'mode' => 'replace' ) );
$row = Repository::find( $res['history_id'] );
$st  = Recovery::state( $row );
dvx_ok( 'available' === $st['state'] && 'file' === $st['kind'] && '' !== $st['until'], 'recovery: a replaced file can be recovered, and says until when' );

// text changed: the original text is kept too
$o2   = Executor::run( array( 'operation' => 'ai.content.alt-text', 'object_id' => $rc_id, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$txt  = Executor::commit_text( 'ai.content.alt-text', $rc_id, array( 'alt_text' => 'A red barn at dusk', 'long_description' => 'A barn.' ) );
$trow = Repository::find( $txt['history_id'] );
dvx_ok( 'A red barn at dusk' === get_post_meta( $rc_id, '_wp_attachment_image_alt', true ) && 'available' === Recovery::state( $trow )['state'] && 'text' === Recovery::state( $trow )['kind'], 'recovery: written text can be recovered' );

// a second change does not replace the original that is kept
Executor::commit_text( 'ai.content.alt-text', $rc_id, array( 'alt_text' => 'Third alt', 'long_description' => 'Third.' ) );
$kept = get_post_meta( $rc_id, Recovery::TEXT_META, true );
dvx_ok( 'Old alt' === $kept['fields']['alt'], 'recovery: a later change never replaces the original that is kept' );

// the text goes back to what it was
dvx_ok( Recovery::restore( $trow ) && 'Old alt' === get_post_meta( $rc_id, '_wp_attachment_image_alt', true ), 'recovery: the original text is put back' );
// the file goes back too
dvx_ok( Recovery::restore( $row ) && filesize( get_attached_file( $rc_id ) ) === $rc_size, 'recovery: the original file is put back' );
dvx_ok( 'none' === Recovery::state( $row )['state'], 'recovery: once put back there is nothing more to recover' );

// the time has passed: the original is deleted and the row says so
$o     = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $rc_id, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$res2  = Executor::commit( $o['preview']['token'], array( 'mode' => 'replace' ) );
$row2  = Repository::find( $res2['history_id'] );
$b     = get_post_meta( $rc_id, BackupStore::META, true );
$b['time'] = time() - 3 * HOUR_IN_SECONDS;
update_post_meta( $rc_id, BackupStore::META, $b );
Repository::update( $row2['id'], array( 'created_at' => gmdate( 'Y-m-d H:i:s', time() - 3 * HOUR_IN_SECONDS ) ) );
$row2 = Repository::find( $row2['id'] );
dvx_ok( ! BackupStore::has( $rc_id ), 'recovery: after the time a backup is not kept any more' );
dvx_ok( 'expired' === Recovery::state( $row2 )['state'] && ! Recovery::restore( $row2 ), 'recovery: the row says it cannot be recovered, and nothing is put back' );

// the REST row carries it for both History views
$data = ( new ReflectionMethod( HistoryRoutes::class, 'present' ) );
$data->setAccessible( true );
$shown = $data->invoke( new HistoryRoutes(), $row2 );
dvx_ok( 'expired' === $shown['recovery']['state'] && false === $shown['can_restore'], 'recovery: History shows the row as not recoverable' );

// the purge deletes what is old
update_post_meta( $rc_id, Recovery::TEXT_META, array( 'time' => time() - 5 * HOUR_IN_SECONDS, 'fields' => array( 'alt' => 'x' ) ) );
Recovery::purge();
dvx_ok( '' === get_post_meta( $rc_id, Recovery::TEXT_META, true ), 'recovery: the purge deletes the originals that were kept long enough' );


// the kept original is never an item of the Media Library: a replace adds nothing there, and the file sits in a closed folder
$count = function () {
    return (int) ( new WP_Query( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false ) ) )->found_posts;
};
$rc_att2 = AttachmentWriter::import( dvx_make_jpeg( 1200, 900, 98 ), array( 'filename' => 'dvx-recovery2.jpg', 'mime' => 'image/jpeg' ) );
$rc_id2  = $rc_att2['id'];
$rc_size2 = filesize( get_attached_file( $rc_id2 ) );
$before_count = $count();
$o    = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $rc_id2, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$res3 = Executor::commit( $o['preview']['token'], array( 'mode' => 'replace' ) );
$kept_path = get_post_meta( $rc_id2, BackupStore::META, true )['path'];
dvx_ok( $count() === $before_count && is_file( $kept_path ) && false !== strpos( $kept_path, '/davix-h2i/backups/' ), 'recovery: the kept original is not an item of the Media Library' );

// replaced, then the file is deleted from the Media Library: its original is still kept, out of sight, and can be brought back
$row3 = Repository::find( $res3['history_id'] );
wp_delete_attachment( $rc_id2, true );
dvx_ok( 'available' === Recovery::state( $row3 )['state'] && 'deleted' === Recovery::state( $row3 )['kind'], 'recovery: a deleted file can still be recovered for the set time' );
$lib = $count();
dvx_ok( Recovery::restore( $row3 ), 'recovery: the deleted file is brought back' );
$back = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'DESC' ) );
dvx_ok( $count() === $lib + 1 && $back && filesize( get_attached_file( $back[0]->ID ) ) === $rc_size2, 'recovery: it returns as one new item holding the original file' );
wp_delete_attachment( $back[0]->ID, true );

// a copy was saved and the original is deleted: the original is kept too
$rc_att3 = AttachmentWriter::import( dvx_make_jpeg( 1000, 800, 98 ), array( 'filename' => 'dvx-recovery3.jpg', 'mime' => 'image/jpeg' ) );
$rc_id3  = $rc_att3['id'];
$rc_size3 = filesize( get_attached_file( $rc_id3 ) );
$o    = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $rc_id3, 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$res4 = Executor::commit( $o['preview']['token'], array( 'mode' => 'copy', 'name' => 'dvx-recovery3-small' ) );
$row4 = Repository::find( $res4['history_id'] );
dvx_ok( 'none' === Recovery::state( $row4 )['state'], 'recovery: a saved copy leaves the original in place: nothing to recover while it is there' );
wp_delete_attachment( $rc_id3, true );
dvx_ok( 'available' === Recovery::state( $row4 )['state'], 'recovery: the original deleted after a copy was saved is kept' );
dvx_ok( Recovery::restore( $row4 ), 'recovery: and brought back' );
$back2 = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'DESC' ) );
dvx_ok( $back2 && filesize( get_attached_file( $back2[0]->ID ) ) === $rc_size3, 'recovery: with the original file' );
wp_delete_attachment( $back2[0]->ID, true );
wp_delete_attachment( $res4['attachment_ids'][0], true );

// after the time it is gone for good
$rc_att4 = AttachmentWriter::import( dvx_make_jpeg( 900, 700, 98 ), array( 'filename' => 'dvx-recovery4.jpg', 'mime' => 'image/jpeg' ) );
$o    = Executor::run( array( 'operation' => 'images.optimize', 'object_id' => $rc_att4['id'], 'source' => 'drawer', 'preview' => true, 'fresh' => true ) );
$res5 = Executor::commit( $o['preview']['token'], array( 'mode' => 'copy' ) );
$row5 = Repository::find( $res5['history_id'] );
wp_delete_attachment( $rc_att4['id'], true );
$all = get_option( Recovery::DELETED );
$all[ $rc_att4['id'] ]['time'] = time() - 5 * HOUR_IN_SECONDS;
update_option( Recovery::DELETED, $all );
Recovery::purge();
dvx_ok( null === Recovery::deleted_entry( $rc_att4['id'] ) && ! isset( get_option( Recovery::DELETED )[ $rc_att4['id'] ] ) && ! Recovery::restore( $row5 ), 'recovery: after the time a deleted file is gone for good' );
wp_delete_attachment( $res5['attachment_ids'][0], true );


// the fields of a post written through the sidebar: the row carries the original and History puts it back
$rc_post = wp_insert_post( array( 'post_title' => 'Original title', 'post_excerpt' => 'Original excerpt', 'post_status' => 'publish', 'post_content' => 'Body' ) );
wp_set_current_user( 1 );
$req = new \WP_REST_Request( 'POST', '/davix-h2i/v2/integrations/post/apply' );
$req->set_body_params( array( 'post_id' => $rc_post, 'operation' => 'ai.content.title', 'fields' => array( 'title' => 'Generated title', 'excerpt' => 'Generated excerpt' ) ) );
$res = rest_do_request( $req );
$prow = Repository::query( array( 'object_id' => $rc_post ) )['items'][0];
dvx_ok( 200 === $res->get_status() && 'Generated title' === get_post( $rc_post )->post_title && 'available' === Recovery::state( $prow )['state'] && 'post' === Recovery::state( $prow )['kind'], 'recovery: a change to the fields of a post can be recovered' );
dvx_ok( Recovery::restore( $prow ) && 'Original title' === get_post( $rc_post )->post_title && 'Original excerpt' === get_post( $rc_post )->post_excerpt, 'recovery: the original fields of the post are put back' );
// the time passes: the original is gone and the row says so
$prow['created_at'] = gmdate( 'Y-m-d H:i:s', time() - 5 * HOUR_IN_SECONDS );
Repository::update( $prow['id'], array( 'created_at' => $prow['created_at'] ) );
Recovery::purge();
$prow = Repository::find( $prow['id'] );
dvx_ok( 'expired' === Recovery::state( $prow )['state'] && empty( $prow['result']['recover']['fields'] ) && ! Recovery::restore( $prow ), 'recovery: after the time the post fields are not kept and the row says so' );
wp_delete_post( $rc_post, true );

BackupStore::delete( $rc_id );
wp_delete_attachment( $rc_id, true );
