<?php
/**
 * Davix Agent kit — one way for a Davix plugin to give the Agent of the AI Engine full, safe access to itself (an internal MCP).
 *
 * The plugin stays a product of its own: it has no engine mode and works exactly the same without the AI Engine. This kit only adds a list of
 * tools through the canonical `davix_agent_register_capabilities` hook, so with the AI Engine installed the Agent can do everything the plugin's
 * screens can do, and without the engine nothing happens.
 *
 * What every plugin gets from one call to Davix_Agent_Kit::register():
 *   <slug>.get_guide                 what the plugin is, where every setting is (tab and sub-tab), and the tools that exist (read)
 *   <slug>.list_settings             every setting with its label, type, current value, default, allowed values and where it is (read)
 *   <slug>.preview_settings_changes  checks a change and shows from -> to without saving anything (read)
 *   <slug>.update_settings           saves settings through the plugin's own validation (needs the person's Confirm)
 *   <slug>.get_debug_log_status / read_debug_log          the debug log (read)
 *   <slug>.set_debug_log             switch the debug log on or off (needs Confirm)
 *   <slug>.clear_debug_log           empty the debug log (dangerous, needs Confirm)
 * plus the plugin's own actions (its features), declared in 'actions'.
 *
 * Safety: reading is safe. A change shows what it will do and waits for the person's Confirm. Hard-to-undo actions are marked dangerous. A
 * field flagged 'secret' is never returned (only "set" or "not set").
 *
 * @package Davix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Davix_Agent_Kit' ) ) {

	class Davix_Agent_Kit {

		/** @var array<string,array> */
		private static $plugins = array();
		private static $hooked  = false;

		/**
		 * Register a plugin.
		 *
		 * @param string $slug Short id used in the tool names (pwa, speed, h2i, vault ...).
		 * @param array  $cfg  name, capability, guide_file, settings{fields,get,update,clean}, debug{slug,set}, actions{suffix => def}.
		 */
		public static function register( $slug, array $cfg ) {
			$slug = sanitize_key( $slug );
			if ( '' === $slug ) {
				return;
			}
			self::$plugins[ $slug ] = array_merge(
				array(
					'name'       => ucfirst( $slug ),
					'capability' => 'manage_options',
					'version'    => '1.0.0',
					'guide_file' => '',
					'settings'   => array(),
					'debug'      => array(),
					'actions'    => array(),
				),
				$cfg
			);
			if ( ! self::$hooked && function_exists( 'add_action' ) ) {
				self::$hooked = true;
				add_action( 'davix_agent_register_capabilities', array( __CLASS__, 'on_register' ) );
			}
		}

		public static function on_register( $registry ) {
			if ( ! is_object( $registry ) || ! method_exists( $registry, 'register' ) ) {
				return;
			}
			foreach ( self::$plugins as $slug => $cfg ) {
				foreach ( self::definitions( $slug, $cfg ) as $definition ) {
					$registry->register( $definition );
				}
			}
		}

		/* ------------------------------------------------------------------ definitions */

		private static function schema( array $props = array(), array $required = array() ) {
			return array(
				'type'                 => 'object',
				'properties'           => empty( $props ) ? new stdClass() : $props,
				'required'             => $required,
				'additionalProperties' => false,
			);
		}

		private static function def( $slug, $cfg, $suffix, $label, $desc, $type, $risk, $confirm, array $schema, $callback, $enabled = true ) {
			return array(
				'action_id'             => $slug . '.' . $suffix,
				'plugin'                => $slug,
				'min_version'           => '1.0.0',
				'label'                 => $label,
				'description'           => $desc,
				'risk_level'            => $risk,
				'type'                  => $type,
				'requires_preview'      => false,
				'requires_confirmation' => (bool) $confirm,
				'enabled'               => (bool) $enabled,
				'category'              => 'agent-kit',
				'capability'            => isset( $cfg['capability'] ) ? $cfg['capability'] : 'manage_options',
				'callback'              => $callback,
				'input_schema'          => $schema,
			);
		}

		private static function definitions( $slug, array $cfg ) {
			$name = $cfg['name'];
			$defs = array();
			$call = static function ( $method ) use ( $slug ) {
				return static function ( $input = null ) use ( $slug, $method ) {
					return call_user_func( array( __CLASS__, $method ), $slug, is_array( $input ) ? $input : array() );
				};
			};

			$defs[] = self::def( $slug, $cfg, 'get_guide', 'Get ' . $name . ' Guide', 'Explain what ' . $name . ' is and how it works: its features, where every setting lives (tab and sub-tab) and which tools exist. Read this first when the person asks for something about ' . $name . '.', 'read', 'safe', false, self::schema(), $call( 'act_guide' ) );

			if ( ! empty( $cfg['settings']['fields'] ) ) {
				$defs[] = self::def( $slug, $cfg, 'list_settings', 'List ' . $name . ' Settings', 'List the settings of ' . $name . ' with label, type, current value, default, allowed values and the tab where each one is. Secrets are never shown. Filter by tab or by a word.', 'read', 'safe', false, self::schema( array(
					'tab'    => array( 'type' => 'string', 'description' => 'Only settings whose tab or sub-tab contains this text, e.g. "Identity".' ),
					'search' => array( 'type' => 'string', 'description' => 'Only settings whose key or label contains this text.' ),
					'limit'  => array( 'type' => 'integer', 'description' => 'Most settings to return (default 80, at most 200).' ),
				) ), $call( 'act_list' ) );
				$changes = array( 'type' => 'object', 'description' => 'Setting key => new value. Use the keys from list_settings. A switch is true or false.', 'properties' => new stdClass() );
				$defs[]  = self::def( $slug, $cfg, 'preview_settings_changes', 'Preview ' . $name . ' Settings Changes', 'Check settings changes and show what would change (from -> to) without saving anything. Always do this before update_settings.', 'read', 'safe', false, self::schema( array( 'changes' => $changes ), array( 'changes' ) ), $call( 'act_preview' ) );
				$defs[]  = self::def( $slug, $cfg, 'update_settings', 'Update ' . $name . ' Settings', 'Save settings of ' . $name . ' through its own validation, exactly like the settings screens do. Needs the person\'s confirmation. Preview first.', 'write', 'moderate', true, self::schema( array( 'changes' => $changes ), array( 'changes' ) ), $call( 'act_update' ) );
			}

			if ( ! empty( $cfg['debug']['slug'] ) || ! empty( $cfg['debug']['channels'] ) ) {
				$cp     = self::channel_prop( $cfg );
				$defs[] = self::def( $slug, $cfg, 'get_debug_log_status', 'Get ' . $name . ' Debug Log Status', 'Show whether the debug log of ' . $name . ' is on, its size and the largest size. Read only.', 'read', 'safe', false, self::schema( $cp ), $call( 'act_debug_status' ) );
				$defs[] = self::def( $slug, $cfg, 'read_debug_log', 'Read ' . $name . ' Debug Log', 'Read the newest lines of the debug log of ' . $name . ' (newest first), optionally only errors or warnings, or lines that contain a word. Errors and warnings are always written; details only while the log is on. Use it to find what went wrong.', 'read', 'safe', false, self::schema( array_merge( array(
					'lines'    => array( 'type' => 'integer', 'description' => 'How many lines (default 80, at most 300).' ),
					'level'    => array( 'type' => 'string', 'enum' => array( 'all', 'error', 'warning', 'info' ), 'description' => 'Only this level.' ),
					'contains' => array( 'type' => 'string', 'description' => 'Only lines that contain this text.' ),
				), $cp ) ), $call( 'act_debug_read' ) );
				if ( ! empty( $cfg['debug']['set'] ) || ! empty( $cfg['debug']['channels'] ) ) {
					$defs[] = self::def( $slug, $cfg, 'set_debug_log', 'Switch ' . $name . ' Debug Log On or Off', 'Switch the debug log of ' . $name . ' on (to record the details while you look for a problem) or off. Needs the person\'s confirmation. Switch it on, repeat the failing action, then read the log.', 'write', 'moderate', true, self::schema( array_merge( array( 'enabled' => array( 'type' => 'boolean' ) ), $cp ), array( 'enabled' ) ), $call( 'act_debug_set' ) );
				}
				$defs[] = self::def( $slug, $cfg, 'clear_debug_log', 'Clear ' . $name . ' Debug Log', 'Delete everything in the debug log of ' . $name . '. Cannot be undone. Needs the person\'s confirmation.', 'write', 'dangerous', true, self::schema( $cp ), $call( 'act_debug_clear' ) );
			}

			if ( ! empty( $cfg['access'] ) ) {
				$access_in = array(
					'profiles'        => array( 'type' => 'object', 'description' => 'Profile id => { label, desc, perms: [permission ids from get_access], post_types: "*" or a list, forms: "*" or a list, limits: { day, month } }. A new id creates a custom profile; an existing custom id is updated. The built-in profiles (full, edit_content, none) cannot be changed.', 'properties' => new stdClass() ),
					'delete_profiles' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Custom profile ids to delete.' ),
					'roles'           => array( 'type' => 'object', 'description' => 'WordPress role => profile id ("none" removes access). Administrators always have full access.', 'properties' => new stdClass() ),
					'users'           => array( 'type' => 'object', 'description' => 'User id => profile id, or "" so the user follows the role.', 'properties' => new stdClass() ),
				);
				$defs[] = self::def( $slug, $cfg, 'get_access', 'Get ' . $name . ' Access Rules', 'Show who may use ' . $name . ': the profiles (what each allows), which profile every WordPress role has, single users with their own profile, and the permission list. Read only.', 'read', 'safe', false, self::schema(), $call( 'act_access_get' ) );
				$defs[] = self::def( $slug, $cfg, 'preview_access_changes', 'Preview ' . $name . ' Access Changes', 'Show what a change of the access rules would do (role by role, profile by profile) without saving anything. Always do this before update_access. Read only.', 'read', 'safe', false, self::schema( $access_in ), $call( 'act_access_preview' ) );
				$defs[] = self::def( $slug, $cfg, 'update_access', 'Update ' . $name . ' Access Rules', 'Change who may use ' . $name . ' (profiles, roles, single users), exactly like the Access screen. It decides who can see and use the plugin, so show the person the preview first. Switched off by default (Agent > Tools). Needs the person\'s confirmation.', 'write', 'dangerous', true, self::schema( $access_in ), $call( 'act_access_update' ), false );
				$defs[] = self::def( $slug, $cfg, 'reset_access', 'Reset ' . $name . ' Access Rules', 'Remove every custom profile, role setting and single-user setting of ' . $name . ' (administrators keep full access). Switched off by default (Agent > Tools). Needs the person\'s confirmation.', 'write', 'dangerous', true, self::schema(), $call( 'act_access_reset' ), false );
			}

			foreach ( (array) $cfg['actions'] as $suffix => $a ) {
				$schema = isset( $a['schema'] ) && is_array( $a['schema'] ) ? self::schema( $a['schema'], isset( $a['required'] ) ? (array) $a['required'] : array() ) : self::schema();
				$risk   = isset( $a['risk'] ) ? $a['risk'] : ( 'read' === ( isset( $a['type'] ) ? $a['type'] : 'read' ) ? 'safe' : 'moderate' );
				$type   = isset( $a['type'] ) ? $a['type'] : 'read';
				$confirm = isset( $a['confirm'] ) ? (bool) $a['confirm'] : ( 'read' !== $type );
				$defs[] = self::def( $slug, $cfg, $suffix, $a['label'], $a['description'], $type, $risk, $confirm, $schema, $a['callback'], empty( $a['default_off'] ) );
			}
			return $defs;
		}

		/* ------------------------------------------------------------------ settings helpers */

		private static function fields( $slug ) {
			$cfg = self::$plugins[ $slug ];
			$out = array();
			foreach ( (array) call_user_func( $cfg['settings']['fields'] ) as $f ) {
				if ( ! empty( $f['key'] ) ) {
					$out[ $f['key'] ] = $f;
				}
			}
			return $out;
		}

		private static function value_of( $slug, array $f ) {
			$cfg = self::$plugins[ $slug ];
			$val = call_user_func( $cfg['settings']['get'], $f['key'] );
			if ( ! empty( $f['secret'] ) ) {
				return ( '' === (string) $val || null === $val || false === $val ) ? 'not set' : 'set (hidden)';
			}
			return $val;
		}

		/** Coerce and check one value. @return array{0:bool,1:mixed,2:string} ok, clean value, error */
		private static function clean( $slug, array $f, $value ) {
			$cfg  = self::$plugins[ $slug ];
			$type = isset( $f['type'] ) ? $f['type'] : 'text';
			if ( ! empty( $f['readonly'] ) ) {
				return array( false, null, 'This setting is read only.' );
			}
			if ( 'toggle' === $type || 'switch' === $type ) {
				if ( is_bool( $value ) ) {
					return array( true, $value ? '1' : '0', '' );
				}
				$v = strtolower( trim( (string) $value ) );
				if ( in_array( $v, array( '1', 'true', 'on', 'yes' ), true ) ) {
					return array( true, '1', '' );
				}
				if ( in_array( $v, array( '0', 'false', 'off', 'no', '' ), true ) ) {
					return array( true, '0', '' );
				}
				return array( false, null, 'A switch must be true or false.' );
			}
			if ( 'number' === $type ) {
				if ( ! is_numeric( $value ) ) {
					return array( false, null, 'This must be a number.' );
				}
				$n = $value + 0;
				if ( isset( $f['min'] ) && $n < $f['min'] ) {
					return array( false, null, 'The smallest value is ' . $f['min'] . '.' );
				}
				if ( isset( $f['max'] ) && $n > $f['max'] ) {
					return array( false, null, 'The largest value is ' . $f['max'] . '.' );
				}
				return array( true, $n, '' );
			}
			if ( 'select' === $type && ! empty( $f['options'] ) ) {
				$keys = array_map( 'strval', array_keys( (array) $f['options'] ) );
				if ( ! in_array( (string) $value, $keys, true ) ) {
					return array( false, null, 'Allowed values: ' . implode( ', ', $keys ) . '.' );
				}
				return array( true, (string) $value, '' );
			}
			if ( ! empty( $cfg['settings']['clean'] ) ) {
				$r = call_user_func( $cfg['settings']['clean'], $f, $value );
				if ( is_wp_error( $r ) ) {
					return array( false, null, $r->get_error_message() );
				}
				return array( true, $r, '' );
			}
			if ( is_array( $value ) ) {
				return array( true, $value, '' );
			}
			return array( true, is_scalar( $value ) ? (string) $value : '', '' );
		}

		private static function plan( $slug, array $input ) {
			$fields = self::fields( $slug );
			$rows   = array();
			$clean  = array();
			$bad    = 0;
			$changes = isset( $input['changes'] ) && is_array( $input['changes'] ) ? $input['changes'] : array();
			foreach ( $changes as $key => $value ) {
				$key = (string) $key;
				if ( ! isset( $fields[ $key ] ) ) {
					$rows[] = array( 'key' => $key, 'valid' => false, 'error' => 'Unknown setting. Use list_settings to see the real keys.' );
					$bad++;
					continue;
				}
				$f = $fields[ $key ];
				list( $ok, $val, $err ) = self::clean( $slug, $f, $value );
				$row = array(
					'key'   => $key,
					'label' => isset( $f['label'] ) ? $f['label'] : $key,
					'where' => self::where( $f ),
					'from'  => self::value_of( $slug, $f ),
					'to'    => $ok ? ( ! empty( $f['secret'] ) ? 'set (hidden)' : $val ) : null,
					'valid' => $ok,
				);
				if ( ! $ok ) {
					$row['error'] = $err;
					$bad++;
				} else {
					$clean[ $key ] = $val;
					if ( ! empty( $f['danger'] ) ) {
						$row['warning'] = $f['danger'];
					}
				}
				$rows[] = $row;
			}
			return array( $rows, $clean, $bad );
		}

		private static function where( array $f ) {
			$parts = array_filter( array( isset( $f['tab'] ) ? $f['tab'] : '', isset( $f['subtab'] ) ? $f['subtab'] : '', isset( $f['card'] ) ? $f['card'] : '' ) );
			return implode( ' > ', $parts );
		}

		/* ------------------------------------------------------------------ actions */

		public static function act_guide( $slug, array $input ) {
			$cfg   = self::$plugins[ $slug ];
			$guide = '';
			if ( $cfg['guide_file'] && is_readable( $cfg['guide_file'] ) ) {
				$raw   = (string) file_get_contents( $cfg['guide_file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own guide file.
				$guide = trim( preg_replace( '/^---.*?---\s*/s', '', $raw ) );
			}
			$map = array();
			if ( ! empty( $cfg['settings']['fields'] ) ) {
				foreach ( self::fields( $slug ) as $f ) {
					$map[ self::where( $f ) ?: 'General' ][] = $f['key'];
				}
			}
			$tools = array();
			foreach ( self::definitions( $slug, $cfg ) as $d ) {
				$tools[] = array( 'tool' => $d['action_id'], 'type' => $d['type'], 'risk' => $d['risk_level'], 'does' => $d['description'] );
			}
			return array(
				'status'          => 'success',
				'plugin'          => $cfg['name'],
				'version'         => $cfg['version'],
				'guide'           => $guide,
				'settings_by_tab' => $map,
				'tools'           => $tools,
				'how_to_work'     => 'Read first (get_guide, list_settings, the status tools). Preview a change with preview_settings_changes, tell the person what will change, then call update_settings (it waits for their Confirm). After a change, read the setting or run a check to prove it worked. For a problem: read_debug_log, switch the debug log on if it is off, repeat the failing action, read the log again, then explain the cause and the fix.',
			);
		}

		public static function act_list( $slug, array $input ) {
			$tab    = isset( $input['tab'] ) ? strtolower( (string) $input['tab'] ) : '';
			$search = isset( $input['search'] ) ? strtolower( (string) $input['search'] ) : '';
			$limit  = isset( $input['limit'] ) ? max( 1, min( 200, (int) $input['limit'] ) ) : 80;
			$out    = array();
			$total  = 0;
			foreach ( self::fields( $slug ) as $f ) {
				$where = self::where( $f );
				if ( '' !== $tab && false === strpos( strtolower( $where ), $tab ) ) {
					continue;
				}
				if ( '' !== $search && false === strpos( strtolower( $f['key'] . ' ' . ( isset( $f['label'] ) ? $f['label'] : '' ) ), $search ) ) {
					continue;
				}
				$total++;
				if ( count( $out ) >= $limit ) {
					continue;
				}
				$row = array(
					'key'     => $f['key'],
					'label'   => isset( $f['label'] ) ? $f['label'] : $f['key'],
					'type'    => isset( $f['type'] ) ? $f['type'] : 'text',
					'value'   => self::value_of( $slug, $f ),
					'default' => ! empty( $f['secret'] ) ? null : ( isset( $f['default'] ) ? $f['default'] : null ),
					'where'   => $where,
				);
				if ( ! empty( $f['options'] ) ) {
					$row['allowed'] = array_map( 'strval', array_keys( (array) $f['options'] ) );
				}
				foreach ( array( 'min', 'max' ) as $k ) {
					if ( isset( $f[ $k ] ) ) {
						$row[ $k ] = $f[ $k ];
					}
				}
				if ( ! empty( $f['desc'] ) ) {
					$row['about'] = wp_strip_all_tags( (string) $f['desc'] );
				}
				if ( ! empty( $f['readonly'] ) ) {
					$row['read_only'] = true;
				}
				$out[] = $row;
			}
			return array( 'status' => 'success', 'total' => $total, 'returned' => count( $out ), 'settings' => $out );
		}

		public static function act_preview( $slug, array $input ) {
			list( $rows, , $bad ) = self::plan( $slug, $input );
			return array( 'status' => $bad ? 'invalid' : 'success', 'will_change' => $rows, 'problems' => $bad, 'saved' => false, 'next' => $bad ? 'Fix the problems and preview again.' : 'Tell the person what will change, then call update_settings.' );
		}

		public static function act_update( $slug, array $input ) {
			$cfg = self::$plugins[ $slug ];
			list( $rows, $clean, $bad ) = self::plan( $slug, $input );
			if ( $bad || empty( $clean ) ) {
				return array( 'status' => 'invalid', 'error' => $bad ? 'Nothing was saved: some changes are not valid.' : 'Nothing to change.', 'checked' => $rows, 'saved' => false );
			}
			$result = call_user_func( $cfg['settings']['update'], $clean );
			if ( is_wp_error( $result ) ) {
				return array( 'status' => 'error', 'error' => $result->get_error_message(), 'saved' => false );
			}
			$result = is_array( $result ) ? $result : array();
			// Prove it: read the values back.
			$fields = self::fields( $slug );
			$after  = array();
			foreach ( array_keys( $clean ) as $k ) {
				$after[ $k ] = self::value_of( $slug, $fields[ $k ] );
			}
			return array_merge( array( 'status' => 'success', 'saved' => true, 'changed' => $rows, 'now' => $after ), $result );
		}

		/* ---- settings stored as WordPress options (for plugins that have no settings class of their own) */

		/**
		 * Build the 'settings' config of register() from WordPress options that hold arrays.
		 *
		 * @param array $o {
		 *     @type array<string,array> $options alias => array( 'option' => name, 'where' => array( tab, subtab, card ), 'label' => 'Prefix' ). The key of a setting is "alias.path.to.value".
		 *     @type string              $exclude Regex of key names that are never offered (secrets). Has a safe default.
		 *     @type callable|null       $where   function ( $alias, $path ) returning array( tab, subtab, card ) for finer placing.
		 *     @type array               $overrides full key => array( type, options, min, max, label, desc, danger ) for settings whose real rules are known (allowed values, ranges).
		 * }
		 * @return array settings config for register().
		 */
		public static function options_settings( array $o ) {
			$exclude = isset( $o['exclude'] ) ? $o['exclude'] : '/secret|token|password|passwd|api_?key|private|salt|nonce|signature|license|smtp_pass|auth_key|bearer|client_secret/i';
			$fields  = static function () use ( $o, $exclude ) {
				$out = array();
				foreach ( $o['options'] as $alias => $def ) {
					$val = get_option( $def['option'], array() );
					if ( ! is_array( $val ) ) {
						continue;
					}
					foreach ( self::flatten_option( $val, '' ) as $path => $v ) {
						if ( preg_match( $exclude, $path ) ) {
							continue;
						}
						$where = ! empty( $o['where'] ) ? call_user_func( $o['where'], $alias, $path ) : null;
						$where = is_array( $where ) ? $where : ( isset( $def['where'] ) ? $def['where'] : array( 'Settings', '', '' ) );
						$leaf  = substr( $path, (int) strrpos( '.' . $path, '.' ) );
						$type  = self::option_type( $leaf, $v );
						$over = isset( $o['overrides'][ $alias . '.' . $path ] ) ? (array) $o['overrides'][ $alias . '.' . $path ] : array();
						$out[] = array_merge( array(
							'key'    => $alias . '.' . $path,
							'label'  => self::option_label( $path, isset( $def['label'] ) ? $def['label'] : '' ),
							'type'   => $type,
							'tab'    => $where[0],
							'subtab' => isset( $where[1] ) ? $where[1] : '',
							'card'   => isset( $where[2] ) ? $where[2] : '',
							'option' => $def['option'],
							'path'   => $path,
							'shape'  => is_bool( $v ) ? 'bool' : ( is_int( $v ) ? 'int' : ( is_float( $v ) ? 'float' : 'string' ) ),
						), $over );
					}
				}
				return $out;
			};
			$find   = static function ( $key ) use ( $fields ) {
				foreach ( $fields() as $f ) {
					if ( $f['key'] === $key ) {
						return $f;
					}
				}
				return null;
			};
			return array(
				'fields' => $fields,
				'get'    => static function ( $key ) use ( $find ) {
					$f = $find( $key );
					if ( ! $f ) {
						return null;
					}
					$v = self::path_get( get_option( $f['option'], array() ), $f['path'] );
					return is_bool( $v ) ? ( $v ? '1' : '0' ) : $v;
				},
				'clean'  => static function ( $f, $value ) {
					if ( is_array( $value ) || is_object( $value ) ) {
						return new WP_Error( 'dak_value', 'This setting takes a single value.' );
					}
					$value = (string) $value;
					if ( strlen( $value ) > 20000 ) {
						return new WP_Error( 'dak_long', 'The value is too long.' );
					}
					if ( 'text' === $f['type'] ) {
						return in_array( $f['shape'], array( 'int', 'float' ), true ) ? new WP_Error( 'dak_num', 'This must be a number.' ) : sanitize_textarea_field( $value );
					}
					return $value;
				},
				'update' => static function ( array $changes ) use ( $find ) {
					$by = array();
					foreach ( $changes as $key => $value ) {
						$f = $find( $key );
						if ( ! $f ) {
							continue;
						}
						if ( 'toggle' === $f['type'] ) {
							$value = '1' === (string) $value;
							$value = 'bool' === $f['shape'] ? $value : ( $value ? '1' : '0' );
							if ( 'int' === $f['shape'] ) {
								$value = '1' === $value ? 1 : 0;
							}
						} elseif ( 'number' === $f['type'] ) {
							$value = 'int' === $f['shape'] ? (int) $value : ( 'float' === $f['shape'] ? (float) $value : (string) $value );
						}
						$by[ $f['option'] ][ $f['path'] ] = $value;
					}
					foreach ( $by as $option => $paths ) {
						$cur = get_option( $option, array() );
						$cur = is_array( $cur ) ? $cur : array();
						foreach ( $paths as $path => $value ) {
							$cur = self::path_set( $cur, $path, $value );
						}
						update_option( $option, $cur );
					}
					return array();
				},
			);
		}

		/** Scalar leaves of nested associative arrays (lists and objects are left alone). @return array<string,mixed> */
		private static function flatten_option( array $a, $prefix, $depth = 0 ) {
			$out = array();
			foreach ( $a as $k => $v ) {
				if ( ! is_string( $k ) || '' === $k || false !== strpos( $k, '.' ) ) {
					continue;
				}
				$path = '' === $prefix ? $k : $prefix . '.' . $k;
				if ( is_array( $v ) ) {
					if ( $depth < 3 && $v && array_keys( $v ) !== range( 0, count( $v ) - 1 ) ) {
						$out = array_merge( $out, self::flatten_option( $v, $path, $depth + 1 ) );
					}
					continue;
				}
				if ( is_scalar( $v ) ) {
					$out[ $path ] = $v;
				}
			}
			return $out;
		}

		/** "Home title (general)" from the path general.home_title. */
		private static function option_label( $path, $prefix ) {
			$parts = explode( '.', $path );
			$leaf  = ucfirst( str_replace( '_', ' ', array_pop( $parts ) ) );
			$where = trim( ( '' !== $prefix ? $prefix . ' ' : '' ) . implode( ' ', array_map( static function ( $p ) {
				return str_replace( '_', ' ', $p );
			}, $parts ) ) );
			return '' !== $where ? $leaf . ' (' . $where . ')' : $leaf;
		}

		private static function option_type( $leaf, $v ) {
			if ( is_bool( $v ) ) {
				return 'toggle';
			}
			// A stored 0 or 1 is a switch, unless its name says it is a count, a size, an id ...
			$numeric_name = (bool) preg_match( '/(count|limit|max|min|size|days|hours|minutes|seconds|priority|length|ttl|timeout|width|height|number|per_page|offset|order|level|(^|_)ids?($|_)|version|temperature|tokens|top_p|penalty|rows|columns|delay|interval|retention|threshold)/', $leaf );
			if ( ( 0 === $v || 1 === $v || '0' === $v || '1' === $v ) && ! $numeric_name ) {
				return 'toggle';
			}
			if ( is_int( $v ) || is_float( $v ) || ( is_string( $v ) && '' !== $v && is_numeric( $v ) && strlen( $v ) < 16 && ! preg_match( '/(^|_)(id|ids|key|name|prompt|text|label|title|message|slug|code|color|colour|email|phone|url)(_|$)/', $leaf ) ) ) {
				return 'number';
			}
			return 'text';
		}

		private static function path_get( $arr, $path ) {
			foreach ( explode( '.', $path ) as $p ) {
				if ( ! is_array( $arr ) || ! array_key_exists( $p, $arr ) ) {
					return null;
				}
				$arr = $arr[ $p ];
			}
			return $arr;
		}

		private static function path_set( array $arr, $path, $value ) {
			$parts = explode( '.', $path );
			$ref   = &$arr;
			foreach ( $parts as $p ) {
				if ( ! isset( $ref[ $p ] ) || ! is_array( $ref[ $p ] ) ) {
					if ( $p === end( $parts ) ) {
						$ref[ $p ] = null;
					} else {
						$ref[ $p ] = array();
					}
				}
				$ref = &$ref[ $p ];
			}
			$ref = $value;
			return $arr;
		}

		/* ---- who may use the plugin (the shared Davix Access library) */

		/** @return Davix_Access|null */
		private static function access_for( $slug ) {
			$key = isset( self::$plugins[ $slug ]['access'] ) ? self::$plugins[ $slug ]['access'] : '';
			return ( '' !== $key && class_exists( 'Davix_Access' ) ) ? Davix_Access::get( $key ) : null;
		}

		/** What the Access screen would save now, as the raw form data its own validator takes. */
		private static function access_raw( $inst ) {
			$state    = $inst->state();
			$profiles = array();
			foreach ( $state['profiles'] as $p ) {
				if ( ! empty( $p['builtin'] ) ) {
					continue;
				}
				$profiles[ $p['id'] ] = array( 'label' => $p['label'], 'desc' => $p['desc'], 'perms' => $p['perms'], 'post_types' => $p['post_types'], 'forms' => $p['forms'], 'limits' => $p['limits'] );
			}
			$roles = array();
			foreach ( $state['roles'] as $r ) {
				if ( empty( $r['admin'] ) && 'none' !== $r['profile'] ) {
					$roles[ $r['slug'] ] = $r['profile'];
				}
			}
			return array( 'profiles' => $profiles, 'roles' => $roles );
		}

		/** The current raw data with the requested changes laid over it. */
		private static function access_merge( $inst, array $input ) {
			$raw = self::access_raw( $inst );
			if ( ! empty( $input['profiles'] ) && is_array( $input['profiles'] ) ) {
				foreach ( $input['profiles'] as $id => $p ) {
					$id = sanitize_key( (string) $id );
					if ( '' !== $id && is_array( $p ) ) {
						$raw['profiles'][ $id ] = array_merge( isset( $raw['profiles'][ $id ] ) ? $raw['profiles'][ $id ] : array( 'label' => $id, 'desc' => '', 'perms' => array(), 'post_types' => '*', 'forms' => '*', 'limits' => array() ), $p );
					}
				}
			}
			if ( ! empty( $input['delete_profiles'] ) ) {
				foreach ( (array) $input['delete_profiles'] as $id ) {
					unset( $raw['profiles'][ sanitize_key( (string) $id ) ] );
				}
			}
			if ( ! empty( $input['roles'] ) && is_array( $input['roles'] ) ) {
				foreach ( $input['roles'] as $role => $pid ) {
					$raw['roles'][ sanitize_key( (string) $role ) ] = sanitize_key( (string) $pid );
				}
			}
			if ( ! empty( $input['users'] ) && is_array( $input['users'] ) ) {
				$raw['users'] = $input['users'];
			}
			return $raw;
		}

		public static function act_access_get( $slug, array $input ) {
			$inst = self::access_for( $slug );
			if ( ! $inst ) {
				return array( 'status' => 'error', 'error' => 'Access settings are not available for this plugin.' );
			}
			$s        = $inst->state();
			$profiles = array();
			foreach ( $s['profiles'] as $p ) {
				$profiles[] = array( 'id' => $p['id'], 'label' => $p['label'], 'what' => $p['desc'], 'built_in' => ! empty( $p['builtin'] ), 'permissions' => $p['perms'], 'limits_per_day_month' => isset( $p['limits'] ) ? $p['limits'] : array() );
			}
			$roles = array();
			foreach ( $s['roles'] as $r ) {
				$roles[] = array( 'role' => $r['slug'], 'name' => $r['name'], 'users' => $r['users'], 'administrator' => ! empty( $r['admin'] ), 'profile' => $r['profile'] );
			}
			return array( 'status' => 'success', 'plugin' => isset( $s['label'] ) ? $s['label'] : $slug, 'profiles' => $profiles, 'roles' => $roles, 'single_users' => isset( $s['users'] ) ? $s['users'] : array(), 'permission_list' => isset( $s['perms'] ) ? $s['perms'] : array(), 'note' => 'Administrators always have full access and keep managing access; they cannot be locked out. A role with the profile "none" does not see the plugin.' );
		}

		public static function act_access_preview( $slug, array $input ) {
			$inst = self::access_for( $slug );
			if ( ! $inst ) {
				return array( 'status' => 'error', 'error' => 'Access settings are not available for this plugin.' );
			}
			$before = self::access_raw( $inst );
			$after  = $inst->clean( self::access_merge( $inst, $input ) );
			$rows   = array();
			foreach ( array_unique( array_merge( array_keys( $before['roles'] ), array_keys( $after['roles'] ) ) ) as $role ) {
				$a = isset( $before['roles'][ $role ] ) ? $before['roles'][ $role ] : 'none';
				$b = isset( $after['roles'][ $role ] ) ? $after['roles'][ $role ] : 'none';
				if ( $a !== $b ) {
					$rows[] = array( 'what' => 'role ' . $role, 'from' => $a, 'to' => $b );
				}
			}
			foreach ( array_unique( array_merge( array_keys( $before['profiles'] ), array_keys( $after['profiles'] ) ) ) as $id ) {
				if ( ! isset( $before['profiles'][ $id ] ) ) {
					$rows[] = array( 'what' => 'profile ' . $id, 'from' => 'does not exist', 'to' => 'created: ' . $after['profiles'][ $id ]['label'] . ' (' . count( $after['profiles'][ $id ]['perms'] ) . ' permissions)' );
				} elseif ( ! isset( $after['profiles'][ $id ] ) ) {
					$rows[] = array( 'what' => 'profile ' . $id, 'from' => $before['profiles'][ $id ]['label'], 'to' => 'deleted (roles that used it fall back to no access)' );
				} elseif ( wp_json_encode( $before['profiles'][ $id ] ) !== wp_json_encode( $after['profiles'][ $id ] ) ) {
					$rows[] = array( 'what' => 'profile ' . $id, 'from' => implode( ',', (array) $before['profiles'][ $id ]['perms'] ), 'to' => implode( ',', $after['profiles'][ $id ]['perms'] ) );
				}
			}
			if ( ! empty( $input['users'] ) && is_array( $input['users'] ) ) {
				foreach ( $input['users'] as $uid => $pid ) {
					$u = get_userdata( (int) $uid );
					$rows[] = array( 'what' => 'user ' . ( $u ? $u->user_login : (int) $uid ), 'from' => '(current)', 'to' => '' === (string) $pid ? 'follows the role' : sanitize_key( (string) $pid ), 'valid' => (bool) $u );
				}
			}
			return array( 'status' => 'success', 'will_change' => $rows, 'saved' => false, 'next' => $rows ? 'Tell the person exactly what changes, then call update_access.' : 'Nothing would change.' );
		}

		public static function act_access_update( $slug, array $input ) {
			$inst = self::access_for( $slug );
			if ( ! $inst ) {
				return array( 'status' => 'error', 'error' => 'Access settings are not available for this plugin.' );
			}
			$inst->apply_from_agent( self::access_merge( $inst, $input ) );
			return array( 'status' => 'success', 'saved' => true, 'now' => self::act_access_get( $slug, array() ) );
		}

		public static function act_access_reset( $slug, array $input ) {
			$inst = self::access_for( $slug );
			if ( ! $inst ) {
				return array( 'status' => 'error', 'error' => 'Access settings are not available for this plugin.' );
			}
			$inst->reset_from_agent();
			return array( 'status' => 'success', 'reset' => true );
		}

		/* ---- debug log */

		/** The optional "channel" input, offered when the plugin writes to several channels of the AI Engine's log. */
		private static function channel_prop( array $cfg ) {
			if ( empty( $cfg['debug']['channels'] ) ) {
				return array();
			}
			$about = array();
			foreach ( $cfg['debug']['channels'] as $k => $v ) {
				$about[] = $k . ' = ' . $v;
			}
			return array( 'channel' => array( 'type' => 'string', 'enum' => array_keys( $cfg['debug']['channels'] ), 'description' => 'Which log (default ' . key( $cfg['debug']['channels'] ) . '): ' . implode( '; ', $about ) . '.' ) );
		}

		private static function dbg( $slug ) {
			return self::$plugins[ $slug ]['debug']['slug'];
		}

		/** The AI Engine's own debug log: one file per channel, the switch lives in davix_chatbot_options. @return string channel */
		private static function channel( $slug, array $input ) {
			$channels = array_keys( self::$plugins[ $slug ]['debug']['channels'] );
			$want     = isset( $input['channel'] ) ? sanitize_key( $input['channel'] ) : '';
			return in_array( $want, $channels, true ) ? $want : $channels[0];
		}

		private static function channel_option( $channel ) {
			$map = array( 'chatbot' => 'debug_chatbot_enabled', 'auto_reply' => 'debug_autoreply_enabled', 'creator_content' => 'debug_creator_content_enabled', 'forms' => 'debug_forms_enabled', 'agent' => 'debug_agent_enabled', 'ai_http' => 'debug_ai_http_enabled', 'snippets' => 'debug_snippets_enabled', 'seo' => 'debug_seo_enabled', 'wci' => 'debug_wci_enabled' );
			return isset( $map[ $channel ] ) ? $map[ $channel ] : '';
		}

		private static function channel_enabled( $channel ) {
			$o = get_option( 'davix_chatbot_options', array() );
			$k = self::channel_option( $channel );
			return $k && is_array( $o ) && isset( $o[ $k ] ) && '1' === (string) $o[ $k ];
		}

		private static function channel_lines( $path, $count ) {
			if ( '' === $path || ! is_file( $path ) ) {
				return array();
			}
			$size = (int) filesize( $path );
			$h    = @fopen( $path, 'r' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- reads the plugin's own log.
			if ( ! $h ) {
				return array();
			}
			$read = min( $size, 524288 );
			fseek( $h, $size - $read );
			$data = (string) fread( $h, $read ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			$lines = array_values( array_filter( explode( "\n", $data ), 'strlen' ) );
			return array_slice( array_reverse( $lines ), 0, $count );
		}

		public static function act_debug_status( $slug, array $input ) {
			if ( ! empty( self::$plugins[ $slug ]['debug']['channels'] ) ) {
				if ( ! class_exists( 'Davix_Debug_Logger' ) ) {
					return array( 'status' => 'error', 'error' => 'The debug log is not available.' );
				}
				$out = array();
				foreach ( self::$plugins[ $slug ]['debug']['channels'] as $ch => $label ) {
					$path  = Davix_Debug_Logger::get_log_path( $ch );
					$out[] = array( 'channel' => $ch, 'what' => $label, 'enabled' => self::channel_enabled( $ch ), 'file_exists' => is_file( $path ), 'size_bytes' => is_file( $path ) ? (int) filesize( $path ) : 0 );
				}
				return array( 'status' => 'success', 'channels' => $out, 'note' => 'Errors and warnings are always written; the details only while a channel is on.' );
			}
			if ( ! class_exists( 'Davix_Debug_Log_Kit' ) ) {
				return array( 'status' => 'error', 'error' => 'The debug log is not available.' );
			}
			$k    = self::dbg( $slug );
			$info = Davix_Debug_Log_Kit::info( $k );
			return array( 'status' => 'success', 'enabled' => Davix_Debug_Log_Kit::enabled( $k ), 'file_exists' => $info['exists'], 'size_bytes' => $info['size'], 'largest_kb' => Davix_Debug_Log_Kit::max_kb( $k ), 'note' => 'Errors and warnings are always written; the details only while the log is on.' );
		}

		public static function act_debug_read( $slug, array $input ) {
			$channels = ! empty( self::$plugins[ $slug ]['debug']['channels'] );
			if ( $channels ? ! class_exists( 'Davix_Debug_Logger' ) : ! class_exists( 'Davix_Debug_Log_Kit' ) ) {
				return array( 'status' => 'error', 'error' => 'The debug log is not available.' );
			}
			$n     = isset( $input['lines'] ) ? max( 1, min( 300, (int) $input['lines'] ) ) : 80;
			$level = isset( $input['level'] ) ? strtolower( (string) $input['level'] ) : 'all';
			$word  = isset( $input['contains'] ) ? (string) $input['contains'] : '';
			$out   = array();
			$ch    = $channels ? self::channel( $slug, $input ) : '';
			$src   = $channels ? self::channel_lines( Davix_Debug_Logger::get_log_path( $ch ), 2000 ) : Davix_Debug_Log_Kit::tail( self::dbg( $slug ), 2000 );
			foreach ( $src as $line ) {
				if ( 'all' !== $level && false === stripos( $line, $channels ? $level : '[' . $level . ']' ) ) {
					continue;
				}
				if ( '' !== $word && false === stripos( $line, $word ) ) {
					continue;
				}
				$out[] = $line;
				if ( count( $out ) >= $n ) {
					break;
				}
			}
			return array( 'status' => 'success', 'channel' => $ch, 'enabled' => $channels ? self::channel_enabled( $ch ) : Davix_Debug_Log_Kit::enabled( self::dbg( $slug ) ), 'lines_newest_first' => $out, 'count' => count( $out ), 'tip' => empty( $out ) ? 'The log has no matching lines. If it is off, switch it on, repeat the failing action and read again.' : '' );
		}

		public static function act_debug_set( $slug, array $input ) {
			$cfg = self::$plugins[ $slug ];
			$on  = ! empty( $input['enabled'] );
			if ( ! empty( $cfg['debug']['channels'] ) ) {
				$ch        = self::channel( $slug, $input );
				$o         = get_option( 'davix_chatbot_options', array() );
				$o         = is_array( $o ) ? $o : array();
				$o[ self::channel_option( $ch ) ] = $on ? '1' : '0';
				update_option( 'davix_chatbot_options', $o );
				return array( 'status' => 'success', 'channel' => $ch, 'enabled' => self::channel_enabled( $ch ) );
			}
			$r = call_user_func( $cfg['debug']['set'], $on );
			if ( is_wp_error( $r ) ) {
				return array( 'status' => 'error', 'error' => $r->get_error_message() );
			}
			return array( 'status' => 'success', 'enabled' => class_exists( 'Davix_Debug_Log_Kit' ) ? Davix_Debug_Log_Kit::enabled( self::dbg( $slug ) ) : $on );
		}

		public static function act_debug_clear( $slug, array $input ) {
			if ( ! empty( self::$plugins[ $slug ]['debug']['channels'] ) ) {
				if ( ! class_exists( 'Davix_Debug_Logger' ) ) {
					return array( 'status' => 'error', 'error' => 'The debug log is not available.' );
				}
				$ch = self::channel( $slug, $input );
				Davix_Debug_Logger::clear_log( $ch );
				return array( 'status' => 'success', 'channel' => $ch, 'cleared' => true );
			}
			if ( ! class_exists( 'Davix_Debug_Log_Kit' ) ) {
				return array( 'status' => 'error', 'error' => 'The debug log is not available.' );
			}
			Davix_Debug_Log_Kit::clear( self::dbg( $slug ) );
			return array( 'status' => 'success', 'cleared' => true );
		}
	}
}
