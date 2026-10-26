<?php
/**
 * Integration tests for the on/off switch of a rule: a rule that is off never runs. Included by run.php.
 */

use DavixWP\Core\AutoPosts;
use DavixWP\Core\AutoRules;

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
