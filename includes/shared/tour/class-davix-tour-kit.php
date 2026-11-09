<?php
/**
 * Davix shared guided tour.
 *
 * A tour points at the parts of one screen, one at a time, and says what each does. Every tab (and the post editor box)
 * has its own short tour that starts by itself the first time a person opens that screen, can be skipped at any step, can be
 * replayed from the Help tab, and can be switched off for good ("Do not start tours by themselves").
 *
 * The plugin passes the tours as data; this file, davix-tour.css and davix-tour.js are copies kept identical by tools/sync_shared.py.
 *
 *   Davix_Tour_Kit::enqueue( array(
 *     'slug' => 'davix-speed', 'name' => 'Davix Speed', 'base_url' => ..., 'base_dir' => ..., 'asset_ver' => ...,
 *     'panel_prefix' => 'davix-tab-',      // a tab panel with the id "davix-tab-page-cache" has the tour "page-cache"
 *     'tours' => array( 'page-cache' => array( 'title' => '...', 'steps' => array(
 *         array( 'f' => 'cache_enabled', 'title' => '...', 'body' => '...' ),    // f: a field by its name
 *         array( 'c' => 'Never cache',   'title' => '...', 'body' => '...' ),    // c: a card by its heading
 *         array( 's' => '#some-id',      'title' => '...', 'body' => '...' ),    // s: any CSS selector
 *         array(                         'title' => '...', 'body' => '...' ),    // no target: a centred message
 *     ) ) ),
 *   ) );
 *
 * Progress is kept per person (user meta), never in the browser alone.
 *
 * @package DavixShared
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Davix_Tour_Kit' ) ) {

	final class Davix_Tour_Kit {

		const META   = 'davix_tour';
		const NONCE  = 'davix_tour';

		/** @var bool */
		private static $booted = false;

		public static function boot() {
			if ( self::$booted ) {
				return;
			}
			self::$booted = true;
			add_action( 'wp_ajax_davix_tour_save', array( __CLASS__, 'ajax_save' ) );
		}

		/** @return array{seen: string[], auto: bool} What this person has seen for one plugin. One row per tour, so two quick saves never overwrite each other. */
		public static function state( $slug ) {
			$uid  = get_current_user_id();
			$slug = sanitize_key( $slug );
			$seen = get_user_meta( $uid, self::META . '_seen_' . $slug, false );
			return array(
				'seen' => array_values( array_unique( array_map( 'sanitize_key', is_array( $seen ) ? $seen : array() ) ) ),
				'auto' => '0' !== (string) get_user_meta( $uid, self::META . '_auto_' . $slug, true ),
			);
		}

		public static function ajax_save() {
			check_ajax_referer( self::NONCE, 'nonce' );
			if ( ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
				wp_send_json_error( null, 403 );
			}
			$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
			$op   = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
			$id   = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
			if ( '' === $slug ) {
				wp_send_json_error( null, 400 );
			}
			$uid  = get_current_user_id();
			$seen = self::META . '_seen_' . $slug;
			$auto = self::META . '_auto_' . $slug;
			if ( 'seen' === $op && '' !== $id ) {
				if ( ! in_array( $id, array_map( 'sanitize_key', (array) get_user_meta( $uid, $seen, false ) ), true ) ) {
					add_user_meta( $uid, $seen, $id, false );
				}
			} elseif ( 'unseen' === $op && '' !== $id ) {
				delete_user_meta( $uid, $seen, $id );
			} elseif ( 'auto' === $op ) {
				update_user_meta( $uid, $auto, ( isset( $_POST['value'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['value'] ) ) ) ? '1' : '0' );
			} elseif ( 'reset' === $op ) {
				delete_user_meta( $uid, $seen );
				delete_user_meta( $uid, $auto );
			} else {
				wp_send_json_error( null, 400 );
			}
			wp_send_json_success( self::state( $slug ) );
		}

		/**
		 * Tells the tour which state a screen is in when its look depends on it (signed in or out, a property chosen or not). Print it inside
		 * the tab. The usual state ('' or 'default') keeps the tour the screen always had; any other state is a tour of its own, so the
		 * person sees a new one the first time the screen shows what only appears once they are signed in.
		 */
		public static function state_mark( $state, $screen = '' ) {
			$state  = sanitize_key( (string) $state );
			$screen = sanitize_key( (string) $screen );
			if ( '' !== $state && 'default' !== $state ) {
				// $screen: the sub-tab this belongs to (the tour id ends with it), for a screen that is drawn together with others.
				echo '<span hidden data-davix-state="' . esc_attr( $state ) . '"' . ( '' !== $screen ? ' data-davix-state-screen="' . esc_attr( $screen ) . '"' : '' ) . '></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above
			}
		}

		/** Load the tour of the screen that is open now. */
		public static function enqueue( array $c ) {
			if ( empty( $c['slug'] ) || ( empty( $c['tours'] ) && empty( $c['hint_tours'] ) ) || empty( $c['base_url'] ) || empty( $c['base_dir'] ) || ! is_user_logged_in() ) {
				return;
			}
			self::boot();
			$ver = static function ( $rel ) use ( $c ) {
				$p = $c['base_dir'] . $rel;
				return is_file( $p ) ? (string) filemtime( $p ) : ( isset( $c['asset_ver'] ) ? $c['asset_ver'] : '1' );
			};
			$css = 'assets/css/shared/davix-tour.css';
			$js  = 'assets/js/shared/davix-tour.js';
			wp_enqueue_style( 'davix-tour-kit', $c['base_url'] . $css, array(), $ver( $css ) );
			wp_enqueue_script( 'davix-tour-kit', $c['base_url'] . $js, array(), $ver( $js ), true );
			$state = self::state( $c['slug'] );
			wp_add_inline_script( 'davix-tour-kit', 'window.DavixTourConfigs = window.DavixTourConfigs || []; window.DavixTourConfigs.push(' . wp_json_encode( array(
				'slug'        => $c['slug'],
				'name'        => isset( $c['name'] ) ? $c['name'] : '',
				'panelPrefix' => isset( $c['panel_prefix'] ) ? $c['panel_prefix'] : '',
				'hintTours'   => ! empty( $c['hint_tours'] ),
				'autoTour'    => isset( $c['auto_tour'] ) ? (string) $c['auto_tour'] : '',
				'featureTours' => isset( $c['feature_tours'] ) ? array_values( array_map( 'sanitize_key', (array) $c['feature_tours'] ) ) : array(),
				'i18nSave'    => array( 'title' => __( 'Press Save', 'davix-h2i' ), 'body' => __( 'This option is kept when you press Save.', 'davix-h2i' ) ),
				'tours'       => isset( $c['tours'] ) ? (object) $c['tours'] : (object) array(),
				'seen'        => $state['seen'],
				'auto'        => $state['auto'],
			) ) . ');', 'before' );
			wp_localize_script( 'davix-tour-kit', 'DavixTourKit', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'i18n'    => array(
					'next'   => __( 'Next', 'davix-h2i' ),
					'back'   => __( 'Back', 'davix-h2i' ),
					'done'   => __( 'Done', 'davix-h2i' ),
					'skip'   => __( 'Skip tour', 'davix-h2i' ),
					'auto'   => __( 'Do not start tours by themselves', 'davix-h2i' ),
					'toggle' => __( 'Show or hide the tour', 'davix-h2i' ),
					'tryit'  => __( 'Try it if you like. Nothing is saved until you press Save.', 'davix-h2i' ),
					'step'   => __( 'Step %1$s of %2$s', 'davix-h2i' ),
					'label'  => __( 'Guided tour', 'davix-h2i' ),
					'finish' => __( 'Tour finished. You can replay it from the Help tab.', 'davix-h2i' ),
					'off'    => __( 'Tours will not start by themselves. You can still replay them from the Help tab.', 'davix-h2i' ),
				),
			) );
		}
	}
}
