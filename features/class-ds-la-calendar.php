<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers the in-house "LeagueApps Calendar" Beaver Builder module
 * (modules/ds-la-calendar/): a club's LeagueApps team schedules as a month
 * calendar and an upcoming list.
 *
 * Opt-in on every blueprint, like LeagueApps Programs: it is a data
 * integration and shows nothing until a LeagueApps site is saved under
 * Settings > DS Toolkit > LeagueApps. It reads the program list through the
 * Programs feed cache, so it needs that class but not that module.
 */
class DS_LA_Calendar {

	private $settings;

	public function __construct( $settings = array() ) {
		$this->settings = $settings;
	}

	public function init() {
		require_once DS_TOOLKIT_PATH . 'includes/class-ds-programs-data.php';
		DS_Programs_Data::hooks(); // the feed's background refresh needs its handler in the cron request
		require_once DS_TOOLKIT_PATH . 'includes/class-ds-calendar-data.php';
		require_once DS_TOOLKIT_PATH . 'includes/class-ds-calendar-ics.php';
		add_action( 'init', array( $this, 'register_module' ), 20 );
		add_action( 'fl_builder_ui_enqueue_scripts', array( $this, 'builder_multiselect' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'ds_programs_flushed', array( 'DS_Calendar_Data', 'flush' ) );
		add_action( 'ds_calendar_refresh', array( 'DS_Calendar_Data', 'refresh' ) ); // background refresh queued by get()
		// Without the Programs module there is no "Refresh LeagueApps listings" link; offer the same one.
		if ( empty( $this->settings['ds_programs_module_enabled'] ) ) {
			add_action( 'admin_post_ds_programs_flush', array( $this, 'flush' ) );
			add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
		}
	}

	/** Builder only: multi-select lists tick and untick with a plain click, with a Clear link (assets/builder-multiselect.js). */
	public function builder_multiselect() {
		wp_enqueue_script( 'ds-builder-multiselect', DS_TOOLKIT_URL . 'assets/builder-multiselect.js', array( 'jquery' ), DS_TOOLKIT_VERSION, true );
	}

	public function register_module() {
		if ( class_exists( 'FLBuilder' ) && class_exists( 'FLBuilderModule' ) ) {
			require_once DS_TOOLKIT_PATH . 'modules/ds-la-calendar/ds-la-calendar.php';
		}
	}

	/**
	 * Subscribe feed: GET /wp-json/ds-toolkit/v1/calendar/<post>/<node>[?team=t:Name|p:Name][&loc=Venue]
	 * answers text/calendar for one placed calendar module, with that module's own settings
	 * (sites, types, teams, program dates). Read-only and public like the page itself: it
	 * serves the cached schedule (a stale copy queues the usual background refresh), so a
	 * calendar app polling it never adds LeagueApps requests beyond the hourly refresh.
	 */
	public function routes() {
		register_rest_route( 'ds-toolkit/v1', '/calendar/(?P<post>\\d{1,20})/(?P<node>[a-z0-9]{1,32})', array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => array( $this, 'feed' ),
			'args'                => array(
				'team' => array( 'type' => 'string', 'default' => '' ),
				'loc'  => array( 'type' => 'string', 'default' => '' ), // the Location dropdown's pick (1.25.0)
			),
		) );
		register_rest_route( 'ds-toolkit/v1', '/calendar-data/(?P<post>\\d{1,20})/(?P<node>[a-z0-9]{1,32})', array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => array( $this, 'data' ),
			'args'                => array( 'month' => array( 'type' => 'string', 'default' => '' ) ),
		) );
		add_filter( 'rest_pre_serve_request', array( $this, 'serve_ics' ), 10, 3 );
	}

	/** The saved settings of a calendar module on a published, public post; null otherwise. */
	public static function node_settings( $post_id, $node_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
			return null;
		}
		// Themer layouts and saved rows are not public post types, but render on public pages.
		if ( ! in_array( $post->post_type, array( 'fl-theme-layout', 'fl-builder-template' ), true ) && ! is_post_publicly_viewable( $post ) ) {
			return null;
		}
		$data = get_post_meta( $post->ID, '_fl_builder_data', true );
		$node = is_array( $data ) && isset( $data[ $node_id ] ) ? $data[ $node_id ] : null;
		if ( ! is_object( $node ) || 'module' !== ( $node->type ?? '' ) || ! isset( $node->settings ) || ! is_object( $node->settings ) || 'ds-la-calendar' !== ( $node->settings->type ?? '' ) ) {
			return null;
		}
		return $node->settings;
	}

	public function feed( $request ) {
		$settings = self::node_settings( (int) $request['post'], (string) $request['node'] );
		if ( ! $settings || 'no' === ( $settings->sub_show ?? 'yes' ) || ! class_exists( 'DS_Calendar_Module' ) ) {
			return new WP_Error( 'ds_calendar_not_found', 'No calendar here.', array( 'status' => 404 ) );
		}
		$filter = (string) $request['team'];
		$filter = preg_match( '/^[tp]:.{1,200}$/s', $filter ) ? sanitize_text_field( $filter ) : '';
		$loc    = sanitize_text_field( mb_substr( (string) $request['loc'], 0, 200 ) );
		$data   = DS_Calendar_Module::data_for( $settings );
		if ( '' !== DS_Calendar_Data::loc_key( $loc ) ) {
			$data['events'] = DS_Calendar_Data::keep_locations( (array) $data['events'], array( $loc ) );
		}
		$name   = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$tail   = implode( ', ', array_filter( array( '' !== $filter ? substr( $filter, 2 ) : '', $loc ), 'strlen' ) );
		$name   = trim( $name . ( '' !== $tail ? ' (' . $tail . ')' : '' ) );
		$ics    = DS_Calendar_ICS::build( (array) $data['events'], $filter, '' !== $name ? $name : 'Calendar', (string) wp_parse_url( home_url(), PHP_URL_HOST ), DS_Calendar_Data::club_tz() );
		$res    = new WP_REST_Response( $ics, 200 );
		$res->header( 'Content-Type', 'text/calendar; charset=utf-8' );
		$res->header( 'Content-Disposition', 'inline; filename="calendar.ics"' );
		$res->header( 'Cache-Control', 'public, max-age=1800' );
		$res->header( 'X-Robots-Tag', 'noindex' );
		return $res;
	}

	/**
	 * Newer data for a placed calendar: GET /wp-json/ds-toolkit/v1/calendar-data/<post>/<node>. The page carries its
	 * data in the HTML, so a page cache (12 hours on speed-kit sites) kept showing an old schedule; the calendar asks
	 * here when its copy is older than DS_Calendar_Data::TTL (1.20.2). Read-only and public like the page, and it
	 * serves the same cached schedule the page does (a stale copy queues the usual background refresh), so it adds no
	 * LeagueApps requests. Five minutes at WP Engine and Cloudflare absorb a burst of visitors.
	 */
	public function data( $request ) {
		$settings = self::node_settings( (int) $request['post'], (string) $request['node'] );
		if ( ! $settings || ! class_exists( 'DS_Calendar_Module' ) ) {
			return new WP_Error( 'ds_calendar_not_found', 'No calendar here.', array( 'status' => 404 ) );
		}
		$month = (string) $request['month']; // a past month the visitor stepped back to (client_data validates it)
		$res   = new WP_REST_Response( DS_Calendar_Module::client_data( DS_Calendar_Module::data_for( $settings ), $month ), 200 );
		$res->header( 'Cache-Control', 'public, max-age=300' );
		$res->header( 'X-Robots-Tag', 'noindex' );
		return $res;
	}

	/** Send the feed as plain iCalendar text instead of a JSON string. */
	public function serve_ics( $served, $result, $request ) {
		if ( $served || ! ( $result instanceof WP_REST_Response ) || 200 !== $result->get_status() || ! is_string( $result->get_data() ) ) {
			return $served;
		}
		if ( 0 !== strpos( (string) $request->get_route(), '/ds-toolkit/v1/calendar/' ) ) {
			return $served;
		}
		echo $result->get_data(); // phpcs:ignore WordPress.Security.EscapeOutput -- iCalendar text built and escaped by DS_Calendar_ICS
		return true;
	}

	public function flush() {
		if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Not allowed.' ); }
		check_admin_referer( 'ds_programs_flush' );
		DS_Programs_Data::manual_refresh(); // throttled; flushes Programs + Calendar data and the page cache
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	public function admin_bar( $bar ) {
		if ( ! current_user_can( 'edit_posts' ) || is_admin() ) { return; }
		if ( ! DS_Programs_Data::configured_sites() ) { return; }
		$bar->add_node( array(
			'id'    => 'ds-programs-flush',
			'title' => __( 'Refresh LeagueApps listings', 'ds-toolkit' ),
			'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=ds_programs_flush' ), 'ds_programs_flush' ),
		) );
	}
}
