<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Calendar, Location filter (1.25.0): one dropdown option per venue whatever the spelling, no empty option,
 * "Only the locations I pick" keeps that venue's events, and the setting is off by default so existing calendars do not
 * change. Asked for by partners on 2026-12-16 (Faith via Iris, and Kelsey with the Supernova calendar). wickednevbc's
 * calendar has 5 venues, one of them written "BREWER" on some events, and events with no location.
 *
 *   php tests/calendar-locations-test.php
 */
define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'MINUTE_IN_SECONDS', 60 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 );
function __( $s, $d = '' ) { return $s; }
require __DIR__ . '/../includes/class-ds-calendar-data.php';

$fails = 0;
function chk( $l, $g, $w ) { global $fails; $ok = ( $g === $w ); if ( ! $ok ) { $fails++; } printf( "  %-74s %s\n", $l, $ok ? 'ok' : 'FAIL got=' . var_export( $g, true ) ); }

$e = function ( $loc, $title = 'Practice' ) { return array( 'd' => '2026-12-20', 'title' => $title, 'loc' => $loc, 'teams' => array() ); };

echo "loc_key\n";
chk( 'case and outer spaces ignored', DS_Calendar_Data::loc_key( '  BREWER ' ), 'brewer' );
chk( 'inner runs of spaces read as one', DS_Calendar_Data::loc_key( "Brewer  \t Gym" ), 'brewer gym' );
chk( 'blank stays blank', DS_Calendar_Data::loc_key( '   ' ), '' );
chk( 'null is blank', DS_Calendar_Data::loc_key( null ), '' );

echo "locations\n";
$events = array(
	$e( 'Brewer' ), $e( 'Brewer' ), $e( 'BREWER' ), $e( 'Brewer ' ),
	$e( 'Pawling Gym' ), $e( 'pawling  gym' ),
	$e( '' ), $e( '   ' ), array( 'd' => '2026-12-21', 'title' => 'Deadline' ), // no loc key at all
	$e( 'Danbury Sports Dome' ),
	$e( 'ALL CAPS ONLY' ),
	$e( 'Field 10' ), $e( 'Field 2' ),
);
$locs = DS_Calendar_Data::locations( $events );
chk( 'one name per venue, blanks dropped, natural order', $locs, array( 'ALL CAPS ONLY', 'Brewer', 'Danbury Sports Dome', 'Field 2', 'Field 10', 'Pawling Gym' ) );
chk( 'the spelling used most wins over all capitals', in_array( 'BREWER', $locs, true ), false );
$tie = DS_Calendar_Data::locations( array( $e( 'BREWER' ), $e( 'Brewer' ) ) );
chk( 'a tie goes to the one that is not all capitals', $tie, array( 'Brewer' ) );
$most = DS_Calendar_Data::locations( array( $e( 'BREWER' ), $e( 'BREWER' ), $e( 'Brewer' ) ) );
chk( 'used more often wins even in capitals', $most, array( 'BREWER' ) );
chk( 'no events, no locations', DS_Calendar_Data::locations( array() ), array() );
chk( 'only blank locations, no locations', DS_Calendar_Data::locations( array( $e( '' ), $e( ' ' ) ) ), array() );

echo "keep_locations\n";
$kept = DS_Calendar_Data::keep_locations( $events, array( 'brewer' ) );
chk( 'picked venue keeps every spelling of it', count( $kept ), 4 );
chk( 'and nothing else', array_values( array_unique( array_map( function ( $x ) { return DS_Calendar_Data::loc_key( $x['loc'] ); }, $kept ) ) ), array( 'brewer' ) );
chk( 'two venues picked', count( DS_Calendar_Data::keep_locations( $events, array( 'Brewer', 'PAWLING GYM' ) ) ), 6 );
chk( 'nothing picked = every event', count( DS_Calendar_Data::keep_locations( $events, array() ) ), count( $events ) );
chk( 'a blank pick = every event', count( DS_Calendar_Data::keep_locations( $events, array( ' ' ) ) ), count( $events ) );
chk( 'events with no location are not at a picked venue', count( DS_Calendar_Data::keep_locations( array( $e( '' ) ), array( 'Brewer' ) ) ), 0 );
chk( 'keys renumbered', array_keys( $kept ), array( 0, 1, 2, 3 ) );

echo "settings (read from the module file)\n";
$src = file_get_contents( __DIR__ . '/../modules/ds-la-calendar/ds-la-calendar.php' );
$field = substr( $src, (int) strpos( $src, "'show_loc_filter' => array(" ), 400 );
chk( 'Location dropdown is off by default', (bool) preg_match( "/'default'\\s*=>\\s*'no'/", substr( $field, 0, (int) strpos( $field, "'options'" ) ) ), true );
chk( 'Locations default to all', (bool) preg_match( "/'locs_mode'\\s*=>\\s*array\\([^;]*?'default'\\s*=>\\s*'all'/s", $src ), true );
chk( 'no section keyed data (BB 2.12 hides it, #373)', (bool) preg_match( "/^\\t{3}'data'\\s*=>\\s*array/m", $src ), false );
$js = file_get_contents( __DIR__ . '/../modules/ds-la-calendar/js/frontend.js' );
chk( 'front end makes the same key', strpos( $js, "replace(/\\s+/g,' ').trim().toLowerCase()" ) !== false, true );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
