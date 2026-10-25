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

BackupStore::delete( $rc_id );
wp_delete_attachment( $rc_id, true );
