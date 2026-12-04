<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Programs: which fee a club team shows in the Price column. Stub-style, no WordPress:
 *
 *   php tests/programs-clubteam-price-test.php
 *
 * Why (Green Warriors Soccer, LeagueApps site 50520, Dec 2026): the module showed the first fee set in
 * the order teamFee, freeAgentFee, teamIndividualFee. On a club team the teamFee is what a coach pays to
 * enter the whole team, so two U12 teams with one set showed $665 and $750 where LeagueApps' own widget
 * had shown the free agent fee ($750 and $3,300). Club teams now read freeAgentFee, teamIndividualFee,
 * individualFee, fee, and the team fee last. Leagues, tournaments and the rest keep the old order, because
 * there whole teams register. The fee values below are Green Warriors' own, as the feed sent them.
 */
define('ABSPATH', '/tmp/fake-wp/');
define('MINUTE_IN_SECONDS', 60); define('DAY_IN_SECONDS', 86400);

$GLOBALS['tr'] = array();
$GLOBALS['http'] = array();
$GLOBALS['calls'] = 0;
$GLOBALS['opts'] = array();

function get_transient($k){ return array_key_exists($k,$GLOBALS['tr']) ? $GLOBALS['tr'][$k][0] : false; }
function set_transient($k,$v,$ttl=0){ $GLOBALS['tr'][$k]=array($v,$ttl); return true; }
function delete_transient($k){ unset($GLOBALS['tr'][$k]); return true; }
function get_option($k,$d=''){ return array_key_exists($k,$GLOBALS['opts'])?$GLOBALS['opts'][$k]:$d; }
function update_option($k,$v,$autoload=null){ $GLOBALS['opts'][$k]=$v; return true; }
function do_action($h,$a=null){}
function wp_cache_flush(){}
function is_wp_error($e){ return $e instanceof WP_Error; }
class WP_Error {
  private $c,$m,$d;
  function __construct($c='',$m='',$d=null){ $this->c=$c; $this->m=$m; $this->d=$d; }
  function get_error_message(){ return $this->m; }
  function get_error_data(){ return $this->d; }
}
function wp_remote_get($url,$args=array()){
  $GLOBALS['calls']++;
  $q=&$GLOBALS['http'];
  return count($q)>1 ? array_shift($q) : ($q[0] ?? array('code'=>200,'body'=>'[]','headers'=>array()));
}
function wp_remote_retrieve_response_code($r){ return $r['code'] ?? 0; }
function wp_remote_retrieve_body($r){ return $r['body'] ?? ''; }
function wp_remote_retrieve_header($r,$h){ return $r['headers'][strtolower($h)] ?? ''; }
function wp_json_encode($v){ return json_encode($v); }
function wp_list_pluck($l,$f){ $o=array(); foreach($l as $i){ $o[]=is_array($i)?$i[$f]:$i->$f; } return $o; }
function sanitize_text_field($s){ return trim(strip_tags($s)); }
function esc_url_raw($u){ return $u; }
function __($s,$d=''){ return $s; }
function home_url($p=''){ return 'https://example.org'.$p; }
function date_i18n($f,$t){ return date($f,$t); }
function wp_strip_all_tags($s){ return strip_tags($s); }
class FakeWpdb { public $options='wp_options'; function query($q){ return 0; } }
$wpdb = new FakeWpdb();

require __DIR__ . '/../includes/class-ds-programs-data.php';

$fails = 0;
function chk($l,$g,$w){ global $fails; $ok=($g===$w); if(!$ok)$fails++; printf("  %-78s %s\n",$l,$ok?'ok':"FAIL got=".var_export($g,true)); }

$fails = 0;

$future = ( time() + 50 * 86400 ) * 1000;
$id     = 500;
$p = function ( $name, $type, $fees, $extra = array() ) use ( $future, &$id ) {
	$id++;
	$row = array( 'programId' => $id, 'name' => $name, 'type' => $type, 'mode' => 'YOUTH', 'state' => 'LIVE', 'sport' => 'Soccer',
		'visibility' => 'Public', 'gender' => 'MALE', 'masterProgramId' => 0, 'isMaster' => false, 'startTime' => $future, 'endTime' => $future + 86400000 * 60,
		'registerUrlHtml' => '//greenwarriorssoccer.leagueapps.com/registration/init?bid=' . $id );
	return array_merge( $row, $fees, $extra );
};
$feed = array(
	'prenal' => $p( 'GW U12 Boys Pre-Nal', 'CLUBTEAM', array( 'teamFee' => 665, 'freeAgentFee' => 750, 'teamIndividualFee' => 3300 ) ),
	'white'  => $p( 'GW U12 EDP Boys White', 'CLUBTEAM', array( 'teamFee' => 750, 'freeAgentFee' => 3300, 'teamIndividualFee' => 3300 ) ),
	'u10'    => $p( 'GW U10 EDP Boys', 'CLUBTEAM', array( 'teamIndividualFee' => 3000 ) ),
	'u16'    => $p( 'GW U16 EDP Boys', 'CLUBTEAM', array( 'freeAgentFee' => 800, 'teamIndividualFee' => 1150 ) ),
	'teamonly' => $p( 'Club team with only a team fee', 'CLUBTEAM', array( 'teamFee' => 1200 ) ),
	'zerofa' => $p( 'Club team, free agent fee 0', 'CLUBTEAM', array( 'teamFee' => 500, 'freeAgentFee' => 0, 'teamIndividualFee' => 2000 ) ),
	'lower'  => $p( 'Lower-case type', 'clubteam', array( 'teamFee' => 665, 'freeAgentFee' => 750 ) ),
	'league' => $p( 'Monday 7s - CoEd D2', 'LEAGUE', array( 'teamFee' => 900, 'freeAgentFee' => 90 ) ),
	'camp'   => $p( 'Winter Futsal Program', 'CAMP', array( 'individualFee' => 720 ) ),
	'free'   => $p( 'Free clinic', 'CLINIC', array() ),
);
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array_values( $feed ) ), 'headers' => array() ) );
$site = array( 'site_id' => '50520', 'api_key' => 'k', 'label' => 'Green Warriors' );

$rows = array();
foreach ( DS_Programs_Data::get( array( $site ) )['programs'] as $r ) { $rows[ (int) $r['programId'] ] = $r; }
$price = function ( $k ) use ( $feed, $rows ) { return $rows[ $feed[ $k ]['programId'] ]['price'] ?? null; };

echo "club teams: the family's fee, never the team entry fee first\n";
chk( 'U12 Pre-Nal shows the free agent fee $750 (was the $665 team fee)', $price( 'prenal' ), '$750' );
chk( 'U12 EDP White shows $3,300 (was the $750 team fee)', $price( 'white' ), '$3,300' );
chk( 'U10 EDP with no free agent fee falls to the player fee', $price( 'u10' ), '$3,000' );
chk( 'U16 EDP shows the free agent fee before the player fee', $price( 'u16' ), '$800' );
chk( 'a club team with only a team fee still shows it, never a blank', $price( 'teamonly' ), '$1,200' );
chk( 'a 0 free agent fee is skipped, the player fee shows', $price( 'zerofa' ), '$2,000' );
chk( 'the type matches in any case', $price( 'lower' ), '$750' );

echo "other program types keep the old order\n";
chk( 'a league still shows the team fee first', $price( 'league' ), '$900' );
chk( 'a camp shows its individual fee', $price( 'camp' ), '$720' );
chk( 'no fee at all stays blank', $price( 'free' ), '' );

echo "a club team master listed as its own row\n";
$GLOBALS['tr'] = array();
$m = $p( 'GW 2026/2027 Season Premier Teams', 'CLUBTEAM', array(), array( 'isMaster' => true ) );
$c1 = $p( 'GW U12 Boys Pre-Nal', 'CLUBTEAM', array( 'teamFee' => 665, 'freeAgentFee' => 750 ), array( 'masterProgramId' => $m['programId'] ) );
$c2 = $p( 'GW U12 EDP Boys White', 'CLUBTEAM', array( 'teamFee' => 750, 'freeAgentFee' => 3300 ), array( 'masterProgramId' => $m['programId'] ) );
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array( $m, $c1, $c2 ) ), 'headers' => array() ) );
$grp = null;
foreach ( DS_Programs_Data::get( array( $site ), array(), array(), 'master' )['programs'] as $r ) { if ( (int) $r['programId'] === $m['programId'] ) { $grp = $r; } }
chk( 'the master row spans its children\'s family fees', $grp['price'] ?? null, '$750-$3,300' );

echo "\n" . ( $fails ? "$fails FAILED" : "all passed" ) . "\n";
exit( $fails ? 1 : 0 );
