<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * LeagueApps Calendar past months (1.23.0). Until then every item that ended before this month was dropped before
 * it was stored, so a team with no practice left this month vanished from the team menu and nobody could look back
 * (Supernova, Dec 2026: "13 Allstars does not appear in the drop down", "I should be able to go back and see previous
 * practices"). Now the last HISTORY_MONTHS are kept on the server; the page still carries this month onward only, and
 * a past month is sent when a visitor steps back to it.
 *
 *   php tests/calendar-history-test.php
 */
define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'MINUTE_IN_SECONDS', 60 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['hist'] = null;
function apply_filters( $h, $v, ...$a ) { return ( 'ds_calendar_history_months' === $h && null !== $GLOBALS['hist'] ) ? $GLOBALS['hist'] : $v; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function __( $s, $d = '' ) { return $s; }
function get_transient( $k ) { return false; }
function get_option( $k, $d = '' ) { return $d; }
function sanitize_title( $s ) { return strtolower( preg_replace( '/\s+/', '-', $s ) ); }
function esc_url_raw( $u ) { return $u; }
class FLBuilderModule { public function __construct( $a = array() ) {} }
class FLBuilder { public static function register_module() {} }
class FLBuilderCSS { public static function typography_field_rule() {} }
class DS_Module_UI { public static function color( $v ) { return $v; } public static function u( $v, $d ) { return $d; } public static function form_shown() { return true; } }
require __DIR__ . '/../includes/class-ds-calendar-data.php';
require __DIR__ . '/../modules/ds-la-calendar/ds-la-calendar.php';

$fails = 0;
function chk( $l, $g, $w ) { global $fails; $ok = ( $g === $w ); if ( ! $ok ) { $fails++; } printf( "  %-84s %s\n", $l, $ok ? 'ok' : 'FAIL got=' . var_export( $g, true ) ); }
$tz    = new DateTimeZone( 'America/New_York' );
$month = function ( $n ) use ( $tz ) { return ( new DateTime( 'first day of this month', $tz ) )->modify( ( $n >= 0 ? '+' : '' ) . $n . ' months' ); };
$day   = function ( $n, $d = 10 ) use ( $month ) { return $month( $n )->format( 'Y-m-' ) . sprintf( '%02d', $d ); };
$ms    = function ( $ymd, $hm ) use ( $tz ) { return ( new DateTime( "$ymd $hm", $tz ) )->getTimestamp() * 1000; };

echo "The history window\n";
chk( 'three past months by default', DS_Calendar_Data::history_months(), 3 );
chk( 'starts on the 1st, three months back', DS_Calendar_Data::history_start_day(), $month( -3 )->format( 'Y-m-d' ) );
$GLOBALS['hist'] = 0;
chk( 'the filter can turn history off (this month onward, as before)', DS_Calendar_Data::history_start_day(), $month( 0 )->format( 'Y-m-d' ) );
$GLOBALS['hist'] = 40;
chk( 'and is capped at 12 months', DS_Calendar_Data::history_months(), 12 );
$GLOBALS['hist'] = null;

$evs = array();
foreach ( array( -5, -3, -1, 0, 2 ) as $n ) {
	$evs[] = array( 'd' => $day( $n ), 'title' => "m$n" );
}
$w = wp_list_pluck_titles( DS_Calendar_Data::window( $evs ) );
function wp_list_pluck_titles( $l ) { return array_map( function ( $e ) { return $e['title']; }, $l ); }
chk( 'window keeps the last three months and everything from this month on', $w, array( 'm-3', 'm-1', 'm0', 'm2' ) );

echo "A team that only played in a past month is still in the team menu\n";
$items = array(
	array( 'scheduleItemType' => 'EVENT', 'eventId' => 1, 'teamName' => '13 Allstars', 'type' => 'Practice', 'title' => 'Practice', 'startDate' => $ms( $day( -1 ), '17:00' ), 'endDate' => $ms( $day( -1 ), '19:00' ), 'location' => 'Gym' ),
	array( 'scheduleItemType' => 'EVENT', 'eventId' => 2, 'teamName' => '14 Allstars', 'type' => 'Practice', 'title' => 'Practice', 'startDate' => $ms( $day( 1 ), '17:00' ), 'endDate' => $ms( $day( 1 ), '19:00' ), 'location' => 'Gym' ),
	array( 'scheduleItemType' => 'STRUCTURED_GAME', 'gameId' => 3, 'team1' => '14 Allstars', 'team2' => 'TBD', 'startTime' => $ms( $day( 1, 12 ), '10:00' ), 'endTime' => $ms( $day( 1, 12 ), '11:00' ), 'locationName' => 'Gym' ),
);
$norm = DS_Calendar_Data::normalise( $items );
chk( '13 Allstars (last month only) and 14 Allstars are both teams', $norm['teams'], array( '13 Allstars', '14 Allstars' ) );
chk( '"TBD" (an opponent not set yet) is not a team to pick', in_array( 'TBD', $norm['teams'], true ), false );
chk( 'placeholder names', array( DS_Calendar_Data::placeholder_team( ' tbd ' ), DS_Calendar_Data::placeholder_team( 'BYE' ), DS_Calendar_Data::placeholder_team( 'TBD Hawks' ) ), array( true, true, false ) );

echo "What the browser gets\n";
$data = array( 'events' => $norm['events'], 'teams' => $norm['teams'], 'programs' => array(), 'fetched' => 1 );
$page = DS_Calendar_Module::client_data( $data );
$past = $month( -1 )->format( 'Y-m' );
chk( 'the page carries this month onward only (history adds nothing to the page)', array_values( array_unique( array_map( function ( $e ) { return substr( $e['d'], 0, 7 ) >= substr( DS_Calendar_Data::month_start_day(), 0, 7 ); }, $page['events'] ) ) ), array( true ) );
chk( 'hist = the oldest past month with events (for the back arrow)', $page['hist'], $past );
chk( 'from = this month', $page['from'], $month( 0 )->format( 'Y-m' ) );
chk( 'the team menu still lists 13 Allstars', in_array( '13 Allstars', $page['teams'], true ), true );
$one = DS_Calendar_Module::client_data( $data, $past );
chk( '?month= sends that month alone', array_values( array_unique( array_map( function ( $e ) { return substr( $e['d'], 0, 7 ); }, $one['events'] ) ) ), array( $past ) );
chk( 'a malformed month is ignored (the page data instead)', DS_Calendar_Module::client_data( $data, '../x' )['month'], '' );

echo "Route and script\n";
$root = dirname( __DIR__ );
$feat = file_get_contents( "$root/features/class-ds-la-calendar.php" );
$js   = file_get_contents( "$root/modules/ds-la-calendar/js/frontend.js" );
chk( 'calendar-data route accepts ?month=', false !== strpos( $feat, "'month' => array( 'type' => 'string', 'default' => '' )" ), true );
chk( 'the route passes it to client_data', false !== strpos( $feat, 'client_data( DS_Calendar_Module::data_for( $settings ), $month )' ), true );
chk( 'back arrow loads a past month on demand', false !== strpos( $js, 'loadMonth(state.ym);render();' ), true );
chk( 'the back arrow reaches the oldest kept month', false !== strpos( $js, 'if(hist&&hist<first){first=hist;}' ), true );
chk( 'the script adds no backslash (Beaver Builder strips them from module JS)', substr_count( $js, chr( 92 ) ), substr_count( (string) shell_exec( 'git -C ' . escapeshellarg( $root ) . ' show origin/main:modules/ds-la-calendar/js/frontend.js' ), chr( 92 ) ) );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
