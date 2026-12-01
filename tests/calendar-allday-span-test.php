<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Calendar: an all-day entry covers its end day (issue #359). LeagueApps ends an all-day entry at
 * midnight of its LAST day, not the day after: Okanagan Hockey Colorado's 16U "Sioux Falls Power Games" is
 * Fri 11 Dec 00:00 to Sun 13 Dec 00:00 (Eastern) and its LeagueApps schedule page reads Fri Dec 11 to Sun Dec 13,
 * but the calendar showed Dec 11 and 12 only, and every other multi-day 16U entry ended a day early the same way.
 * Some teams enter the same kind of entry as 00:00 to 23:59 of the last day (OHC 13O); those were right before
 * and must stay right. A single all-day day comes as start = end.
 *
 * The epochs below are the real ones LeagueApps sent for OHC (site 57390) on 2026-12-01.
 *
 *   php tests/calendar-allday-span-test.php
 */
define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'MINUTE_IN_SECONDS', 60 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 );
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function esc_url_raw( $u, $p = null ) { $p = $p ?: array( 'http', 'https' ); return in_array( strtolower( (string) parse_url( $u, PHP_URL_SCHEME ) ), $p, true ) ? $u : ''; }
function wp_list_pluck( $l, $f ) { $o = array(); foreach ( $l as $i ) { $o[] = is_array( $i ) ? $i[ $f ] : $i->$f; } return $o; }
require __DIR__ . '/../includes/class-ds-calendar-data.php';
require __DIR__ . '/../includes/class-ds-calendar-ics.php';

$fails = 0;
function chk( $l, $g, $w ) { global $fails; $ok = ( $g === $w ); if ( ! $ok ) { $fails++; } printf( "  %-74s %s\n", $l, $ok ? 'ok' : 'FAIL got=' . var_export( $g, true ) ); }
function item( $id, $team, $type, $title, $s, $e, $loc = 'Family Sports Center' ) {
	return array( 'scheduleItemType' => 'EVENT', 'eventId' => $id, 'teamName' => $team, 'type' => $type, 'title' => $title, 'startDate' => $s, 'endDate' => $e, 'description' => '', 'location' => $loc );
}

$items = array(
	// OHC 16U (program 5241588): every multi-day entry ends at midnight of its last day.
	item( 14675389, 'OHC 16U', 'Other', 'Travel Day- Sioux Falls', 1796878800000, 1796878800000 ),
	item( 14675386, 'OHC 16U', 'Other', 'Sioux Falls Power Games', 1796965200000, 1797138000000 ),
	item( 14675412, 'OHC 16U', 'Other', 'AHS Finals Week (Adjusted Schedule)', 1797224400000, 1797570000000 ),
	item( 14675421, 'OHC 16U', 'Other', 'Winter Break', 1797829200000, 1798347600000 ),
	item( 14675458, 'OHC 16U', 'Tournament', 'Chicago Mission', 1799989200000, 1800248400000 ),
	item( 14655546, 'OHC 16U', 'Meeting', 'Travel Day- Southwest WN1647 (midway chicago)', 1800322500000, 1800328800000 ),
	item( 14675493, 'OHC 16U', 'Other', 'State Playoffs', 1801285200000, 1802062800000 ),
	item( 14675504, 'OHC 16U', 'Other', 'Districts- Arizona', 1804136400000, 1804395600000 ),
	// OHC 13O (program 5241553): the same kind of entry as 00:00 to 23:59 of the last day.
	item( 14652492, 'OHC 13O', 'Tournament', 'Arapahoe High School Finals Week', 1797310800000, 1797656340000 ),
	item( 14652503, 'OHC 13O', 'Tournament', 'Winter Break 13O', 1797829200000, 1797915540000 ),
	// A timed entry across midnight still shows on both days.
	item( 9001, 'OHC 16U', 'Other', 'Overnight Bus', ( new DateTime( '2027-01-14 22:00', new DateTimeZone( 'America/New_York' ) ) )->getTimestamp() * 1000, ( new DateTime( '2027-01-15 06:00', new DateTimeZone( 'America/New_York' ) ) )->getTimestamp() * 1000 ),
);
$norm = DS_Calendar_Data::normalise( $items );
$days = array();
foreach ( $norm['events'] as $e ) {
	$days[ $e['title'] ][] = $e['d'];
}
$range = function ( $from, $to ) { $o = array(); for ( $d = new DateTime( $from ); $d->format( 'Y-m-d' ) <= $to; $d->modify( '+1 day' ) ) { $o[] = $d->format( 'Y-m-d' ); } return $o; };

echo "Days on the calendar = days on the LeagueApps schedule page (OHC 16U)\n";
chk( 'Sioux Falls Power Games: Fri 11 to Sun 13 Dec (was 11-12)', $days['Sioux Falls Power Games'] ?? null, $range( '2026-12-11', '2026-12-13' ) );
chk( 'AHS Finals Week: Mon 14 to Fri 18 Dec (was 14-17)', $days['AHS Finals Week (Adjusted Schedule)'] ?? null, $range( '2026-12-14', '2026-12-18' ) );
chk( 'Winter Break: Mon 21 to Sun 27 Dec (was to 26)', $days['Winter Break'] ?? null, $range( '2026-12-21', '2026-12-27' ) );
chk( 'Chicago Mission: Fri 15 to Mon 18 Jan (was to 17)', $days['Chicago Mission'] ?? null, $range( '2027-01-15', '2027-01-18' ) );
chk( 'State Playoffs: Sat 30 Jan to Mon 8 Feb (was to 7 Feb)', $days['State Playoffs'] ?? null, $range( '2027-01-30', '2027-02-08' ) );
chk( 'Districts- Arizona: Thu 4 to Sun 7 Mar (was to 6)', $days['Districts- Arizona'] ?? null, $range( '2027-03-04', '2027-03-07' ) );
chk( 'single all-day day (start = end): that day only', $days['Travel Day- Sioux Falls'] ?? null, array( '2026-12-10' ) );

echo "Unchanged\n";
chk( '00:00 to 23:59 of the last day: Tue 15 to Fri 18 Dec', $days['Arapahoe High School Finals Week'] ?? null, $range( '2026-12-15', '2026-12-18' ) );
chk( '00:00 to 23:59 the same day: one day', $days['Winter Break 13O'] ?? null, array( '2026-12-21' ) );
chk( 'timed entry: its own day, with its times', $days['Travel Day- Southwest WN1647 (midway chicago)'] ?? null, array( '2027-01-18' ) );
chk( 'timed entry across midnight: both days', $days['Overnight Bus'] ?? null, array( '2027-01-14', '2027-01-15' ) );
$sf = null; $tr = null;
foreach ( $norm['events'] as $e ) {
	if ( 'Sioux Falls Power Games' === $e['title'] ) { $sf = $e; }
	if ( 0 === strpos( $e['title'], 'Travel Day- Southwest' ) ) { $tr = $e; }
}
chk( 'all-day entries carry no time', array( $sf['time'] ?? 'x', $sf['teams'][0]['t'] ?? 'x' ), array( '', '' ) );
chk( 'a timed entry keeps its time text', $tr['time'] ?? null, '8:35 PM – 10:20 PM' );

echo "Subscribe feed (the 16U team's Subscribe link)\n";
$ics = DS_Calendar_ICS::build( $norm['events'], 't:OHC 16U', 'Okanagan Hockey Colorado', 'okanagancolorado.hockey', 'America/Denver' );
$ev  = array();
foreach ( explode( "BEGIN:VEVENT\r\n", $ics ) as $block ) {
	if ( preg_match( '/^SUMMARY:(.*)$/m', $block, $s ) && preg_match( '/^DTSTART;VALUE=DATE:(\d+)\r?$/m', $block, $a ) && preg_match( '/^DTEND;VALUE=DATE:(\d+)\r?$/m', $block, $b ) ) {
		$ev[ trim( str_replace( '\\', '', $s[1] ) ) ] = $a[1] . '-' . $b[1];
	}
}
chk( 'Sioux Falls: one entry 11 Dec to 13 Dec (DTEND 14 Dec, exclusive)', $ev['Sioux Falls Power Games (OHC 16U)'] ?? null, '20261211-20261214' );
chk( 'AHS Finals Week: DTEND 19 Dec', $ev['AHS Finals Week (Adjusted Schedule) (OHC 16U)'] ?? null, '20261214-20261219' );
chk( 'Winter Break: DTEND 28 Dec', $ev['Winter Break (OHC 16U)'] ?? null, '20261221-20261228' );
chk( 'Chicago Mission: DTEND 19 Jan', $ev['Chicago Mission (OHC 16U)'] ?? null, '20270115-20270119' );
chk( 'State Playoffs: DTEND 9 Feb', $ev['State Playoffs (OHC 16U)'] ?? null, '20270130-20270209' );
chk( 'Districts- Arizona: DTEND 8 Mar', $ev['Districts- Arizona (OHC 16U)'] ?? null, '20270304-20270308' );
chk( 'Travel Day: one day', $ev['Travel Day- Sioux Falls (OHC 16U)'] ?? null, '20261210-20261211' );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
