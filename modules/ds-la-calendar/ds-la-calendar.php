<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * LeagueApps Calendar: a club's LeagueApps team schedules (tournaments, games,
 * practices) as a month calendar and an upcoming list, with a team filter and
 * an event pop-up (teams going, event website, directions).
 *
 * Data: DS_Calendar_Data (server-side, cached an hour, credentials from
 * Settings > DS Toolkit > LeagueApps). Nothing about LeagueApps reaches the
 * browser except the events themselves.
 *
 * Origin: inspireclvb preview, 2026-10-16. Look: the Design Shop calendar prototype,
 * 2026-10-17 (white card, toolbar, Coming up rail, phone mini-month).
 *
 * @class DS_Calendar_Module
 */
class DS_Calendar_Module extends FLBuilderModule {

	public function __construct() {
		parent::__construct( array(
			'name'            => __( 'Calendar', 'ds-toolkit' ),
			'description'     => __( 'Your teams\' LeagueApps schedules as a month calendar and an upcoming list.', 'ds-toolkit' ),
			'category'        => __( 'LeagueApps', 'ds-toolkit' ),
			'dir'             => DS_TOOLKIT_PATH . 'modules/ds-la-calendar/',
			'url'             => DS_TOOLKIT_URL . 'modules/ds-la-calendar/',
			'partial_refresh' => false,
			'editor_export'   => false,
		) );
	}

	/** Events for this module's settings, filtered by type and team. */
	public function calendar_data() {
		return self::data_for( $this->settings );
	}

	/** The same for any saved settings object (the page, and the Subscribe feed). */
	public static function data_for( $s ) {
		$s     = is_object( $s ) ? $s : (object) array();
		$ids   = ( 'pick' === ( $s->sites_mode ?? 'all' ) ) ? array_filter( (array) ( $s->sites_pick ?? array() ) ) : array();
		$data  = DS_Calendar_Data::get( array_map( 'strval', $ids ) );
		$data  = DS_Calendar_Data::apply_program_settings( $data, array(
			'show'      => 'no' !== ( $s->prog_show ?? 'yes' ),
			'types'     => self::list_value( $s->prog_types ?? '' ),
			'mode'      => (string) ( $s->prog_mode ?? 'sessions' ),
			'deadlines' => 'yes' === ( $s->prog_deadlines ?? 'no' ),
			'register'  => 'no' !== ( $s->prog_register ?? 'yes' ),
		) );
		$data  = DS_Calendar_Data::apply_team_setting( $data, self::show_teams( $s ) );
		$types = self::list_value( $s->types ?? '' );
		$teams = ( self::show_teams( $s ) && 'pick' === ( $s->teams_mode ?? 'all' ) ) ? self::list_value( $s->teams_pick ?? '' ) : array();

		if ( $types || $teams ) {
			$data['events'] = array_values( array_filter( $data['events'], function ( $e ) use ( $types, $teams ) {
				$kind = $e['kind'] ?? '';
				if ( $teams && ( 'prog' === $kind || 'deadline' === $kind ) ) {
					return false; // a one-team calendar is that team's schedule only
				}
				if ( $types && 'deadline' !== $kind && ! DS_Calendar_Data::type_matches( $e, $types ) ) {
					return false; // deadlines follow the Program dates switch, not the type list
				}
				if ( $teams ) {
					$e_teams = wp_list_pluck( $e['teams'], 'n' );
					if ( ! array_intersect( $e_teams, $teams ) ) {
						return false;
					}
				}
				return true;
			} ) );
			if ( $teams ) {
				$data['events']   = DS_Calendar_Data::keep_teams( $data['events'], $teams ); // that team's own time, not "Times vary" (#360)
				$data['teams']    = array_values( array_intersect( $data['teams'], $teams ) );
				$data['programs'] = array(); // a one-team calendar is that team's schedule only
			}
		}
		// "Only the locations I pick" (1.25.0): one venue's calendar, for example a gym's own page.
		$locs = self::pick_locations( $s );
		if ( $locs ) {
			$data['events'] = DS_Calendar_Data::keep_locations( (array) $data['events'], $locs );
		}
		return $data;
	}

	/**
	 * What the browser gets: embedded in the page and from the calendar-data route (1.20.2). `fetched` is when the
	 * schedule was read from LeagueApps and `today` the Eastern date, so a page served from a long page cache can tell
	 * that its copy is old and ask for a newer one.
	 */
	public static function client_data( array $data, $month = '' ) {
		$all   = array_values( (array) ( $data['events'] ?? array() ) );
		$start = substr( DS_Calendar_Data::month_start_day(), 0, 7 );
		$month = preg_match( '/^\d{4}-\d{2}$/', (string) $month ) ? (string) $month : '';
		// The page carries this month onward. A past month (the calendar-data route with ?month=) is sent alone, when a
		// visitor steps back to it, so history never adds weight to the page. `hist` is the oldest month that has
		// anything, for the back arrow.
		$hist = '';
		foreach ( $all as $e ) {
			$m = substr( (string) ( $e['d'] ?? '' ), 0, 7 );
			if ( $m < $start ) {
				$hist = '' === $hist || $m < $hist ? $m : $hist;
			}
		}
		$events = array_values( array_filter( $all, function ( $e ) use ( $start, $month ) {
			$m = substr( (string) ( $e['d'] ?? '' ), 0, 7 );
			return '' !== $month ? $m === $month : $m >= $start;
		} ) );
		return array(
			'events'   => $events,
			'month'    => $month,
			'from'     => $start,
			'hist'     => $hist,
			'teams'    => array_values( (array) ( $data['teams'] ?? array() ) ),
			'locs'     => DS_Calendar_Data::locations( $all ), // every month, so the Location dropdown never changes as months load
			'programs' => array_values( (array) ( $data['programs'] ?? array() ) ),
			'fetched'  => (int) ( $data['fetched'] ?? 0 ),
			'today'    => ( new DateTime( 'now', new DateTimeZone( DS_Calendar_Data::club_tz() ) ) )->format( 'Y-m-d' ),
		);
	}

	/** The venues picked under "Only the locations I pick", or none (every location). */
	public static function pick_locations( $s ) {
		return 'pick' === ( $s->locs_mode ?? 'all' ) ? self::list_value( $s->locs_pick ?? '' ) : array();
	}

	/** "Show team schedules" (on unless switched off). Off = camps, clinics, leagues... only. */
	public static function show_teams( $s ) {
		return 'no' !== (string) ( $s->team_show ?? 'yes' );
	}

	/** BB multi-selects arrive as arrays, button groups as comma strings. */
	public static function list_value( $v ) {
		if ( is_string( $v ) ) {
			$v = explode( ',', $v );
		}
		return array_values( array_filter( array_map( 'trim', (array) $v ), 'strlen' ) );
	}

	/** Builder pickers learn teams and types from the last fetch. */
	public static function team_options() {
		$out = array();
		foreach ( ( DS_Module_UI::form_shown() ? DS_Calendar_Data::known( 'teams' ) : array() ) as $t ) {
			$out[ $t ] = $t;
		}
		return $out ? $out : array( '' => __( 'Teams appear here once the calendar has loaded once', 'ds-toolkit' ) );
	}

	public static function loc_options() {
		$out = array();
		foreach ( ( DS_Module_UI::form_shown() ? DS_Calendar_Data::known( 'locs' ) : array() ) as $l ) {
			$out[ $l ] = $l;
		}
		return $out ? $out : array( '' => __( 'Locations appear here once the calendar has loaded once', 'ds-toolkit' ) );
	}

	public static function type_options() {
		$out = array();
		foreach ( array_unique( array_merge( array( 'Tournament', 'Game', 'Practice', 'League', 'Camp', 'Clinic', 'Class', 'Event' ), DS_Module_UI::form_shown() ? DS_Calendar_Data::known( 'types' ) : array() ) ) as $t ) {
			$out[ $t ] = $t;
		}
		return $out;
	}

	/** Colour field value -> safe CSS colour, or '' when unset (hex, rgb/hsl, var(--x), keyword; nothing else). */
	public static function color( $v ) {
		return DS_Module_UI::color( $v );
	}

	/** Global Styles colours keyed by variable slug ("Primary" -> primary). */
	private static function globals() {
		static $map = null;
		if ( null === $map ) {
			$map    = array();
			$styles = get_option( '_fl_builder_styles' );
			$colors = is_object( $styles ) ? ( $styles->colors ?? array() ) : ( is_array( $styles ) ? ( $styles['colors'] ?? array() ) : array() );
			foreach ( (array) $colors as $c ) {
				$c = (array) $c;
				if ( ! empty( $c['label'] ) && ! empty( $c['color'] ) ) {
					$map[ sanitize_title( $c['label'] ) ] = $c['color'];
				}
			}
		}
		return $map;
	}

	/** Any colour we can resolve (hex, rgb, a Global Styles var) -> array( r, g, b ), else null. */
	public static function rgb( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^var\(\s*--fl-global-([a-z0-9-]+)/i', $v, $m ) ) {
			$g = self::globals();
			return isset( $g[ $m[1] ] ) && 0 !== strpos( (string) $g[ $m[1] ], 'var(' ) ? self::rgb( $g[ $m[1] ] ) : null;
		}
		$v = ltrim( $v, '#' );
		if ( preg_match( '/^[0-9a-f]{3}$/i', $v ) ) {
			$v = $v[0] . $v[0] . $v[1] . $v[1] . $v[2] . $v[2];
		}
		if ( preg_match( '/^([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})/i', $v, $m ) ) {
			return array( hexdec( $m[1] ), hexdec( $m[2] ), hexdec( $m[3] ) );
		}
		if ( preg_match( '/rgba?\(\s*(\d+)\D+(\d+)\D+(\d+)/i', $v, $m ) ) {
			return array( (int) $m[1], (int) $m[2], (int) $m[3] );
		}
		return null;
	}

	public static function hex( array $c ) {
		return sprintf( '#%02x%02x%02x', max( 0, min( 255, (int) round( $c[0] ) ) ), max( 0, min( 255, (int) round( $c[1] ) ) ), max( 0, min( 255, (int) round( $c[2] ) ) ) );
	}

	/** $t share of $a, the rest $b. */
	public static function mix( array $a, array $b, $t ) {
		return array( $a[0] * $t + $b[0] * ( 1 - $t ), $a[1] * $t + $b[1] * ( 1 - $t ), $a[2] * $t + $b[2] * ( 1 - $t ) );
	}

	/** WCAG contrast ratio of two rgb triples. */
	public static function ratio( array $a, array $b ) {
		$lum = function ( $c ) {
			$f = function ( $x ) { $x /= 255; return $x <= 0.03928 ? $x / 12.92 : pow( ( $x + 0.055 ) / 1.055, 2.4 ); };
			return 0.2126 * $f( $c[0] ) + 0.7152 * $f( $c[1] ) + 0.0722 * $f( $c[2] );
		};
		$l1 = $lum( $a ); $l2 = $lum( $b );
		return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
	}

	/**
	 * A soft tint of an event colour, a label colour that is guaranteed 4.5:1 on it AND on
	 * light grey, and a light outline colour, as plain hex (CSS color-mix() would do the tint,
	 * but contrast tools misread it and it cannot promise the label stays readable for any
	 * colour a partner picks).
	 */
	public static function tint_pair( $color ) {
		$base = self::rgb( $color );
		if ( ! $base ) {
			return null;
		}
		$tint = self::mix( $base, array( 255, 255, 255 ), 0.1 );
		$ink  = self::mix( $base, array( 0, 0, 0 ), 0.55 );
		for ( $i = 0; $i < 12 && min( self::ratio( $ink, $tint ), self::ratio( $ink, array( 236, 236, 236 ) ) ) < 4.6; $i++ ) {
			$ink = self::mix( $ink, array( 0, 0, 0 ), 0.8 );
		}
		return array( self::hex( $tint ), self::hex( $ink ), self::hex( self::mix( $base, array( 255, 255, 255 ), 0.4 ) ) );
	}

	/** "One colour" unless set, or unless an older calendar already picked type colours. */
	public static function color_mode( $s ) {
		$mode = (string) ( $s->color_mode ?? '' );
		if ( 'one' === $mode || 'type' === $mode ) {
			return $mode;
		}
		return ( ! empty( $s->c_tour ) || ! empty( $s->c_game ) || ! empty( $s->c_other ) ) ? 'type' : 'one';
	}
}

/* ------------------------------------------------------------------ form */

$ds_la_cal_yes_no = array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) );

$ds_la_cal_color = function ( $label, $help = '' ) {
	$f = array( 'type' => 'color', 'label' => $label, 'default' => '', 'show_reset' => true, 'show_alpha' => false, 'connections' => array( 'color' ), 'preview' => array( 'type' => 'refresh' ) );
	if ( $help ) {
		$f['help'] = $help;
	}
	return $f;
};

FLBuilder::register_module( 'DS_Calendar_Module', array(

	'calendar' => array(
		'title'    => __( 'Calendar', 'ds-toolkit' ),
		'sections' => array(
			'account' => array(
				'title'  => __( 'LeagueApps account', 'ds-toolkit' ),
				'fields' => array(
					'sites_mode' => array(
						'type'    => 'select',
						'label'   => __( 'Show schedules from', 'ds-toolkit' ),
						'default' => 'all',
						'options' => array( 'all' => __( 'Every LeagueApps site saved in DS Toolkit', 'ds-toolkit' ), 'pick' => __( 'Only the sites I pick', 'ds-toolkit' ) ),
						'toggle'  => array( 'pick' => array( 'fields' => array( 'sites_pick' ) ) ),
						'help'    => __( 'The LeagueApps Site ID and key are saved once in Settings > DS Toolkit > LeagueApps, the same place the LeagueApps Programs module reads them.', 'ds-toolkit' ),
					),
					'sites_pick' => array(
						'type'         => 'select',
						'label'        => __( 'Sites', 'ds-toolkit' ),
						'options'      => DS_Calendar_Data::site_options(),
						'multi-select' => true,
					),
				),
			),
			'content' => array(
				'title'  => __( 'What to show', 'ds-toolkit' ),
				'fields' => array(
					'types' => array(
						'type'         => 'select',
						'label'        => __( 'Event types', 'ds-toolkit' ),
						'options'      => DS_Calendar_Module::type_options(),
						'multi-select' => true,
						'help'         => __( 'Leave empty to show every type. Pick one or more to show only those (for example only Tournaments).', 'ds-toolkit' ),
					),
					'team_show' => array(
						'type'    => 'button-group',
						'label'   => __( 'Show team schedules', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'teams_mode' ) ) ),
						'help'    => __( 'Turn off for a programs-only calendar: camps, clinics, classes, leagues, tournaments and events, without the club teams\' games, practices and tournaments. The dropdown then lists programs instead of teams.', 'ds-toolkit' ),
					),
					'teams_mode' => array(
						'type'    => 'select',
						'label'   => __( 'Teams', 'ds-toolkit' ),
						'default' => 'all',
						'options' => array( 'all' => __( 'All teams', 'ds-toolkit' ), 'pick' => __( 'Only the teams I pick', 'ds-toolkit' ) ),
						'toggle'  => array( 'pick' => array( 'fields' => array( 'teams_pick' ) ) ),
						'help'    => __( 'Pick one team to make a single team\'s schedule, for example on that team\'s page.', 'ds-toolkit' ),
					),
					'teams_pick' => array(
						'type'         => 'select',
						'label'        => __( 'Show these teams', 'ds-toolkit' ),
						'options'      => DS_Calendar_Module::team_options(),
						'multi-select' => true,
					),
					'locs_mode' => array(
						'type'    => 'select',
						'label'   => __( 'Locations', 'ds-toolkit' ),
						'default' => 'all',
						'options' => array( 'all' => __( 'All locations', 'ds-toolkit' ), 'pick' => __( 'Only the locations I pick', 'ds-toolkit' ) ),
						'toggle'  => array( 'pick' => array( 'fields' => array( 'locs_pick' ) ) ),
						'help'    => __( 'Pick one location to make that venue\'s schedule, for example on a gym\'s own page. Events with no location in LeagueApps are left out.', 'ds-toolkit' ),
					),
					'locs_pick' => array(
						'type'         => 'select',
						'label'        => __( 'Show these locations', 'ds-toolkit' ),
						'options'      => DS_Calendar_Module::loc_options(),
						'multi-select' => true,
					),
				),
			),
			'programs' => array(
				'title'  => __( 'Program dates', 'ds-toolkit' ),
				'fields' => array(
					'prog_show' => array(
						'type'    => 'button-group',
						'label'   => __( 'Show camps, clinics, classes, leagues, tournaments and events', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'prog_types', 'prog_mode', 'prog_register', 'register_text', 'details_text', 'prog_deadlines' ) ) ),
						'help'    => __( 'From their LeagueApps program dates, so families see everything in one place, not only team schedules. A program that has its own schedule in LeagueApps shows that schedule instead. Club teams always come from their schedules.', 'ds-toolkit' ),
					),
					'prog_types' => array(
						'type'         => 'select',
						'label'        => __( 'Program types', 'ds-toolkit' ),
						'options'      => array( 'Camp' => __( 'Camps', 'ds-toolkit' ), 'Clinic' => __( 'Clinics', 'ds-toolkit' ), 'Class' => __( 'Classes', 'ds-toolkit' ), 'League' => __( 'Leagues', 'ds-toolkit' ), 'Tournament' => __( 'Tournaments', 'ds-toolkit' ), 'Event' => __( 'Events', 'ds-toolkit' ) ),
						'multi-select' => true,
						'help'         => __( 'Leave empty to show every type.', 'ds-toolkit' ),
					),
					'prog_mode' => array(
						'type'    => 'select',
						'label'   => __( 'Show each program as', 'ds-toolkit' ),
						'default' => 'sessions',
						'options' => array( 'sessions' => __( 'Every session (each camp day, each league night)', 'ds-toolkit' ), 'first' => __( 'Its first day only', 'ds-toolkit' ), 'startend' => __( 'Its first and last day', 'ds-toolkit' ) ),
						'help'    => __( 'Season-long programs (a league that plays most days, or one with no set days) always show as a start and an end.', 'ds-toolkit' ),
					),
					'prog_register' => array(
						'type'    => 'button-group',
						'label'   => __( 'Register button in the pop-up', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'help'    => __( 'Only while registration is open in LeagueApps.', 'ds-toolkit' ),
					),
					'register_text'  => array( 'type' => 'text', 'label' => __( 'Register button text', 'ds-toolkit' ), 'default' => __( 'Register', 'ds-toolkit' ), 'size' => 14 ),
					'details_text'   => array( 'type' => 'text', 'label' => __( 'Program page button text', 'ds-toolkit' ), 'default' => __( 'Program details', 'ds-toolkit' ), 'size' => 18, 'help' => __( 'Links to the program on LeagueApps. Leave empty to hide.', 'ds-toolkit' ) ),
					'prog_deadlines' => array(
						'type'    => 'button-group',
						'label'   => __( 'Show registration deadlines', 'ds-toolkit' ),
						'default' => 'no',
						'options' => $ds_la_cal_yes_no,
						'help'    => __( 'Adds a "Registration closes" entry on the last day to register.', 'ds-toolkit' ),
					),
				),
			),
			'views' => array(
				'title'  => __( 'Views', 'ds-toolkit' ),
				'fields' => array(
					'view_desktop' => array(
						'type'    => 'button-group',
						'label'   => __( 'Opens as (computer)', 'ds-toolkit' ),
						'default' => 'month',
						'options' => array( 'month' => __( 'Month', 'ds-toolkit' ), 'list' => __( 'List', 'ds-toolkit' ) ),
					),
					'view_phone' => array(
						'type'    => 'button-group',
						'label'   => __( 'Opens as (phone)', 'ds-toolkit' ),
						'default' => 'list',
						'options' => array( 'month' => __( 'Month', 'ds-toolkit' ), 'list' => __( 'List', 'ds-toolkit' ) ),
						'help'    => __( 'On phones the month view shows a dot on each busy day; tapping the day lists its events underneath.', 'ds-toolkit' ),
					),
					'show_switch' => array(
						'type'    => 'button-group',
						'label'   => __( 'Let visitors switch Month / List', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'month_text', 'list_text' ) ) ),
					),
					'month_text' => array( 'type' => 'text', 'label' => __( 'Month button text', 'ds-toolkit' ), 'default' => __( 'Month', 'ds-toolkit' ), 'size' => 12 ),
					'list_text'  => array( 'type' => 'text', 'label' => __( 'List button text', 'ds-toolkit' ), 'default' => __( 'List', 'ds-toolkit' ), 'size' => 12 ),
					'max_chips'  => array(
						'type'    => 'unit',
						'label'   => __( 'Events per day before "+ more"', 'ds-toolkit' ),
						'default' => '3',
						'slider'  => array( 'min' => 1, 'max' => 6, 'step' => 1 ),
					),
					'show_today' => array( 'type' => 'button-group', 'label' => __( 'Today button', 'ds-toolkit' ), 'default' => 'yes', 'options' => $ds_la_cal_yes_no, 'help' => __( 'Jumps back to this month. Hidden on phones, where today is always marked.', 'ds-toolkit' ) ),
					'show_rail'  => array(
						'type'    => 'button-group',
						'label'   => __( 'Show "Coming up" next to the month', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'rail_title', 'rail_count' ) ) ),
						'help'    => __( 'The next few events beside the month on wide screens, and as a scrolling row under it on tablets.', 'ds-toolkit' ),
					),
					'rail_title' => array( 'type' => 'text', 'label' => __( '"Coming up" heading', 'ds-toolkit' ), 'default' => __( 'Coming up', 'ds-toolkit' ), 'size' => 18 ),
					'rail_count' => array(
						'type'    => 'unit',
						'label'   => __( 'How many', 'ds-toolkit' ),
						'default' => '5',
						'slider'  => array( 'min' => 2, 'max' => 10, 'step' => 1 ),
					),
				),
			),
			'filter' => array(
				'title'  => __( 'Team filter', 'ds-toolkit' ),
				'fields' => array(
					'show_team_filter' => array(
						'type'    => 'button-group',
						'label'   => __( 'Show a team dropdown', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'team_label', 'team_all', 'group_by_age' ) ) ),
					),
					'team_label'   => array( 'type' => 'text', 'label' => __( 'Label', 'ds-toolkit' ), 'default' => __( 'Team', 'ds-toolkit' ), 'size' => 14 ),
					'team_all'     => array( 'type' => 'text', 'label' => __( '"Everyone" option', 'ds-toolkit' ), 'default' => __( 'All teams', 'ds-toolkit' ), 'size' => 14 ),
					'group_by_age' => array(
						'type'    => 'button-group',
						'label'   => __( 'Group teams by age', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'help'    => __( 'Uses the number at the start of the team name ("14 Sunrise" goes under 14s).', 'ds-toolkit' ),
					),
				),
			),
			'loc_filter' => array(
				'title'  => __( 'Location filter', 'ds-toolkit' ),
				'fields' => array(
					'show_loc_filter' => array(
						'type'    => 'button-group',
						'label'   => __( 'Show a location dropdown', 'ds-toolkit' ),
						'default' => 'no',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'loc_label', 'loc_all' ) ) ),
						'help'    => __( 'Lists every location in the schedule, with the same place spelled differently ("BREWER", "Brewer") shown once. It works together with the team dropdown, and only shows when there are at least two locations. A link can open it on one place: add ?location=Brewer to the page address.', 'ds-toolkit' ),
					),
					'loc_label' => array( 'type' => 'text', 'label' => __( 'Label', 'ds-toolkit' ), 'default' => __( 'Location', 'ds-toolkit' ), 'size' => 14 ),
					'loc_all'   => array( 'type' => 'text', 'label' => __( '"Everywhere" option', 'ds-toolkit' ), 'default' => __( 'All locations', 'ds-toolkit' ), 'size' => 14 ),
				),
			),
			'details' => array(
				'title'  => __( 'Event details', 'ds-toolkit' ),
				'fields' => array(
					'show_teams'      => array( 'type' => 'button-group', 'label' => __( 'List the teams going', 'ds-toolkit' ), 'default' => 'yes', 'options' => $ds_la_cal_yes_no ),
					'collapse_after'  => array( 'type' => 'unit', 'label' => __( 'In the list, fold the teams when there are more than', 'ds-toolkit' ), 'default' => '6', 'slider' => array( 'min' => 2, 'max' => 30, 'step' => 1 ) ),
					'website_text'    => array( 'type' => 'text', 'label' => __( 'Event link button', 'ds-toolkit' ), 'default' => __( 'Event website', 'ds-toolkit' ), 'help' => __( 'Shown when the event in LeagueApps has a web address in its description. Leave empty to hide.', 'ds-toolkit' ) ),
					'directions_text' => array( 'type' => 'text', 'label' => __( 'Directions button', 'ds-toolkit' ), 'default' => __( 'Directions', 'ds-toolkit' ), 'help' => __( 'Opens Google Maps at the venue. Leave empty to hide.', 'ds-toolkit' ) ),
				),
			),
			'cal_buttons' => array(
				'title'  => __( 'Calendar buttons', 'ds-toolkit' ),
				'fields' => array(
					'add_show' => array(
						'type'    => 'button-group',
						'label'   => __( 'Add to calendar button in the pop-up', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'add_text' ) ) ),
						'help'    => __( 'Saves that one event to Google Calendar, Apple Calendar, Outlook or any calendar app.', 'ds-toolkit' ),
					),
					'add_text' => array( 'type' => 'text', 'label' => __( 'Add to calendar text', 'ds-toolkit' ), 'default' => __( 'Add to calendar', 'ds-toolkit' ), 'size' => 18 ),
					'sub_show' => array(
						'type'    => 'button-group',
						'label'   => __( 'Subscribe button', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => $ds_la_cal_yes_no,
						'toggle'  => array( 'yes' => array( 'fields' => array( 'sub_text' ) ) ),
						'help'    => __( 'Families add this whole calendar, or just the team picked in the dropdown, to their phone or computer calendar. It keeps itself up to date when the schedule changes in LeagueApps. Shows once the page is published.', 'ds-toolkit' ),
					),
					'sub_text' => array( 'type' => 'text', 'label' => __( 'Subscribe text', 'ds-toolkit' ), 'default' => __( 'Subscribe', 'ds-toolkit' ), 'size' => 14 ),
				),
			),
			'text' => array(
				'title'     => __( 'Messages', 'ds-toolkit' ),
				'collapsed' => true,
				'fields'    => array(
					'empty_text' => array( 'type' => 'text', 'label' => __( 'When nothing is scheduled', 'ds-toolkit' ), 'default' => __( 'No upcoming events yet. Please check back soon.', 'ds-toolkit' ) ),
					'note_text'  => array( 'type' => 'text', 'label' => __( 'Note under the calendar', 'ds-toolkit' ), 'default' => __( 'Times are local.', 'ds-toolkit' ), 'help' => __( 'Times show as the club entered them in LeagueApps, in the club\'s own time zone (for example "Times are Pacific."). Leave empty to hide.', 'ds-toolkit' ) ),
				),
			),
		),
	),

	'style' => array(
		'title'    => __( 'Style', 'ds-toolkit' ),
		'sections' => array(
			'colors' => array(
				'title'  => __( 'Colours', 'ds-toolkit' ),
				'fields' => array(
					'c_brand'  => $ds_la_cal_color( __( 'Main colour', 'ds-toolkit' ), __( 'Events, today, the selected Month/List button and the main pop-up button. Empty = your Global Styles Primary colour. Light tints and readable text versions are worked out from it.', 'ds-toolkit' ) ),
					'c_brand_text' => $ds_la_cal_color( __( 'Text on the main colour', 'ds-toolkit' ), __( 'Empty = picked for you: white, or dark when white would be hard to read on your main colour.', 'ds-toolkit' ) ),
					'c_line'   => $ds_la_cal_color( __( 'Accent line', 'ds-toolkit' ), __( 'A line under each month in the list. Empty = no line.', 'ds-toolkit' ) ),
					'c_text'   => $ds_la_cal_color( __( 'Text', 'ds-toolkit' ) ),
					'c_muted'  => $ds_la_cal_color( __( 'Small text (venue, times)', 'ds-toolkit' ) ),
				),
			),
			'type_colors' => array(
				'title'  => __( 'Event colours', 'ds-toolkit' ),
				'fields' => array(
					'color_mode' => array(
						'type'    => 'button-group',
						'label'   => __( 'Colour events by', 'ds-toolkit' ),
						'default' => 'one',
						'options' => array( 'one' => __( 'One colour', 'ds-toolkit' ), 'type' => __( 'Event type', 'ds-toolkit' ) ),
						'toggle'  => array( 'type' => array( 'fields' => array( 'c_tour', 'c_game', 'c_other' ) ) ),
						'help'    => __( 'One colour uses the main colour for every event. Event type gives tournaments, games and everything else their own colour, with a key under the calendar.', 'ds-toolkit' ),
					),
					'c_tour'  => $ds_la_cal_color( __( 'Tournaments', 'ds-toolkit' ), __( 'Empty = Global Styles Secondary. Events show as a soft tint of this colour with dark text, so any colour stays readable.', 'ds-toolkit' ) ),
					'c_game'  => $ds_la_cal_color( __( 'Games', 'ds-toolkit' ) ),
					'c_other' => $ds_la_cal_color( __( 'Practices, camps, clinics and everything else', 'ds-toolkit' ), __( 'Leagues use the Games colour.', 'ds-toolkit' ) ),
					'chip_style' => array(
						'type'    => 'button-group',
						'label'   => __( 'Event style', 'ds-toolkit' ),
						'default' => 'soft',
						'options' => array( 'soft' => __( 'Soft fill', 'ds-toolkit' ), 'outline' => __( 'Outline', 'ds-toolkit' ), 'bar' => __( 'Side bar only', 'ds-toolkit' ) ),
					),
				),
			),
			'grid' => array(
				'title'  => __( 'Month grid', 'ds-toolkit' ),
				'fields' => array(
					'c_grid'      => $ds_la_cal_color( __( 'Lines', 'ds-toolkit' ), __( 'Grid lines and the border around the calendar.', 'ds-toolkit' ) ),
					'c_cell'      => $ds_la_cal_color( __( 'Calendar background', 'ds-toolkit' ), __( 'Empty = white. Keep it light: the text colours are dark.', 'ds-toolkit' ) ),
					'c_head'      => $ds_la_cal_color( __( 'Weekday row background', 'ds-toolkit' ) ),
					'cell_height' => array(
						'type'       => 'unit',
						'label'      => __( 'Day height', 'ds-toolkit' ),
						'default'    => '120',
						'units'      => array( 'px' ),
						'slider'     => array( 'min' => 80, 'max' => 220, 'step' => 5 ),
						'help'       => __( 'Computer and tablet. Phones use compact days with dots.', 'ds-toolkit' ),
					),
					'radius' => array(
						'type'    => 'unit',
						'label'   => __( 'Corner rounding', 'ds-toolkit' ),
						'default' => '12',
						'units'   => array( 'px' ),
						'slider'  => array( 'min' => 0, 'max' => 20, 'step' => 1 ),
					),
				),
			),
			'text_style' => array(
				'title'  => __( 'Text', 'ds-toolkit' ),
				'fields' => array(
					'title_typo' => array(
						'type'       => 'typography',
						'label'      => __( 'Month title', 'ds-toolkit' ),
						'responsive' => true,
						'preview'    => array( 'type' => 'css', 'selector' => '{node} .dslc-month' ),
						'help'       => __( 'Empty = your site\'s heading font.', 'ds-toolkit' ),
					),
					'event_typo' => array(
						'type'       => 'typography',
						'label'      => __( 'Event names in the list', 'ds-toolkit' ),
						'responsive' => true,
						'preview'    => array( 'type' => 'css', 'selector' => '{node} .dslc-lname' ),
					),
				),
			),
		),
	),
) );
