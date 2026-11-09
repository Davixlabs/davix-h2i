<?php
/**
 * Davix shared Help tab.
 *
 * One layout for every Davix plugin: a hero with live search over the plugin's documentation, two paths (guided setup,
 * a tour), a quick start, popular topics, fixes by symptom, what is new, and a support column (contact, copy the system
 * report, debug log, bug report, feature request, site status, resources). The plugin only supplies data; this file, davix-help.css and
 * davix-help.js are copies kept identical by tools/sync_shared.py.
 *
 * Data (all optional except name and slug):
 *   slug, name, version, logo_url, intro
 *   base_url, base_dir, asset_ver     where assets/css/shared/davix-help.css and assets/js/shared/davix-help.js live
 *   cards                             the older card list (title, type ul|ol, items): feeds the search index
 *   quick_start   [ [title, text, label, url], ... ]
 *   topics        [ [title, text, url], ... ]
 *   problems      [ [symptom, text|array of steps, [ [label, url], ... ] ], ... ]
 *   docs          [ [title, text, url], ... ]     extra pages for the search index
 *   whats_new     [ [new|fixed, text], ... ]
 *   links         [ [label, url], ... ]           first = documentation, then the website
 *   support       [ contact, bug, feature, community, videos, changelog => url ]
 *   setup         [ url, done ]                   the guided setup (button hidden without a url)
 *   tour          [ available, seen ]             the guided tours card (opens the Tours list)
 *   tours         [ slug, auto, items => [ [id, label, url, seen], ... ] ]   the list of tours with Replay links
 *   log_url       url that downloads the debug log
 *   facts         [ [label, value, state ok|warn|off], ... ]
 *   report_lines  string[]                        extra lines for the system report (never secrets)
 *
 * @package DavixShared
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Davix_Help_Kit' ) ) {

	final class Davix_Help_Kit {

		/**
		 * Build the data of render() from a plugin's older Help content (intro, cards, links). Cards are recognised by their
		 * title: "where to find" feeds the topics, an ordered list the quick start, "trouble" the problems; the rest only the search.
		 */
		public static function from_legacy( array $content, array $extra = array() ) {
			$d = array(
				'intro' => isset( $content['intro'] ) ? $content['intro'] : '',
				'links' => isset( $content['links'] ) ? $content['links'] : array(),
				'cards' => array(),
			);
			$split = static function ( $item ) {
				if ( is_array( $item ) ) {
					return array( (string) $item[0], isset( $item[1] ) ? (string) $item[1] : '' );
				}
				$pos = strpos( (string) $item, ': ' );
				return false === $pos ? array( rtrim( (string) $item, '.' ), '' ) : array( substr( $item, 0, $pos ), ucfirst( substr( $item, $pos + 2 ) ) );
			};
			foreach ( isset( $content['cards'] ) ? $content['cards'] : array() as $card ) {
				$title = isset( $card['title'] ) ? strtolower( (string) $card['title'] ) : '';
				$items = isset( $card['items'] ) ? $card['items'] : array();
				if ( false !== strpos( $title, 'where to find' ) ) {
					foreach ( $items as $it ) {
						$p = $split( $it );
						$d['topics'][] = array( $p[0], ucfirst( $p[1] ) );
					}
				} elseif ( isset( $card['type'] ) && 'ol' === $card['type'] ) {
					foreach ( $items as $it ) {
						$d['quick_start'][] = array( rtrim( is_array( $it ) ? $it[0] . ' ' . $it[1] : (string) $it, '.' ), '' );
					}
				} elseif ( false !== strpos( $title, 'trouble' ) || false !== strpos( $title, 'wrong' ) ) {
					foreach ( $items as $it ) {
						$p = $split( $it );
						$d['problems'][] = array( $p[0], '' === $p[1] ? $p[0] : $p[1] );
					}
				} else {
					$d['cards'][] = $card;
				}
			}
			if ( ! empty( $content['title'] ) && empty( $extra['name'] ) ) {
				$extra['name'] = $content['title'];
			}
			return array_merge( $d, $extra );
		}

		public static function render( array $c ) {
			$c = wp_parse_args( $c, array(
				'slug'         => 'davix',
				'name'         => 'Davix',
				'version'      => '',
				'logo_url'     => '',
				'intro'        => '',
				'cards'        => array(),
				'quick_start'  => array(),
				'topics'       => array(),
				'problems'     => array(),
				'docs'         => array(),
				'whats_new'    => array(),
				'links'        => array(),
				'support'      => array(),
				'setup'        => array(),
				'tour'         => array(),
				'tours'        => array(),
				'log_url'      => '',
				'facts'        => array(),
				'report_lines' => array(),
			) );
			self::enqueue( $c );

			$docs_url = ! empty( $c['links'][0][1] ) ? (string) $c['links'][0][1] : Davix_Links::get( 'plugin_docs_url' );
			$site_url = ! empty( $c['links'][1][1] ) ? (string) $c['links'][1][1] : Davix_Links::get( 'site_url' );
			$sup      = wp_parse_args( $c['support'], array( 'contact' => Davix_Links::get( 'support_url' ), 'bug' => Davix_Links::get( 'support.bug' ), 'feature' => Davix_Links::get( 'support.feature' ), 'community' => '', 'videos' => '', 'changelog' => '' ) );
			$index    = self::index( $c, $docs_url );
			$report   = self::report( $c );
			$setup    = wp_parse_args( $c['setup'], array( 'url' => '', 'done' => false ) );
			$tour     = wp_parse_args( $c['tour'], array( 'available' => false, 'seen' => false ) );
			$plain_steps = true;
			foreach ( $c['quick_start'] as $qs ) {
				if ( ! empty( $qs[1] ) ) {
					$plain_steps = false;
				}
			}
			$arrow    = '<svg class="dvx-go" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>';
			$chev     = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
			?>
			<div class="dvx-help" data-dvx-help="<?php echo esc_attr( $c['slug'] ); ?>" data-docs-url="<?php echo esc_url( $docs_url ); ?>">
				<section class="dvx-hero" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: plugin name */ __( '%s help', 'davix-h2i' ), $c['name'] ) ); ?>">
					<?php if ( $c['logo_url'] ) : ?>
						<img class="dvx-mark" src="<?php echo esc_url( $c['logo_url'] ); ?>" alt="" width="52" height="52">
					<?php endif; ?>
					<h2 class="dvx-title"><?php
						/* translators: %s: plugin name */
						echo wp_kses( sprintf( __( 'How can we help with %s?', 'davix-h2i' ), '<span class="dvx-grad">' . esc_html( $c['name'] ) . '</span>' ), array( 'span' => array( 'class' => true ) ) );
					?></h2>
					<?php if ( $c['version'] ) : ?>
						<p class="dvx-meta"><?php
							/* translators: %s: version */
							printf( esc_html__( 'Version %s', 'davix-h2i' ), esc_html( $c['version'] ) );
						?></p>
					<?php endif; ?>
					<?php if ( $c['intro'] ) : ?>
						<p class="dvx-lede"><?php echo esc_html( $c['intro'] ); ?></p>
					<?php endif; ?>
					<div class="dvx-search">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
						<label class="dvx-sr" for="dvx-help-q"><?php esc_html_e( 'Search the documentation', 'davix-h2i' ); ?></label>
						<input id="dvx-help-q" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search the documentation... (press / to jump here)', 'davix-h2i' ); ?>" aria-controls="dvx-help-results">
						<button type="button" class="dvx-clear" id="dvx-help-clear" hidden aria-label="<?php esc_attr_e( 'Clear the search', 'davix-h2i' ); ?>"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
						<div class="dvx-results" id="dvx-help-results" role="listbox" hidden></div>
					</div>
				</section>

				<?php if ( $setup['url'] || $tour['available'] ) : ?>
					<div class="dvx-paths">
						<?php if ( $setup['url'] ) : ?>
							<a class="dvx-path" href="<?php echo esc_url( $setup['url'] ); ?>">
								<span class="dvx-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3l14 9-14 9z"/></svg></span>
								<span><strong><?php esc_html_e( 'Guided setup', 'davix-h2i' ); ?></strong><small><?php esc_html_e( 'A few plain questions. We check your site and set everything up for you.', 'davix-h2i' ); ?></small></span>
								<span class="dvx-state"><?php echo $setup['done'] ? esc_html__( 'Done. Run again', 'davix-h2i' ) : esc_html__( 'Start', 'davix-h2i' ); ?></span>
							</a>
						<?php endif; ?>
						<?php if ( $tour['available'] ) : ?>
							<a class="dvx-path dvx-alt" href="#dvx-tours">
								<span class="dvx-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/></svg></span>
								<span><strong><?php esc_html_e( 'Guided tours', 'davix-h2i' ); ?></strong><small><?php esc_html_e( 'We point at each part of a screen and say what it does. Replay any tour, any time.', 'davix-h2i' ); ?></small></span>
								<span class="dvx-state"><?php echo $tour['seen'] ? esc_html__( 'Seen. Replay', 'davix-h2i' ) : esc_html__( 'Open', 'davix-h2i' ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="dvx-cols">
					<div class="dvx-main">
						<?php if ( $c['quick_start'] ) : ?>
							<section class="dvx-sec" aria-labelledby="dvx-h-qs">
								<header><h3 id="dvx-h-qs"><?php esc_html_e( 'Quick start', 'davix-h2i' ); ?></h3></header>
								<ol class="dvx-steps<?php echo $plain_steps ? ' dvx-steps--list' : ''; ?>">
									<?php foreach ( $c['quick_start'] as $s ) : ?>
										<li>
											<h4><?php echo esc_html( $s[0] ); ?></h4>
											<?php if ( ! empty( $s[1] ) ) : ?><p><?php echo esc_html( $s[1] ); ?></p><?php endif; ?>
											<?php if ( ! empty( $s[3] ) ) : ?><a class="dvx-link" href="<?php echo esc_url( $s[3] ); ?>"><?php echo esc_html( ! empty( $s[2] ) ? $s[2] : __( 'Open', 'davix-h2i' ) ); ?> &rarr;</a><?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ol>
							</section>
						<?php endif; ?>

						<?php if ( $c['topics'] ) : ?>
							<section class="dvx-sec" aria-labelledby="dvx-h-top">
								<header><h3 id="dvx-h-top"><?php esc_html_e( 'Where to find things', 'davix-h2i' ); ?></h3></header>
								<div class="dvx-rows">
									<?php foreach ( $c['topics'] as $t ) : ?>
										<?php $href = ! empty( $t[2] ) ? $t[2] : $docs_url; ?>
										<a class="dvx-row" href="<?php echo esc_url( $href ); ?>"<?php echo 0 === strpos( $href, 'http' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
											<span><strong><?php echo esc_html( $t[0] ); ?></strong><small><?php echo esc_html( $t[1] ); ?></small></span><?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
										</a>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endif; ?>

						<?php if ( $c['problems'] ) : ?>
							<section class="dvx-sec" aria-labelledby="dvx-h-fix">
								<header><h3 id="dvx-h-fix"><?php esc_html_e( 'Fix a problem', 'davix-h2i' ); ?></h3><small><?php esc_html_e( 'Start with what you see', 'davix-h2i' ); ?></small></header>
								<div class="dvx-acc" id="dvx-help-fixes">
									<?php foreach ( $c['problems'] as $i => $p ) : ?>
										<details id="dvx-fix-<?php echo (int) $i; ?>">
											<summary><?php echo esc_html( $p[0] ); ?> <?php echo $chev; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></summary>
											<div class="dvx-body">
												<?php if ( is_array( $p[1] ) ) : ?>
													<ol><?php foreach ( $p[1] as $step ) : ?><li><?php echo esc_html( $step ); ?></li><?php endforeach; ?></ol>
												<?php else : ?>
													<p><?php echo esc_html( $p[1] ); ?></p>
												<?php endif; ?>
												<?php if ( ! empty( $p[2] ) ) : ?>
													<div class="dvx-btns"><?php foreach ( $p[2] as $b ) : ?><a class="dvx-btn" href="<?php echo esc_url( $b[1] ); ?>"><?php echo esc_html( $b[0] ); ?></a><?php endforeach; ?></div>
												<?php endif; ?>
											</div>
										</details>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endif; ?>

						<?php if ( ! empty( $c['tours']['slug'] ) ) : ?>
							<section class="dvx-sec" id="dvx-tours" aria-labelledby="dvx-h-tours">
								<header><h3 id="dvx-h-tours"><?php esc_html_e( 'Guided tours', 'davix-h2i' ); ?></h3><small><?php esc_html_e( 'Each screen has a short tour that starts by itself the first time you open it.', 'davix-h2i' ); ?></small></header>
								<div class="dvx-rows">
									<?php foreach ( ! empty( $c['tours']['items'] ) ? $c['tours']['items'] : array() as $ti ) : ?>
										<a class="dvx-row" href="<?php echo esc_url( $ti[2] ); ?>" data-tour="<?php echo esc_attr( $ti[0] ); ?>" data-seen="<?php echo ! empty( $ti[3] ) ? '1' : '0'; ?>">
											<span><strong><?php echo esc_html( $ti[1] ); ?></strong><small><?php echo ! empty( $ti[3] ) ? esc_html__( 'Seen. Replay it', 'davix-h2i' ) : esc_html__( 'Not seen yet', 'davix-h2i' ); ?></small></span>
											<svg class="dvx-go" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3l14 9-14 9z"/></svg>
										</a>
									<?php endforeach; ?>
								</div>
								<div class="dvx-tour-ctl">
									<label><input type="checkbox" data-davix-tour-auto="<?php echo esc_attr( $c['tours']['slug'] ); ?>" <?php checked( ! empty( $c['tours']['auto'] ) ); ?>> <?php esc_html_e( 'Start tours by themselves', 'davix-h2i' ); ?></label>
									<button type="button" class="dvx-btn" data-davix-tour-reset="<?php echo esc_attr( $c['tours']['slug'] ); ?>" data-done="<?php esc_attr_e( 'Done. Every tour will start again.', 'davix-h2i' ); ?>"><?php esc_html_e( 'Show every tour again', 'davix-h2i' ); ?></button>
								</div>
							</section>
						<?php endif; ?>

						<?php if ( $c['whats_new'] ) : ?>
							<section class="dvx-sec" aria-labelledby="dvx-h-new">
								<header><h3 id="dvx-h-new"><?php esc_html_e( 'What is new', 'davix-h2i' ); ?></h3><?php if ( $c['version'] ) : ?><small><?php echo esc_html( sprintf( /* translators: %s: version */ __( 'Version %s', 'davix-h2i' ), $c['version'] ) ); ?></small><?php endif; ?></header>
								<ul class="dvx-new">
									<?php foreach ( $c['whats_new'] as $n ) : ?>
										<li><span class="dvx-tag<?php echo 'fixed' === $n[0] ? ' is-fix' : ''; ?>"><?php echo 'fixed' === $n[0] ? esc_html__( 'Fixed', 'davix-h2i' ) : esc_html__( 'New', 'davix-h2i' ); ?></span><span><?php echo esc_html( $n[1] ); ?></span></li>
									<?php endforeach; ?>
								</ul>
							</section>
						<?php endif; ?>
					</div>

					<aside class="dvx-aside" aria-label="<?php esc_attr_e( 'Support', 'davix-h2i' ); ?>">
						<section class="dvx-support">
							<h3><?php esc_html_e( 'Talk to us', 'davix-h2i' ); ?></h3>
							<p><?php esc_html_e( 'Send us the system report with your message and we can usually answer straight away.', 'davix-h2i' ); ?></p>
							<div class="dvx-stack">
								<a class="dvx-btn dvx-primary" href="<?php echo esc_url( $sup['contact'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Contact support', 'davix-h2i' ); ?></a>
								<button type="button" class="dvx-btn" id="dvx-help-copy"><?php esc_html_e( 'Copy system report', 'davix-h2i' ); ?></button>
								<?php if ( $c['log_url'] ) : ?>
									<a class="dvx-btn" href="<?php echo esc_url( $c['log_url'] ); ?>"><?php esc_html_e( 'Download the debug log', 'davix-h2i' ); ?></a>
								<?php endif; ?>
								<?php if ( $sup['bug'] || $sup['feature'] ) : ?>
									<div class="dvx-two">
										<?php if ( $sup['bug'] ) : ?><a class="dvx-btn" href="<?php echo esc_url( $sup['bug'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Report a bug', 'davix-h2i' ); ?></a><?php endif; ?>
										<?php if ( $sup['feature'] ) : ?><a class="dvx-btn" href="<?php echo esc_url( $sup['feature'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Suggest a feature', 'davix-h2i' ); ?></a><?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
							<details class="dvx-sub">
								<summary><?php esc_html_e( 'What is in the system report?', 'davix-h2i' ); ?> <?php echo $chev; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></summary>
								<ul>
									<li><span class="dvx-plus">+</span><span><?php esc_html_e( 'Plugin, WordPress and PHP versions, and the server type', 'davix-h2i' ); ?></span></li>
									<li><span class="dvx-plus">+</span><span><?php esc_html_e( 'Your theme and the active plugins', 'davix-h2i' ); ?></span></li>
									<li><span class="dvx-plus">+</span><span><?php esc_html_e( 'Which options of this plugin are on', 'davix-h2i' ); ?></span></li>
									<li><span class="dvx-minus">&minus;</span><span><?php esc_html_e( 'No keys, tokens, passwords, e-mail addresses or visitor data', 'davix-h2i' ); ?></span></li>
								</ul>
							</details>
							<textarea class="dvx-sr" id="dvx-help-report" readonly rows="2" tabindex="-1" aria-hidden="true"><?php echo esc_textarea( $report ); ?></textarea>
						</section>

						<?php if ( $c['facts'] ) : ?>
							<section class="dvx-mini">
								<h4><?php esc_html_e( 'Your site right now', 'davix-h2i' ); ?></h4>
								<ul class="dvx-facts">
									<?php foreach ( $c['facts'] as $f ) : ?>
										<li><span class="dvx-k"><?php echo esc_html( $f[0] ); ?></span><span class="dvx-v"><i class="dvx-dot is-<?php echo esc_attr( isset( $f[2] ) ? $f[2] : 'off' ); ?>"></i><?php echo esc_html( $f[1] ); ?></span></li>
									<?php endforeach; ?>
								</ul>
								<a class="dvx-link" href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open Site Health', 'davix-h2i' ); ?> &rarr;</a>
							</section>
						<?php endif; ?>

						<section class="dvx-mini dvx-res">
							<h4><?php esc_html_e( 'Resources', 'davix-h2i' ); ?></h4>
							<ul>
								<li><a href="<?php echo esc_url( $docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Full documentation', 'davix-h2i' ); ?><small><?php echo esc_html( preg_replace( '#^https?://#', '', $docs_url ) ); ?></small></a></li>
								<?php if ( $sup['videos'] ) : ?><li><a href="<?php echo esc_url( $sup['videos'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Video tutorials', 'davix-h2i' ); ?></a></li><?php endif; ?>
								<?php if ( $sup['community'] ) : ?><li><a href="<?php echo esc_url( $sup['community'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Community', 'davix-h2i' ); ?></a></li><?php endif; ?>
								<?php if ( $sup['changelog'] ) : ?><li><a href="<?php echo esc_url( $sup['changelog'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Changelog', 'davix-h2i' ); ?></a></li><?php endif; ?>
								<li><a href="<?php echo esc_url( $site_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Davix website', 'davix-h2i' ); ?><small><?php echo esc_html( preg_replace( '#^https?://#', '', $site_url ) ); ?></small></a></li>
							</ul>
						</section>
					</aside>
				</div>
				<div class="dvx-toast" id="dvx-help-toast" role="status" aria-live="polite"></div>
				<script type="application/json" id="dvx-help-index"><?php echo wp_json_encode( $index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON data, read as text by the script. ?></script>
			</div>
			<?php
		}

		/** Everything the search can find: topics, problems, the quick start, the older cards and extra pages. */
		private static function index( array $c, $docs_url ) {
			$out = array();
			$add = static function ( $title, $text, $url, $section, $fix = '', $open = '' ) use ( &$out ) {
				$title = trim( wp_strip_all_tags( (string) $title ) );
				if ( '' === $title ) {
					return;
				}
				$row = array( 't' => $title, 'x' => trim( wp_strip_all_tags( (string) $text ) ), 'u' => (string) $url, 's' => (string) $section, 'f' => (string) $fix );
				if ( '' !== (string) $open ) {
					$row['o'] = (string) $open; // where the setting itself is, in this WordPress
				}
				$out[] = $row;
			};
			foreach ( $c['problems'] as $i => $p ) {
				$add( $p[0], is_array( $p[1] ) ? implode( ' ', $p[1] ) : $p[1], '', __( 'Fix a problem', 'davix-h2i' ), 'dvx-fix-' . (int) $i );
			}
			foreach ( $c['topics'] as $t ) {
				$add( $t[0], $t[1], ! empty( $t[2] ) ? $t[2] : $docs_url, __( 'Where to find things', 'davix-h2i' ) );
			}
			foreach ( $c['quick_start'] as $s ) {
				$add( $s[0], isset( $s[1] ) ? $s[1] : '', isset( $s[3] ) ? $s[3] : '', __( 'Quick start', 'davix-h2i' ) );
			}
			foreach ( $c['docs'] as $d ) {
				// A page of the documentation: [ title, text, address online, (where it is in WordPress), (section name) ].
				$add( $d[0], $d[1], ! empty( $d[2] ) ? $d[2] : $docs_url, ! empty( $d[4] ) ? $d[4] : __( 'Documentation', 'davix-h2i' ), '', isset( $d[3] ) ? $d[3] : '' );
			}
			foreach ( $c['cards'] as $card ) {
				foreach ( isset( $card['items'] ) ? $card['items'] : array() as $item ) {
					if ( is_array( $item ) ) {
						$add( $item[0], $item[1], $docs_url, isset( $card['title'] ) ? $card['title'] : __( 'Documentation', 'davix-h2i' ) );
					} else {
						$pos = strpos( (string) $item, ': ' );
						$add( false === $pos ? $item : substr( $item, 0, $pos ), false === $pos ? '' : substr( $item, $pos + 2 ), $docs_url, isset( $card['title'] ) ? $card['title'] : __( 'Documentation', 'davix-h2i' ) );
					}
				}
			}
			return $out;
		}

		/** Plain text for support. Versions and options only: never a key, token, password, address of a person or visitor data. */
		private static function report( array $c ) {
			global $wpdb;
			$theme   = wp_get_theme();
			$plugins = array();
			foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
				$data      = get_file_data( WP_PLUGIN_DIR . '/' . $file, array( 'n' => 'Plugin Name', 'v' => 'Version' ) );
				$plugins[] = ( $data['n'] ? $data['n'] : $file ) . ' ' . $data['v'];
			}
			$lines = array(
				$c['name'] . ' ' . $c['version'],
				'WordPress ' . get_bloginfo( 'version' ) . ( is_multisite() ? ' (network)' : '' ) . ', ' . get_locale(),
				'PHP ' . PHP_VERSION . ', memory ' . ini_get( 'memory_limit' ) . ', time ' . ini_get( 'max_execution_time' ) . 's',
				'Server: ' . ( isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'unknown' ),
				'Database: ' . ( isset( $wpdb ) ? $wpdb->db_version() : 'unknown' ),
				'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( $theme->parent() ? ' (child of ' . $theme->parent()->get( 'Name' ) . ')' : '' ),
				'Site: ' . wp_parse_url( home_url(), PHP_URL_HOST ),
			);
			foreach ( (array) $c['report_lines'] as $l ) {
				$lines[] = (string) $l;
			}
			$lines[] = 'Active plugins (' . count( $plugins ) . '): ' . implode( '; ', $plugins );
			$lines[] = '(no keys, tokens, passwords or visitor data)';
			return implode( "\n", $lines );
		}

		private static function enqueue( array $c ) {
			if ( empty( $c['base_url'] ) || empty( $c['base_dir'] ) ) {
				return;
			}
			$css = 'assets/css/shared/davix-help.css';
			$js  = 'assets/js/shared/davix-help.js';
			$ver = static function ( $rel ) use ( $c ) {
				$p = $c['base_dir'] . $rel;
				return is_file( $p ) ? (string) filemtime( $p ) : ( isset( $c['asset_ver'] ) ? $c['asset_ver'] : '1' );
			};
			wp_enqueue_style( 'davix-help-kit', $c['base_url'] . $css, array(), $ver( $css ) );
			wp_print_styles( 'davix-help-kit' ); // now, so the tab never shows unstyled while the footer styles wait.
			wp_enqueue_script( 'davix-help-kit', $c['base_url'] . $js, array(), $ver( $js ), true );
			wp_localize_script( 'davix-help-kit', 'DavixHelpKit', array(
				'i18n' => array(
					'copied'  => __( 'System report copied. Paste it into your message.', 'davix-h2i' ),
					'blocked' => __( 'Your browser blocked copying. Select the report and copy it by hand.', 'davix-h2i' ),
					'none'    => __( 'Nothing matches that. Try other words, or ask us directly.', 'davix-h2i' ),
					'contact' => __( 'Contact support', 'davix-h2i' ),
					'hint'    => __( 'Keep typing: two letters or more.', 'davix-h2i' ),
					'more'    => __( 'Read more', 'davix-h2i' ),
					'seen'    => __( 'Seen. Replay it', 'davix-h2i' ),
					'unseen'  => __( 'Not seen yet', 'davix-h2i' ),
				),
			) );
		}
	}
}
