<?php
/**
 * Integration tests for the widgets (QR code, chart, AI image, PDF button): what makes a picture "out of date", how it is drawn on the site, and the
 * live PDF button's protection. No network: nothing here calls the service. Included by run.php (which defines dvx_ok and dvx_make_jpeg).
 */

use DavixWP\Media\AttachmentWriter;
use DavixWP\Modules\Widgets\Generator;
use DavixWP\Modules\Widgets\Pdf;
use DavixWP\Modules\Widgets\Registry;
use DavixWP\Modules\Widgets\Render;

$types = Registry::all();
dvx_ok( array( 'qr', 'chart', 'ai-image', 'pdf' ) === array_keys( $types ), 'widgets: the four kinds are there' );
dvx_ok( 'davix_qr' === Registry::shortcode( 'qr' ) && shortcode_exists( 'davix_ai_image' ) && shortcode_exists( 'davix_pdf' ), 'widgets: every kind has its shortcode' );

// what counts for "out of date": the look and content do, the way it is shown does not
$qr   = Registry::get( 'qr' );
$base = array( 'source' => 'url', 'url' => 'https://example.com/a' );
$hash = function ( array $s ) use ( $qr ) {
    $p = Generator::plan( $qr, $s, array( 'post_id' => 0 ) );
    return is_wp_error( $p ) ? 'error' : $p['hash'];
};
$h0 = $hash( $base );
dvx_ok( $h0 === $hash( $base ), 'widgets: the same settings give the same fingerprint' );
dvx_ok( $h0 !== $hash( $base + array( 'color' => '#aa0000' ) ), 'widgets: a new colour makes the picture out of date' );
dvx_ok( $h0 !== $hash( array( 'url' => 'https://example.com/b' ) + $base ), 'widgets: a new link makes the picture out of date' );
dvx_ok( $h0 === $hash( $base + array( 'align' => 'left', 'display_width' => 120, 'caption' => 'Scan me', 'alt' => 'x', 'link' => true ) ), 'widgets: alignment, width, caption, alternative text and link never do' );
dvx_ok( 'error' === $hash( array( 'source' => 'url', 'url' => '' ) ), 'widgets: an empty link is not made' );

// the state of a stored picture
$img = AttachmentWriter::import( dvx_make_jpeg( 200, 200 ), array( 'filename' => 'dvx-widget.jpg', 'mime' => 'image/jpeg' ) );
$id  = $img['id'];
$st  = Generator::state( $qr, $base, array( 'post_id' => 0 ), $h0, $id );
dvx_ok( 'current' === $st['state'], 'widgets: a picture made with these settings is up to date' );
$st = Generator::state( $qr, $base + array( 'color' => '#aa0000' ), array( 'post_id' => 0 ), $h0, $id );
dvx_ok( 'stale' === $st['state'], 'widgets: after a change the picture is shown as out of date' );
$st = Generator::state( $qr, $base, array( 'post_id' => 0 ), '', 0 );
dvx_ok( 'none' === $st['state'], 'widgets: nothing made yet' );

// on the site: a visitor only gets the stored file
$html = Render::image( 'qr', $base + array( 'image' => $id, 'caption' => 'Scan me', 'display_width' => 150 ) );
dvx_ok( false !== strpos( $html, 'davix-widget--qr' ) && false !== strpos( $html, 'width:150px' ) && false !== strpos( $html, 'Scan me' ), 'widgets: the stored picture is drawn with its width and caption' );
wp_set_current_user( 0 );
dvx_ok( '' === Render::image( 'qr', $base ), 'widgets: a visitor sees nothing where no picture was made' );
wp_set_current_user( 1 );
dvx_ok( false !== strpos( Render::image( 'qr', $base ), 'press Generate' ), 'widgets: the editor is told to press Generate' );
wp_delete_attachment( $id, true );

// the live PDF button: signed, so a visitor cannot ask for another page
$wpost = wp_insert_post( array( 'post_title' => 'Widget PDF', 'post_content' => 'Body', 'post_status' => 'publish' ) );
$GLOBALS['post'] = get_post( $wpost );
$button = Pdf::button( array( 'mode' => 'live', 'source' => 'content', 'label' => 'Get it' ) );
dvx_ok( false !== strpos( $button, 'data-sig=' ) && false !== strpos( $button, 'data-davix-pdf' ), 'widgets: the live button carries a signature' );
preg_match( '/data-post="(\d+)" data-keep="(\w+)"[^>]*data-payload="([^"]+)" data-sig="([^"]+)"/', $button, $m );
$hit = function ( $payload ) use ( $m ) {
    $r = new WP_REST_Request( 'POST', '/davix-h2i/v2/widgets/pdf-live' );
    foreach ( array( 'post' => $m[1], 'keep' => $m[2], 'payload' => $payload, 'sig' => $m[4] ) as $k => $v ) {
        $r->set_param( $k, $v );
    }
    return rest_do_request( $r )->get_status();
};
dvx_ok( 403 === $hit( base64_encode( '{"source":"url","url":"https://evil.example"}' ) ), 'widgets: a changed request is refused' );
dvx_ok( false === strpos( Pdf::button( array( 'mode' => 'stored', 'source' => 'content' ) ), 'data-sig=' ), 'widgets: a button with no stored file does not offer a live call' );
wp_delete_post( $wpost, true );

// making a widget picture: it is kept aside first; nothing is in the Media Library until the editor uses it
\DavixWP\Connection\ClientFactory::set_override( $fake );
$fake->answers['__bytes']    = dvx_small_jpeg_bytes();
$fake->answers['images.qr'] = array( 200, array( 'results' => array( array( 'url' => 'http://fake.test/image/qr1.jpg', 'format' => 'jpeg', 'sizeBytes' => 10, 'width' => 200, 'height' => 200, 'file_id' => 81 ) ) ) );
$dvx_files = function () {
    global $wpdb;
    return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'" ); // phpcs:ignore WordPress.DB
};
$before = $dvx_files();
$made   = Generator::generate( $qr, $base, array( 'post_id' => 0 ) );
dvx_ok( ! is_wp_error( $made ) && ! empty( $made['preview']['token'] ) && $made['hash'] === $h0, 'widgets: a made picture is kept aside with its fingerprint' );
dvx_ok( $dvx_files() === $before, 'widgets: nothing is added to the Media Library before the editor uses it' );
$kept = Generator::commit( $qr, $made['preview']['token'], $made['hash'] );
dvx_ok( ! is_wp_error( $kept ) && $kept['image']['id'] > 0 && $kept['hash'] === $h0 && $dvx_files() === $before + 1, 'widgets: using the picture stores it' );
dvx_ok( 'current' === Generator::state( $qr, $base, array( 'post_id' => 0 ), $kept['hash'], $kept['image']['id'] )['state'], 'widgets: the stored picture is up to date' );
$again = Generator::generate( $qr, $base, array( 'post_id' => 0 ) );
\DavixWP\Operations\Preview::discard( $again['preview']['token'] );
dvx_ok( $dvx_files() === $before + 1 && is_wp_error( Generator::commit( $qr, $again['preview']['token'], $h0 ) ), 'widgets: a picture that was thrown away cannot be stored' );
wp_delete_attachment( $kept['image']['id'], true );

