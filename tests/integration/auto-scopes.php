<?php
/**
 * Integration tests for the Automatic rules by what starts them: an upload of one kind of file, or a post that is published or updated (working on the
 * post or on the files it uses). Included by run.php.
 */

use DavixWP\Core\AutoKinds;
use DavixWP\Core\AutoPosts;
use DavixWP\Core\AutoRules;
use DavixWP\Media\AttachmentWriter;

wp_set_current_user( 1 );
global $wpdb;

// which actions fit which kind of file
$alt = AutoRules::action( 'ai.content.alt-text' );
dvx_ok( AutoKinds::fits( $alt, 'image' ) && ! AutoKinds::fits( $alt, 'pdf' ), 'auto: an action for pictures is offered for pictures only' );
$social = AutoRules::action( 'render.social-card' );
dvx_ok( ! AutoKinds::fits( $social, 'image' ), 'auto: an action that works on a post is not offered for files' );
dvx_ok( 'image' === AutoKinds::of_mime( 'image/png' ) && 'pdf' === AutoKinds::of_mime( 'application/pdf' ) && 'other' === AutoKinds::of_mime( 'audio/mpeg' ), 'auto: the three kinds of file' );

// a rule saved before rules had a start is read as an upload rule of the kind its action works on
update_option( 'davix_h2i_auto', array( 'rules' => array( array( 'id' => 'rold0001', 'action' => 'ai.content.alt-text', 'enabled' => true, 'types' => array(), 'params' => array() ) ) ) );
\DavixWP\Core\Options::flush_cache();
$old = AutoRules::rules();
dvx_ok( 'file' === $old[0]['target'] && 'image' === $old[0]['kind'] && array( 'upload' ) === $old[0]['on'], 'auto: a rule from before is an upload rule for pictures' );

// rules by start
AutoRules::save( array(
    array( 'action' => 'ai.content.alt-text', 'target' => 'file', 'kind' => 'image', 'params' => array() ),
    array( 'action' => 'ai.content.alt-text', 'target' => 'files:image', 'generated' => true, 'on' => array( 'update' ), 'post_types' => array( 'post', 'nope' ), 'params' => array() ),
    array( 'action' => 'render.social-card', 'target' => 'post', 'on' => array( 'publish', 'update', 'bogus' ), 'post_types' => array( 'page' ), 'params' => array() ),
) );
$rules = AutoRules::rules();
dvx_ok( 3 === count( $rules ) && 'file' === $rules[0]['target'] && array( 'upload' ) === $rules[0]['on'], 'auto: an upload rule starts on upload' );
dvx_ok( 'files:image' === $rules[1]['target'] && 'image' === $rules[1]['kind'] && array( 'update' ) === $rules[1]['on'] && array( 'post' ) === $rules[1]['post_types'], 'auto: a rule for the pictures of a post keeps its start and its post types, and drops a type that does not exist' );
dvx_ok( 'post' === $rules[2]['target'] && array( 'publish', 'update' ) === $rules[2]['on'] && array( 'page' ) === $rules[2]['post_types'], 'auto: a rule for the post itself can start on publish and on update' );

// a post is updated: the pictures it uses go through the rules of the post's own kind
$img  = AttachmentWriter::import( dvx_make_jpeg( 300, 200, 90 ), array( 'filename' => 'dvx-auto-scope.jpg', 'mime' => 'image/jpeg' ) );
$post = wp_insert_post( array( 'post_title' => 'Dvx auto post', 'post_status' => 'publish', 'post_content' => '<!-- wp:image {"id":' . $img['id'] . '} --><figure class="wp-block-image"><img src="x.jpg" class="wp-image-' . $img['id'] . '"/></figure><!-- /wp:image -->' ) );
delete_transient( 'davix_h2i_auto_post_' . $post );
$jobs_table = \DavixWP\Core\Installer::jobs_table();
$wpdb->query( $wpdb->prepare( "DELETE FROM {$jobs_table} WHERE object_id = %d", $img['id'] ) ); // phpcs:ignore
dvx_ok( 0 === AutoPosts::run( get_post( $post ), 'publish' ), 'auto: a rule that starts on update does nothing when the post is published' );
delete_transient( 'davix_h2i_auto_post_' . $post );
dvx_ok( 1 === AutoPosts::run( get_post( $post ), 'update' ), 'auto: when the post is updated its picture goes through the rules' );
dvx_ok( 0 === AutoPosts::run( get_post( $post ), 'update' ), 'auto: and a post that was just done is left alone for a moment, so the rules never start themselves again' );
$page = wp_insert_post( array( 'post_title' => 'Dvx auto page', 'post_status' => 'publish', 'post_type' => 'page' ) );
dvx_ok( 0 === AutoPosts::run( get_post( $page ), 'update' ), 'auto: a rule of posts does not run for a page' );

$wpdb->query( $wpdb->prepare( "DELETE FROM {$jobs_table} WHERE object_id = %d", $img['id'] ) ); // phpcs:ignore
delete_transient( 'davix_h2i_auto_post_' . $post );
wp_delete_post( $post, true );
wp_delete_post( $page, true );
wp_delete_attachment( $img['id'], true );
AutoRules::save( array() );
