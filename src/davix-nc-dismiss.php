<?php
/**
 * Davix Notification Center: remembers dismissed admin notices per user (shared with every other Davix plugin).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Davix Notification Center: remember dismissed admin notices per user (shared by every Davix plugin).
 * Same action name, nonce and user-meta key in every plugin, so one dismissal hides the notice everywhere.
 * One user-meta row per notice ("<fingerprint>|<unix time>"): adding a row never reads and rewrites the others,
 * so several dismissals sent at the same moment cannot overwrite each other.
 */
if ( ! function_exists( 'davix_nc_dismissed_fingerprints' ) ) {
	/**
	 * Fingerprints the current user has dismissed in the notification center.
	 *
	 * @return string[]
	 */
	function davix_nc_dismissed_fingerprints() {
		$out = array();

		foreach ( (array) get_user_meta( get_current_user_id(), 'davix_nc_dismissed_item', false ) as $row ) {
			$parts = explode( '|', (string) $row );
			if ( '' !== $parts[0] ) {
				$out[] = $parts[0];
			}
		}

		return array_values( array_unique( $out ) );
	}
}

if ( ! function_exists( 'davix_nc_ajax_dismiss' ) ) {
	/**
	 * AJAX: remember one dismissed notice for the current user.
	 */
	function davix_nc_ajax_dismiss() {
		check_ajax_referer( 'davix_nc_dismiss', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( null, 403 );
		}

		$fingerprint = isset( $_POST['fingerprint'] ) ? sanitize_key( wp_unslash( $_POST['fingerprint'] ) ) : '';

		if ( '' === $fingerprint || strlen( $fingerprint ) > 24 ) {
			wp_send_json_error( null, 400 );
		}

		$user_id = get_current_user_id();
		$known   = false;
		$cutoff  = time() - 180 * DAY_IN_SECONDS;

		foreach ( (array) get_user_meta( $user_id, 'davix_nc_dismissed_item', false ) as $row ) {
			$parts = explode( '|', (string) $row );

			if ( $parts[0] === $fingerprint ) {
				$known = true;
			} elseif ( isset( $parts[1] ) && (int) $parts[1] < $cutoff ) {
				delete_user_meta( $user_id, 'davix_nc_dismissed_item', $row ); // forget anything older than 180 days.
			}
		}

		if ( ! $known ) {
			add_user_meta( $user_id, 'davix_nc_dismissed_item', $fingerprint . '|' . time(), false );
		}

		wp_send_json_success();
	}
}

// The first Davix plugin to answer handles it (wp_send_json_* ends the request); the same callback is only added once.
add_action( 'wp_ajax_davix_nc_dismiss', 'davix_nc_ajax_dismiss' );
