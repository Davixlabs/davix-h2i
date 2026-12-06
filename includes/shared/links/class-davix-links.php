<?php
/**
 * Davix links: the links a person can see and click.
 *
 * assets/links.json of the plugin holds them: documentation pages, the buttons of the Help tab and the header (Contact support,
 * Report a bug, Suggest a feature, Documentation), key guides, and the links inside hints and settings. Change an address there
 * and every place that shows it uses the new one. Above each link the file has a "_where_..." line that says where in the plugin
 * it appears. Addresses the plugin only calls in the background (API endpoints, OAuth, feeds) are not links and stay in the code.
 * tools/check_links.py fails the build when a Davix address sits in the code, when the code asks for a key the file does not have,
 * or when the file has a link that nothing shows any more.
 *
 * A key is written "group.name", for example Davix_Links::get( 'docs.forms' ). The top-level keys support_url, plugin_docs_url and
 * site_url have no group. Keys that start with an underscore are notes for the person editing the file and are never read as links.
 *
 * Several Davix plugins can be active at once and each ships this same class. Only the first copy is loaded, so every copy
 * registers its plugin's folder, and a call reads the links.json of the plugin whose code asks (found from the calling
 * file). A key that plugin does not have is looked up in the other Davix plugins' files as a last resort.
 *
 * @package Davix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Davix_Links' ) ) {

	class Davix_Links {

		/** @var array<string,string> plugin folder (with a trailing slash) => path of its links.json */
		private static $files = array();

		/** @var array<string,array> plugin folder => its addresses */
		private static $data = array();

		/** @var array<string,string> calling file => plugin folder */
		private static $owner_cache = array();

		private static function norm( $path ) {
			return rtrim( str_replace( '\\', '/', (string) $path ), '/' ) . '/';
		}

		/**
		 * The mark of a service (Slack, Google, Telegram...) in the Davix brand colours: the one-colour logo is a mask over the blue to pink
		 * gradient (see .dvx-svc in davix-tone.css), so every service looks the same and is readable on the dark surface. The files are
		 * assets/images/services/<name>.svg in any registered plugin. Returns '' when there is no mark for the name.
		 */
		public static function service_logo( $name, $label = '' ) {
			$name = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $name ) );
			if ( '' === $name ) {
				return '';
			}
			foreach ( array_keys( self::$files ) as $dir ) {
				if ( is_readable( $dir . 'assets/images/services/' . $name . '.svg' ) ) {
					$url = plugins_url( 'assets/images/services/' . $name . '.svg', $dir . 'x.php' );
					return '<span class="dvx-svc" role="img" aria-label="' . esc_attr( '' !== $label ? $label : $name ) . '" style="--dvx-svc:url(\'' . esc_url( $url ) . '\')"></span>';
				}
			}
			return '';
		}

		/** Called by every copy of this file with the folder of its plugin. */
		public static function register( $plugin_dir ) {
			$dir = self::norm( $plugin_dir );
			if ( ! isset( self::$files[ $dir ] ) ) {
				self::$files[ $dir ] = $dir . 'assets/links.json';
			}
		}

		/** The plugin folder whose code is asking: the registered folder that contains the calling file. */
		private static function owner() {
			$suffix = 'includes/shared/links/class-davix-links.php';
			$frames = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 6 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- finds the plugin whose code asks, nothing is logged
			foreach ( $frames as $f ) {
				if ( empty( $f['file'] ) ) {
					continue;
				}
				$file = str_replace( '\\', '/', $f['file'] );
				if ( substr( $file, -strlen( $suffix ) ) === $suffix ) {
					continue;
				}
				if ( isset( self::$owner_cache[ $file ] ) ) {
					return self::$owner_cache[ $file ];
				}
				$best = '';
				foreach ( self::$files as $dir => $unused ) {
					if ( 0 === strpos( $file, $dir ) && strlen( $dir ) > strlen( $best ) ) {
						$best = $dir;
					}
				}
				self::$owner_cache[ $file ] = $best;
				return $best;
			}
			return '';
		}

		/** The addresses of one plugin (its folder), without the notes. */
		private static function load( $dir ) {
			if ( ! isset( self::$data[ $dir ] ) ) {
				self::$data[ $dir ] = array();
				$path               = isset( self::$files[ $dir ] ) ? self::$files[ $dir ] : '';
				if ( '' !== $path && is_readable( $path ) ) {
					$json = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file of the plugin
					if ( is_array( $json ) ) {
						self::$data[ $dir ] = self::clean( $json );
					}
				}
			}
			return self::$data[ $dir ];
		}

		/** Everything in the links file of the plugin whose code asks (or of the plugin folder given). */
		public static function all( $plugin_dir = '' ) {
			$dir = '' !== $plugin_dir ? self::norm( $plugin_dir ) : self::owner();
			return self::load( $dir );
		}

		private static function clean( array $in ) {
			$out = array();
			foreach ( $in as $k => $v ) {
				if ( is_string( $k ) && '' !== $k && '_' === $k[0] ) {
					continue;
				}
				$out[ $k ] = is_array( $v ) ? self::clean( $v ) : $v;
			}
			return $out;
		}

		private static function find( array $data, $key ) {
			$node = $data;
			foreach ( explode( '.', (string) $key ) as $part ) {
				if ( ! is_array( $node ) || ! array_key_exists( $part, $node ) ) {
					return '';
				}
				$node = $node[ $part ];
			}
			return ( is_string( $node ) && '' !== $node ) ? $node : '';
		}

		/**
		 * One address by its key ("group.name" or a top-level key). Returns $default when no links file has it.
		 * Sites can change any address with the davix_link filter.
		 */
		public static function get( $key, $default = '' ) {
			$own = self::owner();
			$url = self::find( self::load( $own ), $key );
			if ( '' === $url ) {
				foreach ( array_keys( self::$files ) as $dir ) {
					if ( $dir !== $own ) {
						$url = self::find( self::load( $dir ), $key );
						if ( '' !== $url ) {
							break;
						}
					}
				}
			}
			if ( '' === $url ) {
				$url = (string) $default;
			}
			return (string) apply_filters( 'davix_link', $url, (string) $key );
		}

		/** A whole group as key => address, for screens that need several (the filter is applied to each). */
		public static function group( $name ) {
			$all = self::all();
			$out = array();
			if ( isset( $all[ $name ] ) && is_array( $all[ $name ] ) ) {
				foreach ( $all[ $name ] as $k => $v ) {
					if ( is_string( $v ) ) {
						$out[ $k ] = self::get( $name . '.' . $k );
					}
				}
			}
			return $out;
		}

		/**
		 * An address with places to fill, for example "https://davix.ai/docs/speed/{screen}#{setting}".
		 * Each {name} is replaced by the matching value of $vars, made safe for an address.
		 */
		public static function fill( $key, array $vars, $default = '' ) {
			$url = self::get( $key, $default );
			foreach ( $vars as $name => $value ) {
				$url = str_replace( '{' . $name . '}', rawurlencode( (string) $value ), $url );
			}
			return $url;
		}

		/** The documentation page for a topic; the plugin's documentation home when the topic has no page of its own. */
		public static function docs( $topic ) {
			$url = self::get( 'docs.' . $topic );
			return '' !== $url ? $url : self::get( 'plugin_docs_url' );
		}

		/**
		 * Fills the {{link:group.name}} marks of a text with the addresses of the links file. A hint, a tour step or a wizard
		 * text can then say [Open the OpenAI key page]({{link:get_it.openai}}) and the address stays in assets/links.json.
		 */
		public static function inject( $text ) {
			if ( false === strpos( (string) $text, '{{link:' ) ) {
				return $text;
			}
			return preg_replace_callback(
				'/\{\{link:([a-z0-9_.]+)\}\}/',
				static function ( $m ) {
					return Davix_Links::get( $m[1] );
				},
				(string) $text
			);
		}

		/**
		 * Where a person gets what a field needs, by provider: provider id => [ name of the page, address ]. The addresses come from the
		 * "get_it" group of every Davix plugin's links file; the hint script and the setup use it to keep a link right when a drop-down
		 * changes the provider.
		 */
		public static function get_it_map() {
			$labels = array(
				'openai'            => __( 'OpenAI API keys page', 'davix-h2i' ),
				'anthropic'         => __( 'Claude (Anthropic) API keys page', 'davix-h2i' ),
				'openrouter'        => __( 'OpenRouter keys page', 'davix-h2i' ),
				'perplexity'        => __( 'Perplexity API page', 'davix-h2i' ),
				'telegram'          => __( 'Open @BotFather in Telegram', 'davix-h2i' ),
				'chatwoot'          => __( 'Open Chatwoot', 'davix-h2i' ),
				'typesense'         => __( 'Typesense Cloud', 'davix-h2i' ),
				'google'            => __( 'Google Cloud credentials page', 'davix-h2i' ),
				'cloudflare'        => __( 'Cloudflare API tokens page', 'davix-h2i' ),
				'slack'             => __( 'Slack: how to make a webhook', 'davix-h2i' ),
				'discord'           => __( 'Discord: how to make a webhook', 'davix-h2i' ),
				'hubspot'           => __( 'HubSpot: how to make a private app token', 'davix-h2i' ),
				'notion'            => __( 'Notion: your integrations', 'davix-h2i' ),
				'airtable'          => __( 'Airtable: create a token', 'davix-h2i' ),
				'mailchimp'         => __( 'Mailchimp: how to find your API key', 'davix-h2i' ),
				'h2i'               => __( 'Get your Davix H2I API key', 'davix-h2i' ),
				'bing'              => __( 'Open Bing Webmaster Tools (Settings, API access)', 'davix-h2i' ),
				'google_search_console' => __( 'Open Google Search Console', 'davix-h2i' ),
			);
			$out = array();
			foreach ( array_keys( self::$files ) as $dir ) {
				$group = self::load( $dir );
				$group = isset( $group['get_it'] ) && is_array( $group['get_it'] ) ? $group['get_it'] : array();
				foreach ( $group as $id => $url ) {
					if ( ! is_string( $url ) || ! isset( $labels[ $id ] ) || isset( $out[ $id ] ) ) {
						continue;
					}
					// A link whose address is still empty (a placeholder waiting for its page) is not shown.
					$url = (string) apply_filters( 'davix_link', $url, 'get_it.' . $id );
					if ( '' !== $url ) {
						$out[ $id ] = array( 'label' => $labels[ $id ], 'url' => $url );
					}
				}
			}
			return $out;
		}

		/**
		 * The documentation page of each screen, panel and pop-up that has one: key => address. The keys come from the "screens" group of every
		 * Davix plugin's links file and read plugin-folder/where, for example "davix-forms/entries" (a tab), "davix-forms/integration/slack"
		 * (a sub-tab) or "davix-creator/panel" (a side panel). A screen that is not listed opens the plugin's documentation home instead.
		 */
		public static function screens() {
			$out = array();
			foreach ( array_keys( self::$files ) as $dir ) {
				$data  = self::load( $dir );
				$group = isset( $data['screens'] ) && is_array( $data['screens'] ) ? $data['screens'] : array();
				foreach ( $group as $key => $url ) {
					if ( ! is_string( $url ) || isset( $out[ $key ] ) ) {
						continue;
					}
					$url = (string) apply_filters( 'davix_link', $url, 'screens.' . $key );
					if ( '' !== $url ) {
						$out[ $key ] = $url;
					}
				}
			}
			return $out;
		}

		/** The documentation home of each Davix plugin: plugin folder name => address (what a screen without a page of its own opens). */
		public static function homes() {
			$out = array();
			foreach ( array_keys( self::$files ) as $dir ) {
				$data = self::load( $dir );
				$url  = isset( $data['plugin_docs_url'] ) && is_string( $data['plugin_docs_url'] ) ? $data['plugin_docs_url'] : '';
				$url  = (string) apply_filters( 'davix_link', $url, 'plugin_docs_url' );
				if ( '' !== $url ) {
					$out[ basename( rtrim( $dir, '/' ) ) ] = $url;
				}
			}
			return $out;
		}

		/** The documentation page of each provider (Telegram, Slack, ...): provider id => [ label, address ], from the "provider_docs" group. */
		public static function provider_docs_map() {
			$labels = array(
				'openai'        => __( 'OpenAI documentation', 'davix-h2i' ),
				'anthropic'     => __( 'Claude documentation', 'davix-h2i' ),
				'openrouter'    => __( 'OpenRouter documentation', 'davix-h2i' ),
				'perplexity'    => __( 'Perplexity documentation', 'davix-h2i' ),
				'telegram'      => __( 'Telegram documentation', 'davix-h2i' ),
				'chatwoot'      => __( 'Chatwoot documentation', 'davix-h2i' ),
				'typesense'     => __( 'Typesense documentation', 'davix-h2i' ),
				'cloudflare'    => __( 'Cloudflare documentation', 'davix-h2i' ),
				'slack'         => __( 'Slack documentation', 'davix-h2i' ),
				'discord'       => __( 'Discord documentation', 'davix-h2i' ),
				'hubspot'       => __( 'HubSpot documentation', 'davix-h2i' ),
				'notion'        => __( 'Notion documentation', 'davix-h2i' ),
				'airtable'      => __( 'Airtable documentation', 'davix-h2i' ),
				'mailchimp'     => __( 'Mailchimp documentation', 'davix-h2i' ),
				'google_sheets' => __( 'Google Sheets documentation', 'davix-h2i' ),
				'bing'          => __( 'Bing Webmaster API documentation', 'davix-h2i' ),
				'google_search_console' => __( 'How to add and verify your site in Search Console', 'davix-h2i' ),
			);
			$out = array();
			foreach ( array_keys( self::$files ) as $dir ) {
				$data  = self::load( $dir );
				$group = isset( $data['provider_docs'] ) && is_array( $data['provider_docs'] ) ? $data['provider_docs'] : array();
				foreach ( $group as $id => $url ) {
					if ( ! is_string( $url ) || ! isset( $labels[ $id ] ) || isset( $out[ $id ] ) ) {
						continue;
					}
					$url = (string) apply_filters( 'davix_link', $url, 'provider_docs.' . $id );
					if ( '' !== $url ) {
						$out[ $id ] = array( 'label' => $labels[ $id ], 'url' => $url );
					}
				}
			}
			return $out;
		}

		/** The documentation page of one provider (Telegram, Slack, ...), or '' when it has none. */
		public static function provider_doc( $id ) {
			$map = self::provider_docs_map();
			return isset( $map[ $id ] ) ? $map[ $id ]['url'] : '';
		}

		/**
		 * The line under a key, token or password field: "Where to get it: OpenAI API keys page." with the page as the
		 * link, and the provider's documentation after it. $id is a provider (openai, telegram, slack, cloudflare, google ...). Give
		 * $follow, the selector of a drop-down, to keep the link right when the person changes the provider in it.
		 */
		public static function key_row( $id, $follow = '' ) {
			$keys = self::get_it_map();
			$docs = self::provider_docs_map();
			if ( '' === $follow && ! isset( $keys[ $id ] ) && ! isset( $docs[ $id ] ) ) {
				return '';
			}
			$html = '<p class="davix-key-row">';
			if ( '' !== $follow ) {
				$html .= esc_html__( 'Where to get it:', 'davix-h2i' ) . ' <a href="#" target="_blank" rel="noopener noreferrer" data-getit-for="' . esc_attr( $follow ) . '" hidden></a>';
			} elseif ( isset( $keys[ $id ] ) ) {
				$html .= esc_html__( 'Where to get it:', 'davix-h2i' ) . ' <a href="' . esc_url( $keys[ $id ]['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $keys[ $id ]['label'] ) . '</a>';
			}
			if ( '' === $follow && isset( $docs[ $id ] ) ) {
				$html .= ' <a class="davix-key-row__docs" href="' . esc_url( $docs[ $id ]['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $docs[ $id ]['label'] ) . '</a>';
			}
			return $html . '</p>';
		}

		/** Prints key_row(). */
		public static function print_key_row( $id, $follow = '' ) {
			echo self::key_row( $id, $follow ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above
		}

		/** Prints the maps once on every admin page (for the hint script, the setup and the documentation buttons). */
		public static function print_get_it() {
			static $done = false;
			if ( $done ) {
				return;
			}
			$done = true;
			$docs = array(
				'screens' => (object) self::screens(),
				'homes'   => (object) self::homes(),
				'label'   => __( 'Documentation', 'davix-h2i' ),
			);
			echo '<script>window.DavixGetIt = ' . wp_json_encode( self::get_it_map() ) . ';window.DavixProviderDocs = ' . wp_json_encode( self::provider_docs_map() ) . ';window.DavixDocs = ' . wp_json_encode( $docs ) . ';</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON data
		}

		/** The first registered plugin that carries the shared documentation-button files: its folder. */
		private static function button_dir() {
			foreach ( array_keys( self::$files ) as $dir ) {
				if ( is_readable( $dir . 'assets/js/shared/davix-docbtn.js' ) ) {
					return $dir;
				}
			}
			return '';
		}

		/** Loads the documentation button (script and style) once. Safe to call from any screen, panel or builder. */
		public static function enqueue_button() {
			$dir = self::button_dir();
			if ( '' === $dir || wp_script_is( 'davix-docbtn', 'enqueued' ) ) {
				return;
			}
			$js  = $dir . 'assets/js/shared/davix-docbtn.js';
			$css = $dir . 'assets/css/shared/davix-docbtn.css';
			wp_enqueue_style( 'dashicons' );
			wp_enqueue_style( 'davix-docbtn', plugins_url( 'assets/css/shared/davix-docbtn.css', $dir . 'x.php' ), array( 'dashicons' ), (string) filemtime( $css ) );
			wp_enqueue_script( 'davix-docbtn', plugins_url( 'assets/js/shared/davix-docbtn.js', $dir . 'x.php' ), array(), (string) filemtime( $js ), true );
		}

		/** On the Davix screens and on the post, page and product editors (their edit boxes and side panels). */
		public static function maybe_enqueue_button() {
			$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the screen name only
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( 0 === strpos( $page, 'davix' ) || ( $screen && in_array( $screen->base, array( 'post', 'upload' ), true ) ) ) {
				self::enqueue_button();
			}
		}

		/** The Bricks and Elementor editors are not admin screens: give them the maps and the button as well. */
		public static function builder_boot() {
			$bricks = isset( $_GET['bricks'] ) && 'run' === $_GET['bricks']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the builder flag only
			if ( $bricks ) {
				add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_builder_button' ), 20 );
				add_action( 'wp_footer', array( __CLASS__, 'print_builder_maps' ), 5 );
			}
			add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'enqueue_button' ), 20 );
			add_action( 'elementor/editor/footer', array( __CLASS__, 'print_get_it' ), 5 );
		}

		/** Only for a signed-in person who may edit: never on the public site. */
		public static function enqueue_builder_button() {
			if ( current_user_can( 'edit_posts' ) ) {
				self::enqueue_button();
			}
		}

		public static function print_builder_maps() {
			if ( current_user_can( 'edit_posts' ) ) {
				self::print_get_it();
			}
		}

		public static function boot() {
			if ( ! has_action( 'admin_print_footer_scripts', array( __CLASS__, 'print_get_it' ) ) ) {
				add_action( 'admin_print_footer_scripts', array( __CLASS__, 'print_get_it' ), 5 );
				add_action( 'admin_print_scripts', array( __CLASS__, 'print_get_it' ), 5 );
				add_action( 'admin_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_button' ), 20 );
				self::builder_boot();
			}
		}

		/** For tests: forget everything that was read. */
		public static function reset() {
			self::$data        = array();
			self::$owner_cache = array();
		}
	}
}

// Every copy registers its own plugin, whichever copy of the class was loaded first.
Davix_Links::register( dirname( __DIR__, 3 ) );
Davix_Links::boot();
