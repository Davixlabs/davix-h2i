<?php
/**
 * Integration tests for what 2.2 added: modern formats (WebP/AVIF copies and how they are served), Bulk, Quick setup, Notifications, and the plan
 * gate following an operation's endpoint. No network: nothing here calls the service. Included by run.php (which defines dvx_ok and
 * dvx_make_jpeg); also runnable alone with wp eval-file.
 */

use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;
use DavixWP\Jobs\Queue;
use DavixWP\Media\AttachmentWriter;
use DavixWP\Modules\Bulk\Catalog as BulkCatalog;
use DavixWP\Modules\Bulk\Plans;
use DavixWP\Modules\Bulk\Scope;
use DavixWP\Modules\Delivery\Operation as ModernOperation;
use DavixWP\Modules\Delivery\Serve;
use DavixWP\Modules\Delivery\Settings as DeliverySettings;
use DavixWP\Modules\Delivery\Sidecars;
use DavixWP\Modules\Notify\Events as NotifyEvents;
use DavixWP\Modules\Notify\Settings as NotifySettings;
use DavixWP\Modules\Presets\Applier;
use DavixWP\Modules\Presets\Catalog as PresetCatalog;

if ( ! function_exists( 'dvx_ok' ) ) {
    $GLOBALS['dvx_pass'] = 0;
    $GLOBALS['dvx_fail'] = 0;
    function dvx_ok( $cond, $name ) {
        $cond ? $GLOBALS['dvx_pass']++ : print( "FAIL: $name\n" ) && $GLOBALS['dvx_fail']++;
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
$dvx_before = array(
    'delivery' => get_option( 'davix_h2i_delivery' ),
    'notify'   => get_option( 'davix_h2i_notify' ),
    'auto'     => get_option( 'davix_h2i_auto' ),
    'plans'    => get_option( Plans::OPTION ),
    'told'     => get_option( 'davix_h2i_usage_told' ),
);

// ------------------------------------------------------------ modern formats: settings
$s = DeliverySettings::sanitize( array( 'formats' => array( 'avif', 'bmp', 'webp', 'webp' ), 'quality' => 5, 'serve' => 0 ), array() );
dvx_ok( array( 'avif', 'webp' ) === $s['formats'] && 40 === $s['quality'] && false === $s['serve'], 'modern: only webp and avif are kept, quality is clamped, serving can be off' );
dvx_ok( array( 'webp' ) === DeliverySettings::sanitize( array( 'formats' => array() ), array() )['formats'], 'modern: no format chosen falls back to webp' );
Options::update( 'delivery', array( 'formats' => array( 'webp', 'avif' ) ) );
dvx_ok( array( 'avif', 'webp' ) === DeliverySettings::formats(), 'modern: the best format comes first' );

// ------------------------------------------------------------ modern formats: files
$up      = wp_get_upload_dir();
$id      = AttachmentWriter::import( dvx_make_jpeg( 1200, 800 ), array( 'filename' => 'dvx-modern.jpg', 'mime' => 'image/jpeg' ) );
$att     = $id['id'];
$source  = get_attached_file( $att );
$sources = Sidecars::sources( $att );
dvx_ok( count( $sources ) >= 2 && $sources[0]['width'] >= $sources[1]['width'], 'modern: the original and its sizes are listed, biggest first (' . count( $sources ) . ')' );
$def = \DavixWP\Core\Services::get( 'context' )->operation( 'delivery.modern' );
dvx_ok( $def && 'images.variants' === $def['endpoint'] && 'custom' === $def['store'], 'modern: the operation is a face of the responsive-sizes endpoint with its own store' );
$params = ModernOperation::params( array(), array( 'object_id' => $att ) );
dvx_ok( count( $params['variants'] ) === count( $sources ) * 2 && 'cover' === $params['variants'][0]['fit'], 'modern: one variant for every size and format that is missing' );

// the service's answer, faked: a smaller file for each asked size, and one that is not smaller
$asked = ModernOperation::asked( $att );
$files = array();
foreach ( $asked as $i => $a ) {
    $tmp = wp_tempnam( 'dvx-modern' );
    file_put_contents( $tmp, str_repeat( 'w', 500 ) );
    $files[] = array( 'path' => $tmp, 'name' => 'x', 'mime' => 'image/' . $a[1], 'size' => 500, 'file' => array() );
}
$files[0]['size'] = filesize( $source ) + 10; // not smaller than its source: dropped
$entries = Sidecars::store( $files, array( 'object_id' => $att ), null );
dvx_ok( ! empty( $entries[0]['skipped'] ) && ! is_file( Sidecars::path( $asked[0][0], $asked[0][1] ) ), 'modern: a copy that is not smaller is not kept' );
dvx_ok( is_file( Sidecars::path( $asked[1][0], $asked[1][1] ) ), 'modern: a smaller copy is kept next to its file' );
$meta = get_post_meta( $att, Sidecars::META, true );
dvx_ok( is_array( $meta ) && ! empty( $meta['copies'] ) && ! empty( $meta['declined'] ), 'modern: what was made and what was not worth making are remembered' );
Sidecars::forget();
dvx_ok( Sidecars::complete( $att ), 'modern: a fully served image is complete (so an upload rule skips it)' );
dvx_ok( array() === ModernOperation::asked( $att ), 'modern: nothing more is asked for a complete image' );
foreach ( $files as $f ) {
    @unlink( $f['path'] );
}

// ------------------------------------------------------------ modern formats: serving
$url = wp_get_attachment_url( $att );
$tag = '<img src="' . $url . '" alt="x" class="wp-image-' . $att . '" />';
$out = Serve::wrap( array( $tag ) );
dvx_ok( false !== strpos( $out, '<picture class="davix-h2i-picture">' ) && false !== strpos( $out, 'type="image/webp"' ) && false !== strpos( $out, $tag ), 'serve: an image with copies becomes a picture and keeps its own tag as the fallback' );
dvx_ok( false !== strpos( $out, '.jpg.webp' ), 'serve: the source points at the modern copy' );
$data_tag = '<img src="data:image/gif;base64,R0lGOD" alt="" data-src="' . $url . '" />';
$marked = Serve::wrap( array( $data_tag ) );
dvx_ok( 0 === strpos( $marked, '<img data-davix-webp="1"' ) && false === strpos( $marked, '<picture' ), 'serve: a lazy-loaded image whose copies exist is marked, not wrapped' );
$data_missing = '<img src="data:image/gif;base64,R0lGOD" alt="" data-src="' . str_replace( '.jpg', '-nocopy.jpg', $url ) . '" />';
dvx_ok( Serve::wrap( array( $data_missing ) ) === $data_missing, 'serve: a lazy-loaded image without copies is left alone' );
$foreign = '<img src="https://elsewhere.test/a.jpg" alt="" />';
dvx_ok( Serve::wrap( array( $foreign ) ) === $foreign, 'serve: an image from another site is left alone' );
$query = '<img src="' . $url . '?v=3" alt="" />';
dvx_ok( Serve::wrap( array( $query ) ) === $query, 'serve: an address with a query string is left alone' );
dvx_ok( Serve::filter_html( '<picture><source srcset="a.webp"><img src="' . $url . '"></picture>' ) === '<picture><source srcset="a.webp"><img src="' . $url . '"></picture>', 'serve: markup that already has a picture is not touched' );
dvx_ok( '' === Sidecars::path_of_url( 'https://elsewhere.test/a.jpg' ) && '' === Sidecars::path_of_url( $up['baseurl'] . '/../wp-config.php' ), 'serve: only files inside the uploads folder are ever mapped (no ..)' );
// an edited original makes its copy stale
$later = time() + 100;
touch( $source, $later );
Sidecars::forget();
dvx_ok( Serve::wrap( array( $tag ) ) === $tag, 'serve: a copy older than its original is never shown' );
touch( $source, time() - 100 );
Sidecars::forget();
// deleting a file removes its copies
$copy = Sidecars::path( $source, 'webp' );
dvx_ok( is_file( $copy ), 'delete: the copy exists before' );
Serve::delete_copies( $source );
dvx_ok( ! is_file( $copy ), 'delete: WordPress deleting a file takes its modern copies with it' );
wp_delete_attachment( $att, true );

// ------------------------------------------------------------ a new copy: its name
$orig = AttachmentWriter::import( dvx_make_jpeg( 600, 400 ), array( 'filename' => 'dvx-copyname.jpg', 'mime' => 'image/jpeg' ) );
$made = array();
foreach ( array( '', '', 'Summer Sale', 'Summer Sale', 'banner.png' ) as $given ) {
    $r = AttachmentWriter::copy( $orig['id'], dvx_make_jpeg( 300, 200 ), '_optimized', array( 'mime' => 'image/jpeg', 'name' => $given ) );
    $made[] = $r;
}
$base = array_map( function ( $r ) {
    return basename( get_attached_file( $r['id'] ) );
}, $made );
dvx_ok( 'dvx-copyname-1.jpg' === $base[0] && 'dvx-copyname-2.jpg' === $base[1], 'copy name: without a name the original name gets 1, 2, 3 after it (' . implode( ', ', array_slice( $base, 0, 2 ) ) . ')' );
dvx_ok( 'Summer-Sale.jpg' === $base[2] && 'Summer Sale' === get_the_title( $made[2]['id'] ) && 'dvx-copyname-1' !== get_the_title( $made[2]['id'] ), 'copy name: a typed name is used for the file and the title' );
dvx_ok( $base[3] !== $base[2] && 0 === strpos( $base[3], 'Summer-Sale' ), 'copy name: a typed name that is taken is still never the same file' );
dvx_ok( 'banner.jpg' === $base[4], 'copy name: an extension typed by mistake is dropped, the real one is kept' );
dvx_ok( 'dvx-copyname' === pathinfo( get_attached_file( $orig['id'] ), PATHINFO_FILENAME ), 'copy name: the original keeps its name' );
foreach ( $made as $r ) {
    wp_delete_attachment( $r['id'], true );
}
wp_delete_attachment( $orig['id'], true );

// ------------------------------------------------------------ the Write tab
$wr = AttachmentWriter::import( dvx_make_jpeg( 400, 300 ), array( 'filename' => 'dvx-write.jpg', 'mime' => 'image/jpeg' ) );
$wid = $wr['id'];
$routes = new \DavixWP\Modules\Writer\Rest\Routes();
$call = function ( $method, array $params ) use ( $routes ) {
    $req = new \WP_REST_Request( 'POST', '/x' );
    foreach ( $params as $k => $v ) {
        $req->set_param( $k, $v );
    }
    return $routes->$method( $req );
};
if ( class_exists( 'Dvx_Fake_Client' ) ) {
    $fake = new Dvx_Fake_Client();
    $fake->answers['ai.content.alt-text'] = array( 200, array( 'result' => array( 'alt_text' => 'A red barn by a lake', 'long_description' => 'A red wooden barn stands beside a calm lake at sunrise.' ) ) );
    \DavixWP\Connection\ClientFactory::set_override( $fake );
    $r = $call( 'suggest', array( 'id' => $wid, 'field' => 'alt' ) );
    dvx_ok( ! is_wp_error( $r ) && 'A red barn by a lake' === $r['value'], 'write: the AI answer comes back as a suggestion' );
    dvx_ok( ! is_wp_error( $r ) && 'A red barn by a lake' !== get_post_meta( $wid, '_wp_attachment_image_alt', true ), 'write: a suggestion is not saved' );
    dvx_ok( ! is_wp_error( $r ) && false !== strpos( $r['extra']['description'], 'red wooden barn' ), 'write: the description comes with the alt text answer, free' );
    \DavixWP\Connection\ClientFactory::set_override( null );
    \DavixWP\Connection\ClientFactory::reset();
}
$r = $call( 'apply', array( 'id' => $wid, 'field' => 'alt', 'value' => 'Chosen alt <b>text</b>' ) );
dvx_ok( 'Chosen alt text' === get_post_meta( $wid, '_wp_attachment_image_alt', true ), 'write: "Use it" saves the alternative text (tags removed)' );
call_user_func( $call, 'apply', array( 'id' => $wid, 'field' => 'caption', 'value' => 'A <em>nice</em> caption' ) );
call_user_func( $call, 'apply', array( 'id' => $wid, 'field' => 'title', 'value' => 'My title' ) );
call_user_func( $call, 'apply', array( 'id' => $wid, 'field' => 'description', 'value' => 'Long text' ) );
$cur = $routes->current( ( function () use ( $wid ) { $q = new \WP_REST_Request( 'GET', '/x' ); $q->set_param( 'id', $wid ); return $q; } )() );
dvx_ok( 'A <em>nice</em> caption' === $cur['values']['caption'] && 'My title' === $cur['values']['title'] && 'Long text' === $cur['values']['description'], 'write: caption, title and description are saved where WordPress keeps them' );
dvx_ok( is_wp_error( $call( 'apply', array( 'id' => $wid, 'field' => 'nope', 'value' => 'x' ) ) ), 'write: an unknown text is refused' );
dvx_ok( is_wp_error( $call( 'apply', array( 'id' => 999999, 'field' => 'alt', 'value' => 'x' ) ) ), 'write: a file that is not there is refused' );
wp_delete_attachment( $wid, true );

// ------------------------------------------------------------ plan gate follows the endpoint
LimitsService::set_snapshot( array( 'endpoints' => array( array( 'id' => 'images.variants', 'allowed' => false ) ), 'plan' => array( 'name' => 'T' ) ), array() );
dvx_ok( CapabilityGate::LOCKED === CapabilityGate::state( 'delivery.modern' ), 'gate: Modern formats is locked when the plan locks the responsive-sizes endpoint' );
LimitsService::flush();

// ------------------------------------------------------------ bulk
$bulk = BulkCatalog::all();
dvx_ok( isset( $bulk['optimize'], $bulk['modern'], $bulk['alt'], $bulk['gps'], $bulk['pdf'] ), 'bulk: every action is offered' );
$ids = array();
for ( $i = 0; $i < 5; $i++ ) {
    $r     = AttachmentWriter::import( dvx_make_jpeg( 400, 300 ), array( 'filename' => "dvx-bulk-$i.jpg", 'mime' => 'image/jpeg' ) );
    $ids[] = $r['id'];
}
$item  = $bulk['modern'];
$first = Scope::next( $item, 'todo', 0, 1000 );
dvx_ok( count( array_intersect( $ids, $first ) ) === 5 && $first === array_values( $first ) && $first === ( function ( $a ) { sort( $a ); return $a; } )( $first ), 'bulk: the walk finds the files in id order' );
dvx_ok( Scope::count( $item, 'todo' ) === count( $first ), 'bulk: the count matches the walk' );
update_post_meta( $ids[0], Sidecars::META, array( 'at' => 1 ) );
dvx_ok( ! in_array( $ids[0], Scope::next( $item, 'todo', 0, 1000 ), true ) && in_array( $ids[0], Scope::next( $item, 'all', 0, 1000 ), true ), 'bulk: "not done yet" skips files that have their copies, "all" does not' );
dvx_ok( count( Scope::next( $item, 'all', $ids[1], 1000 ) ) === count( array_filter( Scope::next( $item, 'all', 0, 1000 ), function ( $x ) use ( $ids ) { return $x > $ids[1]; } ) ), 'bulk: the walk continues after the last id' );
dvx_ok( count( Scope::next( $item, 'all', 0, 2 ) ) === 2, 'bulk: a chunk never exceeds its limit' );
$alt = $bulk['alt'];
update_post_meta( $ids[2], '_wp_attachment_image_alt', 'has alt' );
dvx_ok( ! in_array( $ids[2], Scope::next( $alt, 'todo', 0, 5000 ), true ) && in_array( $ids[3], Scope::next( $alt, 'todo', 0, 5000 ), true ), 'bulk: alt text "todo" is the images without alt text' );
$plan = Plans::start( 'optimize', array( 'scope' => 'recent', 'mode' => 'copy' ) );
dvx_ok( ! is_wp_error( $plan ) && $plan['total'] >= 5 && $plan['queued'] > 0 && $plan['queued'] <= Plans::CHUNK, 'bulk: a run queues its first chunk (' . ( is_wp_error( $plan ) ? $plan->get_error_message() : $plan['queued'] . ' of ' . $plan['total'] ) . ')' );
$batch = Queue::query( array( 'batch_id' => $plan['id'] ), 1, 200 );
dvx_ok( $batch['total'] === $plan['queued'] && 'copy' === $batch['items'][0]['params']['_mode'] && 'bulk' === $batch['items'][0]['source'], 'bulk: its jobs carry the chosen result mode and are tagged bulk' );
$cancelled = Plans::cancel( $plan['id'] );
dvx_ok( 'cancelled' === $cancelled['status'] && 0 === $cancelled['counts']['queued'], 'bulk: cancelling takes every waiting job out of the queue' );
dvx_ok( is_wp_error( Plans::start( 'nope', array() ) ), 'bulk: an unknown action is refused' );
Queue::clear_finished();
foreach ( $ids as $x ) {
    wp_delete_attachment( $x, true );
}

// ------------------------------------------------------------ quick setup
AutoRules::save( array() );
$presets = PresetCatalog::all();
dvx_ok( isset( $presets['speed'], $presets['seo'], $presets['social'], $presets['privacy'], $presets['store'] ), 'setup: the ready-made setups exist' );
$r = Applier::apply( 'speed' );
dvx_ok( ! is_wp_error( $r ) && 2 === $r['added'], 'setup: a preset adds its rules' );
dvx_ok( Applier::active( $presets['speed'] ), 'setup: and then shows as on' );
$r = Applier::apply( 'speed' );
dvx_ok( 0 === $r['added'] && 2 === $r['kept'], 'setup: applying it again adds nothing' );
$rules = AutoRules::rules();
$rules[0]['enabled'] = false;
AutoRules::save( $rules );
dvx_ok( ! Applier::active( $presets['speed'] ), 'setup: a rule you switched off means the preset is not on' );
AutoRules::save( array() );
dvx_ok( is_wp_error( Applier::apply( 'nope' ) ), 'setup: an unknown preset is refused' );
dvx_ok( class_exists( 'WooCommerce' ) || is_wp_error( Applier::apply( 'store' ) ), 'setup: the store setup needs WooCommerce' );
Applier::apply( 'privacy' );
$p = AutoRules::rules();
dvx_ok( 1 === count( $p ) && array( 'privacy' ) === $p[0]['params']['chips'] && array( 'image/jpeg' ) === $p[0]['types'], 'setup: the privacy rule is for JPEG photos and removes location' );
AutoRules::save( array() );

// ------------------------------------------------------------ notifications
$n = NotifySettings::sanitize( array( 'webhook' => array( 'url' => 'https://example.com/h', 'events' => array( 'usage', 'bogus' ) ), 'usage' => array( 'threshold' => 5 ), 'email' => array( 'to' => 'not an email' ) ), array() );
dvx_ok( 'https://example.com/h' === $n['webhook']['url'] && 40 === strlen( $n['webhook']['secret'] ) && array( 'usage' ) === $n['webhook']['events'], 'notify: a webhook gets a secret and only known events' );
dvx_ok( 50 === $n['usage']['threshold'] && '' === $n['email']['to'], 'notify: the threshold is clamped and a bad email is dropped' );
$n = NotifySettings::sanitize( array( 'webhook' => array( 'url' => 'javascript:alert(1)' ) ), array() );
dvx_ok( '' === $n['webhook']['url'], 'notify: only web addresses are accepted' );
dvx_ok( 42 === NotifyEvents::usage_percent( array( 'allowance' => array( 'total' => 1000, 'used' => 425 ) ) ) && null === NotifyEvents::usage_percent( array( 'allowance' => array( 'total' => null ) ) ), 'notify: usage is a percent, or nothing for an unlimited plan' );
Options::update( 'notify', array( 'email' => array( 'on' => false ), 'webhook' => array( 'url' => '' ), 'usage' => array( 'threshold' => 80 ) ) );
delete_option( 'davix_h2i_usage_told' );
$limits = function ( $used ) {
    return array( 'plan' => array( 'name' => 'T' ), 'allowance' => array( 'total' => 100, 'used' => $used ) );
};
NotifyEvents::on_limits( $limits( 50 ) );
dvx_ok( 0 === (int) get_option( 'davix_h2i_usage_told' ), 'notify: below the threshold nothing is told' );
NotifyEvents::on_limits( $limits( 85 ) );
dvx_ok( 80 === (int) get_option( 'davix_h2i_usage_told' ), 'notify: passing the threshold is told once' );
NotifyEvents::on_limits( $limits( 99 ) );
dvx_ok( 80 === (int) get_option( 'davix_h2i_usage_told' ), 'notify: more use at the same level is silent' );
NotifyEvents::on_limits( $limits( 100 ) );
dvx_ok( 100 === (int) get_option( 'davix_h2i_usage_told' ), 'notify: running out is told again' );
NotifyEvents::on_limits( $limits( 3 ) );
dvx_ok( 0 === (int) get_option( 'davix_h2i_usage_told' ), 'notify: when the allowance renews the level resets quietly' );
dvx_ok( false !== strpos( Queue::pause_text( 'manual' ), 'You paused' ) && false !== strpos( Queue::pause_text( 'quota' ), 'allowance' ) && false !== strpos( Queue::pause_text( 'auth' ), 'API key' ), 'queue: every pause reason has its own words' );

// ------------------------------------------------------------ put things back
foreach ( array( 'delivery' => 'davix_h2i_delivery', 'notify' => 'davix_h2i_notify', 'auto' => 'davix_h2i_auto', 'plans' => Plans::OPTION, 'told' => 'davix_h2i_usage_told' ) as $k => $name ) {
    false !== $dvx_before[ $k ] ? update_option( $name, $dvx_before[ $k ], false ) : delete_option( $name );
}
Options::flush_cache();

if ( ! empty( $dvx_standalone ) ) {
    echo "\n{$GLOBALS['dvx_pass']} passed, {$GLOBALS['dvx_fail']} failed\n";
    if ( $GLOBALS['dvx_fail'] ) {
        exit( 1 );
    }
}
