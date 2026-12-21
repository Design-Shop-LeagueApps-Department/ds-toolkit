<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * WP-CLI commands for builds over SSH (LP8 quick wins, 2026-12-21).
 *
 *   wp ds clone-init [--yes] [--only=<steps>] [--skip=<steps>]
 *       The checks a fresh clone of the blueprint needs, in one pass. A dry run unless --yes.
 *   wp ds tripwire ack <file>... [--root]
 *       Tell Tripwire that a file we deployed is expected (refuses any file with obfuscation markers).
 *
 * Why in the plugin: the same steps lived in shell helpers on the Mac (wpe-tripwire-ack, wpe-verify-rewrites,
 * fw-mus-unblock, wpmudev-cve-fix) and were done by hand on most builds (UABB re-activated by hand on 18+ builds).
 * Run from the plugin they behave the same from the Mac, the PC, or any SSH session.
 *
 * Secrets never go on the command line, because it lands in shell history and transcripts: the licence keys are the
 * ones the clone already carries, and the WPMU DEV key is read from the DS_WPMUDEV_KEY environment variable.
 */
class DS_CLI {

	/** The blueprint's "Test Data" LeagueApps org. A clone made before 2026-12-15 still lists its programs. */
	const TEST_DATA_SITE = '24474';
	/** 12 hours, the page cache speed-kit/SPEED.md sets on every WP Engine build. */
	const CACHE_SECONDS = 43200;
	const STEPS         = array( 'site', 'test-data', 'uabb', 'acf', 'wpmudev', 'cache', 'rewrites', 'tripwire', 'hq' );
	const WPMUDEV_FILE  = 'wpmudev-updates/update-notifications.php';

	public static function register() {
		WP_CLI::add_command( 'ds clone-init', array( __CLASS__, 'clone_init' ) );
		WP_CLI::add_command( 'ds tripwire ack', array( __CLASS__, 'tripwire_ack' ) );
	}

	/**
	 * Check and fix what every fresh clone of the blueprint needs: licences, the WPMU DEV key, the 12h page cache,
	 * rewrite rules, the Test Data LeagueApps org, the Tripwire baseline and the HQ link.
	 *
	 * Dry run by default: every step says OK, INFO, SKIP, FIX (what --yes would change) or NEEDS (a person has to act).
	 * Exit code 1 when anything NEEDS a person or a fix failed.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Apply the FIX steps. Without it nothing is written.
	 *
	 * [--only=<steps>]
	 * : Comma-separated steps to run: site, test-data, uabb, acf, wpmudev, cache, rewrites, tripwire, hq.
	 *
	 * [--skip=<steps>]
	 * : Comma-separated steps to leave out (e.g. uabb,acf on a local copy, so no licence slot is used).
	 *
	 * ## EXAMPLES
	 *
	 *     wp ds clone-init
	 *     wp ds clone-init --yes
	 *     DS_WPMUDEV_KEY=<key> wp ds clone-init --yes --only=wpmudev
	 *
	 * @when after_wp_load
	 */
	public static function clone_init( $args, $assoc ) {
		$apply = ! empty( $assoc['yes'] );
		$steps = self::pick_steps( $assoc['only'] ?? '', $assoc['skip'] ?? '' );
		if ( ! $steps ) {
			WP_CLI::error( 'No step left to run. Steps: ' . implode( ', ', self::STEPS ) );
		}

		$rows = array();
		foreach ( $steps as $step ) {
			$method = 'step_' . str_replace( '-', '_', $step );
			foreach ( self::$method() as $r ) {
				list( $status, $detail ) = $r;
				$fix = $r[2] ?? null;
				if ( 'FIX' === $status && $apply && is_callable( $fix ) ) {
					try {
						$res    = call_user_func( $fix );
						$status = true === $res[0] ? 'FIXED' : 'FAIL';
						$detail = $detail . ' -> ' . $res[1];
					} catch ( \Throwable $e ) {
						$status = 'FAIL';
						$detail = $detail . ' -> ' . preg_replace( '/[^A-Za-z0-9 _.,:()\/-]/', '', substr( $e->getMessage(), 0, 120 ) );
					}
				}
				$rows[] = array( 'step' => $step, 'status' => $status, 'detail' => $detail );
			}
		}

		WP_CLI\Utils\format_items( 'table', $rows, array( 'step', 'status', 'detail' ) );

		$count = array_count_values( wp_list_pluck( $rows, 'status' ) );
		$todo  = (int) ( $count['FIX'] ?? 0 );
		$needs = (int) ( $count['NEEDS'] ?? 0 ) + (int) ( $count['FAIL'] ?? 0 );
		if ( ! $apply && $todo ) {
			WP_CLI::log( "Dry run: {$todo} to fix. Run again with --yes to apply." );
		} elseif ( $apply ) {
			WP_CLI::log( 'Applied: ' . (int) ( $count['FIXED'] ?? 0 ) . ' fixed, ' . (int) ( $count['FAIL'] ?? 0 ) . ' failed.' );
		}
		if ( $needs ) {
			WP_CLI::warning( "{$needs} step(s) need a person." );
			WP_CLI::halt( 1 );
		}
		WP_CLI::success( $apply ? 'Clone checks done.' : 'Nothing written.' );
	}

	/**
	 * Tell Tripwire that files we deployed are expected, so the next scan does not mail the team about them.
	 *
	 * Refuses any file carrying eval(, base64_decode, gzinflate, gzuncompress, str_rot13 or goto, so it can never
	 * silence a shell. Only acknowledge a file you wrote and have read. Detection is unchanged: this site is told
	 * these files are known, nothing is suppressed anywhere else.
	 *
	 * ## OPTIONS
	 *
	 * <file>...
	 * : File names in mu-plugins (a path is reduced to its file name).
	 *
	 * [--root]
	 * : The files sit at the web root instead (the "new executable file" rule).
	 *
	 * ## EXAMPLES
	 *
	 *     wp ds tripwire ack bluebanner-speed.php
	 *     wp ds tripwire ack old-site-redirects.php --root
	 *
	 * @when after_wp_load
	 */
	public static function tripwire_ack( $args, $assoc ) {
		self::load( 'features/class-ds-tripwire.php' );
		$where = empty( $assoc['root'] ) ? 'mu' : 'root';
		$bad   = 0;
		foreach ( $args as $name ) {
			$base = basename( (string) $name );
			$r    = DS_Tripwire::ack( $base, $where );
			if ( $r['ok'] ) {
				WP_CLI::log( sprintf( 'ACKED    %s  %d bytes  md5 %s', $base, $r['size'], $r['md5'] ) );
			} else {
				WP_CLI::log( sprintf( 'REFUSED  %s: %s', $base, $r['msg'] ) );
				$bad++;
			}
		}
		if ( $bad ) {
			WP_CLI::halt( 1 );
		}
	}

	/** Steps to run, in the fixed order of STEPS. Unknown names are ignored. Pure. */
	public static function pick_steps( $only, $skip ) {
		$split = function ( $s ) { return array_filter( array_map( 'trim', explode( ',', strtolower( (string) $s ) ) ) ); };
		$only  = $split( $only );
		$skip  = $split( $skip );
		$out   = array();
		foreach ( self::STEPS as $s ) {
			if ( ( ! $only || in_array( $s, $only, true ) ) && ! in_array( $s, $skip, true ) ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/** LeagueApps site rows without the blueprint's Test Data org. Pure. */
	public static function without_test_data( $rows ) {
		$keep = array();
		foreach ( (array) $rows as $row ) {
			$row = (array) $row;
			if ( self::TEST_DATA_SITE !== preg_replace( '/\D+/', '', (string) ( $row['site_id'] ?? '' ) ) ) {
				$keep[] = $row;
			}
		}
		return $keep;
	}

	/** wpe_cache_config with every page-cache lifetime below 12h raised to 12h; longer ones are kept. Pure. */
	public static function cache_config_12h( $cfg ) {
		$cfg  = is_array( $cfg ) ? $cfg : array();
		$keys = array( 'page_cache_expires_value', 'post_cache_expires_value', 'staff_cache_expires_value' );
		foreach ( array_keys( $cfg ) as $k ) {
			if ( preg_match( '/_cache_expires_value$/', $k ) && ! in_array( $k, $keys, true ) ) {
				$keys[] = $k;
			}
		}
		$short = array();
		foreach ( $keys as $k ) {
			if ( (int) ( $cfg[ $k ] ?? 0 ) < self::CACHE_SECONDS ) {
				$short[]   = preg_replace( '/_cache_expires_value$/', '', $k );
				$cfg[ $k ] = (string) self::CACHE_SECONDS;
			}
		}
		return array( $cfg, $short );
	}

	/** Post types that declare a rewrite slug but own no rewrite rule (what wpe-verify-rewrites checks). Pure. */
	public static function missing_rewrites( $types, $rules ) {
		$missing = array();
		foreach ( (array) $types as $name => $rewrite ) {
			if ( empty( $rewrite ) || true === $rewrite || in_array( $name, array( 'attachment', 'revision', 'nav_menu_item' ), true ) ) {
				continue;
			}
			$slug = is_array( $rewrite ) && ! empty( $rewrite['slug'] ) ? (string) $rewrite['slug'] : (string) $name;
			$hit  = false;
			foreach ( array_keys( (array) $rules ) as $k ) {
				if ( false !== strpos( (string) $k, $slug ) ) { $hit = true; break; }
			}
			if ( ! $hit ) {
				$missing[] = $name . ' (/' . $slug . '/)';
			}
		}
		return $missing;
	}

	/* ------------------------------------------------------------------ */
	/* Steps: each returns rows of [ status, detail, fix ]                  */
	/* ------------------------------------------------------------------ */

	private static function step_site() {
		$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$child = wp_get_theme();
		$text  = sprintf( 'home %s, blueprint %d, theme %s %s', $host, (int) get_option( 'ds_blueprint_version' ), $child->get_stylesheet(), $child->get( 'Version' ) );
		return array( array( 'INFO', $text ) );
	}

	private static function step_test_data() {
		$opts = get_option( 'ds_toolkit_settings', array() );
		$rows = is_array( $opts ) && ! empty( $opts['leagueapps_sites'] ) ? (array) $opts['leagueapps_sites'] : array();
		if ( ! $rows ) {
			return array( array( 'OK', 'no LeagueApps site set: Programs show their empty text until the partner site id is added' ) );
		}
		$keep = self::without_test_data( $rows );
		if ( count( $keep ) === count( $rows ) ) {
			return array( array( 'OK', count( $rows ) . ' LeagueApps site(s) set, none is the blueprint Test Data org' ) );
		}
		return array( array( 'FIX', 'blueprint Test Data org ' . self::TEST_DATA_SITE . ' is set: Programs list another org\'s programs', function () use ( $keep ) {
			$o                     = (array) get_option( 'ds_toolkit_settings', array() );
			$o['leagueapps_sites'] = array_values( $keep );
			update_option( 'ds_toolkit_settings', $o );
			if ( file_exists( DS_TOOLKIT_PATH . 'includes/class-ds-programs-data.php' ) ) {
				require_once DS_TOOLKIT_PATH . 'includes/class-ds-programs-data.php';
				DS_Programs_Data::flush();
			}
			return array( true, 'removed, ' . count( $keep ) . ' site(s) left' );
		} ) );
	}

	private static function step_uabb() {
		if ( ! is_dir( WP_PLUGIN_DIR . '/bb-ultimate-addon' ) ) {
			return array( array( 'SKIP', 'UABB not installed' ) );
		}
		$p      = self::uabb_product();
		$status = (string) ( $p['status'] ?? 'none' );
		$key    = (string) ( $p['purchase_key'] ?? '' );
		if ( 'registered' === $status ) {
			return array( array( 'OK', 'licence registered' ) );
		}
		if ( '' === $key || ! preg_match( '/^[A-Za-z0-9-]+$/', $key ) ) {
			return array( array( 'NEEDS', "licence {$status}, no key stored: wp brainstormforce license activate uabb <key> (1Password: Design Shop / UABB)" ) );
		}
		return array( array( 'FIX', "licence {$status}: activate it with the key the clone carries", function () use ( $key ) {
			$r = WP_CLI::runcommand( 'brainstormforce license activate uabb ' . $key, array( 'return' => 'all', 'exit_error' => false, 'launch' => false ) );
			wp_cache_delete( 'brainstrom_products', 'options' );
			$now = (string) ( self::uabb_product()['status'] ?? 'none' );
			return array( 'registered' === $now, 'licence ' . $now . ( 'registered' === $now ? '' : ': ' . substr( trim( (string) $r->stderr . ' ' . (string) $r->stdout ), 0, 100 ) ) );
		} ) );
	}

	private static function uabb_product() {
		$b = get_option( 'brainstrom_products', array() );
		return is_array( $b ) && isset( $b['plugins']['uabb'] ) && is_array( $b['plugins']['uabb'] ) ? $b['plugins']['uabb'] : array();
	}

	private static function step_acf() {
		if ( ! function_exists( 'acf_pro_get_license_key' ) || ! function_exists( 'acf_pro_get_license_status' ) ) {
			return array( array( 'SKIP', 'ACF Pro not active' ) );
		}
		$stored = acf_pro_get_license_key( true );
		$here   = acf_pro_get_license_key();
		$status = (string) ( acf_pro_get_license_status()['status'] ?? '' );
		if ( $here && 'active' === $status ) {
			return array( array( 'OK', 'licence active for this URL' ) );
		}
		if ( ! $stored ) {
			return array( array( 'NEEDS', 'no ACF Pro key stored: ACF > Updates (1Password: Design Shop / ACF Pro)' ) );
		}
		$why = $here ? "licence {$status}" : 'the stored key was activated for another URL (the site it was copied from)';
		return array( array( 'FIX', $why . ': re-activate it for this URL', function () use ( $stored ) {
			$r  = acf_pro_activate_license( $stored, true );
			$ok = (bool) acf_pro_get_license_key() && 'active' === (string) ( acf_pro_get_license_status()['status'] ?? '' );
			return array( $ok, $ok ? 'active for this URL' : 'not active: ' . substr( wp_strip_all_tags( is_array( $r ) ? implode( ' ', array_map( 'strval', $r ) ) : (string) $r ), 0, 100 ) );
		} ) );
	}

	private static function step_wpmudev() {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$file = WP_PLUGIN_DIR . '/' . self::WPMUDEV_FILE;
		if ( ! file_exists( $file ) ) {
			return array( array( 'OK', 'WPMU DEV Dashboard not installed' ) );
		}
		$ver    = (string) ( get_plugin_data( $file, false, false )['Version'] ?? '' );
		$active = is_plugin_active( self::WPMUDEV_FILE );
		$key    = (string) get_site_option( 'wpmudev_apikey' );
		if ( ! $active ) {
			return array( array( 'INFO', "Dashboard {$ver} installed, not active" ) );
		}
		$rows = array();
		if ( '' !== $ver && version_compare( $ver, '5.0.0', '<=' ) ) {
			$rows[] = array( 'NEEDS', "Dashboard {$ver} is 5.0.0 or older (CVE-2026-15459): update it from the HQ store" );
		}
		if ( '' !== $key ) {
			$rows[] = array( 'OK', 'Dashboard connected (key md5 ' . substr( md5( $key ), 0, 8 ) . ')' );
			return $rows;
		}
		$env = (string) getenv( 'DS_WPMUDEV_KEY' );
		if ( ! preg_match( '/^[0-9a-f]{40}$/', $env ) ) {
			$rows[] = array( 'NEEDS', 'Dashboard active with NO key (accepts forged Hub commands): rerun with DS_WPMUDEV_KEY set, or deactivate it' );
			return $rows;
		}
		$rows[] = array( 'FIX', 'Dashboard active with no key: connect it with DS_WPMUDEV_KEY', function () use ( $env ) {
			if ( ! class_exists( 'WPMUDEV_Dashboard' ) || empty( WPMUDEV_Dashboard::$api ) ) {
				return array( false, 'Dashboard classes not loaded (run without --skip-plugins)' );
			}
			WPMUDEV_Dashboard::$api->set_key( $env );
			WPMUDEV_Dashboard::$api->hub_sync( false, true );
			$now = (string) get_site_option( 'wpmudev_apikey' );
			return array( '' !== $now, '' !== $now ? 'connected (key md5 ' . substr( md5( $now ), 0, 8 ) . ')' : 'the Hub rejected the key' );
		} );
		return $rows;
	}

	private static function step_cache() {
		$cfg = get_option( 'wpe_cache_config', null );
		if ( null === $cfg && ! class_exists( 'WpeCommon' ) ) {
			return array( array( 'SKIP', 'not a WP Engine install' ) );
		}
		list( $fixed, $short ) = self::cache_config_12h( $cfg );
		if ( ! $short ) {
			return array( array( 'OK', 'page cache 12h or longer on every post type' ) );
		}
		return array( array( 'FIX', 'page cache under 12h on: ' . implode( ', ', $short ), function () use ( $fixed ) {
			update_option( 'wpe_cache_config', $fixed );
			list( , $left ) = self::cache_config_12h( get_option( 'wpe_cache_config' ) );
			return array( ! $left, $left ? 'still short: ' . implode( ', ', $left ) : 'set to 12h' );
		} ) );
	}

	private static function step_rewrites() {
		$types = array();
		foreach ( get_post_types( array(), 'objects' ) as $pt ) {
			$types[ $pt->name ] = $pt->rewrite;
		}
		$missing = self::missing_rewrites( $types, get_option( 'rewrite_rules' ) );
		if ( ! $missing ) {
			return array( array( 'OK', 'every post type with a slug has rewrite rules' ) );
		}
		// A flush with plugins skipped drops every rule the skipped plugins register (Themer layouts 404 to the builder).
		if ( WP_CLI::get_config( 'skip-plugins' ) ) {
			return array( array( 'NEEDS', 'no rewrite rules for ' . implode( ', ', $missing ) . ': rerun without --skip-plugins to flush' ) );
		}
		return array( array( 'FIX', 'no rewrite rules for ' . implode( ', ', $missing ), function () use ( $types ) {
			flush_rewrite_rules( false );
			$left = self::missing_rewrites( $types, get_option( 'rewrite_rules' ) );
			return array( ! $left, $left ? 'still missing: ' . implode( ', ', $left ) : 'rules rebuilt' );
		} ) );
	}

	private static function step_tripwire() {
		self::load( 'features/class-ds-tripwire.php' );
		$state = get_option( DS_Tripwire::STATE_OPT, array() );
		if ( empty( $state['seeded'] ) ) {
			return array( array( 'INFO', 'not seeded yet: the first run records what is there without mailing' ) );
		}
		$unknown = DS_Tripwire::unknown_mu_plugins();
		if ( ! $unknown ) {
			return array( array( 'OK', 'every mu-plugins file is in the baseline' ) );
		}
		$dir  = defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : WP_CONTENT_DIR . '/mu-plugins';
		$rows = array();
		foreach ( $unknown as $name ) {
			$why = DS_Tripwire::ack_refusal( $dir, $name );
			if ( '' !== $why ) {
				$rows[] = array( 'NEEDS', "mu-plugins/{$name} is new and {$why}" );
				continue;
			}
			$rows[] = array( 'FIX', "mu-plugins/{$name} (md5 " . substr( (string) md5_file( $dir . '/' . $name ), 0, 8 ) . ') is not in the baseline: the next scan mails CRITICAL', function () use ( $name ) {
				$r = DS_Tripwire::ack( $name, 'mu' );
				return array( $r['ok'], $r['msg'] );
			} );
		}
		return $rows;
	}

	private static function step_hq() {
		$opts = get_option( 'ds_toolkit_settings', array() );
		if ( is_array( $opts ) && array_key_exists( 'tripwire_hq_report', $opts ) && ! $opts['tripwire_hq_report'] ) {
			return array( array( 'INFO', 'HQ report is off on this site' ) );
		}
		self::load( 'features/class-ds-hq-link.php' );
		$link = get_option( 'ds_hq_link', array() );
		$sid  = is_array( $link ) ? (string) ( $link['sid'] ?? '' ) : '';
		$id   = DS_HQ_Link::install_id();
		if ( '' === $sid ) {
			return array( array( 'INFO', "not enrolled yet: enrolls as {$id} a minute after the next admin or cron load" ) );
		}
		if ( $sid !== $id ) {
			return array( array( 'INFO', "link copied from {$sid}: makes its own key and enrolls as {$id} on the next admin or cron load" ) );
		}
		return array( array( 'OK', "enrolled as {$id}" ) );
	}

	private static function load( $rel ) {
		require_once DS_TOOLKIT_PATH . $rel;
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	DS_CLI::register();
}
