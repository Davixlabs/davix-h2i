<?php
/**
 * Integration tests for the on/off switch of a rule, and for what happens to the rules that are already there when a Quick setup is applied. Included by run.php.
 */

use DavixWP\Core\AutoPosts;
use DavixWP\Core\AutoRules;
use DavixWP\Modules\Presets\Applier;
use DavixWP\Modules\Presets\Catalog;

wp_set_current_user( 1 );
global $wpdb;

// a rule that is off never runs
AutoRules::save( array( array( 'action' => 'ai.content.alt-text', 'enabled' => false, 'target' => 'file', 'kind' => 'image', 'params' => array() ) ) );
$off = AutoRules::rules();
dvx_ok( false === $off[0]['enabled'], 'on/off: a rule keeps being off when it is saved' );
$att = wp_insert_post( array( 'post_title' => 'Dvx off picture', 'post_type' => 'attachment', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) );
dvx_ok( is_string( AutoRules::plan_for( $off[0], $att ) ), 'on/off: a rule that is off makes no plan for a file' );
wp_delete_post( $att, true );
AutoRules::save( array( array( 'action' => 'posts.text.write', 'enabled' => false, 'target' => 'post', 'on' => array( 'update' ), 'post_types' => array( 'post' ), 'params' => array( 'field' => 'excerpt' ) ) ) );
$tp = wp_insert_post( array( 'post_title' => 'Dvx off post', 'post_status' => 'publish', 'post_content' => 'Words.' ) );
delete_transient( 'davix_h2i_auto_post_' . $tp );
dvx_ok( 0 === AutoPosts::run( get_post( $tp ), 'update' ), 'on/off: a rule that is off does not start from a post' );
$on = AutoRules::rules();
AutoRules::save( array( array_merge( $on[0], array( 'enabled' => true ) ) ) );
delete_transient( 'davix_h2i_auto_post_' . $tp );
dvx_ok( 1 === AutoPosts::run( get_post( $tp ), 'update' ), 'on/off: and the same rule runs once it is switched on' );
delete_transient( 'davix_h2i_auto_post_' . $tp );
wp_delete_post( $tp, true );
$wpdb->query( 'DELETE FROM ' . \DavixWP\Core\Installer::jobs_table() ); // phpcs:ignore

// a setup, with rules that are already there
$mine = array( 'action' => 'images.chips', 'enabled' => true, 'target' => 'file', 'kind' => 'image', 'types' => array(), 'params' => array( 'chips' => array( 'resize' ) ) );
$user = array( 'action' => 'ai.content.caption', 'enabled' => true, 'target' => 'file', 'kind' => 'image', 'params' => array() );
$reset = function () use ( $mine, $user ) {
    AutoRules::save( array( $mine, $user ) );
};
$names = function () {
    return array_map( function ( $r ) {
        return $r['action'] . ( $r['enabled'] ? '+' : '-' );
    }, AutoRules::rules() );
};

AutoRules::save( array() );
dvx_ok( array() === Applier::others( 'seo' ), 'setup: with no rules there is nothing to ask' );
$reset();
$others = Applier::others( 'seo' );
dvx_ok( 2 === count( $others ), 'setup: the rules that are on and not part of the setup are listed, so the person can decide' );

$res = Applier::apply( 'seo', Applier::ADD );
dvx_ok( 1 === $res['added'] && 0 === $res['disabled'] && 0 === $res['removed'] && 'images.chips+' === $names()[0] && 'ai.content.caption+' === $names()[1] && 'ai.content.alt-text+' === $names()[2], 'setup: "keep them" adds the new rule and leaves the others on' );

$reset();
$res = Applier::apply( 'seo', Applier::DISABLE );
dvx_ok( 2 === $res['disabled'] && array( 'images.chips-', 'ai.content.caption-', 'ai.content.alt-text+' ) === $names(), 'setup: "switch them off" keeps the other rules but only the setup is on' );

$reset();
$res = Applier::apply( 'seo', Applier::REPLACE );
dvx_ok( 2 === $res['removed'] && array( 'ai.content.alt-text+' ) === $names(), 'setup: "delete them" leaves only the setup' );

$again = Applier::apply( 'seo', Applier::REPLACE );
dvx_ok( 0 === $again['added'] && 1 === $again['kept'] && array( 'ai.content.alt-text+' ) === $names(), 'setup: applying it again changes nothing' );
dvx_ok( array() === Applier::others( 'seo' ), 'setup: once it is the only thing on there is nothing to ask' );

$cat = Catalog::all();
dvx_ok( Applier::active( $cat['seo'] ), 'setup: a setup whose rules are all on is active' );
Applier::remove( 'seo' );
$after = AutoRules::rules();
dvx_ok( false === $after[0]['enabled'] && ! Applier::active( $cat['seo'] ), 'setup: turning it off switches its rules off and keeps them' );
$back = Applier::apply( 'seo', Applier::ADD );
dvx_ok( 1 === count( AutoRules::rules() ) && true === AutoRules::rules()[0]['enabled'], 'setup: turning it on again switches the same rule on, it is not added twice' );

// every rule of every setup is complete and goes through the rule sanitizer unchanged
foreach ( $cat as $sid => $setup ) {
    AutoRules::save( array() );
    $ok = Catalog::available( $setup ) || 'store' === $sid;
    foreach ( $setup['rules'] as $w ) {
        AutoRules::save( array( $w ) );
        $saved = AutoRules::rules();
        $same  = $saved && $saved[0]['action'] === $w['action'] && $saved[0]['target'] === $w['target'] && $saved[0]['on'] === $w['on'] && $saved[0]['post_types'] === $w['post_types'] && ! empty( $saved[0]['enabled'] );
        dvx_ok( $same, 'setup ' . $sid . ': the rule ' . $w['action'] . ' is complete and survives the sanitizer' );
    }
}
$when = Applier::when( $cat['social'] );
dvx_ok( false !== stripos( $when, 'post' ) && false !== stripos( Applier::when( $cat['speed'] ), 'upload' ), 'setup: a card says what starts it (uploads or published posts)' );
AutoRules::save( array() );
