<?php
/**
 * Integration tests for 2.3: where an upload came from, the "where from" and "only if" conditions of a rule, "stop after this rule", the test box, recipes,
 * starter automations, visitor uploads, and the notes about other optimizers and cloud storage. No network. Included by run.php (which defines dvx_ok and
 * dvx_make_jpeg); also runnable alone with wp eval-file.
 */

use DavixWP\Core\AutoConditions;
use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;
use DavixWP\Core\Recipes;
use DavixWP\Core\Starters;
use DavixWP\Core\UploadOrigin;
use DavixWP\Jobs\Queue;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Support\Compat;

if ( ! function_exists( 'dvx_ok' ) ) {
    $GLOBALS['dvx_pass'] = 0;
    $GLOBALS['dvx_fail'] = 0;
    function dvx_ok( $cond, $name ) {
        if ( $cond ) {
            $GLOBALS['dvx_pass']++;
        } else {
            $GLOBALS['dvx_fail']++;
            echo "FAIL: $name\n";
        }
    }
    function dvx_make_jpeg( $w = 800, $h = 600, $quality = 95 ) {
        $im = imagecreatetruecolor( $w, $h );
        for ( $i = 0; $i < 30; $i++ ) {
            imagefilledellipse( $im, rand( 0, $w ), rand( 0, $h ), rand( 40, 300 ), rand( 40, 300 ), imagecolorallocate( $im, rand( 0, 255 ), rand( 0, 255 ), rand( 0, 255 ) ) );
        }
        $path = sys_get_temp_dir() . '/dvx-' . wp_generate_password( 6, false ) . '.jpg';
        imagejpeg( $im, $path, $quality );
        return $path;
    }
    $dvx_standalone = true;
}

$dvx23_before = array(
    'auto'    => get_option( 'davix_h2i_auto' ),
    'recipes' => get_option( 'davix_h2i_recipes' ),
    'runtime' => get_option( 'davix_h2i_runtime' ),
    'plugins' => get_option( 'active_plugins' ),
);
Options::flush_cache();
update_option( 'davix_h2i_auto', array( 'rules' => array() ), false );
update_option( 'davix_h2i_recipes', array( 'list' => array() ), false );
Options::flush_cache();

// ---------------------------------------------------------------- where an upload came from
$post_id    = wp_insert_post( array( 'post_title' => 'dvx23 post', 'post_status' => 'draft', 'post_type' => 'post' ) );
$page_id    = wp_insert_post( array( 'post_title' => 'dvx23 page', 'post_status' => 'draft', 'post_type' => 'page' ) );
$product_id = post_type_exists( 'product' ) ? wp_insert_post( array( 'post_title' => 'dvx23 product', 'post_status' => 'draft', 'post_type' => 'product' ) ) : 0;
$base       = array( 'admin' => true, 'ajax' => true, 'action' => 'upload-attachment', 'user' => 1 );

$o = UploadOrigin::detect( 0, $base + array( 'referer' => 'https://x.test/wp-admin/upload.php' ) );
dvx_ok( 'media_library' === $o['source'], 'origin: the Media Library page' );
$o = UploadOrigin::detect( 0, $base + array( 'referer' => 'https://x.test/wp-admin/post.php?post=1&action=edit', 'post_id' => $post_id ) );
dvx_ok( 'editor' === $o['source'] && 'post' === $o['post_type'] && $post_id === $o['post_id'], 'origin: a post editor, with the content type' );
$o = UploadOrigin::detect( 0, $base + array( 'post_id' => $page_id ) );
dvx_ok( 'editor' === $o['source'] && 'page' === $o['post_type'], 'origin: a page editor' );
if ( $product_id ) {
    $o = UploadOrigin::detect( 0, $base + array( 'post_id' => $product_id ) );
    dvx_ok( 'product' === $o['source'] && 'product' === $o['post_type'], 'origin: a WooCommerce product page' );
}
$o = UploadOrigin::detect( 0, $base + array( 'referer' => 'https://x.test/wp-admin/post.php?post=5&action=elementor', 'post_id' => $page_id ) );
dvx_ok( 'elementor' === $o['source'] && 'elementor' === $o['builder'], 'origin: Elementor wins over the post editor' );
$o = UploadOrigin::detect( 0, $base + array( 'referer' => 'https://x.test/?bricks=run&post=5', 'post_id' => $page_id ) );
dvx_ok( 'bricks' === $o['source'], 'origin: Bricks' );
$o = UploadOrigin::detect( 0, $base + array( 'referer' => 'https://x.test/?et_fb=1' ) );
dvx_ok( 'builder' === $o['source'] && 'divi' === $o['builder'], 'origin: another builder is named' );
$o = UploadOrigin::detect( 0, $base + array( 'referer' => 'https://x.test/wp-admin/customize.php' ) );
dvx_ok( 'customizer' === $o['source'], 'origin: the Customizer' );
$o = UploadOrigin::detect( 0, array( 'admin' => false, 'ajax' => false, 'user' => 0 ) );
dvx_ok( 'frontend' === $o['source'], 'origin: a visitor (no user, not the admin)' );
$o = UploadOrigin::detect( 0, array( 'admin' => true, 'ajax' => true, 'action' => 'my_form_upload', 'referer' => 'https://x.test/contact/', 'user' => 1 ) );
dvx_ok( 'frontend' === $o['source'], 'origin: admin-ajax called from a page of the site is a form' );
$o = UploadOrigin::detect( 0, array( 'rest' => true, 'user' => 1 ) );
dvx_ok( 'rest' === $o['source'], 'origin: the REST API without a post' );
$o = UploadOrigin::detect( 0, array( 'rest' => true, 'user' => 1, 'post_id' => $post_id ) );
dvx_ok( 'editor' === $o['source'], 'origin: the block editor (REST with a post)' );
dvx_ok( 'cli' === UploadOrigin::detect( 0, array( 'cli' => true ) )['source'], 'origin: WP-CLI' );
dvx_ok( 'import' === UploadOrigin::detect( 0, array( 'importing' => true, 'user' => 1 ) )['source'], 'origin: an import' );
dvx_ok( 'import' === UploadOrigin::detect( 0, array_merge( $base, array( 'action' => 'woocommerce_do_ajax_product_import' ) ) )['source'], 'origin: the WooCommerce importer' );
$role = (string) reset( get_userdata( 1 )->roles );
dvx_ok( $role === UploadOrigin::detect( 0, $base + array( 'referer' => 'x/upload.php' ) )['role'], 'origin: the role of the uploader is kept' );
add_filter( 'davix_h2i_upload_origin', function ( $o ) {
    if ( 'media_library' === $o['source'] ) {
        $o['source'] = 'other';
    }
    return $o;
} );
dvx_ok( 'other' === UploadOrigin::detect( 0, $base + array( 'referer' => 'x/upload.php' ) )['source'], 'origin: another plugin can change it with a filter' );
remove_all_filters( 'davix_h2i_upload_origin' );

// kept on the file, and handed on to a copy
$made = AttachmentWriter::import( dvx_make_jpeg( 1200, 800 ), array( 'filename' => 'dvx23-origin.jpg', 'mime' => 'image/jpeg' ) );
$att  = $made['id'];
update_post_meta( $att, UploadOrigin::META, array( 'source' => 'product', 'post_type' => 'product', 'role' => 'shop_manager' ) );
$copy = AttachmentWriter::import( dvx_make_jpeg( 400, 300 ), array( 'filename' => 'dvx23-copy.jpg', 'mime' => 'image/jpeg', 'source_id' => $att ) );
dvx_ok( 'product' === UploadOrigin::of( $att )['source'], 'origin: read back from the file' );
dvx_ok( 'product' === UploadOrigin::of( $copy['id'] )['source'], 'origin: a copy has the origin of the file it was made from' );
dvx_ok( 'other' === UploadOrigin::of( 999999 )['source'], 'origin: a file from before this existed is "somewhere else"' );
$direct = wp_insert_attachment( array( 'post_title' => 'dvx23 direct', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), '', 0 );
dvx_ok( is_array( get_post_meta( $direct, UploadOrigin::META, true ) ), 'origin: the add_attachment hook stores it for an upload WordPress adds' );

// ---------------------------------------------------------------- conditions
$small = AttachmentWriter::import( dvx_make_jpeg( 600, 900 ), array( 'filename' => 'dvx23-logo-small.jpg', 'mime' => 'image/jpeg' ) )['id'];
update_post_meta( $small, UploadOrigin::META, array( 'source' => 'media_library', 'role' => 'editor' ) );
update_post_meta( $att, UploadOrigin::META, array( 'source' => 'product', 'post_type' => 'product', 'role' => 'shop_manager' ) );

$clean = AutoConditions::sanitize( array( 'from' => array( 'product', 'nonsense', 'bricks' ), 'from_types' => array( 'product', 'no-such-type' ), 'only' => array( 'min_w' => '1000', 'max_kb' => -4, 'shape' => 'weird', 'name_has' => ' <b>logo</b> ', 'roles' => array( 'Editor', '' ) ), 'stop' => 1, 'recipe' => 'RC12' ) );
dvx_ok( array( 'product', 'bricks' ) === $clean['from'], 'conditions: only known places are kept' );
dvx_ok( ! in_array( 'no-such-type', $clean['from_types'], true ), 'conditions: unknown content types are dropped' );
dvx_ok( array( 'min_w' => 1000, 'name_has' => 'logo', 'roles' => array( 'editor' ) ) === $clean['only'], 'conditions: numbers, text and roles are cleaned; bad values dropped' );
dvx_ok( true === $clean['stop'] && 'rc12' === $clean['recipe'], 'conditions: stop and recipe are kept' );

$rule = array( 'from' => array( 'product' ) );
dvx_ok( true === AutoConditions::check( $rule, $att ), 'check: a file from a product passes a product rule' );
dvx_ok( is_string( AutoConditions::check( $rule, $small ) ), 'check: a Media Library file does not pass it' );
dvx_ok( true === AutoConditions::check( $rule, $small, array( 'source' => 'product' ) ), 'check: a made-up origin is used when given' );
dvx_ok( is_string( AutoConditions::check( array( 'from' => array( 'editor', 'product' ), 'from_types' => array( 'page' ) ), $att ) ), 'check: a product is not a page' );
dvx_ok( true === AutoConditions::check( array( 'from' => array( 'editor', 'product' ), 'from_types' => array( 'product' ) ), $att ), 'check: the content type can be named' );
dvx_ok( true === AutoConditions::check( array( 'only' => array( 'shape' => 'portrait' ) ), $small ), 'check: shape portrait' );
dvx_ok( is_string( AutoConditions::check( array( 'only' => array( 'shape' => 'landscape' ) ), $small ) ), 'check: not landscape' );
dvx_ok( true === AutoConditions::check( array( 'only' => array( 'min_w' => 1000 ) ), $att ) && is_string( AutoConditions::check( array( 'only' => array( 'min_w' => 1000 ) ), $small ) ), 'check: minimum width' );
dvx_ok( is_string( AutoConditions::check( array( 'only' => array( 'max_w' => 700 ) ), $att ) ), 'check: maximum width' );
dvx_ok( true === AutoConditions::check( array( 'only' => array( 'name_has' => 'LOGO' ) ), $small ) && is_string( AutoConditions::check( array( 'only' => array( 'name_has' => 'logo' ) ), $att ) ), 'check: the name contains (any case)' );
dvx_ok( is_string( AutoConditions::check( array( 'only' => array( 'name_not' => 'logo' ) ), $small ) ), 'check: the name does not contain' );
dvx_ok( true === AutoConditions::check( array( 'only' => array( 'roles' => array( 'editor' ) ) ), $small ) && is_string( AutoConditions::check( array( 'only' => array( 'roles' => array( 'editor' ) ) ), $att ) ), 'check: who uploaded it' );
dvx_ok( true === AutoConditions::check( array( 'only' => array( 'max_kb' => 100000 ) ), $small ) && is_string( AutoConditions::check( array( 'only' => array( 'max_kb' => 1 ) ), $small ) ), 'check: the largest size' );
dvx_ok( true === AutoConditions::check( array(), $small ), 'check: a rule without conditions applies to everything' );
dvx_ok( 'square' === AutoConditions::shape_of( 500, 505 ) && 'landscape' === AutoConditions::shape_of( 800, 400 ), 'shape: square allows a small difference' );
dvx_ok( '' !== AutoConditions::describe( array( 'from' => array( 'product' ), 'only' => array( 'min_w' => 100, 'name_has' => 'x' ) ) ), 'conditions are told in words' );

// visitors
Options::update( 'runtime', array( 'visitor_uploads' => false ) );
dvx_ok( is_string( AutoConditions::check( array(), $small, array( 'source' => 'frontend' ) ) ), 'visitors: files from visitors are not processed by default' );
Options::update( 'runtime', array( 'visitor_uploads' => true ) );
dvx_ok( true === AutoConditions::check( array(), $small, array( 'source' => 'frontend' ) ), 'visitors: they are, once the owner turned it on' );
Options::update( 'runtime', array( 'visitor_uploads' => false ) );

// ---------------------------------------------------------------- the rules: saved, in order, stopping
$images = function ( $extra = array() ) {
    return array_merge( array( 'action' => 'images.chips', 'target' => 'file', 'kind' => 'image', 'on' => array( 'upload' ), 'enabled' => true, 'types' => array( 'image/jpeg' ), 'params' => array( 'chips' => array( 'smart' ), 'fields' => array() ) ), $extra );
};
$saved = AutoRules::save( array(
    $images( array( 'id' => 'rprod0001', 'from' => array( 'product' ), 'stop' => true ) ),
    $images( array( 'id' => 'rall00002' ) ),
    $images( array( 'id' => 'rbig00003', 'only' => array( 'min_w' => 5000 ) ) ),
) );
dvx_ok( 3 === count( $saved ) && array( 'product' ) === $saved[0]['from'] && true === $saved[0]['stop'] && array( 'min_w' => 5000 ) === $saved[2]['only'], 'rules: the conditions are saved with the rule' );
$old = AutoRules::rules();
dvx_ok( array() === $old[1]['from'] && false === $old[1]['stop'] && '' === $old[1]['recipe'], 'rules: a rule without conditions has the empty ones' );

$ids = AutoRules::upload_rule_ids( $att );
dvx_ok( array( 'rprod0001' ) === $ids, 'stop: a file from a product runs the product rule, and the rules after it are not queued' );
$ids = AutoRules::upload_rule_ids( $small );
dvx_ok( array( 'rprod0001', 'rall00002', 'rbig00003' ) === $ids, 'stop: a file from elsewhere keeps the whole list (each rule decides at its turn)' );

$rows = AutoRules::explain( $small );
dvx_ok( 3 === count( $rows ) && 'skips' === $rows[0]['status'] && 'runs' === $rows[1]['status'] && 'skips' === $rows[2]['status'], 'test box: a Media Library file skips the product rule, runs the general one and skips the big-size one' );
dvx_ok( '' !== $rows[0]['reason'] && '' !== $rows[2]['reason'], 'test box: every skipped rule says why' );
$rows = AutoRules::explain( $small, array( 'source' => 'product' ) );
dvx_ok( 'runs' === $rows[0]['status'] && 'not_reached' === $rows[1]['status'] && 'not_reached' === $rows[2]['status'], 'test box: pretend it came from a product: the stop rule ends the list' );
$off = $saved;
$off[1]['enabled'] = false;
AutoRules::save( $off );
dvx_ok( 'skips' === AutoRules::explain( $small )[1]['status'], 'test box: a rule that is off says so' );
AutoRules::save( $saved );

// the REST answer of the test box
wp_set_current_user( 1 );
$req = new WP_REST_Request( 'POST', '/davix-h2i/v2/auto/test' );
$req->set_param( 'attachment_id', $small );
$req->set_param( 'source', 'product' );
$res = rest_do_request( $req )->get_data();
dvx_ok( ! empty( $res['rules'] ) && 'product' === $res['origin']['source'] && $small === $res['file']['id'] && 600 === $res['file']['width'], 'test box (REST): the file, the place and one row for each rule' );
$req = new WP_REST_Request( 'POST', '/davix-h2i/v2/auto/test' );
$req->set_param( 'attachment_id', 0 );
dvx_ok( 404 === rest_do_request( $req )->get_status(), 'test box (REST): no file, no answer' );
$req = new WP_REST_Request( 'POST', '/davix-h2i/v2/auto/test' );
$req->set_param( 'attachment_id', $small );
$req->set_param( 'source', 'mars' );
dvx_ok( 400 === rest_do_request( $req )->get_status(), 'test box (REST): an unknown place is refused' );
wp_set_current_user( 0 );
$req = new WP_REST_Request( 'POST', '/davix-h2i/v2/auto/test' );
$req->set_param( 'attachment_id', $small );
dvx_ok( in_array( rest_do_request( $req )->get_status(), array( 401, 403 ), true ), 'test box (REST): only a manager may use it' );
wp_set_current_user( 1 );
$index = rest_do_request( new WP_REST_Request( 'GET', '/davix-h2i/v2/auto/rules' ) )->get_data();
dvx_ok( ! empty( $index['choices']['sources']['product'] ) && ! empty( $index['choices']['roles'] ) && isset( $index['choices']['post_types']['post'] ), 'rules (REST): the places, kinds of content and roles for the editor' );

// ---------------------------------------------------------------- recipes
AutoRules::save( array() );
$recipe = Recipes::save( array( 'name' => 'Small and WebP', 'action' => 'images.chips', 'params' => array( 'chips' => array( 'resize', 'format' ), 'fields' => array( 'resize' => array( 'width' => 800, 'height' => 800 ), 'format' => array( 'format' => 'webp' ) ) ), 'mode' => 'copy', 'kind' => 'image' ) );
dvx_ok( $recipe && Recipes::is_id( $recipe['id'] ) && 'Small and WebP' === $recipe['name'], 'recipes: saved with an id of its own' );
dvx_ok( null === Recipes::save( array( 'name' => 'x', 'action' => 'no.such.action' ) ) || 1 === count( Recipes::all() ), 'recipes: an unknown action is not saved' );
$again = Recipes::save( array( 'id' => $recipe['id'], 'name' => 'Small and WebP v2', 'action' => 'images.chips', 'params' => $recipe['params'], 'mode' => 'copy', 'kind' => 'image' ) );
dvx_ok( 1 === count( Recipes::all() ) && 'Small and WebP v2' === Recipes::find( $recipe['id'] )['name'], 'recipes: saving with the same id changes it' );
$as = Recipes::as_rule( $recipe['id'] );
dvx_ok( $as && 'images.chips' === $as['action'] && 'copy' === $as['mode'] && true === $as['enabled'], 'recipes: a recipe looks like a rule to the engine (so a chain can run it)' );
dvx_ok( $as['id'] === AutoRules::find( $recipe['id'] )['id'], 'recipes: the engine finds a recipe by its id' );

$saved = AutoRules::save( array( $images( array( 'id' => 'rrec00001', 'recipe' => $recipe['id'], 'from' => array( 'editor' ) ) ) ) );
$rule  = AutoRules::rules()[0];
dvx_ok( 'copy' === $rule['mode'] && array( 'resize', 'format' ) === $rule['params']['chips'] && array( 'editor' ) === $rule['from'], 'recipes: a rule that uses a recipe takes its settings and keeps its own conditions' );
Recipes::save( array( 'id' => $recipe['id'], 'name' => 'Small and WebP v2', 'action' => 'images.chips', 'params' => array( 'chips' => array( 'smart' ), 'fields' => array() ), 'mode' => 'replace', 'kind' => 'image' ) );
$rule = AutoRules::rules()[0];
dvx_ok( 'replace' === $rule['mode'] && array( 'smart' ) === $rule['params']['chips'], 'recipes: changing the recipe changes every rule that uses it' );

$before = Queue::counts();
$n      = Recipes::run( array( $recipe['id'] ), array( $small, $att, 0, 99999999 ), 1 );
$after  = Queue::counts();
dvx_ok( 2 === $n, 'recipes: run by hand on the files given (the ones that are not files are passed)' );
dvx_ok( array_sum( $after ) > array_sum( $before ), 'recipes: running one queues the work' );
dvx_ok( 0 === Recipes::run( array( 'rcnothing' ), array( $small ), 1 ), 'recipes: a recipe that is not there runs nothing' );
dvx_ok( ! Recipes::is_id( 'rc0123abc' ) && Recipes::is_id( 'rcp_0123abcd' ), 'recipes: an id of a rule (r + 8 hex digits) is never taken for a recipe' );

$req = new WP_REST_Request( 'POST', '/davix-h2i/v2/recipes' );
$req->set_param( 'name', '' );
dvx_ok( 400 === rest_do_request( $req )->get_status(), 'recipes (REST): a name is needed' );
$req = new WP_REST_Request( 'POST', '/davix-h2i/v2/recipes' );
$req->set_param( 'name', 'From REST' );
$req->set_param( 'action', 'pdfs.optimize' );
$req->set_param( 'params', array( 'profile' => 'screen' ) );
$out = rest_do_request( $req )->get_data();
dvx_ok( ! empty( $out['recipe']['id'] ) && 'pdf' === $out['recipe']['kind'] && 'screen' === $out['recipe']['params']['profile'], 'recipes (REST): saved, with its kind found from the action' );
$del = new WP_REST_Request( 'DELETE', '/davix-h2i/v2/recipes/' . $out['recipe']['id'] );
dvx_ok( 200 === rest_do_request( $del )->get_status() && null === Recipes::find( $out['recipe']['id'] ), 'recipes (REST): deleted' );
Recipes::delete( $recipe['id'] );
dvx_ok( '' === AutoRules::rules()[0]['recipe'] && 'images.chips' === AutoRules::rules()[0]['action'], 'recipes: a rule keeps working when its recipe is deleted' );

// ---------------------------------------------------------------- starter automations
AutoRules::save( array() );
$all = Starters::all();
dvx_ok( count( $all ) >= 7, 'starters: a gallery of ready-made automations' );
foreach ( $all as $id => $s ) {
    dvx_ok( '' !== $s['title'] && '' !== $s['description'] && ! empty( $s['rules'] ), "starters: $id has a name, a description and rules" );
}
$n = count( Starters::apply( 'product-photos' ) );
$r = AutoRules::rules()[0];
dvx_ok( 1 === $n && array( 'product' ) === $r['from'] && 'starter-product-photos' === $r['origin'] && 'images.chips' === $r['action'], 'starters: a starter becomes an ordinary rule that knows its place' );
dvx_ok( 1 === count( Starters::apply( 'product-photos' ) ), 'starters: adding it again replaces it instead of doubling it' );
Starters::apply( 'content-images' );
dvx_ok( 3 === count( AutoRules::rules() ) && array( 'content-images', 'product-photos' ) === ( function () {
    $i = Starters::installed();
    sort( $i );
    return $i;
} )(), 'starters: two together; the list says which ones are in' );
$big = Starters::apply( 'big-photos' );
$big = array_values( array_filter( $big, function ( $r ) {
    return 'starter-big-photos' === $r['origin'];
} ) )[0];
dvx_ok( array( 'min_w' => 2401 ) === $big['only'], 'starters: a starter can carry an "only if" condition' );
Starters::remove( 'big-photos' );
dvx_ok( ! in_array( 'big-photos', Starters::installed(), true ), 'starters: removed' );
dvx_ok( null === Starters::apply( 'nothing-like-it' ), 'starters: an unknown one is refused' );
$res = rest_do_request( new WP_REST_Request( 'GET', '/davix-h2i/v2/auto/starters' ) )->get_data();
dvx_ok( count( $res['starters'] ) === count( $all ) && true === ( array_values( array_filter( $res['starters'], function ( $s ) {
    return 'product-photos' === $s['id'];
} ) )[0]['installed'] ), 'starters (REST): the list and which ones are installed' );
foreach ( $all as $id => $s ) {
    foreach ( $s['rules'] as $rule ) {
        dvx_ok( null !== AutoRules::action( $rule['action'] ), "starters: $id uses an action this plugin has ({$rule['action']})" );
    }
}
AutoRules::save( array() );

// ---------------------------------------------------------------- names, the files of the test box, the kinds of content
$named = AutoRules::save( array( $images( array( 'id' => 'rname0001', 'name' => '  Product <b>photos</b> ' ) ), $images( array( 'id' => 'rname0002' ) ) ) );
dvx_ok( 'Product photos' === $named[0]['name'] && '' === $named[1]['name'], 'names: a rule can have a name of its own (cleaned)' );
dvx_ok( 'Product photos' === AutoRules::label( $named[0] ) && 'Several steps' === AutoRules::label( $named[1] ), 'names: shown instead of the action, and the action when there is none' );
foreach ( Starters::all() as $sid => $st ) {
    foreach ( $st['rules'] as $r ) {
        dvx_ok( '' !== $r['name'], "starters: a rule of $sid has a name" );
    }
}
$files = function ( $kind ) {
    $req = new WP_REST_Request( 'GET', '/davix-h2i/v2/auto/files' );
    $req->set_param( 'kind', $kind );
    return rest_do_request( $req )->get_data()['files'];
};
$pdfid = wp_insert_attachment( array( 'post_title' => 'dvx23 pdf', 'post_mime_type' => 'application/pdf', 'post_status' => 'inherit' ), '', 0 );
$txtid = wp_insert_attachment( array( 'post_title' => 'dvx23 note', 'post_mime_type' => 'text/plain', 'post_status' => 'inherit' ), '', 0 );
$only  = function ( array $list ) {
    return array_unique( array_map( function ( $f ) {
        return 0 === strpos( $f['mime'], 'image/' ) ? 'image' : ( 'application/pdf' === $f['mime'] ? 'pdf' : 'other' );
    }, $list ) );
};
dvx_ok( array( 'image' ) === array_values( $only( $files( 'image' ) ) ), 'test box files: only pictures for the Images tab' );
dvx_ok( array( 'pdf' ) === array_values( $only( $files( 'pdf' ) ) ) && in_array( $pdfid, array_column( $files( 'pdf' ), 'id' ), true ), 'test box files: only PDFs for the PDFs tab' );
dvx_ok( array( 'other' ) === array_values( $only( $files( 'other' ) ) ) && in_array( $txtid, array_column( $files( 'other' ), 'id' ), true ), 'test box files: the other files exclude pictures and PDFs' );
$idx = rest_do_request( new WP_REST_Request( 'GET', '/davix-h2i/v2/auto/rules' ) )->get_data();
$bad = array_filter( array_keys( $idx['choices']['post_types'] ), function ( $t ) {
    return preg_match( '/^(elementor|e-|bricks|wp_)/', $t );
} );
dvx_ok( ! $bad, 'rules (REST): the pieces a page builder keeps for itself are not offered as content' );
$explicit = AutoRules::save( array( $images( array( 'id' => 'rmode00001', 'mode' => 'replace' ) ), $images( array( 'id' => 'rmode00002', 'mode' => 'copy' ) ), $images( array( 'id' => 'rmode00003', 'mode' => '' ) ) ) );
dvx_ok( array( 'replace', 'copy', '' ) === array_column( $explicit, 'mode' ), 'mode: replace, copy and "as the settings say" are three different things' );
wp_delete_attachment( $pdfid, true );
wp_delete_attachment( $txtid, true );
AutoRules::save( array() );

// ---------------------------------------------------------------- other optimizers and cloud storage
update_option( 'active_plugins', array() );
dvx_ok( array() === Compat::notes(), 'compat: nothing to say when no other plugin is in the way' );
update_option( 'active_plugins', array( 'wp-smushit/wp-smush.php', 'amazon-s3-and-cloudfront/wordpress-s3.php' ) );
$notes = Compat::notes();
$ids   = array_column( $notes, 'id' );
dvx_ok( in_array( 'optimizer', $ids, true ) && in_array( 'offload', $ids, true ), 'compat: another optimizer and a cloud store are both found' );
dvx_ok( false !== strpos( $notes[0]['text'], 'Smush' ), 'compat: the note names the plugin' );
ob_start();
Compat::render();
$html = ob_get_clean();
dvx_ok( false !== strpos( $html, 'data-davix-compat="optimizer"' ), 'compat: shown as a box on the screen' );
add_filter( 'davix_h2i_known_plugins', function ( $l ) {
    $l['my/plugin.php'] = array( 'My Optimizer', 'optimizer' );
    return $l;
} );
update_option( 'active_plugins', array( 'my/plugin.php' ) );
dvx_ok( 'My Optimizer' === Compat::detected()[0]['label'], 'compat: other plugins can be added with a filter' );
remove_all_filters( 'davix_h2i_known_plugins' );

// ---------------------------------------------------------------- put things back
foreach ( array( 'auto' => 'davix_h2i_auto', 'recipes' => 'davix_h2i_recipes', 'runtime' => 'davix_h2i_runtime', 'plugins' => 'active_plugins' ) as $k => $name ) {
    false !== $dvx23_before[ $k ] ? update_option( $name, $dvx23_before[ $k ], 'plugins' === $k ) : delete_option( $name );
}
Options::flush_cache();
foreach ( array( $post_id, $page_id, $product_id ) as $pid ) {
    if ( $pid ) {
        wp_delete_post( $pid, true );
    }
}
foreach ( array( $att, $small, $direct, isset( $copy['id'] ) ? $copy['id'] : 0 ) as $aid ) {
    if ( $aid ) {
        wp_delete_attachment( $aid, true );
    }
}

if ( ! empty( $dvx_standalone ) ) {
    echo "\n{$GLOBALS['dvx_pass']} passed, {$GLOBALS['dvx_fail']} failed\n";
    if ( $GLOBALS['dvx_fail'] ) {
        exit( 1 );
    }
}
