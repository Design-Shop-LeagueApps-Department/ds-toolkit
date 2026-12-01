<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Programs: age order of sub-programs with hockey's "O" age groups. Stub-style, no WordPress:
 *
 *   php tests/programs-age-rank-test.php
 *
 * Why (okanagancolorado.hockey, issue #361, 2026-11-30): in "main program then sub-programs" tables the
 * sub-programs read 14U, 16U, 18U, 13O, 15O. Each sub-program's age group is its own name
 * ("OHC Hockey Colorado '26-'27 13O"); age_rank() read "14U" but not "13O", so the O groups ranked 999 and
 * sorted after every U group. They now rank by their number. Labels that already ranked keep their rank.
 */
define('ABSPATH', '/tmp/fake-wp/');
define('MINUTE_IN_SECONDS', 60); define('DAY_IN_SECONDS', 86400);
function __($s,$d=''){ return $s; }

require __DIR__ . '/../includes/class-ds-programs-data.php';

$fails = 0;
function chk($label, $got, $want) {
	global $fails;
	$ok = ( $got === $want );
	if ( ! $ok ) { $fails++; }
	echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . ( $ok ? '' : '  (got ' . var_export( $got, true ) . ', want ' . var_export( $want, true ) . ')' ) . "\n";
}

/** The module's within-group order (ds-programs.php rows()): age rank, then start date, then name. */
function sorted_ages( array $labels ) {
	usort( $labels, function ( $a, $b ) {
		$ra = DS_Programs_Data::age_rank( $a ); $rb = DS_Programs_Data::age_rank( $b );
		return ( $ra !== $rb ) ? $ra <=> $rb : strcasecmp( $a, $b );
	} );
	return array_map( function ( $l ) { return trim( substr( $l, strrpos( $l, ' ' ) ) ); }, $labels );
}

echo "O age groups rank by their number\n";
$p = "OHC Hockey Colorado '26-'27 ";
chk('"' . $p . '13O" ranks 13', DS_Programs_Data::age_rank( $p . '13O' ), 13);
chk('"' . $p . '15O" ranks 15', DS_Programs_Data::age_rank( $p . '15O' ), 15);
chk('"13O" alone ranks 13', DS_Programs_Data::age_rank( '13O' ), 13);
chk('lower-case "18o" ranks 18', DS_Programs_Data::age_rank( '18o Elite' ), 18);

echo "Okanagan's five sub-programs, in the order the feed sends them\n";
$feed = array( $p . '14U', $p . '16U', $p . '18U', $p . '13O', $p . '15O' );
chk('mixed U and O read 13O, 14U, 15O, 16U, 18U', implode( ', ', sorted_ages( $feed ) ), '13O, 14U, 15O, 16U, 18U');

echo "labels that already ranked are unchanged\n";
chk('"14U" still 14', DS_Programs_Data::age_rank( $p . '14U' ), 14);
chk('"U9" still 9', DS_Programs_Data::age_rank( 'U9' ), 9);
chk('"10u Boys" still 10', DS_Programs_Data::age_rank( '10u Boys' ), 10);
chk('"11\\12U" still 12', DS_Programs_Data::age_rank( '11\\12U' ), 12);
chk('"3rd-6th Grade" still 3', DS_Programs_Data::age_rank( '3rd-6th Grade' ), 3);
chk('"15 Open" still 15 (leading number)', DS_Programs_Data::age_rank( '15 Open' ), 15);
chk('U-only table order unchanged', implode( ', ', sorted_ages( array( 'X 16U', 'X 8U', 'X 12U', 'X 10U' ) ) ), '8U, 10U, 12U, 16U');

echo "words that are not an O age group stay unranked\n";
chk('"Adult Open" still last', DS_Programs_Data::age_rank( 'Adult Open' ), 999);
chk('"Group 2 O\'Neill Rink" not an age (space before O)', DS_Programs_Data::age_rank( "Group 2 O'Neill Rink" ), 999);
chk('"Spring 2026 Over 30s" not an age', DS_Programs_Data::age_rank( 'Spring 2026 Over 30s' ), 999);
chk('"Colorado" (letter o, no digit) not an age', DS_Programs_Data::age_rank( 'Colorado Cup' ), 999);

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
