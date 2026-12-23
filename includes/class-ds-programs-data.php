<?php
/**
 * LeagueApps program feed for the Programs module: fetch, retry, cache,
 * normalise, and the FIELD CATALOGUE that the module's columns, filters and
 * sorting are all driven from.
 *
 * Why a catalogue. The first version of this module (a site-scoped mu-plugin
 * on saltcitysports, 2026-09-20) hardcoded eleven columns and five filters,
 * and three of those columns were one partner's data-entry convention: their
 * admins type the event dates into LeagueApps' Sponsor field, the game count
 * into Season and the month into Experience Level. Another partner's Sponsor
 * field holds a sponsor. A fleet module cannot ship that mapping, so every
 * value the table can show is declared once here with where it comes from,
 * and the builder only ever picks from this list. Adding a column or filter
 * is a new entry, not new code.
 *
 * Dates and months are DERIVED from the API's own startTime / endTime rather
 * than read from typed text. On the partner that motivated this, 25 of 226
 * typed date ranges and 10 of 219 typed months disagreed with the program's
 * real dates (typos like 10/14/26, a tournament advertised to 11/06 that ends
 * 10/14, "April" on a program that starts in June). The typed fields stay
 * available through the module's field-mapping override for a partner who
 * insists on them.
 *
 * Credentials live ONCE per site in ds_toolkit_settings['leagueapps_sites']
 * (Settings > DS Toolkit > LeagueApps), never in a module instance, so a key
 * rotation is one edit rather than one per page, and no key ever sits in a
 * page layout or reaches the browser. The fetch is server-side.
 *
 * @package ds-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) exit;
require_once __DIR__ . '/class-ds-data-client.php';
require_once __DIR__ . '/class-ds-program-plans.php';

class DS_Programs_Data {

	/** Fresh-cache lifetime. */
	const TTL = 10 * MINUTE_IN_SECONDS;

	/** Stale fallback lifetime: what is served when the API is unreachable. */
	const STALE_TTL = 7 * DAY_IN_SECONDS;

	/**
	 * How long one request may hold the refetch lock. Long enough for a slow
	 * fetch of several sites, short enough that a request that dies mid-fetch
	 * cannot block refreshes for long.
	 */
	const LOCK_TTL = 30;

	/**
	 * After a fetch fails outright, how long to serve the stale copy before
	 * trying LeagueApps again. Raised to a 429's Retry-After when one is sent,
	 * capped at FAIL_TTL_MAX. Without this every page view during an outage
	 * is a fresh round of requests against an API that is already struggling.
	 */
	const FAIL_TTL     = 2 * MINUTE_IN_SECONDS;
	const FAIL_TTL_MAX = 10 * MINUTE_IN_SECONDS;

	/** Per-request HTTP timeout. */
	const TIMEOUT = 8;

	/**
	 * Serve-then-refresh (2026-11 audit). When the 10-minute copy runs out, a visitor is shown the last
	 * good copy at once and ONE background job (WP-Cron, REFRESH_HOOK) asks LeagueApps, the way the Calendar
	 * and Table blocks already work. Before this the visitor who arrived at that moment waited for the
	 * fetch: up to about 25 s per LeagueApps site in the worst case.
	 *
	 * Two limits keep that from ever meaning "old data forever":
	 *   SERVE_MAX_AGE  a copy older than this is not shown unchecked: that visitor waits for a fetch, as before.
	 *   QUEUE_GRACE    a queued refresh that has not run after this long means WP-Cron is not delivering on
	 *                  this site, so the next visitor's request fetches, as before.
	 */
	const REFRESH_HOOK  = 'ds_programs_refresh';
	const SERVE_MAX_AGE = 60 * MINUTE_IN_SECONDS;
	const QUEUE_GRACE   = 2 * MINUTE_IN_SECONDS;

	/**
	 * The last good copy: option ds_programs_good_<md5>, not autoloaded. It was a 7-day transient
	 * (<key>_stale), which an object cache may drop whenever it needs room: the copy that exists for the day
	 * LeagueApps is down has to be the one thing that is not evictable. Still ignored once older than STALE_TTL.
	 */
	const GOOD_PREFIX = 'ds_programs_good_';

	/**
	 * Fetch ledger. A meter, not a throttle: the cache above is what bounds
	 * the traffic, this records what the site actually sent so the number
	 * per site can be read off the settings tab instead of assumed. One
	 * non-autoloaded option holding the last LEDGER_MAX fetches (newest
	 * first) plus per-hour counters for a rolling day. Not a file: a file in
	 * the plugin folder is flagged by the fleet integrity scanner, wiped by a
	 * plugin update, and unreadable from wp-admin.
	 */
	const LEDGER_OPTION = 'ds_programs_ledger';
	const LEDGER_MAX    = 50;

	/** Attempt count and last HTTP status of the most recent fetch_site() call, for the ledger. */
	private static $last_tries = 0;
	private static $last_code  = 0;

	const API_BASE = 'https://public.leagueapps.io/v1/sites/';

	/* ------------------------------------------------------------------
	 * Credentials
	 * ---------------------------------------------------------------- */

	/**
	 * Configured LeagueApps sites, from DS Toolkit settings.
	 *
	 * @return array list of array( 'site_id' => '46287', 'api_key' => '…', 'label' => 'Carrier Park' )
	 */
	public static function configured_sites() {
		$opts = get_option( 'ds_toolkit_settings', array() );
		$raw  = ( is_array( $opts ) && isset( $opts['leagueapps_sites'] ) && is_array( $opts['leagueapps_sites'] ) ) ? $opts['leagueapps_sites'] : array();
		return self::clean_sites( $raw );
	}

	/** Trim / validate site rows. Site ids are digits; keys are the public widget key (hex-ish). */
	public static function clean_sites( array $sites ) {
		$out = array();
		foreach ( $sites as $s ) {
			$s  = (array) $s;
			$id = preg_replace( '/\D+/', '', (string) ( $s['site_id'] ?? '' ) );
			$k  = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) ( $s['api_key'] ?? '' ) );
			if ( '' === $id || '' === $k ) { continue; }
			$out[ $id ] = array(
				'site_id' => $id,
				'api_key' => $k,
				'label'   => sanitize_text_field( (string) ( $s['label'] ?? '' ) ),
			);
		}
		return array_values( $out );
	}

	/* ------------------------------------------------------------------
	 * Field catalogue
	 * ---------------------------------------------------------------- */

	/**
	 * Every value the table can show or filter on.
	 *
	 * key => array(
	 *   label   default header / filter label
	 *   all     the filter's "show everything" option text
	 *   column  can be a column
	 *   filter  can be a filter
	 *   sort    how filter options order: month | age | day | num | natural
	 *   multi   filter matches if the row's comma list CONTAINS the option (days)
	 *   align   default column alignment
	 * )
	 * Values themselves are produced by normalize(); the raw API field each
	 * one reads is documented there.
	 */
	public static function catalog() {
		static $c = null;
		if ( $c ) { return $c; }
		$t = 'ds-toolkit';
		$c = array(
			'program'     => array( 'label' => __( 'Program', $t ),            'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural' ),
			'ageGroup'    => array( 'label' => __( 'Age Group', $t ), 'builder' => __( 'Age Group / Sub Program', $t ),          'all' => __( 'All Age Groups', $t ),    'column' => true,  'filter' => true,  'sort' => 'age' ),
			'dateRange'   => array( 'label' => __( 'Dates', $t ),              'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'nowrap' => true ),
			'startDate'   => array( 'label' => __( 'Start Date', $t ),         'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'nowrap' => true ),
			'endDate'     => array( 'label' => __( 'End Date', $t ),           'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'nowrap' => true ),
			'month'       => array( 'label' => __( 'Month', $t ),              'all' => __( 'All Months', $t ),        'column' => true,  'filter' => true,  'sort' => 'month' ),
			'sport'       => array( 'label' => __( 'Sport', $t ),              'all' => __( 'All Sports', $t ),        'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'gender'      => array( 'label' => __( 'Gender', $t ),             'all' => __( 'All Genders', $t ),       'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'type'        => array( 'label' => __( 'Type', $t ),               'all' => __( 'Tournaments & Leagues', $t ), 'column' => true, 'filter' => true, 'sort' => 'natural' ),
			'mode'        => array( 'label' => __( 'Youth / Adult', $t ),      'all' => __( 'Youth & Adult', $t ),     'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'status'      => array( 'label' => __( 'Registration', $t ),       'all' => __( 'Any Status', $t ),        'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'state'       => array( 'label' => __( 'Season Status', $t ),      'all' => __( 'Upcoming & In Season', $t ), 'column' => true, 'filter' => true, 'sort' => 'natural' ),
			'days'        => array( 'label' => __( 'Days', $t ),               'all' => __( 'Any Day', $t ),           'column' => true,  'filter' => true,  'sort' => 'day', 'multi' => true ),
			'location'    => array( 'label' => __( 'Location', $t ),           'all' => __( 'All Locations', $t ),     'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'city'        => array( 'label' => __( 'City', $t ),               'all' => __( 'All Cities', $t ),        'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'season'      => array( 'label' => __( 'Season', $t ),             'all' => __( 'All Seasons', $t ),       'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'level'       => array( 'label' => __( 'Level', $t ),              'all' => __( 'All Levels', $t ),        'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'format'      => array( 'label' => __( 'Format', $t ),             'all' => __( 'All Formats', $t ),       'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'sponsor'     => array( 'label' => __( 'Sponsor', $t ),            'all' => __( 'All Sponsors', $t ),      'column' => true,  'filter' => true,  'sort' => 'natural' ),
			'price'       => array( 'label' => __( 'Price', $t ),              'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'right', 'nowrap' => true ),
			'spots'       => array( 'label' => __( 'Spots Left', $t ),         'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'register'    => array( 'label' => __( 'Register Button', $t ),    'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'right' ),
			// 1.24.0: the rest of the columns LeagueApps' own widget offered (its Columns tab), so a partner moving
			// off the hosted widget keeps every column they used. Core 5 Flag Football's widget showed Registration
			// End Date, which the module had no column for.
			'regEnd'          => array( 'label' => __( 'Registration End Date', $t ), 'all' => '',                       'column' => true,  'filter' => false, 'sort' => 'natural', 'nowrap' => true ),
			'time'            => array( 'label' => __( 'Time', $t ),               'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural' ),
			// As a filter: one option per age, matched against each program's age limits, as the hosted widget's Age
			// filter does ("7" lists a 6-11 class). The column keeps showing the range.
			'age'             => array( 'label' => __( 'Age', $t ),                'all' => __( 'All Ages', $t ),          'column' => true,  'filter' => true,  'sort' => 'natural', 'nowrap' => true, 'multi' => true ),
			'playerSpots'     => array( 'label' => __( 'Player Spots Left', $t ),  'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'freeAgentSpots'  => array( 'label' => __( 'Free Agent Spots Left', $t ), 'all' => '',                         'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'teamSpots'       => array( 'label' => __( 'Team Spots Left', $t ),    'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'maxPlayers'      => array( 'label' => __( 'Max Players', $t ),        'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'maxFreeAgents'   => array( 'label' => __( 'Max Free Agents', $t ),    'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'maxTeams'        => array( 'label' => __( 'Max Teams', $t ),          'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'center', 'nowrap' => true ),
			'teamPrice'       => array( 'label' => __( 'Team Price', $t ),         'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'right', 'nowrap' => true ),
			'teamPlayerPrice' => array( 'label' => __( 'Team Player Price', $t ),  'all' => '',                            'column' => true,  'filter' => false, 'sort' => 'natural', 'align' => 'right', 'nowrap' => true ),
			'code'            => array( 'label' => __( 'Program Code', $t ),       'all' => __( 'All Program Codes', $t ),    'column' => true,  'filter' => true, 'sort' => 'natural' ),
			'site'            => array( 'label' => __( 'Site', $t ),               'all' => __( 'All Sites', $t ),         'column' => true,  'filter' => true,  'sort' => 'natural' ),
			// 1.26.0: the hosted widget's last two filters. Filters only: neither is a value a row would show.
			'programState'    => array( 'label' => __( 'Program State', $t ),      'all' => __( 'All Program States', $t ),  'column' => false, 'filter' => true, 'sort' => 'natural', 'multi' => true ),
			'regType'         => array( 'label' => __( 'Registration Type', $t ),  'all' => __( 'All Registration Types', $t ), 'column' => false, 'filter' => true, 'sort' => 'natural', 'multi' => true ),
		);
		return $c;
	}

	/** Catalogue keys usable as columns (key => label). */
	public static function column_options() {
		$out = array();
		foreach ( self::catalog() as $k => $f ) { if ( ! empty( $f['column'] ) ) { $out[ $k ] = $f['builder'] ?? $f['label']; } }
		return $out;
	}

	/** Catalogue keys usable as filters (key => label). */
	public static function filter_options() {
		$out = array();
		foreach ( self::catalog() as $k => $f ) { if ( ! empty( $f['filter'] ) ) { $out[ $k ] = $f['builder'] ?? $f['label']; } }
		return $out;
	}

	/**
	 * Raw LeagueApps fields an editor may map onto a catalogue key, for the
	 * partners whose admins type meaning into a field LeagueApps meant for
	 * something else. Key => label shown in the builder.
	 */
	public static function raw_field_options() {
		$t = 'ds-toolkit';
		return array(
			'sponsor'         => __( 'Sponsor field', $t ),
			'season'          => __( 'Season field', $t ),
			'experienceLevel' => __( 'Experience Level field', $t ),
			'leagueFormat'    => __( 'League Format field', $t ),
			'name'            => __( 'Program name', $t ),
			'host'            => __( 'Host field', $t ),
			'scheduleDays'    => __( 'Schedule Days field', $t ),
			'description'     => __( 'Description (text only)', $t ),
		);
	}

	/* ------------------------------------------------------------------
	 * Feed
	 * ---------------------------------------------------------------- */

	/**
	 * Normalised programs for a set of sites.
	 *
	 * @param array $sites        Rows from configured_sites() (or a subset).
	 * @param array $overrides    catalogue key => raw field name (field mapping).
	 * @param array $format       array( 'date' => 'numeric|short|long' )
	 * @param string $grouping    How a main program with sub-programs is listed:
	 *                            'children' (one row per sub-program, the default and
	 *                            the only behaviour before 1.10.17), 'master' (one row
	 *                            for the main program, its sub-programs folded into it),
	 *                            'both' (the main program's row, then its sub-programs).
	 * @return array{programs:array,stale:bool,errors:array,fetched:int}
	 */
	public static function get( array $sites, array $overrides = array(), array $format = array(), $grouping = 'children' ) {
		$sites = self::clean_sites( $sites );
		if ( empty( $sites ) ) {
			return array( 'programs' => array(), 'stale' => false, 'errors' => array( __( 'No LeagueApps site is configured. Add one under Settings > DS Toolkit > LeagueApps.', 'ds-toolkit' ) ), 'fetched' => 0 );
		}

		$raw = self::raw_feed( $sites );
		if ( false === get_transient( 'ds_programs_seasons' ) ) {
			self::remember_values( $raw['rows'] ); // a copy cached before 1.10.40 teaches the builder pickers at once
		}
		// Recurring billing prices are not in the feed: what is known of them is added here, per program.
		$with     = DS_Program_Plans::attach( $raw['rows'], wp_list_pluck( $sites, 'site_id' ) );
		$programs = self::build_rows( $with, $overrides, $format, $grouping );
		return array( 'programs' => $programs, 'stale' => $raw['stale'], 'errors' => $raw['errors'], 'fetched' => $raw['fetched'], 'unavailable' => ! empty( $raw['unavailable'] ) );
	}

	/**
	 * The raw programs for these sites, through the same cache, lock, back-off and
	 * ledger as the table. The LeagueApps Calendar module reads its program list
	 * here, so a page with both modules costs LeagueApps one listing call, not two.
	 *
	 * $current = true is for a caller that is itself a refresh (the Calendar rebuilding its merged copy): it
	 * gets the current list, fetched now if the 10-minute copy ran out, never "the last copy while a job runs".
	 *
	 * @return array( 'rows' => raw program arrays with _site/_label, 'stale', 'errors', 'fetched' )
	 */
	public static function raw( array $sites, $current = false ) {
		$sites = self::clean_sites( $sites );
		if ( empty( $sites ) ) {
			return array( 'rows' => array(), 'stale' => false, 'errors' => array(), 'fetched' => 0 );
		}
		return self::raw_feed( $sites, (bool) $current );
	}

	/** Add another LeagueApps request batch (the Calendar's schedules) to the shared fetch ledger. */
	public static function log_fetch( array $e ) {
		self::record( array_merge( array( 'site' => '', 'ok' => true, 'code' => 200, 'tries' => 1, 'ms' => 0, 'rows' => 0, 'err' => '', 'why' => '' ), $e ) );
	}

	/**
	 * The raw merged feed, cached. Kept raw (not normalised) so a change to the
	 * module's field mapping or date format never needs a refetch.
	 */
	private static function raw_feed( array $sites, $current = false ) {
		$key      = self::cache_key( $sites );
		$lock_key = $key . '_lock';

		$hit = get_transient( $key );
		if ( is_array( $hit ) && isset( $hit['rows'] ) ) {
			if ( empty( $hit['failed'] ) ) {
				return array( 'rows' => $hit['rows'], 'stale' => false, 'errors' => array(), 'fetched' => (int) ( $hit['fetched'] ?? 0 ) );
			}
			// The last fetch failed outright and its back-off has not expired.
			// Serve the stale copy and do not touch the API.
			return self::serve_stale( $key, (array) ( $hit['errors'] ?? array() ) );
		}

		// The fresh copy ran out. Show the last good one now and let one background job refresh it. Not after
		// a manual refresh or a settings save (the person asked to see new data), and not when there is no copy.
		$good = self::good( $key );
		if ( ! $current && $good && false === get_transient( 'ds_programs_flushed' ) && self::refresh_in_background( $key, $sites, (int) ( $good['fetched'] ?? 0 ) ) ) {
			return array( 'rows' => $good['rows'], 'stale' => false, 'errors' => array(), 'fetched' => (int) ( $good['fetched'] ?? 0 ), 'refreshing' => true );
		}

		// Cache miss. Exactly one request refetches; every other request that
		// lands in the same moment serves the stale copy instead of also calling
		// LeagueApps. Without this, a burst of traffic at the instant the cache
		// expires (a bot, a newsletter, a share) becomes that many identical
		// requests to their API.
		if ( ! self::lock( $lock_key ) ) {
			// Another request is fetching. If a stale copy exists, serve it NOW: a
			// request that sleeps here holds a PHP worker, and a burst at the moment
			// the cache expires would exhaust the worker pool while LeagueApps was
			// being protected. Only a first-ever load with nothing cached waits.
			if ( $good ) {
				return self::serve_stale( $key, array() );
			}
			for ( $i = 0; $i < 6; $i++ ) {
				usleep( 250000 );
				$hit = get_transient( $key );
				if ( is_array( $hit ) && isset( $hit['rows'] ) && empty( $hit['failed'] ) ) {
					return array( 'rows' => $hit['rows'], 'stale' => false, 'errors' => array(), 'fetched' => (int) ( $hit['fetched'] ?? 0 ) );
				}
			}
			return self::serve_stale( $key, array( __( 'feed refresh in progress', 'ds-toolkit' ) ) );
		}

		return self::refetch( $sites, $key, self::fetch_reason( $key ) );
	}

	/** The cache key of a site set: the same sites in the same order always share one copy. */
	private static function cache_key( array $sites ) {
		return 'ds_programs_' . md5( wp_json_encode( wp_list_pluck( $sites, 'site_id' ) ) );
	}

	/** The last good copy of a site set, or null when there is none or it is older than STALE_TTL. */
	private static function good( $key ) {
		$g = DS_Data_Client::kept( self::GOOD_PREFIX . substr( $key, 12 ) );
		if ( ! is_array( $g ) || empty( $g['rows'] ) ) {
			$g = get_transient( $key . '_stale' ); // a copy written before the 2026-11 audit
		}
		if ( ! is_array( $g ) || empty( $g['rows'] ) || ! is_array( $g['rows'] ) ) {
			return null;
		}
		return ( time() - (int) ( $g['fetched'] ?? 0 ) > self::STALE_TTL ) ? null : $g;
	}

	/**
	 * Queue the one background refresh of this site set. False when the copy must not be shown unchecked
	 * (too old), when WP-Cron cannot be used, or when an earlier queued refresh never ran: the caller then
	 * fetches inside the request, which is what every expiry did before.
	 */
	private static function refresh_in_background( $key, array $sites, $fetched ) {
		if ( ! function_exists( 'wp_schedule_single_event' ) || ! function_exists( 'wp_next_scheduled' ) ) {
			return false;
		}
		$now = time();
		if ( $now - $fetched > self::SERVE_MAX_AGE ) {
			return false;
		}
		$queued = (int) get_transient( $key . '_queued' );
		if ( $queued && $now - $queued > self::QUEUE_GRACE ) {
			return false;
		}
		$ids = array_values( array_map( 'strval', wp_list_pluck( $sites, 'site_id' ) ) );
		if ( ! wp_next_scheduled( self::REFRESH_HOOK, array( $ids ) ) ) {
			wp_schedule_single_event( $now, self::REFRESH_HOOK, array( $ids ) );
		}
		if ( ! $queued ) {
			set_transient( $key . '_queued', $now, 60 * MINUTE_IN_SECONDS );
		}
		return true;
	}

	/** Features that read the feed call this once, so the background refresh has a handler in the cron request. */
	public static function hooks() {
		if ( ! has_action( self::REFRESH_HOOK, array( __CLASS__, 'refresh' ) ) ) {
			add_action( self::REFRESH_HOOK, array( __CLASS__, 'refresh' ) );
			add_action( DS_Program_Plans::HOOK, array( 'DS_Program_Plans', 'run' ) );
		}
	}

	/** The program list this site already holds for these LeagueApps sites, fresh or last good. Never asks LeagueApps. */
	public static function kept_rows( array $ids ) {
		$by = array();
		foreach ( self::configured_sites() as $s ) { $by[ (string) $s['site_id'] ] = $s; }
		$sites = array();
		foreach ( $ids as $id ) {
			if ( ! isset( $by[ (string) $id ] ) ) { return array(); } // removed from the settings since
			$sites[] = $by[ (string) $id ];
		}
		$key = self::cache_key( $sites );
		$hit = get_transient( $key );
		$hit = ( is_array( $hit ) && ! empty( $hit['rows'] ) ) ? $hit : self::good( $key );
		return $hit ? $hit['rows'] : array();
	}

	/**
	 * WP-Cron handler: refresh one site set, named by its site ids only (a key never sits in the cron table).
	 * Does nothing when a fresh copy already exists, when the last fetch failed and is backing off, when
	 * another request is fetching, or when a site was removed from the settings since it was queued.
	 */
	public static function refresh( $ids ) {
		$by = array();
		foreach ( self::configured_sites() as $s ) {
			$by[ (string) $s['site_id'] ] = $s;
		}
		$sites = array();
		foreach ( (array) $ids as $id ) {
			if ( isset( $by[ (string) $id ] ) ) {
				$sites[] = $by[ (string) $id ];
			}
		}
		$sites = self::clean_sites( $sites );
		if ( ! $sites || count( $sites ) !== count( (array) $ids ) ) {
			return;
		}
		$key = self::cache_key( $sites );
		$hit = get_transient( $key );
		if ( is_array( $hit ) && isset( $hit['rows'] ) ) {
			delete_transient( $key . '_queued' );
			return;
		}
		if ( ! self::lock( $key . '_lock' ) ) {
			return;
		}
		self::refetch( $sites, $key, 'refresh' );
	}

	/** Ask LeagueApps for every site of the set and store the answer. The caller holds the refetch lock. */
	private static function refetch( array $sites, $key, $why ) {
		$lock_key    = $key . '_lock';
		$rows        = array();
		$errors      = array();
		$retry_after = 0;

		foreach ( $sites as $site ) {
			// Re-arm per site: one site's worst case (3 attempts x TIMEOUT + back-off)
			// fits inside LOCK_TTL; several sites in a row would not.
			set_transient( $lock_key, time(), self::LOCK_TTL );
			$t0  = microtime( true );
			$res = self::fetch_site( $site['site_id'], $site['api_key'] );
			$ms  = (int) round( ( microtime( true ) - $t0 ) * 1000 );
			if ( is_wp_error( $res ) ) {
				self::record( array( 'site' => $site['site_id'], 'ok' => false, 'code' => self::$last_code, 'tries' => self::$last_tries, 'ms' => $ms, 'rows' => 0, 'err' => $res->get_error_message(), 'why' => $why ) );
				// One site failing must not take the others down with it.
				$errors[] = sprintf( 'site %s: %s', $site['site_id'], $res->get_error_message() );
				$data     = $res->get_error_data();
				if ( is_array( $data ) && ! empty( $data['retry_after'] ) ) {
					$retry_after = max( $retry_after, (int) $data['retry_after'] );
				}
				continue;
			}
			self::record( array( 'site' => $site['site_id'], 'ok' => true, 'code' => 200, 'tries' => self::$last_tries, 'ms' => $ms, 'rows' => count( $res ), 'err' => '', 'why' => $why ) );
			foreach ( $res as $row ) {
				if ( is_array( $row ) ) {
					$row['_site']  = $site['site_id'];
					$row['_label'] = $site['label'];
					$rows[]        = $row;
				}
			}
		}

		if ( empty( $rows ) ) {
			// Total failure. Remember it, so the next page view serves the stale
			// copy instead of retrying LeagueApps, which is exactly when it can
			// least afford the traffic. A 429's Retry-After lengthens the wait.
			$backoff = self::FAIL_TTL;
			if ( $retry_after > 0 ) {
				$backoff = min( max( $retry_after, self::FAIL_TTL ), self::FAIL_TTL_MAX );
			}
			set_transient( $key, array( 'rows' => array(), 'fetched' => 0, 'failed' => true, 'errors' => $errors ), $backoff );
			self::remember_key( $key );
			delete_transient( $lock_key );
			delete_transient( $key . '_queued' );
			return self::serve_stale( $key, $errors );
		}

		$pack = array( 'rows' => $rows, 'fetched' => time() );
		// A partial result is served but not cached as the good copy for long,
		// so the next request retries the site that failed.
		set_transient( $key, $pack, $errors ? MINUTE_IN_SECONDS : self::TTL );
		DS_Data_Client::keep( self::GOOD_PREFIX . substr( $key, 12 ), $pack );
		delete_transient( $key . '_stale' ); // the pre-audit home of the last good copy
		delete_transient( $key . '_queued' );
		self::remember_key( $key );
		self::remember_sports( $rows );
		self::remember_values( $rows );
		delete_transient( $lock_key );

		return array( 'rows' => $rows, 'stale' => false, 'errors' => $errors, 'fetched' => $pack['fetched'] );
	}

	/**
	 * The last good copy (up to 7 days old), or an empty result carrying the errors. With errors and no
	 * copy the result says `unavailable`: LeagueApps could not be reached and there is nothing to show, which
	 * is not the same as a club with no open programs, and a block must not tell visitors that it is.
	 */
	private static function serve_stale( $key, array $errors ) {
		$stale = self::good( $key );
		if ( $stale ) {
			return array( 'rows' => $stale['rows'], 'stale' => true, 'errors' => $errors, 'fetched' => (int) ( $stale['fetched'] ?? 0 ) );
		}
		return array( 'rows' => array(), 'stale' => false, 'errors' => $errors, 'fetched' => 0, 'unavailable' => ! empty( $errors ) );
	}

	/**
	 * Best-effort mutex around a refetch. A transient, not an option, so it
	 * expires on its own if the fetching request dies. Not perfectly atomic on
	 * a database-backed cache, so two requests in the same millisecond can both
	 * refetch; that bounds a burst to a couple of API calls instead of one per
	 * visitor, which is the point.
	 */
	private static function lock( $lock_key ) {
		if ( false !== get_transient( $lock_key ) ) { return false; }
		set_transient( $lock_key, time(), self::LOCK_TTL );
		return true;
	}

	/**
	 * One site, with its private programs included so public_rows() can tell
	 * which main programs the partner hid (a private main program is simply
	 * missing from the plain feed, while its public sub-programs are not). If
	 * LeagueApps ever refuses the parameter (400), the plain feed is fetched
	 * instead: the module then behaves exactly as before 1.17.4.
	 */
	private static function fetch_site( $site_id, $api_key ) {
		$res = self::fetch_url( self::API_BASE . rawurlencode( $site_id ) . '/programs/current?includePrivate=true&x-api-key=' . rawurlencode( $api_key ) );
		if ( is_wp_error( $res ) && 400 === self::$last_code ) {
			$tries = self::$last_tries;
			$res   = self::fetch_url( self::API_BASE . rawurlencode( $site_id ) . '/programs/current?x-api-key=' . rawurlencode( $api_key ) );
			self::$last_tries += $tries;
		}
		return is_wp_error( $res ) ? $res : self::public_rows( $res );
	}

	/**
	 * Only what LeagueApps shows the public: a program whose "visible to the
	 * public" box is unticked is dropped, and so is every sub-program of a main
	 * program that is (District Soccer, 2026-11-09: unticking "2027 Winter - 7s"
	 * hid the league but every division under it kept listing, because each
	 * division carries its own Public flag). A sub-program whose main program
	 * is absent from the feed for any other reason still lists as itself.
	 * Runs before anything is cached, so no module ever sees a private row.
	 */
	public static function public_rows( array $rows ) {
		$hidden = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$vis = (string) ( $row['visibility'] ?? '' );
			if ( ( $vis && 0 !== strcasecmp( $vis, 'Public' ) ) || ! empty( $row['deleted'] ) ) {
				$hidden[ (int) ( $row['programId'] ?? 0 ) ] = true;
			}
		}
		unset( $hidden[0] );
		$out = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$pid = (int) ( $row['programId'] ?? 0 );
			$mid = (int) ( $row['masterProgramId'] ?? 0 );
			if ( isset( $hidden[ $pid ] ) || ( $mid && isset( $hidden[ $mid ] ) ) ) { continue; }
			$out[] = $row;
		}
		return $out;
	}

	/**
	 * One request. Only `/programs/current` exists; the API has no server-side
	 * filtering. Retries are for connection-level failures and a garbled body
	 * only. Any HTTP error is returned at once: a 429 or a 5xx means LeagueApps
	 * is struggling, and retrying into that is the one thing a well-behaved
	 * client must not do.
	 */
	private static function fetch_url( $url ) {
		// The shared client decides what is worth retrying (a failure on our side of the wire only) and reads
		// Retry-After; this class keeps its own wording for what went wrong.
		$r = DS_Data_Client::get_json( $url, array( 'timeout' => self::TIMEOUT, 'attempts' => 3, 'agent' => 'programs' ) );
		self::$last_tries = (int) $r['tries'];
		self::$last_code  = (int) $r['code'];
		if ( $r['ok'] ) {
			return $r['json'];
		}
		switch ( $r['kind'] ) {
			case 'key':
				return new WP_Error( 'ds_programs_key', __( 'LeagueApps rejected the API key (403)', 'ds-toolkit' ) );
			case 'missing':
				return new WP_Error( 'ds_programs_site', __( 'site not found for this key (404)', 'ds-toolkit' ) );
			case 'throttled':
				// Throttled: Retry-After goes up so the back-off honours it.
				return new WP_Error( 'ds_programs_throttled', __( 'LeagueApps is rate limiting requests (429)', 'ds-toolkit' ), array( 'retry_after' => (int) $r['retry_after'] ) );
			case 'http':
				return new WP_Error( 'ds_programs_http', 'HTTP ' . $r['code'] );
			case 'json':
				return new WP_Error( 'ds_programs_json', 'malformed JSON' );
		}
		return ( $r['wp_error'] instanceof WP_Error ) ? $r['wp_error'] : new WP_Error( 'ds_programs_unknown', 'unknown error' );
	}

	/* ------------------------------------------------------------------
	 * Normalisation
	 * ---------------------------------------------------------------- */

	/**
	 * Raw API rows -> table rows.
	 *
	 * LeagueApps models a tournament as a MASTER program with one CHILD per
	 * age group, and a clinic or camp series the same way with one child per
	 * session. The API does not populate masterProgramName, so the join is
	 * done here on masterProgramId.
	 *
	 * $grouping decides what a master with children becomes:
	 *   children  one row per child; "Program" is the master's name and "Age
	 *             Group" the child's own name. The master is a heading, never
	 *             a row. The only behaviour before 1.10.17.
	 *   master    one row for the master itself, its children folded in. This
	 *             is what a partner needs when LeagueApps puts the registration
	 *             on the main program (a clinic series where the session is
	 *             picked at checkout, a college camp whose children are add-ons).
	 *   both      the master's row and then its children.
	 * A child whose master is not in the feed is a standalone row whatever the
	 * mode, because there is no master row to stand in for it. The children of
	 * a private master never get here: public_rows() drops them at fetch time.
	 */
	private static function build_rows( array $raw, array $overrides, array $format, $grouping = 'children' ) {
		$grouping  = in_array( $grouping, array( 'master', 'both' ), true ) ? $grouping : 'children';
		$masters   = array();
		$children  = array();

		foreach ( $raw as $row ) {
			$pid = (int) ( $row['programId'] ?? 0 );
			if ( ! empty( $row['isMaster'] ) && $pid ) { $masters[ $pid ] = $row; }
			$mid = (int) ( $row['masterProgramId'] ?? 0 );
			if ( $mid && $pid !== $mid ) { $children[ $mid ][] = $row; }
		}

		$rows = array();
		foreach ( $raw as $row ) {
			$pid = (int) ( $row['programId'] ?? 0 );
			$mid = (int) ( $row['masterProgramId'] ?? 0 );
			if ( ! empty( $children[ $pid ] ) ) {
				// A master with children.
				if ( 'children' === $grouping ) { continue; }
				$p = self::normalize( $row, $masters, $overrides, $format, $children[ $pid ] );
			} elseif ( 'master' === $grouping && $mid && $mid !== $pid && isset( $masters[ $mid ] ) && ! empty( $children[ $mid ] ) ) {
				// A child folded into its master's row.
				continue;
			} else {
				$p = self::normalize( $row, $masters, $overrides, $format );
				// Listed under its master's own row: the table nests it and the
				// front end sorts, filters and pages the two as one group.
				if ( $p && 'both' === $grouping && $mid && $mid !== $pid && isset( $masters[ $mid ] ) && ! empty( $children[ $mid ] ) ) { $p['parentId'] = $mid; }
			}
			if ( $p ) { $rows[] = $p; }
		}
		return $rows;
	}

	/**
	 * One raw program -> the flat shape the table renders.
	 *
	 * @param array $children Set only when $row is a master being listed as its
	 *                        own row: its raw children, for the values LeagueApps
	 *                        keeps on the children (the fee) rather than the master.
	 */
	private static function normalize( $row, array $masters, array $overrides, array $format, array $children = array() ) {
		if ( ! is_array( $row ) ) { return null; }

		$visibility = (string) ( $row['visibility'] ?? '' );
		if ( $visibility && 0 !== strcasecmp( $visibility, 'Public' ) ) { return null; }
		if ( ! empty( $row['deleted'] ) ) { return null; }

		$mid    = (int) ( $row['masterProgramId'] ?? 0 );
		$pid    = (int) ( $row['programId'] ?? 0 );
		$master = ( $mid && isset( $masters[ $mid ] ) && $mid !== $pid ) ? $masters[ $mid ] : null;

		// A value on the child wins; blank falls through to the master.
		$inherit = function ( $field ) use ( $row, $master ) {
			$v = trim( (string) ( $row[ $field ] ?? '' ) );
			if ( '' !== $v ) { return $v; }
			return $master ? trim( (string) ( $master[ $field ] ?? '' ) ) : '';
		};

		// A number from the row, then its main program (null when LeagueApps sent none).
		$num = function ( $field ) use ( $row, $master ) {
			$v = $row[ $field ] ?? ( $master[ $field ] ?? null );
			return is_numeric( $v ) ? (float) $v : null;
		};
		$count = function ( $field ) use ( $num ) {
			$v = $num( $field );
			return null === $v ? '' : (string) max( 0, (int) $v );
		};
		$reg_end_ms = $num( 'endRegistrationTime' );
		$reg_end    = $reg_end_ms ? (int) floor( $reg_end_ms / 1000 ) : 0;

		$own_name = trim( (string) ( $row['name'] ?? '' ) );
		$start    = (int) ( $row['startTime'] ?? ( $master['startTime'] ?? 0 ) );
		$end      = (int) ( $row['endTime'] ?? ( $master['endTime'] ?? 0 ) );
		$start_s  = $start ? (int) floor( $start / 1000 ) : 0;
		$end_s    = $end ? (int) floor( $end / 1000 ) : 0;

		// Adult programs are men's and women's: until 1.19.2 every MALE program read "Boys", so an adult
		// league site showed Boys / Girls (districtsoccer.org: 35 of its 87 adult rows). The mode is the
		// program's own, or its main program's when blank, like every other field.
		$adult      = ( 'ADULT' === strtoupper( $inherit( 'mode' ) ) );
		$gender_map = array(
			'MALE'   => $adult ? __( 'Men', 'ds-toolkit' ) : __( 'Boys', 'ds-toolkit' ),
			'FEMALE' => $adult ? __( 'Women', 'ds-toolkit' ) : __( 'Girls', 'ds-toolkit' ),
			'ANY'    => __( 'Coed', 'ds-toolkit' ),
		);
		// The row's own Gender (a sub-program left blank takes its main program's, like every
		// other field). For the Programs tab scope a row also carries every Gender it covers: a
		// main program listed with its sub-programs covers each sub-program's, so a tournament
		// stored as ANY with girls and boys divisions still lists on a girls page.
		$gender_raw = $children ? self::group_gender( $row, $children ) : self::gender_code( $inherit( 'gender' ) );
		$genders    = array( $gender_raw );
		if ( $children ) {
			$genders = array();
			$own_g   = self::gender_code( $row['gender'] ?? '' );
			foreach ( $children as $c ) {
				$g         = self::gender_code( is_array( $c ) ? ( $c['gender'] ?? '' ) : '' );
				$genders[] = '' !== $g ? $g : $own_g;
			}
		}
		$type_map   = array( 'TOURNAMENT' => __( 'Tournament', 'ds-toolkit' ), 'LEAGUE' => __( 'League', 'ds-toolkit' ), 'CLASS' => __( 'Class', 'ds-toolkit' ), 'CAMP' => __( 'Camp', 'ds-toolkit' ), 'CLINIC' => __( 'Clinic', 'ds-toolkit' ), 'EVENT' => __( 'Event', 'ds-toolkit' ), 'CLUBTEAM' => __( 'Club Team', 'ds-toolkit' ) );
		$mode_map   = array( 'YOUTH' => __( 'Youth', 'ds-toolkit' ), 'ADULT' => __( 'Adult', 'ds-toolkit' ) );
		$state_map  = array( 'UPCOMING' => __( 'Upcoming', 'ds-toolkit' ), 'LIVE' => __( 'In Season', 'ds-toolkit' ), 'ARCHIVED' => __( 'Past', 'ds-toolkit' ) );
		// Every registrationStatus code LeagueApps' own listing widget (widgets.leagueapps.com) knows,
		// in its wording. LIMITED and ONLY_TEAM_PLAYERS_AND_FA were missing until 1.19.1 and showed a
		// blank status: 67 of 121 programs on districtsoccer.org the day its winter leagues opened.
		$stat_map   = array(
			'OPEN'                     => __( 'Open', 'ds-toolkit' ),
			'OPENS_SOON'               => __( 'Opens Soon', 'ds-toolkit' ),
			'LIMITED'                  => __( 'Limited Spots', 'ds-toolkit' ),
			'SOLD_OUT'                 => __( 'Sold Out', 'ds-toolkit' ),
			'CLOSED'                   => __( 'Closed', 'ds-toolkit' ),
			'WAITLIST'                 => __( 'Accepting Waitlist', 'ds-toolkit' ),
			'ONLY_FREE_AGENTS'         => __( 'Accepting Free Agents Only', 'ds-toolkit' ),
			'ONLY_MALE_FREE_AGENTS'    => __( 'Accepting Male Free Agents Only', 'ds-toolkit' ),
			'ONLY_FEMALE_FREE_AGENTS'  => __( 'Accepting Female Free Agents Only', 'ds-toolkit' ),
			'ONLY_TEAM_CAPTAINS'       => __( 'Accepting Team Captains Only', 'ds-toolkit' ),
			'ONLY_TEAM_PLAYERS'        => __( 'Accepting Team Players Only', 'ds-toolkit' ),
			// LeagueApps words it "Accepting Team and Free Agents Players Only": no new teams can
			// sign up, players can still join a team or register as a free agent.
			'ONLY_TEAM_PLAYERS_AND_FA' => __( 'Accepting Team Players and Free Agents Only', 'ds-toolkit' ),
			'CANCELED'                 => __( 'Cancelled', 'ds-toolkit' ),
		);

		$type_raw  = strtoupper( (string) ( $row['type'] ?? '' ) );
		$mode_raw  = strtoupper( (string) ( $row['mode'] ?? '' ) );
		$state_raw = strtoupper( (string) ( $row['state'] ?? '' ) );
		$stat_raw  = strtoupper( (string) ( $row['registrationStatus'] ?? '' ) );
		// LeagueApps spells it CANCELED; accept the double-L spelling too so a partner
		// who cancels a session never has it advertised as bookable.
		if ( 'CANCELLED' === $stat_raw ) { $stat_raw = 'CANCELED'; }
		// The widget's own code for a closed registration. One code, so "Hide closed" and the
		// in-season rule treat it like a derived Closed.
		if ( 'REGISTRATION_CLOSED' === $stat_raw ) { $stat_raw = 'CLOSED'; }
		$spots     = self::spots( $row );

		// registrationStatus is blank on most programs (189 of 226 on the
		// reference site). Derive what can be derived; otherwise leave blank
		// so the filter never claims something it does not know.
		if ( '' === $stat_raw ) {
			if ( '' !== $spots && 0 >= (int) $spots ) { $stat_raw = 'SOLD_OUT'; }
			elseif ( ! empty( $row['endRegistrationTime'] ) && (int) floor( $row['endRegistrationTime'] / 1000 ) < time() ) { $stat_raw = 'CLOSED'; }
			elseif ( ! empty( $row['publicRegistrationTime'] ) && (int) floor( $row['publicRegistrationTime'] / 1000 ) > time() ) { $stat_raw = 'OPENS_SOON'; }
			elseif ( ! empty( $row['registerUrlHtml'] ) ) { $stat_raw = 'OPEN'; }
		}

		$out = array(
			'programId'  => $pid,
			'siteId'     => (string) ( $row['_site'] ?? '' ),
			'siteLabel'  => (string) ( $row['_label'] ?? '' ),
			'groupKey'   => $mid ?: $pid,
			'program'    => $master ? trim( (string) ( $master['name'] ?? '' ) ) : $own_name,
			'ageGroup'   => $master ? $own_name : '',
			'startTs'    => $start_s,
			'endTs'      => $end_s,
			'dateRange'  => self::date_range( $start_s, $end_s, $format['date'] ?? 'numeric' ),
			'startDate'  => self::date_one( $start_s, $format['date'] ?? 'numeric' ),
			'endDate'    => self::date_one( $end_s, $format['date'] ?? 'numeric' ),
			'month'      => $start_s ? date_i18n( 'F', $start_s ) : '',
			'sport'      => $inherit( 'sport' ),
			// Same rule as status: a code LeagueApps adds later shows in words, never a blank cell.
			'gender'     => $gender_map[ $gender_raw ] ?? ucfirst( strtolower( str_replace( '_', ' ', $gender_raw ) ) ),
			'genders'    => array_values( array_unique( $genders ) ),
			'type'       => $type_map[ $type_raw ] ?? ucfirst( strtolower( $type_raw ) ),
			'typeRaw'    => $type_raw,
			'mode'       => $mode_map[ $mode_raw ] ?? ucfirst( strtolower( $mode_raw ) ),
			'modeRaw'    => $mode_raw,
			// A code LeagueApps adds later still shows (in its own words) rather than a blank cell.
			'status'     => $stat_map[ $stat_raw ] ?? ucfirst( strtolower( str_replace( '_', ' ', $stat_raw ) ) ),
			'statusRaw'  => $stat_raw,
			'state'      => $state_map[ $state_raw ] ?? ucfirst( strtolower( $state_raw ) ),
			'stateRaw'   => $state_raw,
			'days'       => self::days( $inherit( 'scheduleDays' ) ),
			'location'   => $inherit( 'location' ),
			'city'       => $inherit( 'locationCity' ),
			'season'     => $inherit( 'season' ),
			'level'      => $inherit( 'experienceLevel' ),
			// LeagueApps' own Season / Experience Level, kept apart from the shown values so a field
			// mapping that rewrites "season" for display never changes what the Programs tab scope matches.
			'seasonRaw'  => $inherit( 'season' ),
			'levelRaw'   => $inherit( 'experienceLevel' ),
			'format'     => $inherit( 'leagueFormat' ),
			'sponsor'    => $inherit( 'sponsor' ),
			'price'      => $children ? self::price_of_group( $row, $children ) : self::price( $row, $master ),
			// Early bird / regular / late pricing and the processing fee, as LeagueApps' own widget shows them
			// ("$219 +3% Processing Fee, Regular pricing, 4 days left"). Empty when the program has no tiers.
			'priceTiers' => $children ? array() : self::price_tiers( $row, $master ),
			'priceFee'   => self::processing_fee( $row, $master ),
			'spots'      => $spots,
			'regEndTs'        => $reg_end,
			// LeagueApps closes registration at midnight at the START of the day after the last one (Core 5:
			// 2027-01-25 00:00 for a widget that read 01/24/2027), so a midnight close shows the day before.
			'regEnd'          => self::date_one( self::reg_last_day( $reg_end ), $format['date'] ?? 'numeric' ),
			'time'            => $inherit( 'scheduleTimes' ),
			'age'             => self::age_range( $num( 'minAgeLimit' ), $num( 'maxAgeLimit' ) ),
			'ageSpans'        => self::age_spans( $row, $master, $children ),
			'playerSpots'     => $count( 'remainingPlayers' ),
			'freeAgentSpots'  => $count( 'remainingFreeAgents' ),
			'teamSpots'       => $count( 'remainingTeamCount' ),
			'maxPlayers'      => $count( 'maxPlayersCount' ),
			'maxFreeAgents'   => $count( 'maxFreeAgentsCount' ),
			'maxTeams'        => '' !== $count( 'maxTeamsCount' ) ? $count( 'maxTeamsCount' ) : $count( 'maxTeamCount' ),
			'teamPrice'       => null !== $num( 'teamFee' ) && $num( 'teamFee' ) > 0 ? self::money( $num( 'teamFee' ) ) : '',
			'teamPlayerPrice' => null !== $num( 'teamIndividualFee' ) && $num( 'teamIndividualFee' ) > 0 ? self::money( $num( 'teamIndividualFee' ) ) : '',
			// "code" in the feed; integrationCode, read until 1.26.0, is empty on every program, so the column was blank.
			'code'            => '' !== $inherit( 'code' ) ? $inherit( 'code' ) : $inherit( 'integrationCode' ),
			'programState'    => self::program_state( $state_raw, $stat_raw, $reg_end ),
			'regType'         => self::reg_type( $row, $master, $children ),
			'site'            => (string) ( $row['_label'] ?? '' ),
			'registerUrl'=> self::url( (string) ( $row['registerUrlHtml'] ?? '' ) ) ?: self::url( (string) ( $row['programUrlHtml'] ?? '' ) ),
			'programUrl' => self::url( (string) ( $row['programUrlHtml'] ?? '' ) ),
			// In-season links the hosted widget showed beside (or instead of) Sign Up.
			'scheduleUrl'  => self::url( (string) ( $row['scheduleUrlHtml'] ?? '' ) ),
			'standingsUrl' => self::url( (string) ( $row['standingsUrlHtml'] ?? '' ) ),
			'soldOut'    => ( 'SOLD_OUT' === $stat_raw ),
			'canceled'   => ( 'CANCELED' === $stat_raw ),
			'isMaster'   => ! empty( $children ),
			'children'   => count( $children ),
			'parentId'   => 0,
		);

		// Recurring billing: the fee in the feed is not what anyone pays (see DS_Program_Plans).
		$plans = $children ? null : DS_Program_Plans::offers( $row, 0 === strpos( (string) self::fee_pick( $row, $master )[0], 'team' ) ? 'team' : 'player' );
		if ( null !== $plans ) {
			$out['price']           = DS_Program_Plans::text( $plans );
			$out['priceTiers']      = array();
			$out['priceFee']        = '';
			$out['teamPrice']       = '' === $out['teamPrice'] ? '' : DS_Program_Plans::team_text( $row );
			$out['teamPlayerPrice'] = '' === $out['teamPlayerPrice'] ? '' : DS_Program_Plans::team_text( $row );
		} elseif ( $children && false !== strpos( $out['price'], ' ' ) ) {
			$out['priceFee'] = ''; // a group priced from its recurring sub-programs
		}

		// Field mapping: a partner's typed convention replaces the derived value.
		foreach ( $overrides as $target => $source ) {
			if ( ! isset( $out[ $target ] ) || ! is_string( $source ) || '' === $source ) { continue; }
			$v = $inherit( $source );
			if ( 'description' === $source ) { $v = trim( wp_strip_all_tags( $v ) ); }
			if ( 'scheduleDays' === $source ) { $v = self::days( $v ); }
			$out[ $target ] = $v;
		}
		if ( ! empty( $overrides['price'] ) ) {
			$out['priceTiers'] = array(); // a partner's own price field replaces the LeagueApps fee, tiers included
		}

		return $out;
	}

	/** `//host/path` -> `https://host/path`. */
	private static function url( $u ) {
		$u = trim( $u );
		if ( '' === $u ) { return ''; }
		if ( 0 === strpos( $u, '//' ) ) { $u = 'https:' . $u; }
		return esc_url_raw( $u );
	}

	/**
	 * Where the Register button sends people: the program's LeagueApps page,
	 * not the registration form.
	 *
	 * LeagueApps fills registerUrlHtml only for club teams, and there it is
	 * `/registration/init?bid=…`, which drops the visitor straight into
	 * checkout past the page that explains the program. Every other type
	 * leaves it blank and the button already fell through to the program page,
	 * so this makes the two behave the same. The program page carries its own
	 * Register button, so nothing is lost. Falls back to the registration link
	 * for a program that has no page URL at all.
	 */
	public static function button_url( array $row ) {
		$u = (string) ( $row['programUrl'] ?? '' );
		return '' !== $u ? $u : (string) ( $row['registerUrl'] ?? '' );
	}

	/**
	 * A main program's own gender, unless LeagueApps left it unset or ANY and
	 * every sub-program agrees on one (a girls clinic series is stored as ANY on
	 * the main program and FEMALE on each session); then that shared value.
	 */
	private static function group_gender( $row, array $children ) {
		$own = self::gender_code( $row['gender'] ?? '' );
		if ( ! $children || ( '' !== $own && 'ANY' !== $own ) ) { return $own; }
		$seen = array();
		foreach ( $children as $c ) {
			$g = self::gender_code( is_array( $c ) ? ( $c['gender'] ?? '' ) : '' );
			if ( '' === $g || 'ANY' === $g ) { return $own; }
			$seen[ $g ] = true;
		}
		return ( 1 === count( $seen ) ) ? (string) array_key_first( $seen ) : $own;
	}

	/**
	 * LeagueApps' Gender as one of MALE, FEMALE, ANY or ''. The feed spells co-ed two ways,
	 * ANY and CO_ED (Core 5 Flag Football: 26 of its 51 programs are CO_ED, 2026-11-04).
	 * CO_ED was never mapped, so those programs showed no Gender and the Gender filter had
	 * no Coed option for them.
	 */
	private static function gender_code( $v ) {
		$v = strtoupper( trim( (string) $v ) );
		return in_array( $v, array( 'CO_ED', 'COED', 'CO-ED' ), true ) ? 'ANY' : $v;
	}

	private static function price( $row, $master ) {
		$v = self::current_fee( $row, $master );
		return null === $v ? '' : self::money( $v );
	}

	/**
	 * The fee a family pays today: the early bird or late price when LeagueApps has one for today,
	 * otherwise the regular fee. Before 1.24.0 the module always showed the regular fee, so from the late
	 * date on it showed less than families were charged (Core 5 Flag Football, Dec 2026: $219 shown,
	 * $249 charged after 15 Dec).
	 */
	public static function current_fee( $row, $master, $now = null ) {
		$tiers = self::price_tiers( $row, $master );
		if ( $tiers ) {
			$cur = self::tier_now( $tiers, $now );
			return (float) $tiers[ $cur ]['amount'];
		}
		return self::fee( $row, $master );
	}

	/**
	 * The program's price tiers, oldest first: array( key early|regular|late, amount, from (unix seconds) ).
	 * Only when there are at least two tiers with a start date. The early and late fees pair with whichever
	 * fee the module shows (freeAgentFee -> earlyFreeAgentFee / lateFreeAgentFee, and so on), and LeagueApps
	 * leaves the keys out when a program has no tiers.
	 */
	public static function price_tiers( $row, $master ) {
		list( $key, $base ) = self::fee_pick( $row, $master );
		if ( null === $key ) { return array(); }
		$get = function ( $k ) use ( $row, $master ) {
			$v = $row[ $k ] ?? ( $master[ $k ] ?? null );
			return is_numeric( $v ) ? (float) $v : null;
		};
		$early_amt = $get( 'early' . ucfirst( $key ) );
		$late_amt  = $get( 'late' . ucfirst( $key ) );
		$early_t   = $get( 'earlyRegistrationTime' );
		$reg_t     = $get( 'regularRegistrationTime' );
		$late_t    = $get( 'lateRegistrationTime' );
		$tiers     = array();
		if ( null !== $early_amt && $early_amt > 0 && $early_t ) {
			$tiers[] = array( 'key' => 'early', 'amount' => $early_amt, 'from' => (int) floor( $early_t / 1000 ) );
		}
		if ( $reg_t || $tiers ) {
			$tiers[] = array( 'key' => 'regular', 'amount' => $base, 'from' => (int) floor( ( $reg_t ?: $early_t ) / 1000 ) );
		}
		if ( null !== $late_amt && $late_amt > 0 && $late_t ) {
			$tiers[] = array( 'key' => 'late', 'amount' => $late_amt, 'from' => (int) floor( $late_t / 1000 ) );
		}
		if ( count( $tiers ) < 2 ) { return array(); }
		usort( $tiers, function ( $a, $b ) { return $a['from'] <=> $b['from']; } );
		return $tiers;
	}

	/** Index of the tier that applies now: the last one that has started (the first before any has). */
	public static function tier_now( array $tiers, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$cur = 0;
		foreach ( $tiers as $i => $t ) {
			if ( $t['from'] <= $now ) { $cur = $i; }
		}
		return $cur;
	}

	/** The percentage processing fee LeagueApps adds at checkout ("3%"), or ''. */
	private static function processing_fee( $row, $master ) {
		$v = $row['percentageProcessingFee'] ?? ( $master['percentageProcessingFee'] ?? null );
		if ( ! is_numeric( $v ) || $v <= 0 ) { return ''; }
		return rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) . '%';
	}

	/**
	 * The first positive fee on the row, then on its master. Null when there is none.
	 *
	 * A club team's teamFee is what a coach pays to enter the whole team, not what a family pays, so
	 * club teams read the per-player fees first and the team fee last. That is the order LeagueApps'
	 * own listing widget shows (free agent fee). Green Warriors, Dec 2026: two U12 club teams with a
	 * team fee set showed $665 and $750 where the widget had shown $750 and $3,300.
	 */
	private static function fee( $row, $master ) {
		return self::fee_pick( $row, $master )[1];
	}

	/** The fee field the module shows and its value: array( key, value ), or array( null, null ). */
	private static function fee_pick( $row, $master ) {
		$type  = strtoupper( (string) ( $row['type'] ?? ( $master['type'] ?? '' ) ) );
		$order = 'CLUBTEAM' === $type
			? array( 'freeAgentFee', 'teamIndividualFee', 'individualFee', 'fee', 'teamFee' )
			: array( 'teamFee', 'freeAgentFee', 'teamIndividualFee', 'individualFee', 'fee' );
		foreach ( $order as $f ) {
			$v = $row[ $f ] ?? ( $master[ $f ] ?? null );
			if ( is_numeric( $v ) && $v > 0 ) { return array( $f, (float) $v ); }
		}
		return array( null, null );
	}

	/**
	 * A time on the last day registration is open. LeagueApps times are Eastern wall clock (the Calendar reads them
	 * the same way), so a close at 00:00 Eastern means the day before was the last one. 06:00 Eastern that day reads as
	 * that date in every site time zone from Hawaii to New Zealand, as the other dates do.
	 */
	public static function reg_last_day( $ts ) {
		if ( ! $ts ) { return 0; }
		$et = new DateTime( '@' . (int) $ts );
		$et->setTimezone( new DateTimeZone( 'America/New_York' ) );
		return '00:00:00' === $et->format( 'H:i:s' ) ? (int) $ts - 18 * HOUR_IN_SECONDS : (int) $ts;
	}

	/** "8-10", "8+", "Up to 12", or '' from LeagueApps' age limits. */
	public static function age_range( $min, $max ) {
		$min = ( null !== $min && $min > 0 ) ? (int) $min : 0;
		$max = ( null !== $max && $max > 0 ) ? (int) $max : 0;
		if ( $min && $max ) { return $min === $max ? (string) $min : $min . '-' . $max; }
		if ( $min ) { return $min . '+'; }
		/* translators: %d: an age */
		return $max ? sprintf( __( 'Up to %d', 'ds-toolkit' ), $max ) : '';
	}

	/**
	 * The hosted widget's Program State choices a program falls under, comma-separated for the filter.
	 * Unlike the widget, a sold-out or cancelled program is not "open". LeagueApps can leave a program's status
	 * at OPEN after its registration end time, so the time decides, as in the widget.
	 */
	private static function program_state( $state, $status, $reg_end ) {
		$out  = array();
		$open = ! in_array( $status, array( 'SOLD_OUT', 'CLOSED', 'CANCELED', 'OPENS_SOON', '' ), true ) && ( ! $reg_end || $reg_end > time() );
		if ( $open ) { $out[] = __( 'Open for Registration', 'ds-toolkit' ); }
		if ( $open || 'OPENS_SOON' === $status ) { $out[] = __( 'Open for Registration or Opening Soon', 'ds-toolkit' ); }
		if ( 'UPCOMING' === $state ) { $out[] = __( 'Upcoming', 'ds-toolkit' ); }
		if ( 'LIVE' === $state ) { $out[] = __( 'In Season', 'ds-toolkit' ); }
		return implode( ',', $out );
	}

	/**
	 * How people can sign up, by the hosted widget's rule: a team fee = Full Team, an individual fee =
	 * Individual. A row with no fee of its own takes its main program's; a main program covers its sub-programs'.
	 */
	private static function reg_type( $row, $master, array $children ) {
		$out    = array();
		$parent = $children ? $row : $master;
		foreach ( $children ?: array( $row ) as $p ) {
			$src = isset( $p['teamFee'] ) || isset( $p['freeAgentFee'] ) ? $p : $parent;
			if ( isset( $src['teamFee'] ) ) { $out['team'] = __( 'Full Team', 'ds-toolkit' ); }
			if ( isset( $src['freeAgentFee'] ) ) { $out['solo'] = __( 'Individual', 'ds-toolkit' ); }
		}
		return implode( ',', $out );
	}

	/**
	 * The age limits a row covers, as [min, max] pairs (0 = no limit on that side). A main program
	 * listed with its sub-programs covers each of theirs. Empty = open to any age.
	 */
	private static function age_spans( $row, $master, array $children ) {
		$parent = $children ? $row : $master;
		$spans  = array();
		foreach ( $children ?: array( $row ) as $p ) {
			$span = array();
			foreach ( array( 'minAgeLimit', 'maxAgeLimit' ) as $f ) {
				$v      = $p[ $f ] ?? ( $parent[ $f ] ?? null );
				$span[] = is_numeric( $v ) && $v > 0 ? (int) $v : 0;
			}
			if ( ! array_filter( $span ) ) { return array(); }
			$spans[] = $span;
		}
		return $spans;
	}

	/**
	 * The ages the Age filter offers: every age inside a program's limits. A limit open on one side,
	 * or one as wide as 18-99, names only its first age, so adult leagues do not fill the list.
	 */
	public static function age_choices( array $rows ) {
		$ages = array();
		foreach ( $rows as $r ) {
			foreach ( (array) ( $r['ageSpans'] ?? array() ) as $s ) {
				$from = $s[0] ?: $s[1];
				$to   = $s[1] ?: $s[0];
				if ( $to - $from > 30 ) { $to = $from; }
				for ( $a = $from; $a <= $to; $a++ ) { $ages[ $a ] = (string) $a; }
			}
		}
		ksort( $ages );
		return array_values( $ages );
	}

	/** The offered ages a row is open to. A program with no age limit is open to all of them. */
	public static function ages_open( array $r, array $choices ) {
		$spans = (array) ( $r['ageSpans'] ?? array() );
		if ( ! $spans ) { return $choices; }
		return array_values( array_filter( $choices, function ( $a ) use ( $spans ) {
			foreach ( $spans as $s ) { if ( $a >= $s[0] && ( ! $s[1] || $a <= $s[1] ) ) { return true; } }
			return false;
		} ) );
	}

	public static function money( $v ) {
		return '$' . ( floor( $v ) == $v ? number_format( $v ) : number_format( $v, 2 ) );
	}

	/**
	 * A master listed as its own row: its own fee when LeagueApps set one,
	 * otherwise the spread of its children's fees ("$30" when they all match,
	 * "$30-$60" when they differ), because the fee usually lives on the child.
	 */
	private static function price_of_group( $master, array $children ) {
		$fees = $offers = array();
		$recurring = false;
		foreach ( $children as $c ) {
			$plans = is_array( $c ) ? DS_Program_Plans::offers( $c, 0 === strpos( (string) self::fee_pick( $c, $master )[0], 'team' ) ? 'team' : 'player' ) : null;
			if ( null !== $plans ) {
				$recurring = true;
				$offers    = array_merge( $offers, $plans );
				continue;
			}
			$v = is_array( $c ) ? self::current_fee( $c, $master ) : null;
			if ( null !== $v ) { $fees[] = $v; $offers[] = array( $v, $v, '' ); }
		}
		if ( $recurring ) { return DS_Program_Plans::text( $offers ); }
		$own = self::current_fee( $master, null );
		if ( null !== $own ) { return self::money( $own ); }
		if ( ! $fees ) { return ''; }
		$lo = min( $fees ); $hi = max( $fees );
		return $lo == $hi ? self::money( $lo ) : self::money( $lo ) . '-' . self::money( $hi );
	}

	private static function spots( $row ) {
		foreach ( array( 'remainingTeamCount', 'remainingPlayers', 'remainingFreeAgents' ) as $f ) {
			if ( isset( $row[ $f ] ) && is_numeric( $row[ $f ] ) ) {
				return (string) max( 0, (int) $row[ $f ] );
			}
		}
		return '';
	}

	/** "Sun,Sat,Fri" -> "Fri, Sat, Sun" in week order, de-duplicated. */
	private static function days( $v ) {
		$v = trim( (string) $v );
		if ( '' === $v ) { return ''; }
		$parts = array();
		foreach ( preg_split( '/\s*[,\/]\s*/', $v ) as $d ) {
			$d = ucfirst( strtolower( substr( trim( $d ), 0, 3 ) ) );
			if ( self::day_rank( $d ) < 99 ) { $parts[ $d ] = true; }
		}
		$parts = array_keys( $parts );
		usort( $parts, function ( $a, $b ) { return self::day_rank( $a ) <=> self::day_rank( $b ); } );
		return implode( ', ', $parts );
	}

	/* ------------------------------------------------------------------
	 * Formatting + ordering helpers (public: the module's filters use them)
	 * ---------------------------------------------------------------- */

	public static function date_one( $ts, $style = 'numeric' ) {
		if ( ! $ts ) { return ''; }
		switch ( $style ) {
			case 'short': return date_i18n( 'M j, Y', $ts );
			case 'long':  return date_i18n( 'F j, Y', $ts );
			default:      return date_i18n( 'm/d/Y', $ts );
		}
	}

	/**
	 * "09/19/2026-09/20/2026" (numeric), "Sep 19-20, 2026" / "Sep 30 - Oct 2, 2026"
	 * (short), "September 19-20, 2026" (long). A one-day program prints one date.
	 */
	public static function date_range( $start, $end, $style = 'numeric' ) {
		if ( ! $start ) { return ''; }
		if ( ! $end || $end < $start ) { $end = $start; }
		$same_day = date_i18n( 'Y-m-d', $start ) === date_i18n( 'Y-m-d', $end );

		if ( 'numeric' === $style ) {
			return $same_day ? date_i18n( 'm/d/Y', $start ) : date_i18n( 'm/d/Y', $start ) . '-' . date_i18n( 'm/d/Y', $end );
		}
		$m = ( 'long' === $style ) ? 'F' : 'M';
		if ( $same_day ) { return date_i18n( "$m j, Y", $start ); }
		$same_month = date_i18n( 'Y-m', $start ) === date_i18n( 'Y-m', $end );
		$same_year  = date_i18n( 'Y', $start ) === date_i18n( 'Y', $end );
		if ( $same_month ) { return date_i18n( "$m j", $start ) . '-' . date_i18n( 'j, Y', $end ); }
		if ( $same_year )  { return date_i18n( "$m j", $start ) . ' - ' . date_i18n( "$m j, Y", $end ); }
		return date_i18n( "$m j, Y", $start ) . ' - ' . date_i18n( "$m j, Y", $end );
	}

	/** Chronological month ordering for filter options. */
	public static function month_rank( $label ) {
		static $months = array( 'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6,
			'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12 );
		$k = strtolower( trim( (string) $label ) );
		foreach ( $months as $name => $n ) {
			if ( 0 === strpos( $k, substr( $name, 0, 3 ) ) ) { return $n; }
		}
		return 99;
	}

	/**
	 * Natural age-group ordering: 8u before 10u, U9 before U10 (soccer's
	 * U-prefix form), "11\12U" and "15/16u" by their first number, hockey's
	 * "13O" / "15O" by their number among the U groups, and names with no age
	 * ("5v5 2019-2021 Division", "Adult") last, alphabetically.
	 */
	public static function age_rank( $label ) {
		$label = (string) $label;
		if ( preg_match( '/(\d{1,2})\s*[uU]\b/', $label, $m ) )      { return (int) $m[1]; }
		if ( preg_match( '/\b[uU]\s*-?\s*(\d{1,2})\b/', $label, $m ) ) { return (int) $m[1]; }
		if ( preg_match( '/^\s*(\d{1,2})\b/', $label, $m ) )           { return (int) $m[1]; }
		// School grades: "3rd-6th Grade", "7th & 8th Grade", "5th Grade Girls".
		if ( preg_match( '/^\s*(\d{1,2})(?:st|nd|rd|th)\b/i', $label, $m ) ) { return (int) $m[1]; }
		// Hockey's "O" groups ("13O", "15O"), read after every rule above so a label those
		// already rank never changes. No space before the O: "Group 2 O'Neill Rink" is not an age.
		// Without it "...'26-'27 13O" ranked 999 and listed after 18U (okanagancolorado.hockey, #361).
		if ( preg_match( '/(\d{1,2})[oO]\b/', $label, $m ) )           { return (int) $m[1]; }
		return 999;
	}

	public static function day_rank( $label ) {
		static $days = array( 'Mon' => 1, 'Tue' => 2, 'Wed' => 3, 'Thu' => 4, 'Fri' => 5, 'Sat' => 6, 'Sun' => 7 );
		return $days[ ucfirst( strtolower( substr( trim( (string) $label ), 0, 3 ) ) ) ] ?? 99;
	}

	/* ------------------------------------------------------------------
	 * Cache control
	 * ---------------------------------------------------------------- */

	/**
	 * "Refresh LeagueApps listings" (admin bar, LeagueApps settings): at most one a minute, site-wide, because each
	 * press permits one full refetch from LeagueApps. Also clears the page cache: the listings are part of the page
	 * HTML, so without it visitors kept the cached page (12 hours on sites with the speed kit) and the refresh only
	 * reached logged-in editors (1.20.2). Returns false when throttled.
	 */
	public static function manual_refresh() {
		if ( false !== get_transient( 'ds_programs_flush_throttle' ) ) {
			return false;
		}
		set_transient( 'ds_programs_flush_throttle', time(), MINUTE_IN_SECONDS );
		self::flush();
		self::purge_page_cache();
		return true;
	}

	/**
	 * The host's whole page cache (WP Engine; a no-op elsewhere). The next view of each page is built again and
	 * refetches, because flush() just marked the data stale. Page cache only, never the object cache: that holds
	 * every transient, and emptying it logs users out under Defender Session Protection. Cloudflare in front of
	 * WP Engine keeps its own copy (10 minutes on speed-kit sites).
	 */
	public static function purge_page_cache() {
		if ( class_exists( 'WpeCommon' ) && method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) {
			WpeCommon::purge_varnish_cache(); // no post id = the whole domain
			return true;
		}
		return false;
	}

	/**
	 * Drop every fresh copy so the next render refetches. Keeps the stale
	 * fallback, so a flush can never leave a site worse off if LeagueApps
	 * happens to be down at that moment.
	 */
	public static function flush() {
		global $wpdb;
		// So the ledger can tell a manual refresh from a cache expiry.
		set_transient( 'ds_programs_flushed', time(), MINUTE_IN_SECONDS );
		// delete_transient() reaches the object cache as well as the database,
		// so the fresh copy and any refetch lock go wherever they live. The
		// old version called wp_cache_flush(), which emptied the whole site's
		// object cache for a Contributor-level button press.
		foreach ( self::known_keys() as $k ) {
			delete_transient( $k );
			delete_transient( $k . '_lock' );
			delete_transient( $k . '_queued' );
		}
		DS_Program_Plans::expire();
		// The Calendar module keeps its own schedule cache; one refresh clears both.
		do_action( 'ds_programs_flushed' );
		// Belt and braces for database-backed rows written before the registry existed: the fresh feed copies
		// and their locks only (ds_programs_<md5>[_lock]). The old LIKE pattern also deleted the one-a-minute
		// refresh throttle set just before this call (so the button could be looped), the "flushed" marker the
		// ledger reads, the key registry and the builder's remembered seasons, levels and sports.
		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			  WHERE option_name REGEXP '^_transient(_timeout)?_ds_programs_[0-9a-f]{32}(_lock)?$'"
		);
	}

	/* ------------------------------------------------------------------
	 * Fetch ledger
	 * ---------------------------------------------------------------- */

	/**
	 * Why this refetch is happening inside a request: first load, cache expiry, or a manual refresh / settings
	 * save. A background refresh is logged as `refresh` by its own handler.
	 */
	private static function fetch_reason( $key ) {
		if ( false !== get_transient( 'ds_programs_flushed' ) ) {
			delete_transient( 'ds_programs_flushed' );
			return 'flush';
		}
		return self::good( $key ) ? 'expired' : 'first';
	}

	/**
	 * Append one fetch to the ledger and bump the hour's counters. Fires
	 * `ds_programs_fetch` with the entry, for a site that wants its own log.
	 *
	 * Entry: t, site, ok, code, tries (HTTP requests this fetch made,
	 * retries included), ms, rows, err, why (first | expired | flush | refresh | plans).
	 */
	private static function record( array $e ) {
		$e['t'] = time();
		$book   = get_option( self::LEDGER_OPTION, array() );
		if ( ! is_array( $book ) ) { $book = array(); }
		$recent = ( isset( $book['recent'] ) && is_array( $book['recent'] ) ) ? $book['recent'] : array();
		$hours  = ( isset( $book['hours'] ) && is_array( $book['hours'] ) ) ? $book['hours'] : array();

		array_unshift( $recent, $e );
		$recent = array_slice( $recent, 0, self::LEDGER_MAX );

		// Per-hour counters (fetches, HTTP requests, failures) so the daily
		// totals stay exact however busy the site is, while the detail list
		// above stays short. Keys sort as strings, so pruning is a compare.
		$h = gmdate( 'YmdH', $e['t'] );
		if ( ! isset( $hours[ $h ] ) || ! is_array( $hours[ $h ] ) ) { $hours[ $h ] = array( 0, 0, 0 ); }
		// A Calendar schedule batch or a run over program pages counts its requests and failures, but
		// not as a listing fetch, so it never pushes the Programs "fetches vs budget" check over.
		if ( 0 !== strpos( (string) ( $e['why'] ?? '' ), 'calendar' ) && 'plans' !== ( $e['why'] ?? '' ) ) { $hours[ $h ][0]++; }
		$hours[ $h ][1] += max( 1, (int) $e['tries'] );
		if ( empty( $e['ok'] ) ) { $hours[ $h ][2]++; }
		$cut = gmdate( 'YmdH', $e['t'] - DAY_IN_SECONDS );
		foreach ( array_keys( $hours ) as $k ) {
			if ( (string) $k < $cut ) { unset( $hours[ $k ] ); }
		}
		ksort( $hours );

		update_option( self::LEDGER_OPTION, array( 'recent' => $recent, 'hours' => $hours ), false );
		do_action( 'ds_programs_fetch', $e );
	}

	/** The most recent fetches, newest first. */
	public static function ledger() {
		$book = get_option( self::LEDGER_OPTION, array() );
		return ( is_array( $book ) && isset( $book['recent'] ) && is_array( $book['recent'] ) ) ? $book['recent'] : array();
	}

	/**
	 * Fetches and failures in each of the last 24 hours, oldest first, from the same per-hour counters as
	 * ledger_summary(): the bars of the LeagueApps tab's activity chart.
	 *
	 * @return array[] 24 rows of array( 'fetches' => int, 'failures' => int )
	 */
	public static function ledger_hours() {
		$book  = get_option( self::LEDGER_OPTION, array() );
		$hours = ( is_array( $book ) && isset( $book['hours'] ) && is_array( $book['hours'] ) ) ? $book['hours'] : array();
		$out   = array();
		for ( $i = 23; $i >= 0; $i-- ) {
			$c     = $hours[ gmdate( 'YmdH', time() - $i * 3600 ) ] ?? array();
			$c     = is_array( $c ) ? array_values( $c ) : array();
			$out[] = array( 'fetches' => (int) ( $c[0] ?? 0 ), 'failures' => (int) ( $c[2] ?? 0 ) );
		}
		return $out;
	}

	/**
	 * Rolling 24-hour totals against what the cache should allow. `budget`
	 * is one fetch per TTL per configured site (144 a day per site at ten
	 * minutes), the most a site with constant traffic can send; a count well
	 * above it means the host's object cache is dropping the feed between
	 * visits. `over` is that comparison, with a quarter of headroom for
	 * manual refreshes and the one-minute partial-result retry.
	 */
	public static function ledger_summary() {
		$book  = get_option( self::LEDGER_OPTION, array() );
		$hours = ( is_array( $book ) && isset( $book['hours'] ) && is_array( $book['hours'] ) ) ? $book['hours'] : array();
		$cut   = gmdate( 'YmdH', time() - DAY_IN_SECONDS );
		$f = $r = $x = 0;
		foreach ( $hours as $k => $c ) {
			if ( (string) $k < $cut || ! is_array( $c ) ) { continue; }
			$f += (int) ( $c[0] ?? 0 );
			$r += (int) ( $c[1] ?? 0 );
			$x += (int) ( $c[2] ?? 0 );
		}
		$sites  = max( 1, count( self::configured_sites() ) );
		$budget = (int) floor( DAY_IN_SECONDS / self::TTL ) * $sites;
		$recent = self::ledger();
		return array(
			'fetches'  => $f,
			'requests' => $r,
			'failures' => $x,
			'budget'   => $budget,
			'over'     => $f > (int) ceil( $budget * 1.25 ),
			'last'     => $recent[0] ?? null,
		);
	}

	/**
	 * Every program row any cached listing holds (fresh or last-good copy), de-duplicated, with
	 * _site set. Never calls LeagueApps: for builder pickers, which are built on every request.
	 */
	public static function cached_rows() {
		$out = array();
		foreach ( self::known_keys() as $key ) {
			foreach ( array( get_transient( $key ), self::good( $key ) ) as $c ) {
				foreach ( ( is_array( $c ) && isset( $c['rows'] ) && is_array( $c['rows'] ) ) ? $c['rows'] : array() as $r ) {
					if ( is_array( $r ) && isset( $r['programId'], $r['_site'] ) ) {
						$out[ $r['_site'] . ':' . $r['programId'] ] = $r;
					}
				}
			}
		}
		return array_values( $out );
	}

	/** Every raw-feed cache key this class has written, so flush() can find them in an object cache. */
	private static function known_keys() {
		$k = get_transient( 'ds_programs_keys' );
		return is_array( $k ) ? $k : array();
	}

	private static function remember_key( $key ) {
		$keys = self::known_keys();
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			set_transient( 'ds_programs_keys', $keys, self::STALE_TTL );
		}
	}

	/**
	 * Sports seen in the last fetched feed, for the builder's Sport picker.
	 * The settings form is built on init, far too early to call an API, so
	 * this reads only what a previous render already cached.
	 */
	public static function known_sports() {
		$cached = get_transient( 'ds_programs_sports' );
		return ( is_array( $cached ) ) ? $cached : array();
	}

	/** Seasons or levels LeagueApps has sent on this site (for the Programs tab pickers). */
	public static function known_values( $field ) {
		$cached = get_transient( 'season' === $field ? 'ds_programs_seasons' : 'ds_programs_levels' );
		return is_array( $cached ) ? $cached : array();
	}

	/**
	 * Remember every Season and Experience Level value seen, ADDED to what is already known, so a
	 * site with two LeagueApps accounts (or two modules pulling different ones) offers all of them.
	 * Kept a week after last seen, capped so a club typing a new value per program cannot grow it forever.
	 */
	private static function remember_values( array $raw ) {
		foreach ( array( 'season' => 'season', 'level' => 'experienceLevel' ) as $field => $src ) {
			$known = array_fill_keys( self::known_values( $field ), true );
			foreach ( $raw as $r ) {
				$v = is_array( $r ) ? trim( wp_strip_all_tags( (string) ( $r[ $src ] ?? '' ) ) ) : '';
				if ( '' !== $v ) { $known[ $v ] = true; }
			}
			$known = array_keys( $known );
			natcasesort( $known );
			set_transient( 'season' === $field ? 'ds_programs_seasons' : 'ds_programs_levels', array_slice( array_values( $known ), 0, 200 ), self::STALE_TTL );
		}
	}

	private static function remember_sports( array $raw ) {
		$sports = array();
		foreach ( $raw as $r ) {
			$s = trim( (string) ( $r['sport'] ?? '' ) );
			if ( '' !== $s ) { $sports[ $s ] = true; }
		}
		if ( $sports ) {
			$sports = array_keys( $sports );
			natcasesort( $sports );
			set_transient( 'ds_programs_sports', array_values( $sports ), self::STALE_TTL );
		}
	}
}
