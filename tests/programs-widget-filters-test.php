<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * LeagueApps Programs: every filter in the hosted widget's Filters tab is in the module, and lists the
 * same programs.
 *
 *   php tests/programs-widget-filters-test.php
 *
 * Until 1.26.0 Age, Program Code, Program State and Registration Type were missing, and the Program Code
 * column was always blank (it read integrationCode; the feed's field is "code"). The rows per age below
 * were read off a live hosted widget; the other rules come from the widget's own code.
 */
define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'DS_TOOLKIT_PATH', dirname( __DIR__ ) . '/' );
define( 'DS_TOOLKIT_URL', 'https://example.test/wp-content/plugins/ds-toolkit/' );
define( 'DS_TOOLKIT_VERSION', 'test' );
define( 'MINUTE_IN_SECONDS', 60 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 );

function __( $s, $d = null ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function esc_url_raw( $s ) { return (string) $s; }
function esc_html__( $s, $d = null ) { return $s; }
function esc_attr__( $s, $d = null ) { return $s; }
function esc_html_e( $s, $d = null ) { echo $s; }
function esc_attr_e( $s, $d = null ) { echo $s; }
function sanitize_title( $s ) { return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', trim( $s ) ) ); }
function sanitize_text_field( $s ) { return trim( (string) $s ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function date_i18n( $f, $t ) { return gmdate( $f, $t ); }
function get_theme_mod( $k, $d = '' ) { return $d; }
function add_action() {} function add_filter() {}
function get_transient( $k ) { return false; } function set_transient() { return true; } function apply_filters( $h, $v ) { return $v; }
function is_admin() { return false; } function is_user_logged_in() { return false; } function current_user_can( $c ) { return false; }
function wp_list_pluck( $l, $f ) { return array_column( array_map( function ( $x ) { return (array) $x; }, (array) $l ), $f ); }
function get_option( $k, $d = false ) { return $d; }
class FLBuilderModule { public $settings; public $node = 'abc123'; public function __construct( $a = array() ) {} }
class FLBuilder { public static function register_module( $c, $f ) {} public static function register_settings_form( $k, $f ) {} public static function __callStatic( $n, $a ) {} }
class FLBuilderCSS { public static function typography_field_rule( $a ) {} }

require DS_TOOLKIT_PATH . 'includes/class-ds-module-ui.php';
require DS_TOOLKIT_PATH . 'includes/class-ds-programs-data.php';
require DS_TOOLKIT_PATH . 'modules/ds-programs/ds-programs.php';

$fails = 0;
function chk( $l, $g, $w ) { global $fails; $ok = ( $g === $w ); if ( ! $ok ) { $fails++; } printf( "  %-78s %s\n", $l, $ok ? 'ok' : 'FAIL got=' . var_export( $g, true ) ); }

$norm = new ReflectionMethod( 'DS_Programs_Data', 'normalize' );
if ( PHP_VERSION_ID < 80100 ) { $norm->setAccessible( true ); }
function row( $id, $name, $min, $max, $master = 0, array $masters = array(), array $children = array(), array $more = array() ) {
	global $norm;
	$raw = $more + array( 'programId' => $id, 'name' => $name, 'type' => 'CLUBTEAM', 'state' => 'UPCOMING', 'masterProgramId' => $master, 'minAgeLimit' => $min, 'maxAgeLimit' => $max );
	return $norm->invoke( null, $raw, $masters, array(), array(), $children );
}
class Age_Module extends DS_Programs_Module {
	public $list = array();
	public function __construct() {}
	public function rows() { return $this->list; }
}
function html( array $rows, array $settings = array() ) {
	$m = new Age_Module();
	$m->list = $rows;
	$m->settings = (object) ( $settings + array( 'filters' => array( (object) array( 'filter_key' => 'age' ) ), 'columns' => array( array( 'col_key' => 'program' ), array( 'col_key' => 'age' ) ) ) );
	ob_start();
	$m->render_programs();
	return ob_get_clean();
}
function options( $h ) {
	if ( ! preg_match( '~<select[^>]*data-ds-programs-filter="age"[^>]*>(.*?)</select>~s', $h, $m ) ) { return null; }
	preg_match_all( '~<option value="([^"]*)"~', $m[1], $o );
	return $o[1];
}
/** Row numbers frontend.js would show for one age: its data-multi rule, a comma list holding the value. */
function shown( $h, $age ) {
	preg_match_all( '~data-i="(\d+)"[^>]*data-f-age="([^"]*)"~', $h, $m, PREG_SET_ORDER );
	$out = array();
	foreach ( $m as $r ) { if ( in_array( (string) $age, array_map( 'trim', explode( ',', $r[2] ) ), true ) ) { $out[] = (int) $r[1]; } }
	return $out;
}

echo "the same rows per age as the hosted widget\n";
$rows = array( row( 1, 'Uniform fee', null, null ), row( 2, '6th to 12th', 11, 19 ), row( 3, '2nd to 5th', 6, 11 ), row( 4, 'Beginners', 4, 8 ) );
$h    = html( $rows );
chk( 'one option per age, youngest first, after "All"', options( $h ), array_merge( array( '' ), array_map( 'strval', range( 4, 19 ) ) ) );
$want = array( 5 => array( 0, 3 ), 6 => array( 0, 2, 3 ), 7 => array( 0, 2, 3 ), 8 => array( 0, 2, 3 ), 9 => array( 0, 2 ), 10 => array( 0, 2 ), 11 => array( 0, 1, 2 ) ) + array_fill( 12, 8, array( 0, 1 ) );
foreach ( $want as $age => $w ) { chk( "age $age", shown( $h, $age ), $w ); }
chk( 'the select matches a comma list', (bool) preg_match( '~data-ds-programs-filter="age"[^>]*data-multi="1"~', $h ), true );
chk( 'the "all" option reads All Ages', false !== strpos( $h, '>All Ages<' ), true );
chk( 'the Age column still shows the range', false !== strpos( $h, '11-19' ) && false !== strpos( $h, '4-8' ), true );
chk( 'frontend.js still splits a multi value on commas', false !== strpos( file_get_contents( DS_TOOLKIT_PATH . 'modules/ds-programs/js/frontend.js' ), "v.split(',')" ), true );

echo "limits open on one side, and wide adult limits\n";
$h = html( array( row( 1, 'Adult', 18, null ), row( 2, 'Masters', 35, 99 ), row( 3, 'Up to 12', null, 12 ), row( 4, 'Teens', 13, 15 ) ) );
chk( 'each names one age, not every age up to 99', options( $h ), array( '', '12', '13', '14', '15', '18', '35' ) );
chk( '18+ is listed at 18 and 35', array( shown( $h, 18 ), shown( $h, 35 ) ), array( array( 0 ), array( 0, 1 ) ) );
chk( '"Up to 12" is listed at 12, not at 13', array( shown( $h, 12 ), shown( $h, 13 ) ), array( array( 2 ), array( 3 ) ) );

echo "main programs and sub-programs\n";
$main = array( 'programId' => 9, 'name' => 'Main', 'minAgeLimit' => 6, 'maxAgeLimit' => 7 );
chk( 'a sub-program without limits takes its main program\'s', row( 1, 'Sub', null, null, 9, array( 9 => $main ) )['ageSpans'], array( array( 6, 7 ) ) );
$kids = array( array( 'minAgeLimit' => 5, 'maxAgeLimit' => 6 ), array( 'minAgeLimit' => 10, 'maxAgeLimit' => 11 ) );
$h    = html( array( row( 9, 'Main', null, null, 0, array(), $kids ), row( 2, 'Other', 8, 8 ) ) );
chk( 'a main program covers its sub-programs\' ages, not the gap between', array( shown( $h, 6 ), shown( $h, 8 ), shown( $h, 10 ) ), array( array( 0 ), array( 1 ), array( 0 ) ) );
chk( 'one sub-program without a limit makes the main program open to all', row( 9, 'Main', null, null, 0, array(), array_merge( $kids, array( array() ) ) )['ageSpans'], array() );

echo "nothing changes where the filter is not used\n";
chk( 'no ages in LeagueApps: the filter hides itself', options( html( array( row( 1, 'A', null, null ), row( 2, 'B', null, null ) ) ) ), null );
$h = html( $rows, array( 'filters' => array( array( 'filter_key' => 'season' ) ) ) );
chk( 'other filters: no Age list and no age attribute', array( options( $h ), strpos( $h, 'data-f-age=' ) ), array( null, false ) );
chk( 'Age is not in the default filters', false === strpos( preg_replace( '~\'ageGroup\'~', '', file_get_contents( DS_TOOLKIT_PATH . 'modules/ds-programs/ds-programs.php' ) ), "array( 'filter_key' => 'age' )" ), true );

echo "every filter of the hosted widget's Filters tab\n";
$widget = array( 'Age' => 'age', 'Day of the Week' => 'days', 'Format' => 'format', 'Gender' => 'gender', 'Level' => 'level', 'Location' => 'location', 'Program Code' => 'code', 'Program State' => 'programState', 'Program Type' => 'type', 'Registration Type' => 'regType', 'Season' => 'season', 'Site' => 'site', 'Sponsor' => 'sponsor', 'Sport' => 'sport', 'Sub Program' => 'ageGroup' );
chk( 'all 15 can be picked', array_keys( array_diff( $widget, array_keys( DS_Programs_Data::filter_options() ) ) ), array() );
chk( 'Age Group is named Sub Program too, in the builder only', array( DS_Programs_Data::filter_options()['ageGroup'], DS_Programs_Data::catalog()['ageGroup']['label'] ), array( 'Age Group / Sub Program', 'Age Group' ) );
chk( 'the two filter-only values are not columns or mapping targets', array_intersect( array( 'programState', 'regType' ), array_merge( array_keys( DS_Programs_Data::column_options() ), array_keys( DS_Programs_Module::map_target_options() ) ) ), array() );

/** One filter's options and the row numbers each would show. */
function lists( array $rows, $key ) {
	$h     = html( $rows, array( 'filters' => array( array( 'filter_key' => $key ) ) ) );
	$multi = ! empty( DS_Programs_Data::catalog()[ $key ]['multi'] );
	if ( ! preg_match( '~<select[^>]*data-ds-programs-filter="' . $key . '"[^>]*>(.*?)</select>~s', $h, $m ) ) { return null; }
	preg_match_all( '~<option value="([^"]+)"~', $m[1], $o );
	preg_match_all( '~data-i="(\d+)"[^>]*data-f-' . strtolower( $key ) . '="([^"]*)"~', $h, $a, PREG_SET_ORDER );
	$out = array();
	foreach ( $o[1] as $v ) {
		$out[ $v ] = array();
		foreach ( $a as $r ) { if ( $multi ? in_array( $v, array_map( 'trim', explode( ',', $r[2] ) ), true ) : $r[2] === $v ) { $out[ $v ][] = (int) $r[1]; } }
	}
	return $out;
}

echo "Program Code\n";
$main = array( 'programId' => 9, 'name' => 'Main', 'code' => '1100 - Training', 'teamFee' => 500 );
$rows = array( row( 1, 'A', null, null, 0, array(), array(), array( 'code' => '42002, 102' ) ), row( 2, 'B', null, null, 9, array( 9 => $main ) ), row( 3, 'C', null, null ) );
chk( 'the value comes from "code", a sub-program without one takes its main program\'s', array_column( $rows, 'code' ), array( '42002, 102', '1100 - Training', '' ) );
chk( 'a code with a comma stays one option', lists( $rows, 'code' ), array( '1100 - Training' => array( 1 ), '42002, 102' => array( 0 ) ) );

echo "Registration Type\n";
$rows = array(
	row( 1, 'Team', null, null, 0, array(), array(), array( 'teamFee' => 500 ) ),
	row( 2, 'Solo', null, null, 0, array(), array(), array( 'freeAgentFee' => 80 ) ),
	row( 3, 'Both', null, null, 0, array(), array(), array( 'teamFee' => 500, 'freeAgentFee' => 80 ) ),
	row( 4, 'No fee', null, null ),
	row( 5, 'Sub of a team program', null, null, 9, array( 9 => $main ) ),
	row( 6, 'Solo sub of a team program', null, null, 9, array( 9 => $main ), array(), array( 'freeAgentFee' => 80 ) ),
);
chk( 'team fee = Full Team, individual fee = Individual', lists( $rows, 'regType' ), array( 'Full Team' => array( 0, 2, 4 ), 'Individual' => array( 1, 2, 5 ) ) );
chk( 'a main program covers its sub-programs\' ways to register', row( 9, 'Main', null, null, 0, array(), array( array( 'teamFee' => 1 ), array( 'freeAgentFee' => 1 ) ) )['regType'], 'Full Team,Individual' );

echo "Program State\n";
$day  = 86400000; $now = time() * 1000;
$reg  = array( 'registerUrlHtml' => '//x.leagueapps.com/r' );
$rows = array(
	row( 1, 'Open', null, null, 0, array(), array(), $reg + array( 'publicRegistrationTime' => $now - $day, 'endRegistrationTime' => $now + $day ) ),
	row( 2, 'Opens soon', null, null, 0, array(), array(), $reg + array( 'publicRegistrationTime' => $now + $day ) ),
	row( 3, 'In season, closed', null, null, 0, array(), array(), $reg + array( 'state' => 'LIVE', 'endRegistrationTime' => $now - $day ) ),
	row( 4, 'In season, open', null, null, 0, array(), array(), $reg + array( 'state' => 'LIVE' ) ),
	row( 5, 'Sold out', null, null, 0, array(), array(), $reg + array( 'registrationStatus' => 'SOLD_OUT' ) ),
	row( 6, 'Cancelled', null, null, 0, array(), array(), $reg + array( 'registrationStatus' => 'CANCELED' ) ),
	row( 7, 'Marked OPEN after it closed', null, null, 0, array(), array(), $reg + array( 'registrationStatus' => 'OPEN', 'endRegistrationTime' => $now - $day ) ),
);
chk( 'the widget\'s four choices', lists( $rows, 'programState' ), array( 'In Season' => array( 2, 3 ), 'Open for Registration' => array( 0, 3 ), 'Open for Registration or Opening Soon' => array( 0, 1, 3 ), 'Upcoming' => array( 0, 1, 4, 5, 6 ) ) );

echo "one element per value (an emoji in a name stays beside its text on phone cards)\n";
$h = html( array( row( 1, "\u{2B50}\u{2B50}2nd Grade", null, null ), row( 2, 'B', null, null ) ), array( 'columns' => array( array( 'col_key' => 'program' ), array( 'col_key' => 'season' ), array( 'col_key' => 'register' ) ) ) );
chk( 'the value is wrapped once', substr_count( $h, "<span class=\"ds-programs-val\">\u{2B50}\u{2B50}2nd Grade</span></td>" ), 1 );
chk( 'an empty value leaves the cell empty, so phones still hide it', preg_match_all( '~ds-programs-td--season"[^>]*></td>~', $h ), 2 );
chk( 'the register cell is not wrapped', preg_match( '~ds-programs-td--register"[^>]*><span class="ds-programs-val"~', $h ), 0 );

echo $fails ? "\n$fails FAILED\n" : "\nALL PASS\n";
exit( $fails ? 1 : 0 );
