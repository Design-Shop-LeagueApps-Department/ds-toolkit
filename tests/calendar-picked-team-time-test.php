<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Calendar, "Only the teams I pick" (#360): an entry that several teams share shows the picked team's own
 * time, sits in the day by that time, and goes to the Subscribe feed as a timed entry. Before, Okanagan Colorado's
 * 16U calendar read "Times vary by team" and "3 teams" on 51 of 97 entries, listed Strength and Conditioning (3:50 PM
 * for 16U) above Practice (2:30 PM) on Dec 1 because the order came from 14U's 2:15 PM, and the feed sent them all day.
 * The schedule items below are the real ones from okanagancolorado.hockey/teams/16u/ (2026-12-01).
 *
 *   php tests/calendar-picked-team-time-test.php
 */
define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'MINUTE_IN_SECONDS', 60 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 );
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function esc_url_raw( $u, $p = null ) { $p = $p ?: array( 'http', 'https' ); $s = strtolower( (string) parse_url( $u, PHP_URL_SCHEME ) ); return in_array( $s, $p, true ) ? $u : ''; }
function wp_list_pluck( $l, $f ) { $o = array(); foreach ( $l as $i ) { $o[] = is_array( $i ) ? $i[ $f ] : $i->$f; } return $o; }
function __( $s, $d = '' ) { return $s; }
require __DIR__ . '/../includes/class-ds-calendar-data.php';
require __DIR__ . '/../includes/class-ds-calendar-ics.php';

$fails = 0;
function chk( $l, $g, $w ) { global $fails; $ok = ( $g === $w ); if ( ! $ok ) { $fails++; } printf( "  %-74s %s\n", $l, $ok ? 'ok' : 'FAIL got=' . var_export( $g, true ) ); }

$ms = function ( $d, $hm ) { return ( new DateTime( "$d $hm", new DateTimeZone( DS_Calendar_Data::TZ ) ) )->getTimestamp() * 1000; };
// One LeagueApps event per team, as the schedule API returns them; normalise() merges each day/place/title into one entry.
$ev = function ( $id, $team, $title, $type, $loc, $d, $from, $to ) use ( $ms ) {
	return array( 'eventId' => $id, 'teamName' => $team, 'title' => $title, 'type' => $type, 'location' => $loc, 'startDate' => $ms( $d, $from ), 'endDate' => $ms( $d, $to ) );
};
$gm = function ( $id, $t1, $t2, $loc, $d, $from, $to ) use ( $ms ) {
	return array( 'scheduleItemType' => 'STRUCTURED_GAME', 'gameId' => $id, 'team1' => $t1, 'team2' => $t2, 'locationName' => $loc, 'startTime' => $ms( $d, $from ), 'endTime' => $ms( $d, $to ) );
};
$sc   = 'Drill House Sports';
$rink = 'Family Sports Center';
$items = array(
	$ev( 1, 'OHC 14U', 'Strength and Conditioning', 'Training', $sc, '2026-12-01', '14:15', '15:15' ),
	$ev( 2, 'OHC 16U', 'Strength and Conditioning', 'Training', $sc, '2026-12-01', '15:50', '16:50' ),
	$ev( 3, 'OHC 18U', 'Strength and Conditioning', 'Training', $sc, '2026-12-01', '17:00', '18:00' ),
	$ev( 4, 'OHC 13O', 'Practice', 'Practice', $rink, '2026-12-01', '16:50', '17:50' ),
	$ev( 5, 'OHC 15O', 'Practice', 'Practice', $rink, '2026-12-01', '14:30', '15:30' ),
	$ev( 6, 'OHC 16U', 'Practice', 'Practice', $rink, '2026-12-01', '14:30', '15:30' ),
	$ev( 7, 'OHC 18U', 'Practice', 'Practice', $rink, '2026-12-01', '15:40', '16:40' ),
	$ev( 8, 'OHC 13O', 'Coaches corner seminar', 'Other', 'Zoom', '2026-12-01', '19:00', '20:00' ),
	$ev( 9, 'OHC 16U', 'Coaches corner seminar', 'Other', 'Zoom', '2026-12-01', '19:00', '20:00' ),
	$gm( 10, 'OHC 16U', 'Yale Hockey Academy', $rink, '2026-12-04', '11:20', '13:20' ),
	$ev( 11, 'OHC 14U', 'Practice', 'Practice', $rink, '2026-12-04', '07:00', '08:00' ), // not a 16U day: stays out
);
$all = DS_Calendar_Data::normalise( $items );
$day = function ( array $events, $d ) { return array_values( array_filter( $events, function ( $e ) use ( $d ) { return $d === $e['d']; } ) ); };
$find = function ( array $events, $d, $title ) { foreach ( $events as $e ) { if ( $d === $e['d'] && $title === $e['title'] ) { return $e; } } return null; };

echo "Before the fix (normalise() across every team, as data_for() used to pass it on)\n";
$sc_all = $find( $all['events'], '2026-12-01', 'Strength and Conditioning' );
chk( 'Strength and Conditioning is one entry for 3 teams', count( $sc_all['teams'] ), 3 );
chk( '... with no single time ("Times vary by team")', array( $sc_all['time'], $sc_all['times'] ), array( '', true ) );
chk( '... sorted by 14U\'s 2:15 PM', $sc_all['sort'], '14:15' );

// What DS_Calendar_Module::data_for() does with Teams = "Only the teams I pick", OHC 16U.
$picked = array( 'OHC 16U' );
$events = array_values( array_filter( $all['events'], function ( $e ) use ( $picked ) { return (bool) array_intersect( wp_list_pluck( $e['teams'], 'n' ), $picked ); } ) );
$has    = method_exists( 'DS_Calendar_Data', 'keep_teams' );
chk( 'DS_Calendar_Data::keep_teams() exists', $has, true );
$one = $has ? DS_Calendar_Data::keep_teams( $events, $picked ) : $events;

echo "One-team calendar (OHC 16U)\n";
$sc1 = $find( $one, '2026-12-01', 'Strength and Conditioning' );
chk( 'Strength and Conditioning shows 16U\'s own time', $sc1['time'], '3:50 PM – 4:50 PM' );
chk( '... not "Times vary"', $sc1['times'], false );
chk( '... and lists only 16U (no "3 teams" line)', $sc1['teams'], array( array( 'n' => 'OHC 16U', 't' => '3:50 PM – 4:50 PM' ) ) );
$pr1 = $find( $one, '2026-12-01', 'Practice' );
chk( 'Practice shows 16U\'s 2:30 PM', array( $pr1['time'], $pr1['times'], count( $pr1['teams'] ) ), array( '2:30 PM – 3:30 PM', false, 1 ) );
chk( 'Dec 1 is in 16U\'s time order', wp_list_pluck( $day( $one, '2026-12-01' ), 'title' ), array( 'Practice', 'Strength and Conditioning', 'Coaches corner seminar' ) );
chk( '... by 16U\'s starts', wp_list_pluck( $day( $one, '2026-12-01' ), 'sort' ), array( '14:30', '15:50', '19:00' ) );
$g = $find( $one, '2026-12-04', 'OHC 16U vs Yale Hockey Academy' );
chk( 'a game keeps its time', $g ? $g['time'] : null, '11:20 AM – 1:20 PM' );
chk( '14U-only Dec 4 practice stays off the 16U calendar', $find( $one, '2026-12-04', 'Practice' ), null );

echo "Two picked teams (14U + 16U): only theirs, times vary between them\n";
$two = $has ? DS_Calendar_Data::keep_teams( $events, array( 'OHC 14U', 'OHC 16U' ) ) : $events;
$sc2 = $find( $two, '2026-12-01', 'Strength and Conditioning' );
chk( 'Strength and Conditioning lists 14U and 16U only', wp_list_pluck( $sc2['teams'], 'n' ), array( 'OHC 14U', 'OHC 16U' ) );
chk( '... times vary, sorted by the earlier start', array( $sc2['time'], $sc2['times'], $sc2['sort'] ), array( '', true, '14:15' ) );

echo "All teams (dropdown calendar): unchanged\n";
chk( 'keep_teams() with no picked teams changes nothing', $has ? DS_Calendar_Data::keep_teams( $all['events'], array() ) : $all['events'], $all['events'] );

echo "Timed span over two days starts at its start\n";
$span = array( array( 'd' => '2026-12-12', 'title' => 'Showcase', 'kind' => '', 'sort' => '00:00', 'time' => '', 'times' => true,
	'teams' => array( array( 'n' => 'OHC 16U', 't' => 'Fri 3 PM – Sat 5 PM' ), array( 'n' => 'OHC 18U', 't' => 'Fri 9 AM – Sat 1 PM' ) ) ) );
$sp = $has ? DS_Calendar_Data::keep_teams( $span, $picked ) : $span;
chk( '"Fri 3 PM - Sat 5 PM" sorts at 15:00', array( $sp[0]['time'], $sp[0]['sort'] ), array( 'Fri 3 PM – Sat 5 PM', '15:00' ) );

echo "Subscribe feed for the one-team calendar (no team filter, as the page sends it)\n";
$by = array();
foreach ( DS_Calendar_ICS::entries( $one, '', 'example.com', 'America/Denver' ) as $r ) {
	$by[ ( $r['all_day'] ? $r['start'] : $r['start']->format( 'Y-m-d' ) ) . ' ' . $r['summary'] ] = $r;
}
$f = $by['2026-12-01 Strength and Conditioning'] ?? null;
chk( 'Strength and Conditioning is a timed entry', $f ? $f['all_day'] : null, false );
chk( '... at 16U\'s 3:50 PM - 4:50 PM', $f && ! $f['all_day'] ? $f['start']->format( 'H:i' ) . '-' . $f['end']->format( 'H:i' ) : null, '15:50-16:50' );
$p = $by['2026-12-01 Practice'] ?? null;
chk( 'Practice is a timed entry at 2:30 PM', $p && ! $p['all_day'] ? $p['start']->format( 'H:i' ) : null, '14:30' );

echo "data_for() trims the events when teams are picked\n";
$src = (string) file_get_contents( __DIR__ . '/../modules/ds-la-calendar/ds-la-calendar.php' );
chk( 'data_for passes the picked teams through keep_teams()', 1 === preg_match( '/if \( \$teams \) \{\s*\$data\[\'events\'\]\s*= DS_Calendar_Data::keep_teams\( \$data\[\'events\'\], \$teams \)/', $src ), true );

echo $fails ? "FAILED: $fails\n" : "all passed\n";
exit( $fails ? 1 : 0 );
