<?php
/**
 * Integration tests for the Make tab of a post: the image variables of a template (filled in by the plugin, asked for everywhere else) and where a new
 * image is put. Included by run.php.
 */

use DavixWP\Media\AttachmentWriter;
use DavixWP\Media\TextWriter;
use DavixWP\Modules\Integrations\Posts\Placement;
use DavixWP\Modules\Library\LibraryModule;
use DavixWP\Modules\Render\Tokens;

wp_set_current_user( 1 );

// which names the plugin fills in by itself
dvx_ok( Tokens::is_variable( 'site_name' ) && Tokens::is_variable( 'product_image_url' ) && Tokens::is_variable( 'product_gallery_3_url' ) && ! Tokens::is_variable( 'my_own' ) && ! Tokens::is_variable( 'product_gallery_x_url' ), 'variables: the plugin knows the ones it fills in, including any gallery image of a product' );
dvx_ok( apply_filters( 'davix_h2i_is_plugin_variable', false, 'post_title' ) && ! apply_filters( 'davix_h2i_is_plugin_variable', false, 'my_own' ), 'variables: the library asks the plugin which ones are its own' );

// a template saved from here declares them, so Studio and the API ask for them; shown here they come back as plain {variables} and are not asked for
$make = new ReflectionMethod( LibraryModule::class, 'for_account' );
$make->setAccessible( true );
$show = new ReflectionMethod( LibraryModule::class, 'for_plugin' );
$show->setAccessible( true );
$saved = $make->invoke( null, '<img src="{product_image_url}"><p>{site_name} {{my_own}}</p>', '.a{background:url({product_gallery_2_url})}', array( array( 'name' => 'my_own', 'required' => true ) ) );
$names = wp_list_pluck( $saved['variables'], 'name' );
dvx_ok( false !== strpos( $saved['html'], '{{product_image_url}}' ) && false !== strpos( $saved['html'], '{{site_name}}' ) && false !== strpos( $saved['html'], '{{my_own}}' ) && false !== strpos( $saved['css'], '{{product_gallery_2_url}}' ), 'variables: saved in the account, the plugin variables are {{variables}} of the template' );
dvx_ok( array( 'my_own', 'product_image_url', 'site_name', 'product_gallery_2_url' ) === $names && true === $saved['variables'][0]['required'] && ! $saved['variables'][1]['required'], 'variables: each is declared once, and the ones the person wrote are untouched' );
$back = $show->invoke( null, array( 'html' => $saved['html'], 'css' => $saved['css'], 'variables' => $saved['variables'] ) );
dvx_ok( '<img src="{product_image_url}"><p>{site_name} {{my_own}}</p>' === $back['html'] && '.a{background:url({product_gallery_2_url})}' === $back['css'] && array( 'my_own' ) === wp_list_pluck( $back['variables'], 'name' ), 'variables: shown here they are plain again, and only the ones the person wrote are asked for' );

if ( class_exists( 'WC_Product_Simple' ) ) {
    $one = AttachmentWriter::import( dvx_make_jpeg( 300, 200, 90 ), array( 'filename' => 'dvx-make-1.jpg', 'mime' => 'image/jpeg' ) );
    $two = AttachmentWriter::import( dvx_make_jpeg( 310, 200, 90 ), array( 'filename' => 'dvx-make-2.jpg', 'mime' => 'image/jpeg' ) );
    $new = AttachmentWriter::import( dvx_make_jpeg( 320, 200, 90 ), array( 'filename' => 'dvx-make-3.jpg', 'mime' => 'image/jpeg' ) );
    $p   = new WC_Product_Simple();
    $p->set_name( 'Dvx make' );
    $p->set_image_id( $one['id'] );
    $p->set_gallery_image_ids( array( $two['id'] ) );
    $pid = $p->save();

    // one variable for the main image and one for each gallery image, counted for this product
    $vars = wp_list_pluck( Tokens::image_variables( $pid ), 'token' );
    dvx_ok( array( '{product_image_url}', '{product_gallery_1_url}' ) === $vars, 'variables: a product has one for its main image and one for each gallery image' );
    $expanded = Tokens::expand( '<img src="{product_image_url}"><img src="{product_gallery_1_url}"><img src="{product_gallery_2_url}">', array( 'post_id' => $pid ) );
    dvx_ok( false !== strpos( $expanded, wp_get_attachment_url( $one['id'] ) ) && false !== strpos( $expanded, wp_get_attachment_url( $two['id'] ) ) && false !== strpos( $expanded, 'src=""' ), 'variables: filled in from the product (a gallery image it does not have is empty)' );
    $route = new ReflectionMethod( 'DavixWP\Modules\Integrations\Rest\Routes', 'context_for' );
    $route->setAccessible( true );
    $ctx = $route->invoke( null, $pid );
    dvx_ok( 2 === count( $ctx['imageVars'] ) && array( 'featured', 'gallery' ) === array_values( array_filter( wp_list_pluck( $ctx['places'], 'id' ), function ( $id ) { return 0 !== strpos( $id, 'replace:' ); } ) ), 'make: the sidebar is told the image variables and where a new image can go' );

    // where a new image goes
    $outcome = array( 'attachment_ids' => array( $new['id'] ) );
    Placement::apply( $outcome, array( 'post_id' => $pid, 'place' => 'gallery' ) );
    dvx_ok( array( $two['id'], $new['id'] ) === wc_get_product( $pid )->get_gallery_image_ids(), 'make: a new image can be added to the product gallery' );
    Placement::apply( $outcome, array( 'post_id' => $pid, 'place' => 'featured' ) );
    dvx_ok( (int) $new['id'] === (int) wc_get_product( $pid )->get_image_id(), 'make: or replace the product image' );
    Placement::apply( array( 'attachment_ids' => array( $two['id'] ) ), array( 'post_id' => $pid, 'place' => 'sidebar' ) );
    dvx_ok( (int) $new['id'] === (int) wc_get_product( $pid )->get_image_id(), 'make: a place the post does not have is ignored' );
    wp_delete_post( $pid, true );
    foreach ( array( $one, $two, $new ) as $dvx_file ) {
        wp_delete_attachment( $dvx_file['id'], true );
    }
}

// a post has a featured image and no gallery
$post = wp_insert_post( array( 'post_title' => 'Dvx make post', 'post_status' => 'publish' ) );
$img  = AttachmentWriter::import( dvx_make_jpeg( 300, 200, 90 ), array( 'filename' => 'dvx-make-post.jpg', 'mime' => 'image/jpeg' ) );
dvx_ok( array( 'featured' ) === array_values( array_filter( wp_list_pluck( Placement::places( get_post( $post ) ), 'id' ), function ( $id ) { return 0 !== strpos( $id, 'replace:' ); } ) ), 'make: a post can have a featured image, and no gallery' );
Placement::apply( array( 'attachment_ids' => array( $img['id'] ) ), array( 'post_id' => $post, 'place' => 'featured' ) );
dvx_ok( (int) $img['id'] === (int) get_post_thumbnail_id( $post ), 'make: the new image becomes the featured image' );
Placement::apply( array( 'attachment_ids' => array( $img['id'] ) ), array( 'post_id' => $post, 'place' => 'gallery' ) );
dvx_ok( (int) $img['id'] === (int) get_post_thumbnail_id( $post ), 'make: a post has no gallery, so nothing else changes' );
wp_delete_post( $post, true );
wp_delete_attachment( $img['id'], true );

// the menu of variables says what each one is about, so the sidebar lists only what exists for what is open
$menu = array();
foreach ( Tokens::for_menu() as $row ) {
    $menu[ $row['token'] ] = $row;
}
dvx_ok( 'site' === $menu['{site_name}']['scope'] && 'post' === $menu['{post_title}']['scope'] && 'excerpt' === $menu['{post_excerpt}']['needs'] && 'tax:category' === $menu['{post_categories}']['needs'], 'variables: a site detail is always there, a post detail needs a post, and some need what the post type has' );
dvx_ok( ( ! class_exists( 'WooCommerce' ) || 'product' === $menu['{product_sku}']['scope'] ) && 'media' === $menu['{selected_image_url}']['scope'] && 'media' === $menu['{selected_file_url}']['scope'], 'variables: a product detail is for products, the address of a file is for a chosen file' );
dvx_ok( Tokens::is_variable( 'selected_file_url' ), 'variables: the address of the chosen file (an image or a PDF) is filled in by the plugin' );

// the fields of a file of the Media Library: written and read back like those of a post, and put back from History
$file = AttachmentWriter::import( dvx_make_jpeg( 300, 200, 90 ), array( 'filename' => 'dvx-file-fields.jpg', 'mime' => 'image/jpeg' ) );
$read = \DavixWP\Modules\Integrations\Posts\Fields::read( $file['id'] );
dvx_ok( isset( $read['title'], $read['excerpt'], $read['description'], $read['alt'] ), 'files: a picture has a title, a caption, a description and an alternative text' );
$rows = \DavixWP\Modules\Integrations\Posts\Fields::write( $file['id'], array( 'alt' => 'A red barn', 'excerpt' => 'The barn in June', 'description' => 'A barn by a lake.' ) );
dvx_ok( ! is_wp_error( $rows ) && 3 === count( $rows ) && $rows[0]['ok'] && $rows[1]['ok'] && $rows[2]['ok'] && 'Caption' === $rows[1]['label'] && 'A red barn' === get_post_meta( $file['id'], '_wp_attachment_image_alt', true ), 'files: the fields are saved and read back, the caption is called a caption' );
\DavixWP\Modules\Integrations\Posts\Fields::restore( $file['id'], array( 'alt' => '', 'excerpt' => '' ) );
dvx_ok( '' === get_post_meta( $file['id'], '_wp_attachment_image_alt', true ) && '' === get_post( $file['id'] )->post_excerpt, 'files: recovery puts them back' );
$ctx = new ReflectionMethod( 'DavixWP\Modules\Integrations\Rest\Routes', 'context_for' );
$ctx->setAccessible( true );
$got = $ctx->invoke( null, $file['id'] );
dvx_ok( true === $got['isFile'] && 'image' === $got['kind'] && 'image' === $got['noun'], 'files: the sidebar is told it is a picture' );
wp_delete_attachment( $file['id'], true );

// documents: a description and a one-line caption, and what kind of file each one is
$doc = TextWriter::normalize( 'ai.content.document-description', array( 'description' => 'A price list.', 'one_liner' => 'Prices for 2026', 'audience' => null ) );
dvx_ok( 'A price list.' === $doc['description'] && 'Prices for 2026' === $doc['one_liner'], 'files: a document gets a description and a one-line caption' );
$pdf_file = wp_tempnam( 'dvx-kind.pdf' );
file_put_contents( $pdf_file, '%PDF-1.4 dvx' );
$pdf = AttachmentWriter::import( $pdf_file, array( 'filename' => 'dvx-kind.pdf', 'mime' => 'application/pdf' ) );
$kind = new ReflectionMethod( 'DavixWP\Modules\Integrations\Rest\Routes', 'kind_of' );
$kind->setAccessible( true );
dvx_ok( 'image' === $kind->invoke( null, 'image/png' ) && 'document' === $kind->invoke( null, 'application/pdf' ) && 'document' === $kind->invoke( null, 'text/plain' ) && 'other' === $kind->invoke( null, 'audio/mpeg' ), 'files: pictures, documents and what the AI cannot read are told apart' );
$ctx = new ReflectionMethod( 'DavixWP\Modules\Integrations\Rest\Routes', 'context_for' );
$ctx->setAccessible( true );
$got = $ctx->invoke( null, $pdf['id'] );
dvx_ok( 'document' === $got['kind'] && ! isset( $got['fields']['alt'] ) && isset( $got['fields']['description'] ), 'files: a PDF has no alternative text, and has a description' );
wp_delete_attachment( $pdf['id'], true );
