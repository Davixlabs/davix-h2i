<?php
/**
 * Integration tests for the filter button of the lists: its markup, and the filters of the background jobs list. Included by run.php.
 */

use DavixWP\Admin\Components\FilterBar;
use DavixWP\Jobs\Queue;

wp_set_current_user( 1 );
global $wpdb;

ob_start();
FilterBar::render( array( 'id' => 'demo', 'search' => array( 'attr' => 'data-x="search"', 'placeholder' => 'Search' ), 'fields' => array( array( 'label' => 'Status', 'attr' => 'data-x="status"', 'options' => array( '' => 'All', 'a' => 'A' ) ), array( 'label' => 'From', 'type' => 'date', 'attr' => 'data-x="from"' ) ) ) );
$html = ob_get_clean();
dvx_ok( false !== strpos( $html, 'data-fbar-toggle' ) && false !== strpos( $html, '<svg' ) && false !== strpos( $html, 'data-x="status"' ) && false !== strpos( $html, 'type="date"' ) && false !== strpos( $html, 'data-fbar-clear' ) && false === strpos( $html, 'data-fbar-apply' ), 'filters: the filter button has its icon, a container with every filter and Clear all, and no Apply button (every change applies at once)' );
ob_start();
FilterBar::render( array( 'id' => 'plain', 'search' => array( 'attr' => 'data-x="search"', 'placeholder' => 'Search' ) ) );
$plain = ob_get_clean();
dvx_ok( false !== strpos( $plain, 'data-fbar-toggle' ) && false !== strpos( $plain, 'data-fbar-clear' ), 'filters: a list with only a search also has the filter button and Clear all' );
dvx_ok( strpos( $plain, 'data-fbar-panel' ) < strpos( $plain, 'data-x="search"' ) && strpos( $html, 'data-fbar-toggle' ) < strpos( $html, 'data-x="search"' ), 'filters: the search box is inside the container the button opens, never outside it' );

$jobs = \DavixWP\Core\Installer::jobs_table();
$wpdb->query( "DELETE FROM {$jobs}" ); // phpcs:ignore
$img = wp_insert_post( array( 'post_title' => 'Dvx filter picture', 'post_type' => 'attachment', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ) );
Queue::enqueue( array( 'operation' => 'images.optimize', 'object_id' => $img, 'source' => 'upload' ) );
Queue::enqueue( array( 'operation' => 'ai.content.alt-text', 'object_id' => 0, 'source' => 'bulk' ) );
Queue::enqueue( array( 'operation' => 'pdfs.optimize', 'object_id' => 0, 'source' => 'publish' ) );
$count = function ( array $f ) {
    $q = Queue::query( $f, 1, 50 );
    return $q['total'];
};
dvx_ok( 3 === $count( array() ), 'jobs filter: every job when nothing is chosen' );
dvx_ok( 1 === $count( array( 'group' => 'ai' ) ), 'jobs filter: by kind of work' );
dvx_ok( 1 === $count( array( 'source' => 'publish' ) ) && 1 === $count( array( 'source' => 'bulk' ) ), 'jobs filter: by where it started' );
dvx_ok( 1 === $count( array( 'search' => 'filter picture' ) ) && 1 === $count( array( 'search' => 'alt-text' ) ) && 0 === $count( array( 'search' => 'nothing like this' ) ), 'jobs filter: by a word of the action or of the file name' );
dvx_ok( 3 === $count( array( 'from' => gmdate( 'Y-m-d', time() - DAY_IN_SECONDS ), 'to' => gmdate( 'Y-m-d', time() + DAY_IN_SECONDS ) ) ) && 0 === $count( array( 'to' => '2000-01-01' ) ), 'jobs filter: by days' );
dvx_ok( 1 === $count( array( 'group' => 'images', 'search' => 'filter' ) ), 'jobs filter: several filters at once' );
$wpdb->query( "DELETE FROM {$jobs}" ); // phpcs:ignore
wp_delete_post( $img, true );
