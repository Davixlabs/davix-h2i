<?php
/**
 * Integration tests for the integrations: the images of a post, the Posts list actions, and the SEO plugin fill. No network. Included by run.php.
 */

use DavixWP\Jobs\Queue;
use DavixWP\Operations\Executor;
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
dvx_ok( array( $int_a, $int_b ) === $found, 'integrations: the featured image and the one in the text are found, and a file only attached to the post (not used) is not' );
dvx_ok( array() === Images::of( 999999 ), 'integrations: a post that is not there has no images' );
dvx_ok( array() === Images::images_only( array( $int_post, 0 ) ), 'integrations: only images count' );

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

// a suggestion made in the background waits in Review; approving it saves what is ticked and reads it back
\DavixWP\Connection\ClientFactory::set_override( $fake );
$fake->answers['ai.content.caption'] = array( 200, array( 'result' => array( 'caption' => 'Approved caption', 'hashtags' => array() ) ) );
$held = Executor::run( array( 'operation' => 'ai.content.caption', 'object_id' => $int_c, 'source' => 'bulk' ) );
dvx_ok( 'pending_review' === $held['status'] && 'A new caption' === get_post( $int_c )->post_excerpt, 'integrations: a background suggestion is held and changes nothing' );
$approve = new \WP_REST_Request( 'POST', '/davix-h2i/v2/history/' . $held['history_id'] . '/approve' );
$approve->set_param( 'id', $held['history_id'] );
$res = ( new \DavixWP\Modules\History\Rest\Routes() )->approve( $approve );
dvx_ok( ! empty( $res['ok'] ) && 'Approved caption' === get_post( $int_c )->post_excerpt && 'A new caption' === $res['changes'][0]['before'] && $res['changes'][0]['ok'], 'integrations: approving saves it and reports before, after and that it holds' );
dvx_ok( 'success' === \DavixWP\History\Repository::find( $held['history_id'] )['status'], 'integrations: the approved suggestion is recorded as done' );

// who may do what: a person who cannot edit a post cannot read its text or change its fields through the sidebar
$author     = wp_insert_user( array( 'user_login' => 'dvx_author_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => 'author' ) );
$subscriber = wp_insert_user( array( 'user_login' => 'dvx_sub_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
wp_set_current_user( $author );
$req = new \WP_REST_Request( 'GET', '/davix-h2i/v2/integrations/posts/context' );
$req->set_param( 'ids', (string) $int_post );
$res = rest_do_request( $req );
dvx_ok( 200 === $res->get_status() && array() === $res->get_data()['posts'], 'integrations: an author gets nothing for a post they cannot edit' );
$req = new \WP_REST_Request( 'POST', '/davix-h2i/v2/integrations/post/apply' );
$req->set_body_params( array( 'post_id' => $int_post, 'fields' => array( 'title' => 'Hijacked' ) ) );
$res = rest_do_request( $req );
dvx_ok( 403 === $res->get_status() && 'Hijacked' !== get_post( $int_post )->post_title, 'integrations: an author cannot change the fields of a post they cannot edit' );
wp_set_current_user( $subscriber );
$req = new \WP_REST_Request( 'GET', '/davix-h2i/v2/integrations/posts/context' );
$req->set_param( 'ids', (string) $int_post );
dvx_ok( 403 === rest_do_request( $req )->get_status(), 'integrations: a subscriber cannot use the sidebar routes at all' );
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $author );
wp_delete_user( $subscriber );

// an upgrade removes the setting that no longer exists
update_option( 'davix_h2i_ai', array( 'language' => 'fr', 'tone' => '', 'apply' => array( 'policy' => 'auto' ) ), false );
$was = get_option( 'davix_h2i_version' );
update_option( 'davix_h2i_version', '0.0.1', false );
\DavixWP\Core\Installer::maybe_upgrade();
$ai = get_option( 'davix_h2i_ai' );
dvx_ok( ! isset( $ai['apply'] ) && 'fr' === $ai['language'], 'upgrade: the removed text policy is dropped and the language is kept' );
update_option( 'davix_h2i_version', $was, false );
\DavixWP\Core\Options::flush_cache();
delete_option( 'davix_h2i_ai' );

// the SEO fields of a post are written and read back the same way (a SEO plugin is stood in for when the site has none)
if ( ! Seo::detect() ) {
    eval( 'class Davix_SEO_Plugin {}' ); // phpcs:ignore Squiz.PHP.Eval
}
$seo_fields = array( 'seo_title' => 'A search title', 'seo_description' => 'A search description', 'seo_keywords' => 'one, two, three' );
$seo_rows   = \DavixWP\Modules\Integrations\Posts\Fields::write( $int_post, $seo_fields );
$seo_meta   = Seo::detect();
dvx_ok( ! is_wp_error( $seo_rows ) && 3 === count( $seo_rows ) && ! in_array( false, wp_list_pluck( $seo_rows, 'ok' ), true ), 'integrations: the SEO title, description and keywords are saved and read back' );
dvx_ok( 'A search title' === get_post_meta( $int_post, $seo_meta['title'], true ) && 'A search description' === get_post_meta( $int_post, $seo_meta['description'], true ), 'integrations: they are in the own fields of the SEO plugin' );

// the tags and categories of a product are added to what it has, read back, and a suggestion never makes a new category
if ( class_exists( 'WooCommerce' ) ) {
    foreach ( array( 'Dvx Bakery', 'Dvx Drinks' ) as $dvx_cat ) {
        if ( ! term_exists( $dvx_cat, 'product_cat' ) ) {
            wp_insert_term( $dvx_cat, 'product_cat' );
        }
    }
    $dvx_product = new \WC_Product_Simple();
    $dvx_product->set_name( 'Dvx loaf' );
    $dvx_pid = $dvx_product->save();
    $rows    = \DavixWP\Modules\Integrations\Posts\Fields::write( $dvx_pid, array( 'tax:product_tag' => 'dvx-one, dvx-two', 'tax:product_cat' => 'Dvx Bakery, Not A Category' ) );
    dvx_ok( ! is_wp_error( $rows ) && 2 === count( $rows ) && $rows[0]['ok'] && $rows[1]['ok'], 'integrations: tags and categories are saved and read back' );
    dvx_ok( array( 'dvx-one', 'dvx-two' ) === wp_get_object_terms( $dvx_pid, 'product_tag', array( 'fields' => 'names', 'orderby' => 'name' ) ), 'integrations: new tags are created' );
    dvx_ok( array( 'Dvx Bakery' ) === wp_get_object_terms( $dvx_pid, 'product_cat', array( 'fields' => 'names' ) ) && ! term_exists( 'Not A Category', 'product_cat' ), 'integrations: only a category that exists is used, and "Uncategorized" makes way for it' );
    $classified = TextWriter::normalize( 'ai.documents.classify', array( 'label' => 'A', 'confidence' => 0.9, 'alternatives' => array( array( 'label' => 'B', 'confidence' => 0.7 ), array( 'label' => 'C', 'confidence' => 0.2 ) ) ) );
    dvx_ok( array( 'A', 'B' ) === $classified['categories'], 'integrations: the best label and the likely alternatives become the categories' );
    // the same for any taxonomy: what the AI may choose from, a nested category by its path, a new tag, never a new category
    $dvx_parent = term_exists( 'Dvx Parent', 'product_cat' ) ? term_exists( 'Dvx Parent', 'product_cat' ) : wp_insert_term( 'Dvx Parent', 'product_cat' );
    wp_insert_term( 'Dvx Bakery', 'product_cat', array( 'parent' => (int) $dvx_parent['term_id'] ) );
    $dvx_choices = \DavixWP\Modules\Integrations\Posts\Terms::choices( 'product_cat' );
    dvx_ok( in_array( 'Dvx Parent > Dvx Bakery', $dvx_choices, true ) && in_array( 'Dvx Parent', $dvx_choices, true ) && ! in_array( 'Uncategorized', $dvx_choices, true ), 'terms: the choices are the terms that exist, a repeated name by its path, never the default' );
    $dvx_desc = \DavixWP\Modules\Integrations\Posts\Terms::describe( 'product' );
    $dvx_names = wp_list_pluck( $dvx_desc, 'name' );
    dvx_ok( in_array( 'product_cat', $dvx_names, true ) && in_array( 'product_tag', $dvx_names, true ) && ! in_array( 'product_type', $dvx_names, true ), 'terms: a product is offered its categories and tags, not its internal types' );
    $rows = \DavixWP\Modules\Integrations\Posts\Fields::write( $dvx_pid, array( 'tax:product_cat' => 'Dvx Parent > Dvx Bakery, Brand New Category', 'tax:product_tag' => 'dvx-three' ) );
    dvx_ok( ! is_wp_error( $rows ) && $rows[0]['ok'] && $rows[1]['ok'] && ! term_exists( 'Brand New Category', 'product_cat' ) && term_exists( 'dvx-three', 'product_tag' ), 'terms: a path finds the nested category, a new category is never made, a new tag is' );
    $dvx_before = \DavixWP\Modules\Integrations\Posts\Fields::read( $dvx_pid );
    \DavixWP\Modules\Integrations\Posts\Fields::restore( $dvx_pid, array( 'tax:product_tag' => 'dvx-one' ) );
    dvx_ok( array( 'dvx-one' ) === wp_get_object_terms( $dvx_pid, 'product_tag', array( 'fields' => 'names' ) ), 'terms: recovery puts the terms back as they were' );
    // product attributes
    $rows = \DavixWP\Modules\Integrations\Posts\Fields::write( $dvx_pid, array( 'attributes' => "Material: cotton
Size: M" ) );
    dvx_ok( ! is_wp_error( $rows ) && $rows[0]['ok'] && "Material: cotton
Size: M" === \DavixWP\Modules\Integrations\Posts\Attributes::read( $dvx_pid ), 'attributes: the details are saved as the own attributes of the product and read back' );
    \DavixWP\Modules\Integrations\Posts\Fields::write( $dvx_pid, array( 'attributes' => 'Material: wool' ) );
    dvx_ok( "Material: wool
Size: M" === \DavixWP\Modules\Integrations\Posts\Attributes::read( $dvx_pid ), 'attributes: one with the same name has its value replaced, the others stay' );
    \DavixWP\Modules\Integrations\Posts\Fields::restore( $dvx_pid, array( 'attributes' => 'Material: cotton' ) );
    dvx_ok( 'Material: cotton' === \DavixWP\Modules\Integrations\Posts\Attributes::read( $dvx_pid ), 'attributes: recovery puts them back' );
    // the four new results
    dvx_ok( 'Shorter text.' === TextWriter::normalize( 'ai.documents.rewrite', array( 'rewritten_text' => 'Shorter text.' ) )['rewritten_text'], 'rewrite: the rewritten text is the result' );
    dvx_ok( array( 'sourdough', 'bread' ) === TextWriter::normalize( 'ai.documents.keywords', array( 'keywords' => array( array( 'keyword' => 'sourdough', 'relevance' => 0.9 ), array( 'keyword' => 'bread', 'relevance' => 0.5 ) ) ) )['keywords'], 'keywords: the key terms become a list' );
    dvx_ok( "Material: cotton
Size: M" === TextWriter::normalize( 'ai.documents.extract', array( 'fields' => array( array( 'name' => 'Material', 'value' => 'cotton' ), array( 'name' => 'Color', 'value' => null ), array( 'name' => 'Size', 'value' => 'M' ) ) ) )['attributes'], 'details: only the details that were found become attributes' );
    dvx_ok( 'Open 9 to 5' === TextWriter::normalize( 'ai.ocr.text', array( 'text' => ' Open 9 to 5 ' ) )['ocr_text'], 'ocr: the words in a picture are the result' );
    wp_delete_post( $dvx_pid, true );
    foreach ( array( 'Dvx Bakery', 'Dvx Drinks', 'Dvx Parent' ) as $dvx_cat ) {
        $dvx_term = get_term_by( 'name', $dvx_cat, 'product_cat' );
        $dvx_term && wp_delete_term( $dvx_term->term_id, 'product_cat' );
    }
    foreach ( array( 'dvx-one', 'dvx-two', 'dvx-three' ) as $dvx_tag ) {
        $dvx_term = get_term_by( 'name', $dvx_tag, 'product_tag' );
        $dvx_term && wp_delete_term( $dvx_term->term_id, 'product_tag' );
    }
}

// the one way in to the sidebar of a post: a box on the edit screen of a post, page or product, and not on a file
global $wp_meta_boxes;
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
require_once ABSPATH . 'wp-admin/includes/screen.php';
foreach ( array( 'post', 'page', 'attachment' ) as $dvx_type ) {
    unset( $wp_meta_boxes[ $dvx_type ] );
    \DavixWP\Modules\Integrations\Posts\MetaBox::add( $dvx_type );
}
dvx_ok( isset( $wp_meta_boxes['post']['side']['default']['davix-h2i-post'] ) && isset( $wp_meta_boxes['page']['side']['default']['davix-h2i-post'] ), 'integrations: posts and pages have the Davix H2I box' );
dvx_ok( empty( $wp_meta_boxes['attachment'] ), 'integrations: a file does not (it has the Media Library sidebar)' );

global $wpdb;
$wpdb->query( 'DELETE FROM ' . \DavixWP\Core\Installer::jobs_table() . ' WHERE object_id IN (' . implode( ',', array_map( 'intval', $int_ids ) ) . ')' ); // phpcs:ignore WordPress.DB
foreach ( array_merge( $int_ids, array( $int_post ) ) as $int_id ) {
    wp_delete_post( $int_id, true );
}
