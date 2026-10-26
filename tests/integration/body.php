<?php
/**
 * Integration tests for the body text of a post or page: the words of its paragraphs and headings are read in order, and new words go back into the
 * same places without touching pictures or layout. Included by run.php.
 */

use DavixWP\Modules\Integrations\Posts\Body;
use DavixWP\Modules\Integrations\Posts\Fields;

$blocks = '<!-- wp:heading --><h2 class="wp-block-heading">Welcom home</h2><!-- /wp:heading -->'
    . '<!-- wp:image {"id":5} --><figure class="wp-block-image"><img src="x.jpg" class="wp-image-5"/></figure><!-- /wp:image -->'
    . '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column"><!-- wp:paragraph --><p class="big">We sell good thing &amp; more.</p><!-- /wp:paragraph --></div><!-- /wp:column --></div><!-- /wp:columns -->';

dvx_ok( array( 'Welcom home', 'We sell good thing & more.' ) === Body::units( $blocks ), 'body: the words of the headings and paragraphs are read in order, also inside columns' );
dvx_ok( "Welcom home\n\nWe sell good thing & more." === Body::text( $blocks ), 'body: the text is the paragraphs one after the other' );

$new = Body::replace( $blocks, "Welcome home\n\nWe sell good things & more." );
dvx_ok( is_string( $new ) && false !== strpos( $new, '<h2 class="wp-block-heading">Welcome home</h2>' ) && false !== strpos( $new, '<p class="big">We sell good things &amp; more.</p>' ), 'body: the new words are in the same tags, with their classes' );
dvx_ok( false !== strpos( $new, '<!-- wp:image {"id":5} -->' ) && false !== strpos( $new, 'wp-image-5' ) && false !== strpos( $new, '<!-- wp:columns -->' ), 'body: the picture and the columns are left as they were' );
dvx_ok( null === Body::replace( $blocks, 'Only one paragraph came back.' ), 'body: with a different number of paragraphs nothing is changed' );

$classic = "Hello wrold.\n\nSecond one here.";
dvx_ok( array( 'Hello wrold.', 'Second one here.' ) === Body::units( $classic ), 'body: an ordinary text is read paragraph by paragraph' );
dvx_ok( "Hello world.\n\nSecond one here." === Body::replace( $classic, "Hello world.\n\nSecond one here." ), 'body: and written back the same way' );

// through a post: read, write, and what the read says afterwards
$body_post = wp_insert_post( array( 'post_title' => 'Body test', 'post_status' => 'publish', 'post_type' => 'post', 'post_content' => $blocks ) );
dvx_ok( isset( Fields::read( $body_post )['content'] ), 'body: a post has the body text as a field' );
$changes = Fields::write( $body_post, array( 'content' => "Welcome home\n\nWe sell good things & more." ) );
dvx_ok( ! is_wp_error( $changes ) && $changes[0]['ok'] && false !== strpos( get_post_field( 'post_content', $body_post ), 'wp-image-5' ), 'body: writing it changes the words and keeps the picture' );
$changes = Fields::write( $body_post, array( 'content' => 'One paragraph only.' ) );
dvx_ok( ! is_wp_error( $changes ) && ! $changes[0]['ok'], 'body: a text with another number of paragraphs is reported as not saved' );
wp_delete_post( $body_post, true );
