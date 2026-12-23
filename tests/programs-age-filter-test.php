<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * LeagueApps Programs: the Age filter lists one option per age and matches each program's age limits.
 *
 *   php tests/programs-age-filter-test.php
 *
 * The hosted LeagueApps widget has this filter; the module had an Age column only, and Age Group lists
 * the sub-programs' names. The expected rows per age below were read off a live hosted widget.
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
function row( $id, $name, $min, $max, $master = 0, array $masters = array(), array $children = array() ) {
	global $norm;
	$raw = array( 'programId' => $id, 'name' => $name, 'type' => 'CLUBTEAM', 'state' => 'UPCOMING', 'masterProgramId' => $master, 'minAgeLimit' => $min, 'maxAgeLimit' => $max );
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

echo $fails ? "\n$fails FAILED\n" : "\nALL PASS\n";
exit( $fails ? 1 : 0 );
