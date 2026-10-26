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

// rules that write a text of the post itself
use DavixWP\Modules\Integrations\Posts\AutoText;

$tp = wp_insert_post( array( 'post_title' => 'Welcom home', 'post_status' => 'publish', 'post_content' => 'We sell good thing.', 'post_excerpt' => '' ) );
$write = AutoText::plan( 'write', array( 'field' => 'excerpt' ), $tp );
dvx_ok( $write && 'ai.write' === $write['operation'] && 'write' === $write['params']['task'] && '' === $write['params']['text'] && 'excerpt' === $write['params']['_apply']['field'], 'auto text: an empty excerpt is written from what the page says' );
dvx_ok( null === AutoText::plan( 'write', array( 'field' => 'title' ), $tp ), 'auto text: a text that is there is never replaced by a write rule' );
$fix = AutoText::plan( 'fix', array( 'field' => 'title' ), $tp );
dvx_ok( $fix && 'fix' === $fix['params']['task'] && 'Welcom home' === $fix['params']['text'], 'auto text: a rule that corrects works on the text that is there' );
dvx_ok( null === AutoText::plan( 'fix', array( 'field' => 'excerpt' ), $tp ), 'auto text: an empty field has nothing to correct' );
$sum = AutoText::plan( 'summarize', array( 'field' => 'excerpt' ), $tp );
dvx_ok( $sum && 'summarize' === $sum['params']['task'] && false !== strpos( $sum['params']['text'], 'We sell good thing' ), 'auto text: a summary is made from the words of the page' );

AutoText::apply( array( 'ok' => true, 'text' => array( 'written_text' => 'Welcome home' ) ), array( 'apply' => $fix['params']['_apply'] ) );
dvx_ok( 'Welcome home' === get_the_title( $tp ), 'auto text: the text that came back goes into the field' );
dvx_ok( null === AutoText::plan( 'fix', array( 'field' => 'title' ), $tp ), 'auto text: a text the rule already did is not done again' );
$late = AutoText::plan( 'rewrite', array( 'field' => 'title' ), $tp );
wp_update_post( array( 'ID' => $tp, 'post_title' => 'A person wrote this' ) );
AutoText::apply( array( 'ok' => true, 'text' => array( 'written_text' => 'Machine title' ) ), array( 'apply' => $late['params']['_apply'] ) );
dvx_ok( 'A person wrote this' === get_the_title( $tp ), 'auto text: a text changed by a person in the meantime is left alone' );
AutoText::apply( array( 'ok' => true, 'text' => array( 'written_text' => 'A short note.' ) ), array( 'apply' => $write['params']['_apply'] ) );
dvx_ok( 'A short note.' === get_post_field( 'post_excerpt', $tp ), 'auto text: an empty excerpt is filled' );
wp_delete_post( $tp, true );

// the list of actions is organized like the tabs of the Media Library sidebar
$index = \DavixWP\Rest\AutoRoutes::index();
$sec   = function ( $action, $kind ) use ( $index ) {
    return isset( $index['actions'][ $action ]['sections'][ $kind ]['label'] ) ? $index['actions'][ $action ]['sections'][ $kind ]['label'] : '';
};
dvx_ok( 'Image' === $sec( 'images.chips', 'image' ) && 'Image' === $sec( 'images.resize', 'image' ), 'sections: image actions are under Image' );
dvx_ok( 'Write' === $sec( 'ai.content.alt-text', 'image' ) && 'Write' === $sec( 'ai.content.seo', 'pdf' ), 'sections: what is written about a file is under Write' );
dvx_ok( 'Analyze' === $sec( 'ai.images.moderate', 'image' ), 'sections: what reads a file and answers is under Analyze' );
dvx_ok( 'Render' === $sec( 'render.html-to-pdf', 'pdf' ), 'sections: HTML to image or PDF is under Render' );
dvx_ok( 'PDF' === $sec( 'pdfs.optimize', 'pdf' ) || 'PDF' === $sec( 'pdfs.split', 'pdf' ), 'sections: PDF actions are under PDF' );
dvx_ok( 'Several steps' === $index['actions']['images.chips']['label'], 'sections: the pipeline of image steps is one entry called Several steps' );

// files Davix H2I already changed are left alone unless the rule says so
use DavixWP\Media\StateMarker;

$tf = AttachmentWriter::import( dvx_make_jpeg( 150, 100, 90 ), array( 'filename' => 'dvx-touched.jpg', 'mime' => 'image/jpeg' ) );
delete_post_meta( $tf['id'], StateMarker::GENERATED );
delete_post_meta( $tf['id'], StateMarker::META );
dvx_ok( ! StateMarker::is_touched( $tf['id'] ), 'touched: a file nothing has changed is not touched' );
StateMarker::set( $tf['id'], array( 'operation' => 'images.chips', 'params_hash' => 'x' ) );
dvx_ok( StateMarker::is_touched( $tf['id'] ) && ! StateMarker::is_generated( $tf['id'] ), 'touched: a file an action changed is touched, even though it is not a new file' );
$tpost = wp_insert_post( array( 'post_title' => 'Dvx touched post', 'post_status' => 'publish', 'post_content' => '<!-- wp:image {"id":' . $tf['id'] . '} --><figure class="wp-block-image"><img src="x.jpg"/></figure><!-- /wp:image -->' ) );
$jobs_t = \DavixWP\Core\Installer::jobs_table();
$wpdb->query( $wpdb->prepare( "DELETE FROM {$jobs_t} WHERE object_id = %d", $tf['id'] ) ); // phpcs:ignore
AutoRules::save( array( array( 'action' => 'ai.content.alt-text', 'target' => 'files:image', 'on' => array( 'update' ), 'post_types' => array( 'post' ), 'generated' => false, 'params' => array() ) ) );
delete_transient( 'davix_h2i_auto_post_' . $tpost );
dvx_ok( 0 === AutoPosts::run( get_post( $tpost ), 'update' ), 'touched: a rule of a post leaves a picture an earlier rule already changed' );
AutoRules::save( array( array( 'action' => 'ai.content.alt-text', 'target' => 'files:image', 'on' => array( 'update' ), 'post_types' => array( 'post' ), 'generated' => true, 'params' => array() ) ) );
delete_transient( 'davix_h2i_auto_post_' . $tpost );
dvx_ok( 1 === AutoPosts::run( get_post( $tpost ), 'update' ), 'touched: and works on it when the rule allows files that were already changed' );
delete_post_meta( $tf['id'], StateMarker::META );
AutoRules::save( array( array( 'action' => 'ai.content.alt-text', 'target' => 'files:image', 'on' => array( 'update' ), 'post_types' => array( 'post' ), 'generated' => false, 'params' => array() ) ) );
delete_post_meta( $tf['id'], StateMarker::GENERATED );
delete_transient( 'davix_h2i_auto_post_' . $tpost );
dvx_ok( 1 === AutoPosts::run( get_post( $tpost ), 'update' ), 'touched: a picture nothing has changed yet is worked on' );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$jobs_t} WHERE object_id = %d", $tf['id'] ) ); // phpcs:ignore
delete_transient( 'davix_h2i_auto_post_' . $tpost );
wp_delete_post( $tpost, true );
wp_delete_attachment( $tf['id'], true );
AutoRules::save( array() );
