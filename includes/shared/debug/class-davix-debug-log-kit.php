<?php
/**
 * Davix debug log kit — one debug log, the same in every Davix plugin that has no AI Engine of its own (Davix Speed's design).
 *
 * A plugin registers once:
 *
 *   Davix_Debug_Log_Kit::register( 'vault', array(
 *       'name'       => 'Davix Vault',
 *       'capability' => 'manage_options',        // or a callable returning bool
 *       'back_url'   => admin_url( 'admin.php?page=davix-vault&tab=security&subtab=debug' ),
 *       'components' => array( 'credentials', 'keys', 'scan' ),
 *       'about'      => function () { return __( 'What gets written.', 'text-domain' ); }, // a callback, so the text is translated late
 *   ) );
 *
 * and writes with Davix_Debug_Log_Kit::log( 'vault', 'credentials', 'Credential saved', array( 'id' => $id ) ).
 *
 * The file is one plain text file in wp-content/uploads/davix-<slug>-logs/, closed to the web, with a name nobody can guess. Warnings and errors
 * are always written so a problem is never lost; the detail lines only while "Write a debug log" is on. Keys, tokens, passwords, cookies and
 * authorization values never reach the file. The file is cut to its newest half when it gets bigger than the chosen size.
 *
 * The settings (switch and largest size) are kept by this kit (or by the plugin, when it passes 'enabled' and 'max_kb' callables to register()), in the options davix_<slug>_debug_enabled and davix_<slug>_debug_max_kb, and
 * the card of the settings is printed by render_card() (it posts to its own admin-post action).
 *
 * @package Davix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Davix_Debug_Log_Kit' ) ) {

	class Davix_Debug_Log_Kit {

		/** @var array<string,array> */
		private static $plugins = array();

		/** Register a plugin and hook its log actions. */
		public static function register( $slug, array $cfg ) {
			$slug = sanitize_key( $slug );
			if ( '' === $slug ) {
				return;
			}
			$cfg = array_merge(
				array(
					'name'       => ucfirst( $slug ),
					'capability' => 'manage_options',
					'back_url'   => admin_url( 'admin.php?page=davix-' . $slug ),
					'components' => array(),
					'about'      => '',
					'domain'     => 'davix-h2i',
					'toggle_label' => '',
					'hint'       => '',
					'hint_html'  => null,
					'path'       => null,
					'contents'   => null,
					'clear'      => null,
					'hidden'     => true,
					'form'       => true,
					'field_enabled' => 'debug_enabled',
					'field_max'  => 'debug_max_kb',
				),
				$cfg
			);
			self::$plugins[ $slug ] = $cfg;
			if ( ! function_exists( 'add_action' ) ) {
				return;
			}
			add_action( 'admin_post_davix_' . $slug . '_dbg_view', function () use ( $slug ) { self::handle_view( $slug ); } );
			add_action( 'admin_post_davix_' . $slug . '_dbg_download', function () use ( $slug ) { self::handle_download( $slug ); } );
			add_action( 'admin_post_davix_' . $slug . '_dbg_clear', function () use ( $slug ) { self::handle_clear( $slug ); } );
			add_action( 'admin_post_davix_' . $slug . '_dbg_save', function () use ( $slug ) { self::handle_save( $slug ); } );
			add_action( 'wp_ajax_davix_' . $slug . '_dbg_load', function () use ( $slug ) { self::ajax_load( $slug ); } );
			add_action( 'wp_ajax_davix_' . $slug . '_dbg_clear', function () use ( $slug ) { self::ajax_clear( $slug ); } );
		}

		/* ------------------------------------------------------------------ settings */

		public static function enabled( $slug ) {
			$slug = sanitize_key( $slug );
			if ( isset( self::$plugins[ $slug ]['enabled'] ) && is_callable( self::$plugins[ $slug ]['enabled'] ) ) {
				return (bool) call_user_func( self::$plugins[ $slug ]['enabled'] );
			}
			return '1' === (string) get_option( 'davix_' . sanitize_key( $slug ) . '_debug_enabled', '0' );
		}

		public static function max_kb( $slug ) {
			$slug = sanitize_key( $slug );
			if ( isset( self::$plugins[ $slug ]['max_kb'] ) && is_callable( self::$plugins[ $slug ]['max_kb'] ) ) {
				return min( 4096, max( 32, (int) call_user_func( self::$plugins[ $slug ]['max_kb'] ) ) );
			}
			return min( 4096, max( 32, (int) get_option( 'davix_' . sanitize_key( $slug ) . '_debug_max_kb', 512 ) ) );
		}

		/* ------------------------------------------------------------------ writing */

		public static function dir( $slug ) {
			$up = wp_get_upload_dir();
			return trailingslashit( $up['basedir'] ) . 'davix-' . sanitize_key( $slug ) . '-logs/';
		}

		/** A name nobody can guess (made from the secret keys of this website): Nginx ignores the .htaccess file that closes the folder on Apache. */
		public static function path( $slug ) {
			$slug = sanitize_key( $slug );
			if ( isset( self::$plugins[ $slug ]['path'] ) && is_callable( self::$plugins[ $slug ]['path'] ) ) {
				return (string) call_user_func( self::$plugins[ $slug ]['path'] );
			}
			$secret = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : '' ) . ( defined( 'DB_NAME' ) ? DB_NAME : '' );
			return self::dir( $slug ) . 'debug-' . substr( hash_hmac( 'sha256', 'davix-' . $slug . '-log', $secret ), 0, 20 ) . '.log';
		}

		/**
		 * Write one line.
		 *
		 * @param string $slug      The plugin.
		 * @param string $component A part of the plugin (letters only).
		 * @param string $message   What happened.
		 * @param array  $context   Extra facts, written as key=value (secrets are hidden).
		 * @param string $level     info | warning | error. Only info needs the switch.
		 */
		public static function log( $slug, $component, $message, array $context = array(), $level = 'info' ) {
			$slug = sanitize_key( $slug );
			if ( ! in_array( $level, array( 'info', 'warning', 'error' ), true ) ) {
				$level = 'info';
			}
			if ( 'info' === $level && ! self::enabled( $slug ) ) {
				return;
			}
			$line = gmdate( 'Y-m-d H:i:s' ) . ' UTC [' . strtoupper( $level ) . '] [' . preg_replace( '/[^a-z]/', '', strtolower( (string) $component ) ) . '] ' . preg_replace( '/\s+/', ' ', (string) $message );
			foreach ( self::redact( $context ) as $k => $v ) {
				$line .= ' ' . preg_replace( '/[^a-z0-9_.-]/i', '', (string) $k ) . '=' . ( is_scalar( $v ) || null === $v ? preg_replace( '/\s+/', ' ', (string) $v ) : wp_json_encode( $v ) );
			}
			if ( ! self::prepare( $slug ) ) {
				return;
			}
			$file = self::path( $slug );
			@file_put_contents( $file, substr( $line, 0, 2000 ) . "\n", FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a log write must never break a page.
			$max = self::max_kb( $slug ) * 1024;
			if ( @filesize( $file ) > $max ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				self::trim( $file, $max );
			}
		}

		/** Replace the values of anything that looks secret. */
		private static function redact( array $context ) {
			foreach ( $context as $k => $v ) {
				if ( preg_match( '/key|token|secret|password|passwd|authorization|cookie|signature|nonce/i', (string) $k ) ) {
					$context[ $k ] = '[hidden]';
				} elseif ( is_array( $v ) ) {
					$context[ $k ] = self::redact( $v );
				}
			}
			return $context;
		}

		private static function trim( $file, $max ) {
			$data = @file_get_contents( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( ! is_string( $data ) ) {
				return;
			}
			$keep = substr( $data, -(int) ( $max / 2 ) );
			$nl   = strpos( $keep, "\n" );
			$keep = false === $nl ? $keep : substr( $keep, $nl + 1 );
			@file_put_contents( $file, $keep, LOCK_EX ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		/** Make the folder and close it to the web. @return bool */
		private static function prepare( $slug ) {
			$dir = self::dir( $slug );
			if ( is_dir( $dir ) && wp_is_writable( $dir ) ) {
				return true;
			}
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
			@file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $dir . '.htaccess', "# Davix logs: never served.\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			return is_dir( $dir );
		}

		/* ------------------------------------------------------------------ reading */

		/** @return array{exists:bool,size:int,path:string} */
		public static function info( $slug ) {
			$f = self::path( $slug );
			return is_file( $f ) ? array( 'exists' => true, 'size' => (int) filesize( $f ), 'path' => $f ) : array( 'exists' => false, 'size' => 0, 'path' => $f );
		}

		/** The newest 1 MB of the file, oldest line first. */
		public static function contents( $slug ) {
			$slug = sanitize_key( $slug );
			if ( isset( self::$plugins[ $slug ]['contents'] ) && is_callable( self::$plugins[ $slug ]['contents'] ) ) {
				return (string) call_user_func( self::$plugins[ $slug ]['contents'] );
			}
			$f = self::path( $slug );
			if ( ! is_file( $f ) ) {
				return '';
			}
			$size = (int) filesize( $f );
			$h    = @fopen( $f, 'r' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			if ( ! $h ) {
				return '';
			}
			$read = min( $size, 1024 * 1024 );
			fseek( $h, $size - $read );
			$data = (string) fread( $h, max( 1, $read ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			if ( $size > $read ) {
				$nl   = strpos( $data, "\n" );
				$data = false === $nl ? $data : substr( $data, $nl + 1 );
			}
			return $data;
		}

		/** The newest lines, newest first. @return string[] */
		public static function tail( $slug, $count = 200 ) {
			$lines = array_values( array_filter( explode( "\n", self::contents( $slug ) ), 'strlen' ) );
			return array_slice( array_reverse( $lines ), 0, max( 1, (int) $count ) );
		}

		public static function clear( $slug ) {
			$slug = sanitize_key( $slug );
			if ( isset( self::$plugins[ $slug ]['clear'] ) && is_callable( self::$plugins[ $slug ]['clear'] ) ) {
				return (bool) call_user_func( self::$plugins[ $slug ]['clear'] );
			}
			$f = self::path( $slug );
			return ! is_file( $f ) || (bool) @unlink( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink
		}

		/* ------------------------------------------------------------------ the card in the settings */

		private static function allowed( $slug ) {
			$cap = isset( self::$plugins[ $slug ]['capability'] ) ? self::$plugins[ $slug ]['capability'] : 'manage_options';
			return is_callable( $cap ) ? (bool) call_user_func( $cap ) : current_user_can( $cap );
		}

		private static function deny() {
			wp_die( esc_html__( 'You do not have permission to do this.', 'davix-h2i' ), '', array( 'response' => 403 ) );
		}

		/** The look of the Debug Logs card of Davix AI Engine (200px label, 1fr content, 16px between), printed once. */
		private static function css() {
			static $done = false;
			if ( $done ) {
				return;
			}
			$done = true;
			echo '<style id="davix-debug-kit-css">'
				. '.davix-debug-mother .dvs-settings-card>.dvs-settings-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px}'
				. '.davix-debug-mother .dvs-settings-card>.dvs-settings-card-head .dvs-badge{display:none}'
				. '.davix-debug-mother .davix-debug-channel-row{display:grid;grid-template-columns:200px 1fr;gap:16px;align-items:start}'
				. '.davix-debug-mother .davix-debug-channel-row+.davix-debug-channel-row{margin-top:16px;padding-top:16px;border-top:1px solid rgba(255,255,255,.08)}'
				. '.davix-debug-mother .davix-debug-channel-row-label{color:#e4e8ee;font-weight:600;font-size:13px;padding-top:6px}'
				. '.davix-debug-mother .davix-debug-channel-row-label label{color:inherit;font-weight:inherit}'
				. '.davix-debug-mother .davix-debug-channel-row-content{display:flex;flex-direction:column;gap:10px;min-width:0}'
				. '.davix-debug-mother .davix-debug-channel-row-content .description,.davix-debug-mother .davix-debug-channel-row-content>p{margin:0}'
				. '.davix-debug-mother .davix-debug-channel-row-content code{word-break:break-all}'
				. '.davix-debug-mother .davix-debug-channel-row-content .dvs-switch{margin:0}'
				. '.davix-debug-mother .davix-debug-channel-size-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}'
				. '@media (max-width:600px){.davix-debug-mother .davix-debug-channel-row{grid-template-columns:1fr}}'
				. '</style>';
		}

		/** The "?" mark next to a title, for a plugin whose hint system does not build it from a registry (it passes 'hint_html'). */
		private static function hint( $title, $cfg ) {
			$text = is_callable( $cfg['hint'] ) ? (string) call_user_func( $cfg['hint'] ) : (string) $cfg['hint'];
			if ( '' === $text || ! is_callable( $cfg['hint_html'] ) ) {
				return '';
			}
			return (string) call_user_func( $cfg['hint_html'], $title, $text );
		}

		/** The "?" mark next to the switch label. It carries what the debug mode records (the text that used to sit under the switch). */
		private static function field_hint( $title, $text, $cfg ) {
			if ( '' === (string) $text ) {
				return '';
			}
			if ( is_callable( $cfg['hint_html'] ) ) {
				return (string) call_user_func( $cfg['hint_html'], $title, $text );
			}
			/* translators: %s: what the hint explains */
			$label = sprintf( __( 'Help: %s', 'davix-h2i' ), $title );
			return ' <span role="button" tabindex="0" class="davix-hint" aria-label="' . esc_attr( $label ) . '" aria-haspopup="dialog" data-hint-title="' . esc_attr( $title ) . '" data-hint-body="' . esc_attr( $text ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4"/><path d="M12 17.6h.01"/></svg></span>';
		}

		/**
		 * The texts of the "?" marks, for the hint registry of a plugin (window.DavixHintData groups): the card title of each registered plugin and
		 * the "Debug Logs" panel. Merge it into the groups of the plugin's own hint data.
		 *
		 * @return array<string,string>
		 */
		public static function hint_groups() {
			$out = array( 'panel:' . __( 'Debug Logs', 'davix-h2i' ) => __( 'Turn on detailed logging while you look for a problem, and use View log to read what was written. Problems are always written; the details only while the switch is on. Keys and passwords are never written.', 'davix-h2i' ) );
			foreach ( self::$plugins as $cfg ) {
				$text = is_callable( $cfg['hint'] ) ? (string) call_user_func( $cfg['hint'] ) : (string) $cfg['hint'];
				if ( '' !== $text ) {
					$out[ $cfg['name'] ] = $text;
				}
			}
			return $out;
		}

		/** The clear button works in place (like the Davix AI Engine's): the size goes to 0 B and the View log button is disabled. Printed once. */
		private static function clear_js() {
			static $done = false;
			if ( $done ) {
				return;
			}
			$done = true;
			?>
			<script>
			(function () {
				document.addEventListener( 'click', function ( e ) {
					var btn = e.target.closest ? e.target.closest( '.davix-debug-clear-log-btn[data-kit-slug]' ) : null;
					if ( ! btn ) { return; }
					e.preventDefault();
					if ( ! window.confirm( <?php echo wp_json_encode( __( 'Clear this log? Logging will continue immediately after clearing.', 'davix-h2i' ) ); ?> ) ) { return; }
					btn.disabled = true;
					var body = new URLSearchParams();
					body.append( 'action', 'davix_' + btn.getAttribute( 'data-kit-slug' ) + '_dbg_clear' );
					body.append( 'nonce', btn.getAttribute( 'data-nonce' ) );
					fetch( <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() } )
						.then( function ( r ) { return r.json(); } )
						.then( function ( r ) {
							btn.disabled = false;
							if ( r && r.success ) {
								var row = btn.closest( '.davix-debug-channel-size-row' );
								var size = row ? row.querySelector( '[data-debug-log-size]' ) : null;
								if ( size ) { size.textContent = <?php echo wp_json_encode( __( '0 B (not created yet)', 'davix-h2i' ) ); ?>; }
								var view = row ? row.querySelector( 'a.dvs-btn' ) : null;
								if ( view ) { view.classList.add( 'disabled' ); view.setAttribute( 'aria-disabled', 'true' ); view.setAttribute( 'href', '#' ); view.removeAttribute( 'target' ); }
								var dl = row ? row.querySelector( 'a[data-kit-download]' ) : null;
								if ( dl ) { dl.parentNode.removeChild( dl ); }
								btn.parentNode.removeChild( btn );
							} else {
								window.alert( ( r && r.data && r.data.message ) || <?php echo wp_json_encode( __( 'Clear failed.', 'davix-h2i' ) ); ?> );
							}
						} )
						.catch( function () { btn.disabled = false; window.alert( <?php echo wp_json_encode( __( 'Unexpected error.', 'davix-h2i' ) ); ?> ); } );
				} );
			})();
			</script>
			<?php
		}

		/**
		 * The Debug Logs card, the same in every Davix plugin: the title with its "?" mark, the switch, what it records, the log file, and, only while it
		 * is switched on, the size, View log and Clear Log (and the largest size). While it is off only a short note shows.
		 *
		 * Print it inside the "Debug Logs" panel of the plugin. With 'form' => true (the default) the card is its own form with Save Settings and
		 * Restore Defaults below it (the panel's Save button can point to it with form="davix-dbg-form-<slug>"); with 'form' => false the plugin's own
		 * settings form saves the two fields named by 'field_enabled' and 'field_max'.
		 */
		public static function render_card( $slug ) {
			$slug = sanitize_key( $slug );
			$cfg  = self::$plugins[ $slug ] ?? null;
			if ( ! $cfg || ! self::allowed( $slug ) ) {
				return;
			}
			self::css();
			self::clear_js();
			$on    = self::enabled( $slug );
			$info  = self::info( $slug );
			$view  = wp_nonce_url( admin_url( 'admin-post.php?action=davix_' . $slug . '_dbg_view' ), 'davix_' . $slug . '_dbg' );
			$download = wp_nonce_url( admin_url( 'admin-post.php?action=davix_' . $slug . '_dbg_download' ), 'davix_' . $slug . '_dbg' );
			$about = is_callable( $cfg['about'] ) ? (string) call_user_func( $cfg['about'] ) : (string) $cfg['about'];
			$tl    = is_callable( $cfg['toggle_label'] ) ? (string) call_user_func( $cfg['toggle_label'] ) : (string) $cfg['toggle_label'];
			if ( '' === $tl ) {
				/* translators: %s: plugin name */
				$tl = sprintf( __( 'Enable %s debug mode', 'davix-h2i' ), $cfg['name'] );
			}
			$note  = isset( $_GET['davix_dbg'] ) ? sanitize_key( wp_unslash( $_GET['davix_dbg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which message to show.
			$own   = ! empty( $cfg['form'] );
			if ( 'saved' === $note || 'cleared' === $note ) :
				?>
				<div class="notice notice-success inline" role="status"><p><?php echo 'saved' === $note ? esc_html__( 'Settings saved.', 'davix-h2i' ) : esc_html__( 'Log cleared.', 'davix-h2i' ); ?></p></div>
				<?php
			endif;
			if ( $own ) :
				?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="davix-dbg-form-<?php echo esc_attr( $slug ); ?>" class="davix-debug-form" data-davix-debug="<?php echo esc_attr( $slug ); ?>">
				<input type="hidden" name="action" value="davix_<?php echo esc_attr( $slug ); ?>_dbg_save" />
				<?php wp_nonce_field( 'davix_' . $slug . '_dbg', '_davix_dbg_nonce' ); ?>
				<?php
			endif;
			?>
			<div class="davix-debug-mother">
			<div class="dvs-settings-card" data-davix-child-container>
				<div class="dvs-settings-card-head">
					<h3><?php echo esc_html( $cfg['name'] ); ?><?php echo self::hint( $cfg['name'], $cfg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></h3>
					<span class="dvs-badge <?php echo $on ? 'dvs-badge--success' : 'dvs-badge--warning'; ?>"><?php echo $on ? esc_html__( 'Enabled', 'davix-h2i' ) : esc_html__( 'Disabled', 'davix-h2i' ); ?></span>
				</div>
				<div class="dvs-settings-card-body">
					<div class="davix-debug-channel-row">
						<div class="davix-debug-channel-row-label"><?php echo esc_html( $tl ); ?><?php echo self::field_hint( $tl, trim( $about . "\n\n" . __( 'Problems (errors and warnings) are always written. Switch this on only while you look for a problem, and off again afterwards. Keys and passwords are never written.', 'davix-h2i' ) ), $cfg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></div>
						<div class="davix-debug-channel-row-content">
							<label class="dvs-switch dvs-settings-toggle">
								<?php if ( $cfg['hidden'] ) : ?><input type="hidden" name="<?php echo esc_attr( $cfg['field_enabled'] ); ?>" value="0" /><?php endif; ?>
								<input type="checkbox" name="<?php echo esc_attr( $cfg['field_enabled'] ); ?>" value="1" <?php checked( $on ); ?> />
								<span class="dvs-switch-ui" aria-hidden="true"></span>
							</label>
							<p>
								<strong><?php esc_html_e( 'Log file:', 'davix-h2i' ); ?></strong>
								<code><?php echo esc_html( $info['path'] ); ?></code>
							</p>
							<?php if ( $on ) : ?>
								<div class="davix-debug-channel-size-row">
									<span><?php esc_html_e( 'Current size:', 'davix-h2i' ); ?> <strong data-debug-log-size><?php echo $info['exists'] ? esc_html( size_format( $info['size'], 1 ) ) : esc_html__( '0 B (not created yet)', 'davix-h2i' ); ?></strong></span>
									<a class="dvs-btn dvs-btn--secondary button button-secondary<?php echo $info['exists'] ? '' : ' disabled'; ?>" href="<?php echo $info['exists'] ? esc_url( $view ) : '#'; ?>" <?php echo $info['exists'] ? 'target="_blank" rel="noopener"' : 'aria-disabled="true"'; ?>><?php esc_html_e( 'View log', 'davix-h2i' ); ?></a>
									<?php if ( $info['exists'] ) : ?>
										<a class="dvs-btn dvs-btn--secondary button button-secondary" data-kit-download href="<?php echo esc_url( $download ); ?>"><?php esc_html_e( 'Download', 'davix-h2i' ); ?></a>
										<button type="button" class="dvs-btn dvs-btn--danger button davix-debug-clear-log-btn" data-kit-slug="<?php echo esc_attr( $slug ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'davix_' . $slug . '_dbg' ) ); ?>"><?php esc_html_e( 'Clear Log', 'davix-h2i' ); ?></button>
									<?php endif; ?>
								</div>
								<?php if ( ! $info['exists'] ) : ?>
									<p class="description"><?php esc_html_e( 'Logging is enabled. The file will be created the next time something is written.', 'davix-h2i' ); ?></p>
								<?php endif; ?>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'Disabled — only problems (errors and warnings) are written. Enable it and save to also record the details.', 'davix-h2i' ); ?></p>
							<?php endif; ?>
						</div>
					</div>
					<?php if ( $on && '' !== $cfg['field_max'] ) : ?>
						<div class="davix-debug-channel-row">
							<div class="davix-debug-channel-row-label"><label for="davix-dbg-max-<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Largest size of the log', 'davix-h2i' ); ?></label></div>
							<div class="davix-debug-channel-row-content">
								<p><input type="number" class="small-text" name="<?php echo esc_attr( $cfg['field_max'] ); ?>" id="davix-dbg-max-<?php echo esc_attr( $slug ); ?>" value="<?php echo esc_attr( self::max_kb( $slug ) ); ?>" min="32" max="4096" step="1" /> KB</p>
								<p class="description"><?php esc_html_e( 'When the log gets bigger than this, the oldest half is deleted.', 'davix-h2i' ); ?></p>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
			</div>
			<?php
			if ( $own ) :
				?>
				<div class="davix-debug-footer" style="display:flex;gap:12px;margin-top:16px">
					<button type="submit" class="dvs-btn dvs-btn--primary button button-primary"><?php esc_html_e( 'Save Settings', 'davix-h2i' ); ?></button>
					<button type="submit" class="dvs-btn dvs-btn--secondary button" name="davix_restore_defaults" value="1"><?php esc_html_e( 'Restore Defaults', 'davix-h2i' ); ?></button>
				</div>
			</form>
				<?php
			endif;
		}

		/* ------------------------------------------------------------------ handlers */

		private static function guard( $slug, $nonce_field = '_wpnonce' ) {
			if ( ! self::allowed( $slug ) || ! isset( $_REQUEST[ $nonce_field ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST[ $nonce_field ] ) ), 'davix_' . $slug . '_dbg' ) ) {
				self::deny();
			}
		}

		private static function handle_save( $slug ) {
			if ( ! self::allowed( $slug ) ) {
				self::deny();
			}
			check_admin_referer( 'davix_' . $slug . '_dbg', '_davix_dbg_nonce' );
			if ( isset( $_POST['davix_restore_defaults'] ) ) {
				delete_option( 'davix_' . $slug . '_debug_enabled' );
				delete_option( 'davix_' . $slug . '_debug_max_kb' );
				wp_safe_redirect( add_query_arg( 'davix_dbg', 'saved', self::$plugins[ $slug ]['back_url'] ) );
				exit;
			}
			$on  = isset( $_POST['debug_enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['debug_enabled'] ) ) ? '1' : '0';
			$max = isset( $_POST['debug_max_kb'] ) ? min( 4096, max( 32, absint( wp_unslash( $_POST['debug_max_kb'] ) ) ) ) : 512;
			update_option( 'davix_' . $slug . '_debug_enabled', $on, false );
			update_option( 'davix_' . $slug . '_debug_max_kb', $max, false );
			wp_safe_redirect( add_query_arg( 'davix_dbg', 'saved', self::$plugins[ $slug ]['back_url'] ) );
			exit;
		}

		private static function handle_clear( $slug ) {
			self::guard( $slug );
			self::clear( $slug );
			wp_safe_redirect( add_query_arg( 'davix_dbg', 'cleared', self::$plugins[ $slug ]['back_url'] ) );
			exit;
		}

		private static function handle_download( $slug ) {
			self::guard( $slug );
			$f = self::path( $slug );
			if ( ! is_file( $f ) ) {
				wp_die( esc_html__( 'The log has no entries yet.', 'davix-h2i' ) );
			}
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="davix-' . $slug . '-' . gmdate( 'Ymd' ) . '.log"' );
			header( 'Content-Length: ' . filesize( $f ) );
			readfile( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- our own log file.
			exit;
		}

		private static function ajax_load( $slug ) {
			if ( ! self::allowed( $slug ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'davix-h2i' ) ), 403 );
			}
			check_ajax_referer( 'davix_' . $slug . '_dbg', 'nonce' );
			wp_send_json_success( array( 'contents' => self::contents( $slug ) ) );
		}

		private static function ajax_clear( $slug ) {
			if ( ! self::allowed( $slug ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'davix-h2i' ) ), 403 );
			}
			check_ajax_referer( 'davix_' . $slug . '_dbg', 'nonce' );
			self::clear( $slug );
			wp_send_json_success( array( 'message' => __( 'Log cleared.', 'davix-h2i' ) ) );
		}

		/** The log in a page of its own: exactly the viewer of Davix AI Engine (Auto-refresh, Refresh, Clear This Log, Back). */
		private static function handle_view( $slug ) {
			self::guard( $slug );
			$cfg      = self::$plugins[ $slug ];
			$contents = self::contents( $slug );
			if ( '' === $contents ) {
				$contents = __( 'Log file exists but has no entries yet.', 'davix-h2i' );
			}
			/* translators: %s: plugin name */
			$title = sprintf( __( '%s – Log Viewer', 'davix-h2i' ), $cfg['name'] );
			$back  = $cfg['back_url'];
			nocache_headers();
			header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
			echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="robots" content="noindex,nofollow">';
			echo '<title>' . esc_html( $title ) . '</title>';
			?>
<style>
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#0e1116;color:#d4d4d4;margin:0;padding:0}
.davix-log-shell{display:flex;flex-direction:column;height:100vh;box-sizing:border-box;padding:16px;gap:14px}
.davix-log-toolbar{display:flex;align-items:center;gap:10px;padding:14px 18px;background:#161a22;border:1px solid rgba(255,255,255,.08);border-radius:10px;flex:0 0 auto;flex-wrap:wrap}
.davix-log-toolbar h1{margin:0;font-size:14px;color:#f1f4f8;font-weight:600;flex:1;white-space:nowrap}
.davix-log-toolbar button,.davix-log-toolbar a.button-link{background:#4da3ff;color:#0b0d10;border:none;padding:7px 14px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;transition:background .15s ease}
.davix-log-toolbar button:hover,.davix-log-toolbar a.button-link:hover{background:#7cbcff}
.davix-log-toolbar button.danger{background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3)}
.davix-log-toolbar button.danger:hover{background:#ef4444;color:#fff;border-color:#ef4444}
.davix-log-toolbar .notice{font-size:12px;padding:4px 10px;border-radius:6px;display:none}
.davix-log-toolbar .notice.ok{background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.25);display:inline-block}
.davix-log-toolbar .notice.err{background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25);display:inline-block}
.davix-log-toolbar label{font-size:12px;color:#9ca3af;display:flex;align-items:center;gap:5px}
.davix-log-toolbar .davix-sw{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:12px;color:#9ca3af;position:relative}
.davix-log-toolbar .davix-sw input{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none}
.davix-log-toolbar .davix-sw-ui{width:34px;height:18px;border-radius:999px;background:#2b3240;position:relative;transition:background .15s ease;flex:0 0 auto}
.davix-log-toolbar .davix-sw-ui::after{content:"";position:absolute;top:2px;left:2px;width:14px;height:14px;border-radius:50%;background:#e4e8ee;transition:transform .15s ease}
.davix-log-toolbar .davix-sw input:checked+.davix-sw-ui{background:#4da3ff}
.davix-log-toolbar .davix-sw input:checked+.davix-sw-ui::after{transform:translateX(16px);background:#0b0d10}
.davix-log-toolbar .davix-sw input:focus-visible+.davix-sw-ui{outline:2px solid #7cbcff;outline-offset:2px}
pre.davix-log-output{margin:0;padding:16px 18px;flex:1;overflow:auto;font-size:12px;line-height:1.5;white-space:pre-wrap;word-break:break-all;box-sizing:border-box;background:#0b0d10;border:1px solid rgba(255,255,255,.08);border-radius:10px;scrollbar-width:thin;scrollbar-color:rgba(77,163,255,.20) transparent}
pre.davix-log-output::-webkit-scrollbar{width:6px;height:6px}
pre.davix-log-output::-webkit-scrollbar-track{background:transparent}
pre.davix-log-output::-webkit-scrollbar-thumb{background:rgba(77,163,255,.20);border-radius:3px}
pre.davix-log-output::-webkit-scrollbar-thumb:hover{background:rgba(77,163,255,.35)}
</style></head><body class="davix-log-viewer"><div class="davix-log-shell"><div class="davix-log-toolbar">
<h1><?php echo esc_html( $title ); ?></h1><span class="notice" id="davix-log-notice"></span>
<label class="davix-sw"><input type="checkbox" id="davix-autorefresh"><span class="davix-sw-ui" aria-hidden="true"></span><span><?php esc_html_e( 'Auto-refresh (5s)', 'davix-h2i' ); ?></span></label>
<button type="button" id="davix-btn-refresh" onclick="loadLog()">&#x21BA; <?php esc_html_e( 'Refresh', 'davix-h2i' ); ?></button>
<a class="button-link" id="davix-btn-download" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=davix_' . $slug . '_dbg_download' ), 'davix_' . $slug . '_dbg' ) ); ?>"><?php esc_html_e( 'Download', 'davix-h2i' ); ?></a>
<button type="button" id="davix-btn-clear" class="danger" onclick="clearLog()"><?php esc_html_e( 'Clear This Log', 'davix-h2i' ); ?></button>
<a class="button-link" href="<?php echo esc_url( $back ); ?>">&#8592; <?php esc_html_e( 'Back', 'davix-h2i' ); ?></a>
</div>
<pre class="davix-log-output" id="davix-log-pre"><?php echo esc_html( $contents ); ?></pre></div>
<script>
var davixAjaxUrl=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,davixNonce=<?php echo wp_json_encode( wp_create_nonce( 'davix_' . $slug . '_dbg' ) ); ?>,davixSlug=<?php echo wp_json_encode( $slug ); ?>,davixAutoTimer=null;
function showNotice(msg,type){var n=document.getElementById("davix-log-notice");n.textContent=msg;n.className="notice "+type;setTimeout(function(){n.className="notice"},4000)}
function call(action,cb){var xhr=new XMLHttpRequest();xhr.open("POST",davixAjaxUrl);xhr.setRequestHeader("Content-Type","application/x-www-form-urlencoded");xhr.onload=function(){try{cb(JSON.parse(xhr.responseText))}catch(e){showNotice(<?php echo wp_json_encode( __( 'Unexpected error.', 'davix-h2i' ) ); ?>,"err")}};xhr.send("action=davix_"+davixSlug+"_dbg_"+action+"&nonce="+encodeURIComponent(davixNonce))}
function loadLog(){call("load",function(r){if(r.success){document.getElementById("davix-log-pre").textContent=r.data.contents}})}
function clearLog(){if(!confirm(<?php echo wp_json_encode( __( 'Clear this log? Logging will continue immediately after clearing.', 'davix-h2i' ) ); ?>))return;call("clear",function(r){if(r.success){document.getElementById("davix-log-pre").textContent="";showNotice(r.data.message||"Log cleared.","ok")}else{showNotice(r.data&&r.data.message?r.data.message:<?php echo wp_json_encode( __( 'Clear failed.', 'davix-h2i' ) ); ?>,"err")}})}
document.getElementById("davix-autorefresh").addEventListener("change",function(){clearInterval(davixAutoTimer);if(this.checked){davixAutoTimer=setInterval(loadLog,5000)}});
var pre=document.getElementById("davix-log-pre");pre.scrollTop=pre.scrollHeight;
</script></body></html>
			<?php
			exit;
		}
	}
}
