<?php
/**
 * Davix shared guided setup.
 *
 * A short wizard in plain words for beginners. A plugin describes it as data (steps, questions, what it found on the site) and says which
 * settings each answer sets; this kit draws the page, saves the answers as the person goes, keeps what the person already chose
 * ("keep mine / use ours"), shows exactly what will change before anything does, applies it, and can check the result and put everything back.
 * The page, the saving and the checks are the same in every Davix plugin: this file, davix-wizard.js, davix-setup-kit.js and davix-setup.css are
 * copies kept identical by tools/sync_shared.py.
 *
 * Davix_Wizard_Kit::register( array(
 *   'slug' => 'davix-forms', 'name' => 'Davix Forms', 'option' => 'davix_forms_settings',     // the option that holds the settings
 *   'logo_url' => ..., 'base_url' => ..., 'base_dir' => ..., 'asset_ver' => ..., 'back_url' => admin url of the plugin,
 *   'capability' => 'manage_options',
 *   'read' => callable(): array, 'write' => callable( key => value )   // instead of 'option', for a plugin that keeps each setting in an option of its own
 *   'defaults' => array( key => the plugin's own default ),        // a value that differs from it was chosen by the person
 *   'steps' => array( array( 'id', 'type' => welcome|found|questions|mine|info, 'label', 'icon', 'title', 'lead', 'why', 'explain',
 *                            'features' => [[icon,title,text]], 'fields' => [ field ] ) ),
 *   'detect'  => callable(): array( 'facts' => [[icon,title,text]], 'verdict' => [level low|medium|high, title, text, reasons[]] ),
 *   'suggest' => callable( $detected ): array( key => value ),     // what we advise for this site
 *   'warnings'=> callable( $values ): array( [label, text] ),
 *   'after'   => callable( $values, $answers ): array( [label, text] ),   // extra work after the settings are saved
 *   'verify'  => callable(): array( ok, message ),                 // checked after saving; a failure puts the old settings back
 *   'links'   => array( [label, url, primary] ),                   // buttons on the last page
 * ) );
 * A field: key, type (toggle|choice|select|text|email|number|url|note), label, text, options [[value,title,text]], default, min, max, show_if "key=value",
 *          on/off (what a toggle stores, default '1'/'0'), icon.
 *
 * @package DavixShared
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Davix_Wizard_Kit' ) ) {

	final class Davix_Wizard_Kit {

		/** @var array<string,array> */
		private static $defs = array();
		private static $hooked = false;

		public static function register( array $def ) {
			if ( empty( $def['slug'] ) || empty( $def['steps'] ) ) {
				return;
			}
			$def = wp_parse_args( $def, array( 'name' => 'Davix', 'option' => '', 'capability' => 'manage_options', 'defaults' => array(), 'links' => array(), 'logo_url' => '', 'back_url' => admin_url() ) );
			self::$defs[ $def['slug'] ] = $def;
			self::reminder( array( 'slug' => $def['slug'], 'name' => $def['name'], 'logo_url' => $def['logo_url'], 'capability' => $def['capability'] ) );
			if ( ! self::$hooked ) {
				self::$hooked = true;
				add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
				add_action( 'admin_init', array( __CLASS__, 'maybe_render' ), 1 );
			}
			add_action( 'wp_ajax_' . self::action( $def['slug'] ), array( __CLASS__, 'ajax' ) );
		}


		/* ------------------------------------------------------------------ the reminder: a notice and a header button until the setup is done or refused */

		/** @var array<string,array> */
		private static $reminders = array();
		private static $reminder_hooked = false;

		/**
		 * Ask for a reminder for a plugin: a notice on every admin screen except the plugin's own pages (the header button is there instead),
		 * until the setup is finished once or the person says they do not want it.
		 * Args: slug, name, logo_url, complete (callable, default the kit's own flag), url (callable, default the kit's page), pages (own page slugs), capability.
		 */
		public static function reminder( array $a ) {
			if ( empty( $a['slug'] ) ) {
				return;
			}
			$a = wp_parse_args( $a, array( 'name' => 'Davix', 'logo_url' => '', 'complete' => null, 'url' => null, 'pages' => array( $a['slug'] ), 'capability' => 'manage_options' ) );
			self::$reminders[ $a['slug'] ] = $a;
			if ( ! self::$reminder_hooked ) {
				self::$reminder_hooked = true;
				add_action( 'admin_notices', array( __CLASS__, 'render_reminders' ) );
				add_action( 'wp_ajax_davix_wizard_refuse', array( __CLASS__, 'ajax_refuse' ) );
			}
		}

		private static function refused_option( $slug ) {
			return str_replace( '-', '_', $slug ) . '_setup_refused';
		}

		/** Does this plugin still want the person to finish its setup? Never again once it is finished or refused. */
		public static function reminder_wanted( $slug ) {
			if ( ! isset( self::$reminders[ $slug ] ) ) {
				return false;
			}
			$a    = self::$reminders[ $slug ];
			$done = is_callable( $a['complete'] ) ? (bool) call_user_func( $a['complete'] ) : self::is_complete( $slug );
			if ( $done || '1' === (string) get_option( self::refused_option( $slug ), '0' ) ) {
				return false;
			}
			return current_user_can( $a['capability'] );
		}

		private static function reminder_url( $slug ) {
			$a = self::$reminders[ $slug ];
			return is_callable( $a['url'] ) ? (string) call_user_func( $a['url'] ) : self::url( $slug );
		}

		/** The button for the plugin's own header: continue the setup, or (the small cross) say it is not wanted. */
		public static function header_cta( $slug ) {
			if ( ! self::reminder_wanted( $slug ) ) {
				return;
			}
			$nonce = wp_create_nonce( 'davix_wizard_refuse' );
			?>
			<span class="davix-admin-header-setupwrap" data-davix-setup-refuse="<?php echo esc_attr( $slug ); ?>">
				<a href="<?php echo esc_url( self::reminder_url( $slug ) ); ?>" class="davix-admin-header-link davix-admin-header-cta">
					<span class="dashicons dashicons-controls-forward" aria-hidden="true"></span>
					<?php esc_html_e( 'Resume Setup', 'davix-h2i' ); ?>
				</a>
				<button type="button" class="davix-admin-header-setup-x" data-nonce="<?php echo esc_attr( $nonce ); ?>" title="<?php esc_attr_e( 'I do not want the setup', 'davix-h2i' ); ?>" aria-label="<?php esc_attr_e( 'I do not want the setup', 'davix-h2i' ); ?>">&times;</button>
			</span>
			<?php
			self::print_reminder_assets();
		}

		public static function render_reminders() {
			static $done = false;
			if ( $done ) {
				return;
			}
			$done = true;
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			foreach ( self::$reminders as $slug => $a ) {
				if ( in_array( $page, (array) $a['pages'], true ) || ! self::reminder_wanted( $slug ) ) {
					continue;
				}
				$nonce = wp_create_nonce( 'davix_wizard_refuse' );
				?>
				<div class="notice davix-setup-reminder" id="davix-setup-reminder-<?php echo esc_attr( sanitize_html_class( $slug ) ); ?>" data-davix-setup-refuse="<?php echo esc_attr( $slug ); ?>">
					<div class="davix-setup-reminder__main">
						<?php if ( $a['logo_url'] ) : ?>
							<img class="davix-setup-reminder__logo" src="<?php echo esc_url( $a['logo_url'] ); ?>" alt="" />
						<?php endif; ?>
						<div class="davix-setup-reminder__text">
							<strong class="davix-setup-reminder__title"><?php echo esc_html( sprintf( /* translators: %s: plugin name */ __( '%s setup is not finished', 'davix-h2i' ), $a['name'] ) ); ?></strong>
							<p class="davix-setup-reminder__desc"><?php esc_html_e( 'Finish the setup wizard to finish configuring this plugin. It takes a few minutes and you only do it once.', 'davix-h2i' ); ?></p>
						</div>
					</div>
					<div class="davix-setup-reminder__actions">
						<a href="<?php echo esc_url( self::reminder_url( $slug ) ); ?>" class="davix-setup-reminder__btn davix-setup-reminder__btn--primary"><?php esc_html_e( 'Resume Setup', 'davix-h2i' ); ?></a>
						<button type="button" class="davix-setup-reminder__btn davix-setup-reminder__btn--secondary davix-setup-refuse" data-nonce="<?php echo esc_attr( $nonce ); ?>"><?php esc_html_e( 'I do not need it', 'davix-h2i' ); ?></button>
					</div>
				</div>
				<?php
			}
			self::print_reminder_assets();
		}

		public static function ajax_refuse() {
			check_ajax_referer( 'davix_wizard_refuse', '_ajax_nonce' );
			$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
			if ( '' === $slug || ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( null, 403 );
			}
			update_option( self::refused_option( $slug ), '1', false );
			wp_send_json_success();
		}

		private static $reminder_assets = false;

		private static function print_reminder_assets() {
			if ( self::$reminder_assets ) {
				return;
			}
			self::$reminder_assets = true;
			?>
			<style>
			.notice.davix-setup-reminder { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 16px; margin: 15px 0 5px; padding: 14px 16px; box-sizing: border-box; background: linear-gradient(135deg, rgba(77, 163, 255, 0.10), rgba(255, 100, 180, 0.07)); border: 1px solid rgba(77, 163, 255, 0.24); border-left: 4px solid #4da3ff; border-radius: 8px; }
			.davix-setup-reminder__main { display: flex; flex: 1 1 280px; align-items: flex-start; gap: 14px; min-width: 0; }
			.davix-setup-reminder__logo { flex: 0 0 auto; width: 32px; height: 32px; margin-top: 1px; border-radius: 6px; object-fit: contain; }
			.davix-setup-reminder__text { flex: 1 1 auto; min-width: 0; }
			.davix-setup-reminder__title { display: block; margin: 0 0 3px; color: #0b57a8; font-size: 14px; line-height: 1.35; }
			.davix-setup-reminder__desc { margin: 0 !important; padding: 0 !important; color: #3c4257; font-size: 13px; line-height: 1.5; }
			.davix-setup-reminder__actions { display: flex; flex: 0 0 auto; flex-wrap: wrap; gap: 8px; }
			.davix-setup-reminder__btn { display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; min-height: 36px; padding: 0 18px; border: 1px solid transparent; border-radius: 8px; font-size: 13px; font-weight: 600; line-height: 1; text-decoration: none; white-space: nowrap; cursor: pointer; transition: filter 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease; }
			.davix-setup-reminder__btn--primary { background: linear-gradient(135deg, #4da3ff 0%, #ff64b4 100%); color: #0b0d10; box-shadow: 0 4px 14px rgba(77, 163, 255, 0.28); }
			.davix-setup-reminder__btn--primary:hover, .davix-setup-reminder__btn--primary:focus { color: #0b0d10; filter: brightness(1.06); box-shadow: 0 6px 18px rgba(77, 163, 255, 0.38); }
			.davix-setup-reminder__btn--secondary { background: #12151B; border-color: #2a3140; color: #f1f4f8; }
			.davix-setup-reminder__btn--secondary:hover, .davix-setup-reminder__btn--secondary:focus { border-color: #4da3ff; background: #1b2330; color: #ffffff; outline: none; }
			.notice.davix-setup-reminder a.davix-setup-reminder__btn, .notice.davix-setup-reminder a.davix-setup-reminder__btn:hover, .notice.davix-setup-reminder a.davix-setup-reminder__btn:focus { text-decoration: none; color: #0b0d10; }
			.davix-setup-reminder__btn:focus-visible { outline: 2px solid #4da3ff; outline-offset: 2px; }
			@media (max-width: 782px) {
			.notice.davix-setup-reminder { flex-direction: column; align-items: stretch; }
			.davix-setup-reminder__main { flex: 0 0 auto; }
			.davix-setup-reminder__actions { flex: 0 0 auto; width: 100%; }
			.davix-setup-reminder__btn { flex: 1 1 0; min-width: 0; }
			}
			.davix-admin-header-setupwrap { display:inline-flex; align-items:center; gap:4px; }
			.davix-admin-header-setup-x { appearance:none; width:26px; height:26px; padding:0; border-radius:50%; border:1px solid rgba(255,255,255,.18); background:rgba(255,255,255,.06); color:#c9d1dc; font-size:16px; line-height:1; cursor:pointer; }
			.davix-admin-header-setup-x:hover, .davix-admin-header-setup-x:focus-visible { border-color:#ff64b4; color:#fff; outline:none; }
			@media (max-width:782px) { .notice.davix-setup-reminder { flex-direction:column; align-items:stretch; } .davix-setup-reminder__btn { flex:1 1 0; min-width:0; } }
			</style>
			<script>
			document.addEventListener('click', function (e) {
				var b = e.target.closest('.davix-setup-refuse, .davix-admin-header-setup-x');
				if (!b) { return; }
				var host = b.closest('[data-davix-setup-refuse]'); if (!host) { return; }
				var slug = host.getAttribute('data-davix-setup-refuse'), body = new URLSearchParams();
				body.set('action', 'davix_wizard_refuse'); body.set('_ajax_nonce', b.getAttribute('data-nonce')); body.set('slug', slug);
				fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, { method: 'POST', credentials: 'same-origin', body: body }).then(function () {
					[].forEach.call(document.querySelectorAll('[data-davix-setup-refuse="' + slug + '"]'), function (n) { n.remove(); });
				});
			});
			</script>
			<?php
		}

		public static function action( $slug ) {
			return str_replace( '-', '_', $slug ) . '_wizard';
		}

		public static function url( $slug ) {
			return admin_url( 'admin.php?page=' . $slug . '-guided' );
		}

		public static function is_complete( $slug ) {
			return '1' === (string) get_option( str_replace( '-', '_', $slug ) . '_setup_complete', '0' );
		}

		public static function menu() {
			foreach ( self::$defs as $slug => $def ) {
				add_submenu_page( 'options.php', sprintf( /* translators: %s: plugin name */ __( 'Set up %s', 'davix-h2i' ), $def['name'] ), '', $def['capability'], $slug . '-guided', '__return_null' );
			}
		}

		/** The page is drawn on admin_init so it has none of the dashboard around it. */
		public static function maybe_render() {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			foreach ( self::$defs as $slug => $def ) {
				if ( $page === $slug . '-guided' ) {
					if ( ! current_user_can( $def['capability'] ) ) {
						wp_die( esc_html__( 'You do not have permission to access this page.', 'davix-h2i' ), '', array( 'response' => 403 ) );
					}
					self::render( $def );
				}
			}
		}

		/* ------------------------------------------------------------------ the fields */

		private static function fields( array $def ) {
			$out = array();
			foreach ( $def['steps'] as $s ) {
				if ( ! empty( $s['fields'] ) ) {
					foreach ( $s['fields'] as $f ) {
						if ( ! empty( $f['key'] ) && 'note' !== ( isset( $f['type'] ) ? $f['type'] : '' ) ) {
							$out[ $f['key'] ] = $f;
						}
					}
				}
			}
			return $out;
		}

		private static function stored( array $def ) {
			if ( ! empty( $def['read'] ) && is_callable( $def['read'] ) ) {
				$r = call_user_func( $def['read'] ); // a plugin that keeps each setting in an option of its own.
				return is_array( $r ) ? $r : array();
			}
			$o = get_option( $def['option'], array() );
			return is_array( $o ) ? $o : array();
		}

		/** The place of a setting in the option: a key, or a path such as "general.home_title" for nested options. */
		private static function path( array $f ) {
			return isset( $f['path'] ) ? (string) $f['path'] : (string) $f['key'];
		}

		private static function has( array $stored, array $f ) {
			$cur = $stored;
			foreach ( explode( '.', self::path( $f ) ) as $part ) {
				if ( ! is_array( $cur ) || ! array_key_exists( $part, $cur ) ) {
					return false;
				}
				$cur = $cur[ $part ];
			}
			return true;
		}

		private static function read( array $stored, array $f ) {
			$cur = $stored;
			foreach ( explode( '.', self::path( $f ) ) as $part ) {
				if ( ! is_array( $cur ) || ! array_key_exists( $part, $cur ) ) {
					return null;
				}
				$cur = $cur[ $part ];
			}
			return $cur;
		}

		private static function write( array &$opt, array $f, $value ) {
			$parts = explode( '.', self::path( $f ) );
			$ref   = &$opt;
			foreach ( $parts as $i => $part ) {
				if ( $i === count( $parts ) - 1 ) {
					$ref[ $part ] = $value;
				} else {
					if ( ! isset( $ref[ $part ] ) || ! is_array( $ref[ $part ] ) ) {
						$ref[ $part ] = array();
					}
					$ref = &$ref[ $part ];
				}
			}
		}

		/** What the settings hold now for a key, as an answer. */
		
		private static function current( array $def, array $f, array $stored ) {
			$key = $f['key'];
			$raw = self::has( $stored, $f ) ? self::read( $stored, $f ) : ( isset( $def['defaults'][ $key ] ) ? $def['defaults'][ $key ] : ( isset( $f['default'] ) ? $f['default'] : '' ) );
			if ( 'toggle' === $f['type'] ) {
				$on = isset( $f['on'] ) ? (string) $f['on'] : '1';
				return (string) $raw === $on;
			}
			return is_array( $raw ) ? '' : (string) $raw;
		}

		private static function suggested( array $def, array $detected ) {
			$s = array();
			if ( ! empty( $def['suggest'] ) && is_callable( $def['suggest'] ) ) {
				$s = (array) call_user_func( $def['suggest'], $detected );
			}
			return $s;
		}

		/** Clean answers: only the fields that exist, each of the right kind. */
		private static function clean( array $def, $in, array $stored, array $suggest ) {
			$in  = is_array( $in ) ? $in : array();
			$a   = isset( $in['a'] ) && is_array( $in['a'] ) ? $in['a'] : array();
			$out = array( 'a' => array(), 'replace' => array() );
			foreach ( self::fields( $def ) as $key => $f ) {
				$start = array_key_exists( $key, $suggest ) ? $suggest[ $key ] : self::current( $def, $f, $stored );
				$val   = array_key_exists( $key, $a ) ? $a[ $key ] : $start;
				switch ( $f['type'] ) {
					case 'toggle':
						$val = (bool) $val;
						break;
					case 'choice':
					case 'select':
						$allowed = array();
						foreach ( isset( $f['options'] ) ? $f['options'] : array() as $o ) {
							$allowed[] = (string) $o[0];
						}
						$val = in_array( (string) $val, $allowed, true ) ? (string) $val : ( in_array( (string) $start, $allowed, true ) ? (string) $start : ( $allowed ? $allowed[0] : '' ) );
						break;
					case 'email':
						$val = sanitize_email( substr( (string) $val, 0, 120 ) );
						break;
					case 'color':
						$val = sanitize_hex_color( (string) $val ) ? sanitize_hex_color( (string) $val ) : (string) $start;
						break;
					case 'url':
						$val = esc_url_raw( substr( (string) $val, 0, 300 ) );
						break;
					case 'number':
						$val = (string) max( isset( $f['min'] ) ? $f['min'] : 0, min( isset( $f['max'] ) ? $f['max'] : 100000, (float) $val ) );
						break;
					default:
						$val = sanitize_text_field( substr( (string) $val, 0, isset( $f['maxlength'] ) ? (int) $f['maxlength'] : 200 ) );
				}
				$out['a'][ $key ] = $val;
			}
			if ( isset( $in['replace'] ) && is_array( $in['replace'] ) ) {
				foreach ( array_slice( $in['replace'], 0, 200 ) as $k ) {
					$k = sanitize_key( (string) $k );
					if ( isset( $out['a'][ $k ] ) ) {
						$out['replace'][] = $k;
					}
				}
			}
			return $out;
		}

		/** The value that is stored for an answer. */
		private static function to_store( array $f, $val ) {
			if ( 'toggle' === $f['type'] ) {
				return $val ? ( isset( $f['on'] ) ? (string) $f['on'] : '1' ) : ( isset( $f['off'] ) ? (string) $f['off'] : '0' );
			}
			return (string) $val;
		}

		/** Does a field show for these answers? (show_if "key=value" or "key") */
		private static function shown( array $f, array $a ) {
			if ( empty( $f['show_if'] ) ) {
				return true;
			}
			$p = explode( '=', (string) $f['show_if'], 2 );
			$v = isset( $a[ $p[0] ] ) ? $a[ $p[0] ] : '';
			return isset( $p[1] ) ? ( (string) ( true === $v ? '1' : ( false === $v ? '0' : $v ) ) === $p[1] ) : (bool) $v;
		}

		private static function display( array $f, $val ) {
			if ( 'toggle' === $f['type'] ) {
				return $val ? __( 'On', 'davix-h2i' ) : __( 'Off', 'davix-h2i' );
			}
			foreach ( isset( $f['options'] ) ? $f['options'] : array() as $o ) {
				if ( (string) $o[0] === (string) $val ) {
					return (string) $o[1];
				}
			}
			return '' === (string) $val ? __( 'empty', 'davix-h2i' ) : mb_substr( (string) $val, 0, 60 );
		}

		/** The settings that would be written: the shown fields whose value differs from what is saved. @return array<string,array{label:string,from:string,to:string,value:string}> */
		private static function changes( array $def, array $answers, array $stored ) {
			$out = array();
			foreach ( self::fields( $def ) as $key => $f ) {
				if ( ! self::shown( $f, $answers['a'] ) ) {
					continue;
				}
				$cur = self::current( $def, $f, $stored );
				$new = $answers['a'][ $key ];
				if ( (string) ( true === $cur ? '1' : ( false === $cur ? '0' : $cur ) ) === (string) ( true === $new ? '1' : ( false === $new ? '0' : $new ) ) ) {
					continue;
				}
				$out[ $key ] = array( 'label' => isset( $f['label'] ) ? $f['label'] : $key, 'from' => self::display( $f, $cur ), 'to' => self::display( $f, $new ), 'value' => self::to_store( $f, $new ), 'field' => $f );
			}
			return $out;
		}

		/** Changes the person made themselves before (not the plugin's default) that the answers would now replace. */
		private static function customized( array $def, array $answers, array $stored ) {
			$out = array();
			foreach ( self::changes( $def, $answers, $stored ) as $key => $c ) {
				if ( ! self::has( $stored, $c['field'] ) ) {
					continue;
				}
				$default = isset( $def['defaults'][ $key ] ) ? (string) $def['defaults'][ $key ] : ( isset( $c['field']['default'] ) ? (string) $c['field']['default'] : '' );
				if ( (string) self::read( $stored, $c['field'] ) === $default ) {
					continue;
				}
				$out[] = array( 'key' => $key, 'label' => $c['label'], 'current' => $c['from'], 'suggested' => $c['to'] );
			}
			return array_slice( $out, 0, 40 );
		}

		/* ------------------------------------------------------------------ the page */

		private static function ver( array $def, $rel ) {
			$p = $def['base_dir'] . $rel;
			return is_file( $p ) ? (string) filemtime( $p ) : ( isset( $def['asset_ver'] ) ? $def['asset_ver'] : '1' );
		}

		private static function render( array $def ) {
			$slug     = $def['slug'];
			$detected = self::detect( $def );
			$stored   = self::stored( $def );
			$suggest  = self::suggested( $def, $detected );
			$saved    = get_option( str_replace( '-', '_', $slug ) . '_setup_answers', array() );
			$answers  = self::clean( $def, is_array( $saved ) ? $saved : array(), $stored, $suggest );
			// Answers not saved yet start at our advice for this site.
			if ( ! is_array( $saved ) || empty( $saved ) ) {
				$answers = self::clean( $def, array(), $stored, $suggest );
			}
			wp_enqueue_style( 'dashicons' );
			wp_enqueue_style( 'davix-wizard-css', $def['base_url'] . 'assets/css/shared/davix-setup.css', array( 'dashicons' ), self::ver( $def, 'assets/css/shared/davix-setup.css' ) );
			wp_enqueue_script( 'davix-wizard-steps', $def['base_url'] . 'assets/js/shared/davix-wizard.js', array(), self::ver( $def, 'assets/js/shared/davix-wizard.js' ), true );
			wp_enqueue_script( 'davix-wizard-kit', $def['base_url'] . 'assets/js/shared/davix-setup-kit.js', array( 'davix-wizard-steps' ), self::ver( $def, 'assets/js/shared/davix-setup-kit.js' ), true );
			$steps = array();
			foreach ( $def['steps'] as $s ) {
				$steps[] = $s;
			}
			$status = (string) get_option( str_replace( '-', '_', $slug ) . '_setup_status', '' );
			wp_add_inline_script( 'davix-wizard-steps', 'window.DavixSetup = ' . wp_json_encode( array(
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( self::action( $slug ) ),
				'action' => self::action( $slug ),
				'state'  => array( 'status' => $status, 'step' => max( 0, (int) get_option( str_replace( '-', '_', $slug ) . '_setup_step', 0 ) ), 'answers' => $answers ),
				'urls'   => array( 'exit' => $def['back_url'] ),
				'i18n'   => array(
					'setup' => __( 'Setup', 'davix-h2i' ), 'steps' => __( 'Steps', 'davix-h2i' ), 'step' => __( 'Step', 'davix-h2i' ), 'of' => __( 'of', 'davix-h2i' ),
					'back' => __( 'Back', 'davix-h2i' ), 'next' => __( 'Next', 'davix-h2i' ), 'start' => __( 'Let us start', 'davix-h2i' ),
					'finish' => __( 'Accept and finish', 'davix-h2i' ), 'finishing' => __( 'Setting up…', 'davix-h2i' ), 'leave' => __( 'Save and leave', 'davix-h2i' ),
					'loading' => __( 'Working out the best settings for your site…', 'davix-h2i' ), 'reviewLabel' => __( 'Review', 'davix-h2i' ), 'reviewTitle' => __( 'What we will set, for you to accept', 'davix-h2i' ),
					'reviewLead' => __( 'This is exactly what will change, and why. Nothing changes on your site until you press Accept. You can set up again at any time.', 'davix-h2i' ),
					'nothing' => __( 'Nothing will be changed. Everything stays as it is now.', 'davix-h2i' ), 'jobDone' => __( 'Done.', 'davix-h2i' ),
				),
				'ctx'    => array( 'def' => array( 'steps' => $steps, 'name' => $def['name'] ), 'detect' => $detected ),
			) ) . ';', 'before' );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
			nocache_headers();
			header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
			?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="davix-setup-html">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex,nofollow" />
<title><?php echo esc_html( sprintf( /* translators: %s: plugin name */ __( 'Set up %s', 'davix-h2i' ), $def['name'] ) ); ?></title>
			<?php wp_print_styles(); wp_print_head_scripts(); ?>
</head>
<body class="wp-admin wp-core-ui davix-setup-body">
<div class="davix-admin davix-setup-page">
	<header class="davix-setup-top">
		<span class="davix-setup-top__brand"><?php if ( $def['logo_url'] ) : ?><img src="<?php echo esc_url( $def['logo_url'] ); ?>" alt="" width="32" height="32" /><?php endif; ?><strong><?php echo esc_html( $def['name'] ); ?></strong><em><?php esc_html_e( 'Setup', 'davix-h2i' ); ?></em></span>
		<a class="davix-setup-top__exit" href="<?php echo esc_url( $def['back_url'] ); ?>" data-wz-exit><?php esc_html_e( 'Finish later', 'davix-h2i' ); ?></a>
	</header>
	<main class="davix-setup-main">
		<div class="dvx-wz" data-wz-root><div class="dvx-wz-empty"><?php esc_html_e( 'Loading…', 'davix-h2i' ); ?></div></div>
	</main>
</div>
			<?php wp_print_footer_scripts(); ?>
</body>
</html>
			<?php
			exit;
		}

		private static function detect( array $def ) {
			$d = array( 'facts' => array(), 'verdict' => array() );
			if ( ! empty( $def['detect'] ) && is_callable( $def['detect'] ) ) {
				$d = array_merge( $d, (array) call_user_func( $def['detect'] ) );
			}
			return $d;
		}

		/* ------------------------------------------------------------------ ajax */

		public static function ajax() {
			$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
			$def    = null;
			foreach ( self::$defs as $d ) {
				if ( self::action( $d['slug'] ) === $action ) {
					$def = $d;
				}
			}
			if ( ! $def ) {
				wp_send_json_error( array( 'message' => __( 'Unknown request.', 'davix-h2i' ) ), 400 );
			}
			if ( ! check_ajax_referer( self::action( $def['slug'] ), 'nonce', false ) ) {
				wp_send_json_error( array( 'message' => __( 'Your session expired. Reload the page and try again.', 'davix-h2i' ) ), 403 );
			}
			if ( ! current_user_can( $def['capability'] ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'davix-h2i' ) ), 403 );
			}
			$slug = $def['slug'];
			$key  = str_replace( '-', '_', $slug );
			$op   = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$raw  = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ), true ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded, then cleaned field by field.
			$data = is_array( $raw ) ? $raw : array();
			$st   = self::stored( $def );
			$det  = self::detect( $def );
			$sug  = self::suggested( $def, $det );
			$ans  = self::clean( $def, isset( $data['answers'] ) ? $data['answers'] : array(), $st, $sug );
			switch ( $op ) {
				case 'state':
					update_option( $key . '_setup_answers', $ans, false );
					update_option( $key . '_setup_status', 'in_progress', false );
					update_option( $key . '_setup_step', max( 0, isset( $data['step'] ) ? (int) $data['step'] : 0 ), false );
					wp_send_json_success( array( 'saved' => true ) );
					break;
				case 'mine':
					wp_send_json_success( array( 'items' => self::customized( $def, $ans, $st ) ) );
					break;
				case 'review':
					wp_send_json_success( self::review( $def, $ans, $st ) );
					break;
				case 'finish':
					self::finish( $def, $ans, $st, $det );
					break;
			}
			wp_send_json_error( array( 'message' => __( 'Unknown request.', 'davix-h2i' ) ), 400 );
		}

		private static function review( array $def, array $ans, array $st ) {
			$changes = self::changes( $def, $ans, $st );
			foreach ( self::customized( $def, $ans, $st ) as $mine ) {
				if ( ! in_array( $mine['key'], $ans['replace'], true ) ) {
					unset( $changes[ $mine['key'] ] );
				}
			}
			$items = array();
			foreach ( $changes as $c ) {
				$items[] = array( 'icon' => 'dashicons-yes', 'label' => $c['label'] . ': ' . $c['to'], 'text' => sprintf( /* translators: %s: the value before */ __( 'It was: %s', 'davix-h2i' ), $c['from'] ) );
			}
			$sections = array();
			if ( $items ) {
				$sections[] = array( 'title' => sprintf( /* translators: %d: number of settings */ _n( '%d setting will change', '%d settings will change', count( $items ), 'davix-h2i' ), count( $items ) ), 'items' => $items );
			}
			$warn = array();
			if ( ! empty( $def['warnings'] ) && is_callable( $def['warnings'] ) ) {
				foreach ( (array) call_user_func( $def['warnings'], $ans['a'] ) as $w ) {
					$warn[] = array( 'label' => $w[0], 'text' => $w[1] );
				}
			}
			return array( 'sections' => $sections, 'warnings' => $warn ? array( array( 'title' => __( 'Good to know', 'davix-h2i' ), 'items' => $warn ) ) : array() );
		}

		private static function finish( array $def, array $ans, array $st, array $det ) {
			$key     = str_replace( '-', '_', $def['slug'] );
			$changes = self::changes( $def, $ans, $st );
			$kept    = 0;
			foreach ( self::customized( $def, $ans, $st ) as $mine ) {
				if ( ! in_array( $mine['key'], $ans['replace'], true ) ) {
					unset( $changes[ $mine['key'] ] );
					++$kept;
				}
			}
			$before = $st;
			$after  = $st;
			foreach ( $changes as $k => $c ) {
				self::write( $after, $c['field'], $c['value'] );
			}
			if ( ! empty( $def['write'] ) && is_callable( $def['write'] ) ) {
				call_user_func( $def['write'], wp_list_pluck( $changes, 'value' ) );
			} else {
				update_option( $def['option'], $after );
			}
			update_option( $key . '_setup_undo', array( 'time' => time(), 'before' => $before ), false );
			if ( ! empty( $def['verify'] ) && is_callable( $def['verify'] ) ) {
				$v = (array) call_user_func( $def['verify'] );
				if ( isset( $v['ok'] ) && ! $v['ok'] ) {
					if ( ! empty( $def['write'] ) && is_callable( $def['write'] ) ) {
						call_user_func( $def['write'], array_intersect_key( $before, $changes ) );
					} else {
						update_option( $def['option'], $before ); // put everything back.
					}
					wp_send_json_error( array( 'message' => ( isset( $v['message'] ) ? $v['message'] . ' ' : '' ) . __( 'Your earlier settings were put back and nothing was changed.', 'davix-h2i' ) ) );
				}
			}
			$extra = array();
			if ( ! empty( $def['after'] ) && is_callable( $def['after'] ) ) {
				foreach ( (array) call_user_func( $def['after'], wp_list_pluck( $changes, 'value' ), $ans['a'] ) as $e ) {
					$extra[] = array( 'label' => $e[0], 'text' => isset( $e[1] ) ? $e[1] : '' );
				}
			}
			update_option( $key . '_setup_complete', '1', false );
			update_option( $key . '_setup_status', 'completed', false );
			delete_option( $key . '_setup_step' );
			delete_option( $key . '_setup_answers' );
			$items = array(
				array( 'label' => sprintf( /* translators: %d: number of settings */ _n( '%d setting was saved', '%d settings were saved', count( $changes ), 'davix-h2i' ), count( $changes ) ), 'text' => __( 'Your earlier values were kept safe, so a change can be undone.', 'davix-h2i' ) ),
			);
			if ( $kept ) {
				$items[] = array( 'label' => sprintf( /* translators: %d: number of settings */ _n( '%d setting you had chosen yourself was kept', '%d settings you had chosen yourself were kept', $kept, 'davix-h2i' ), $kept ), 'text' => '' );
			}
			$actions = array();
			foreach ( $def['links'] as $l ) {
				$actions[] = array( 'label' => $l[0], 'url' => $l[1], 'primary' => ! empty( $l[2] ) );
			}
			wp_send_json_success( array(
				'title'   => sprintf( /* translators: %s: plugin name */ __( '%s is ready', 'davix-h2i' ), $def['name'] ),
				'text'    => __( 'Your settings are saved. Open the Help tab for a short tour of every screen.', 'davix-h2i' ),
				'items'   => array_merge( $items, $extra ),
				'actions' => $actions ? $actions : array( array( 'label' => __( 'Open the settings', 'davix-h2i' ), 'url' => $def['back_url'], 'primary' => true ) ),
				'hint'    => __( 'You can run this setup again at any time from the Help tab.', 'davix-h2i' ),
			) );
		}
	}
}
