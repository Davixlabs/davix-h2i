<?php
/**
 * Integration tests for the site variables of the render actions ({site_name}, {post_title} ...). No network. Included by run.php.
 */

use DavixWP\Modules\Render\Tokens;

$groups = Tokens::groups();
dvx_ok( isset( $groups[ __( 'Site', 'davix-h2i' ) ], $groups[ __( 'Post or page', 'davix-h2i' ) ] ), 'variables: they are offered in groups for the menu' );
dvx_ok( count( Tokens::for_menu() ) === count( Tokens::supported() ) && isset( Tokens::supported()['{site_tagline}'], Tokens::supported()['{today}'] ), 'variables: the menu lists every one' );

$vp = wp_insert_post( array( 'post_title' => 'Variable post', 'post_excerpt' => 'About it', 'post_status' => 'publish', 'post_content' => 'Body' ) );
$out = Tokens::expand( '<h1>{post_title}</h1><p>{site_name}</p><i>{today}</i><b>{unknown}</b>', array( 'post_id' => $vp ) );
dvx_ok( false !== strpos( $out, '<h1>Variable post</h1>' ) && false !== strpos( $out, get_bloginfo( 'name' ) ) && false !== strpos( $out, '{unknown}' ), 'variables: filled from the post and the site; what is not a variable stays' );
dvx_ok( false === strpos( Tokens::expand( '{post_title}', array() ), 'Variable post' ), 'variables: with no post they are empty, not guessed' );
$kept = Tokens::expand( 'Hello {{customer}} from {site_name}', array() );
dvx_ok( false !== strpos( $kept, '{{customer}}' ), 'variables: the {{double}} ones the person fills in are never touched here' );
wp_delete_post( $vp, true );

// the render actions fill them for the post being edited
$ctx    = \DavixWP\Core\Services::get( 'context' );
$module = new \DavixWP\Modules\Render\RenderModule();
$vp2    = wp_insert_post( array( 'post_title' => 'Edited post', 'post_status' => 'publish', 'post_content' => 'x' ) );
$p      = $module->expand_tokens( array( 'html' => '<b>{post_title}</b>', 'css' => 'a{}' ), 'render.html-to-pdf', array( 'object_id' => 0, 'post_id' => $vp2 ) );
dvx_ok( '<b>Edited post</b>' === $p['html'], 'variables: HTML to PDF fills them for the post being edited, with no file chosen' );
wp_delete_post( $vp2, true );
