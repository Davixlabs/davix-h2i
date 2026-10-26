<?php
/**
 * Integration tests for the setup wizard: what the answers make (rules and settings), what happens to the rules that are already there, where the person
 * is (and the button and the notice that say it is not finished). Included by run.php.
 */

use DavixWP\Core\AutoRules;
use DavixWP\Core\Options;
use DavixWP\Modules\Setup\Applier;
use DavixWP\Modules\Setup\Plan;
use DavixWP\Modules\Setup\State;

wp_set_current_user( 1 );

$names = function () {
    return array_map( function ( $r ) {
        return $r['action'] . ( $r['enabled'] ? '+' : '-' );
    }, AutoRules::rules() );
};

// ------------------------------------------------------------ the answers
$defaults = Plan::defaults();
$plan     = Plan::build( $defaults );
$actions  = wp_list_pluck( $plan['rules'], 'action' );
dvx_ok( in_array( 'images.chips', $actions, true ) && in_array( 'delivery.modern', $actions, true ) && in_array( 'ai.content.alt-text', $actions, true ), 'wizard: the answers a person starts with make smaller pictures, WebP copies and alt text' );
dvx_ok( ! in_array( 'pdfs.optimize', $actions, true ) && ! in_array( 'posts.text.write', $actions, true ) && ! in_array( 'render.social-card', $actions, true ), 'wizard: PDFs and posts are only touched when the person says so' );
$chips = $plan['rules'][0]['params']['chips'];
dvx_ok( array( 'privacy', 'resize', 'smart' ) === $chips && 2000 === $plan['rules'][0]['params']['fields']['resize']['width'], 'wizard: the picture rule removes the location, resizes to the width asked and optimizes' );
foreach ( $plan['rules'] as $rule ) {
    dvx_ok( Plan::ORIGIN === $rule['origin'] && ! empty( $rule['enabled'] ) && isset( $rule['target'], $rule['on'], $rule['post_types'] ), 'wizard: the rule ' . $rule['action'] . ' is complete and marked as made by the wizard' );
}

$all = Plan::build( array(
    'output' => array( 'mode' => 'copy', 'backup' => false, 'keep' => 72 ),
    'images' => array( 'optimize' => false, 'strip_gps' => true, 'modern' => false ),
    'alt'    => array( 'enabled' => true, 'caption' => true, 'title' => true, 'language' => 'fr', 'tone' => 'friendly' ),
    'posts'  => array( 'excerpt' => true, 'social' => true, 'pictures' => true, 'pages' => true, 'products' => true ),
    'pdf'    => array( 'compress' => true, 'profile' => 'printer', 'cover' => true ),
    'alerts' => array( 'email' => false, 'threshold' => 90 ),
) );
$by = array();
foreach ( $all['rules'] as $r ) {
    $by[ $r['action'] ][] = $r;
}
dvx_ok( array( 'privacy' ) === $by['images.chips'][0]['params']['chips'] && array( 'image/jpeg' ) === $by['images.chips'][0]['types'] && 'copy' === $by['images.chips'][0]['mode'], 'wizard: only removing the location makes a rule for JPEG photos, and it follows the copy choice' );
dvx_ok( ! isset( $by['delivery.modern'] ) && ! isset( $all['settings']['delivery'] ), 'wizard: no WebP copies when the person does not want them' );
dvx_ok( isset( $by['ai.content.caption'], $by['ai.content.title'] ) && 'fr' === $all['settings']['ai']['language'] && 'friendly' === $all['settings']['ai']['tone'], 'wizard: a caption, a title, the language and the tone are made when asked' );
dvx_ok( 'excerpt' === $by['posts.text.write'][0]['params']['field'] && array( 'post' ) === $by['posts.text.write'][0]['post_types'] && array( 'publish' ) === $by['posts.text.write'][0]['on'], 'wizard: the excerpt rule starts when a post is published' );
dvx_ok( true === $by['render.social-card'][0]['params']['set_featured'], 'wizard: the social card is used as the featured image when there is none' );
$pics = $by['ai.content.alt-text'];
$files = array_values( array_filter( $pics, function ( $r ) {
    return 'files:image' === $r['target'];
} ) );
dvx_ok( 1 === count( $files ) && array( 'post', 'page', 'product' ) === $files[0]['post_types'] && array( 'publish', 'update' ) === $files[0]['on'], 'wizard: the pictures of a post are checked for posts, pages and products when asked' );
dvx_ok( 'printer' === $by['pdfs.optimize'][0]['params']['profile'] && isset( $by['pdfs.to-images'] ), 'wizard: PDFs are compressed with the profile chosen and get a cover picture' );
dvx_ok( false === $all['settings']['notify']['email']['on'] && 90 === $all['settings']['notify']['usage']['threshold'] && 72 === $all['settings']['runtime']['keep_originals'], 'wizard: the alerts and how long originals are kept are saved' );
$bad = Plan::answers( array( 'output' => array( 'mode' => 'weird', 'keep' => 99999 ), 'images' => array( 'max_width' => -5, 'quality' => 5 ), 'alt' => array( 'language' => 'xx', 'tone' => 'angry' ), 'alerts' => array( 'threshold' => 3, 'to' => 'not an email' ) ) );
dvx_ok( 'replace' === $bad['output']['mode'] && 720 === $bad['output']['keep'] && 0 === $bad['images']['max_width'] && 40 === $bad['images']['quality'] && '' === $bad['alt']['language'] && '' === $bad['alt']['tone'] && 50 === $bad['alerts']['threshold'] && '' === $bad['alerts']['to'], 'wizard: an answer that makes no sense is made safe' );

// ------------------------------------------------------------ making it
$mine = array( 'action' => 'ai.content.caption', 'enabled' => true, 'target' => 'file', 'kind' => 'image', 'params' => array() );
$other = array( 'action' => 'images.resize', 'enabled' => true, 'target' => 'file', 'kind' => 'image', 'params' => array() );
$small = Plan::build( array( 'images' => array( 'optimize' => false, 'strip_gps' => false, 'modern' => false ), 'alt' => array( 'enabled' => true ), 'alerts' => array( 'email' => true ) ) );
dvx_ok( array( 'ai.content.alt-text' ) === wp_list_pluck( $small['rules'], 'action' ), 'wizard: a small plan makes one rule' );

AutoRules::save( array() );
dvx_ok( array() === Applier::others(), 'wizard: with no rules there is nothing to ask' );
AutoRules::save( array( $mine, $other ) );
dvx_ok( 2 === count( Applier::others() ), 'wizard: the rules that are on and were not made by the wizard are listed' );

$res = Applier::apply( $small, Applier::ADD );
dvx_ok( 1 === $res['added'] && array( 'ai.content.caption+', 'images.resize+', 'ai.content.alt-text+' ) === $names(), 'wizard: "keep them" adds the new rule and leaves the others on' );
AutoRules::save( array( $mine, $other ) );
$res = Applier::apply( $small, Applier::DISABLE );
dvx_ok( 2 === $res['disabled'] && array( 'ai.content.caption-', 'images.resize-', 'ai.content.alt-text+' ) === $names(), 'wizard: "switch them off" keeps them and only the new rule is on' );
AutoRules::save( array( $mine, $other ) );
$res = Applier::apply( $small, Applier::REPLACE );
dvx_ok( 2 === $res['removed'] && array( 'ai.content.alt-text+' ) === $names(), 'wizard: "delete them" leaves only the new rule' );
$again = Applier::apply( Plan::build( array( 'images' => array( 'optimize' => true, 'max_width' => 1200, 'strip_gps' => false, 'modern' => false ), 'alt' => array( 'enabled' => false ) ) ), Applier::ADD );
$now   = AutoRules::rules();
dvx_ok( 1 === $again['replaced'] && 1 === count( $now ) && 1200 === $now[0]['params']['fields']['resize']['width'], 'wizard: running it again replaces what it made before, it does not pile up' );
dvx_ok( array() === Applier::others(), 'wizard: its own rules are never asked about' );
AutoRules::save( array( $other ) );
Applier::apply( $small, Applier::ADD );
Applier::apply( $small, Applier::ADD );
dvx_ok( 2 === count( AutoRules::rules() ), 'wizard: a rule of the person is kept through every run' );

$before = Options::get( 'notify.usage.threshold' );
Applier::apply( Plan::build( array( 'alerts' => array( 'email' => true, 'to' => 'wizard@example.com', 'threshold' => 91 ), 'output' => array( 'mode' => 'copy', 'backup' => true, 'keep' => 48 ) ) ), Applier::ADD );
dvx_ok( 91 === (int) Options::get( 'notify.usage.threshold' ) && 'wizard@example.com' === Options::get( 'notify.email.to' ) && 'copy' === Options::get( 'images.output.mode' ) && 'copy' === Options::get( 'pdf.output.mode' ) && 48 === (int) Options::get( 'runtime.keep_originals' ), 'wizard: the settings are saved when it is finished' );

// ------------------------------------------------------------ where the person is
AutoRules::save( array() );
update_option( 'davix_h2i_wizard', array( 'status' => 'new', 'step' => 0, 'answers' => array() ), false );
Options::flush_cache();
dvx_ok( State::incomplete() && State::NEW === State::status(), 'wizard: a site that was never set up is not finished' );
State::save( 3, array( 'images' => array( 'max_width' => 1500 ), 'junk' => array( 'a<script>' => 'x<b>y</b>' ) ) );
$st = State::get();
dvx_ok( State::STARTED === $st['status'] && 3 === $st['step'] && 1500 === $st['answers']['images']['max_width'], 'wizard: leaving in the middle saves the step and the answers, and it is started, not done' );
dvx_ok( State::incomplete() && ! isset( $st['answers']['junk']['a<script>'] ), 'wizard: it stays unfinished, and what is saved is clean' );

ob_start();
( new \DavixWP\Modules\Setup\SetupModule( array() ) )->header_button();
$button = ob_get_clean();
dvx_ok( false !== strpos( $button, 'davix-admin-header-setup' ) && false !== strpos( $button, 'is-started' ) && false !== strpos( $button, 'davix-admin-header-setup__short' ), 'wizard: while it is unfinished the header has a button, with a short name for a small screen' );
ob_start();
( new \DavixWP\Modules\Setup\SetupModule( array() ) )->overview_notice();
$notice = ob_get_clean();
dvx_ok( false !== strpos( $notice, 'not finished' ) && false !== strpos( $notice, 'page=davix-h2i-setup' ), 'wizard: Overview says the setup is not finished and links to it' );

update_option( 'davix_h2i_wizard', array( 'status' => 'new', 'step' => 0, 'answers' => array() ), false );
Options::flush_cache();
AutoRules::save( array( $other ) );
dvx_ok( State::DONE === State::status(), 'wizard: a site that already has automatic rules is not nagged' );
AutoRules::save( array() );
State::finish( array() );
ob_start();
( new \DavixWP\Modules\Setup\SetupModule( array() ) )->header_button();
( new \DavixWP\Modules\Setup\SetupModule( array() ) )->overview_notice();
dvx_ok( '' === ob_get_clean() && ! State::incomplete(), 'wizard: once it is finished there is no button and no notice' );
$st = State::get();
dvx_ok( State::DONE === $st['status'] && $st['finished_at'] > 0, 'wizard: finishing is remembered' );
State::save( 2, array() );
dvx_ok( State::DONE === State::status(), 'wizard: a finished setup is not started again by a stray save' );

// the wizard is a page of its own, not a tab
$tabs = \DavixWP\Core\Services::get( 'context' )->tabs();
dvx_ok( ! isset( $tabs['setup'] ), 'wizard: there is no setup tab (it is a full page)' );
dvx_ok( false !== strpos( \DavixWP\Modules\Setup\Admin\Page::url(), 'page=davix-h2i-setup' ), 'wizard: the page has its own address' );
$uninstall = (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' );
dvx_ok( false !== strpos( $uninstall, 'wizard' ), 'wizard: removing the plugin with its data removes the wizard state, so it shows again after a new install' );
delete_option( 'davix_h2i_wizard' );
Options::flush_cache();
AutoRules::save( array() );
