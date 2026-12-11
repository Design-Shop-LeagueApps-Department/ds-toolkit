<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Programs: early bird / regular / late pricing and the processing fee (1.24.0). Stub-style:
 *
 *   php tests/programs-price-tiers-test.php
 *
 * Why (Core 5 Flag Football, LeagueApps site 47635, Dec 2026): LeagueApps' own widget showed "$219 +3%
 * Processing Fee, Regular Pricing, 4 days left" while the module showed the regular fee only, which would have
 * stayed $219 after the late price ($249) began. The feed sends earlyFreeAgentFee / freeAgentFee /
 * lateFreeAgentFee, the dates earlyRegistrationTime / regularRegistrationTime / lateRegistrationTime and
 * percentageProcessingFee, and leaves the keys out when a program has no tiers. Fees below are Core 5's own.
 */
define('ABSPATH', '/tmp/fake-wp/');
define('MINUTE_IN_SECONDS', 60); define('HOUR_IN_SECONDS', 3600); define('DAY_IN_SECONDS', 86400);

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

$now = time();
$ms  = function ( $days ) use ( $now ) { return (int) ( ( $now + $days * 86400 ) * 1000 ); };
$id  = 900;
$p = function ( $name, $extra ) use ( $ms, &$id ) {
	$id++;
	return array_merge( array( 'programId' => $id, 'name' => $name, 'type' => 'LEAGUE', 'mode' => 'YOUTH', 'state' => 'LIVE', 'sport' => 'Flag Football',
		'visibility' => 'Public', 'gender' => 'FEMALE', 'masterProgramId' => 0, 'isMaster' => false, 'startTime' => $ms( 35 ), 'endTime' => $ms( 80 ),
		'registerUrlHtml' => '//core5flagfootball.leagueapps.com/registration/init?bid=' . $id ), $extra );
};
$tiers = function ( $early, $reg, $late ) use ( $ms ) {
	return array( 'earlyFreeAgentFee' => 199.0, 'freeAgentFee' => 219.0, 'lateFreeAgentFee' => 249.0, 'percentageProcessingFee' => 3.0,
		'earlyRegistrationTime' => $ms( $early ), 'regularRegistrationTime' => $ms( $reg ), 'lateRegistrationTime' => $ms( $late ), 'endRegistrationTime' => $ms( 45 ) );
};
$feed = array(
	'regular'  => $p( '13U Girls Flag (regular now, late in 3.5 days)', $tiers( -56, -44, 3.5 ) ),
	'early'    => $p( 'Early bird now', $tiers( -2, 10, 30 ) ),
	'late'     => $p( 'Late now', $tiers( -60, -50, -1 ) ),
	'before'   => $p( 'Registration not open yet', $tiers( 5, 15, 30 ) ),
	'plain'    => $p( 'No tiers (Supernova style)', array( 'freeAgentFee' => 450.0 ) ),
	'homeschool' => $p( 'Homeschool waitlist: early and late amounts, no regular fee or dates', array( 'earlyFreeAgentFee' => 199.0, 'lateFreeAgentFee' => 249.0 ) ),
	'earlyonly'=> $p( 'Early bird only, no late', array( 'earlyFreeAgentFee' => 99.0, 'freeAgentFee' => 129.0, 'earlyRegistrationTime' => $ms( -10 ), 'regularRegistrationTime' => $ms( 2 ), 'percentageProcessingFee' => 2.5 ) ),
);
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array_values( $feed ) ), 'headers' => array() ) );
$site = array( 'site_id' => '47635', 'api_key' => 'k', 'label' => 'Core 5' );
$rows = array();
foreach ( DS_Programs_Data::get( array( $site ) )['programs'] as $r ) { $rows[ (int) $r['programId'] ] = $r; }
$row = function ( $k ) use ( $feed, $rows ) { return $rows[ $feed[ $k ]['programId'] ] ?? array(); };
$tier = function ( $k ) use ( $row ) { $t = $row( $k )['priceTiers'] ?? array(); return $t ? $t[ DS_Programs_Data::tier_now( $t ) ]['key'] : ''; };

echo "today's price follows the tiers\n";
chk( 'regular period: $219 (the widget showed $219, Regular Pricing)', $row( 'regular' )['price'] ?? null, '$219' );
chk( 'regular period: tier is regular', $tier( 'regular' ), 'regular' );
chk( 'three tiers, oldest first', array_column( $row( 'regular' )['priceTiers'] ?? array(), 'key' ), array( 'early', 'regular', 'late' ) );
chk( 'days left until the late price: 4 (3.5 days, rounded up like the widget)', (int) ceil( ( ( $row( 'regular' )['priceTiers'][2]['from'] ?? 0 ) - time() ) / 86400 ), 4 );
chk( 'early bird period: $199', $row( 'early' )['price'] ?? null, '$199' );
chk( 'late period: $249, not the regular $219', $row( 'late' )['price'] ?? null, '$249' );
chk( 'late period: tier is late', $tier( 'late' ), 'late' );
chk( 'before registration opens: the first (early bird) price', $row( 'before' )['price'] ?? null, '$199' );
chk( 'early bird then regular only: two tiers', array_column( $row( 'earlyonly' )['priceTiers'] ?? array(), 'key' ), array( 'early', 'regular' ) );

echo "programs without tiers are unchanged\n";
chk( 'no tier keys: the fee as before', $row( 'plain' )['price'] ?? null, '$450' );
chk( 'no tier keys: no tiers', $row( 'plain' )['priceTiers'] ?? null, array() );
chk( 'early and late amounts with no regular fee or dates: no price (the widget said N/A)', $row( 'homeschool' )['price'] ?? null, '' );
chk( 'and no tiers', $row( 'homeschool' )['priceTiers'] ?? null, array() );

echo "processing fee\n";
chk( '3.0 reads 3%', $row( 'regular' )['priceFee'] ?? null, '3%' );
chk( '2.5 reads 2.5%', $row( 'earlyonly' )['priceFee'] ?? null, '2.5%' );
chk( 'none: empty', $row( 'plain' )['priceFee'] ?? null, '' );

echo "a main program listed as its own row\n";
$GLOBALS['tr'] = array();
$m  = $p( 'Anthem ALL GIRLS FLAG FOOTBALL - WINTER 2027', array( 'isMaster' => true ) );
$c1 = $p( '11U Girls Flag', array_merge( $tiers( -56, -44, -1 ), array( 'masterProgramId' => $m['programId'] ) ) );
$c2 = $p( 'High School Girls Flag', array_merge( $tiers( -56, -44, 3.5 ), array( 'masterProgramId' => $m['programId'] ) ) );
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array( $m, $c1, $c2 ) ), 'headers' => array() ) );
$grp = null;
foreach ( DS_Programs_Data::get( array( $site ), array(), array(), 'master' )['programs'] as $r ) { if ( (int) $r['programId'] === $m['programId'] ) { $grp = $r; } }
chk( 'its range uses each division\'s price today ($219 regular, $249 late)', $grp['price'] ?? null, '$219-$249' );

echo "a partner's own price field\n";
$GLOBALS['tr'] = array();
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array( array_merge( $feed['regular'], array( 'sponsor' => '$300 all in' ) ) ) ), 'headers' => array() ) );
$o = DS_Programs_Data::get( array( $site ), array( 'price' => 'sponsor' ) )['programs'][0] ?? array();
chk( 'mapping replaces the price', $o['price'] ?? null, '$300 all in' );
chk( 'and drops the tiers, so the line under it never contradicts it', $o['priceTiers'] ?? null, array() );

echo "the widget's other columns (1.24.0)\n";
$GLOBALS['tr'] = array();
$cols_row = $p( '15U Open Division', array( 'freeAgentFee' => 219.0, 'teamFee' => 1500.0, 'teamIndividualFee' => 175.5, 'endRegistrationTime' => 1800853200000,
	'scheduleTimes' => '6:00 PM - 9:00 PM', 'minAgeLimit' => 13, 'maxAgeLimit' => 15, 'remainingPlayers' => 12, 'remainingFreeAgents' => 0, 'remainingTeamCount' => 3,
	'maxPlayersCount' => 40, 'maxFreeAgentsCount' => 10, 'maxTeamsCount' => 8, 'integrationCode' => 'ANTH-W27-15U' ) );
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array( $cols_row ) ), 'headers' => array() ) );
$c = DS_Programs_Data::get( array( $site ) )['programs'][0] ?? array();
chk( 'Registration End Date (Core 5 widget column; 00:00 ET on the 25th = through the 24th)', $c['regEnd'] ?? null, '01/24/2027' );
$GLOBALS['tr'] = array();
$mid = ( new DateTime( '2027-01-25 00:00:00', new DateTimeZone( 'America/New_York' ) ) )->getTimestamp();
$GLOBALS['http'] = array( array( 'code' => 200, 'body' => json_encode( array( array_merge( $cols_row, array( 'endRegistrationTime' => $mid * 1000 ) ) ) ), 'headers' => array() ) );
$c2 = DS_Programs_Data::get( array( $site ) )['programs'][0] ?? array();
chk( 'a midnight close shows the last day to register (Core 5: 01/24/2027, as the widget)', $c2['regEnd'] ?? null, '01/24/2027' );
chk( 'Time', $c['time'] ?? null, '6:00 PM - 9:00 PM' );
chk( 'Age', $c['age'] ?? null, '13-15' );
chk( 'Player / Free Agent / Team spots left, apart', array( $c['playerSpots'] ?? null, $c['freeAgentSpots'] ?? null, $c['teamSpots'] ?? null ), array( '12', '0', '3' ) );
chk( 'Max Players / Free Agents / Teams', array( $c['maxPlayers'] ?? null, $c['maxFreeAgents'] ?? null, $c['maxTeams'] ?? null ), array( '40', '10', '8' ) );
chk( 'Team Price and Team Player Price', array( $c['teamPrice'] ?? null, $c['teamPlayerPrice'] ?? null ), array( '$1,500', '$175.50' ) );
chk( 'Program Code and Site', array( $c['code'] ?? null, $c['site'] ?? null ), array( 'ANTH-W27-15U', 'Core 5' ) );
chk( 'age shapes', array( DS_Programs_Data::age_range( 8, null ), DS_Programs_Data::age_range( null, 12 ), DS_Programs_Data::age_range( 10, 10 ), DS_Programs_Data::age_range( null, null ) ), array( '8+', 'Up to 12', '10', '' ) );
$opts = DS_Programs_Data::column_options();
chk( 'every new column can be picked', count( array_intersect( array( 'regEnd', 'time', 'age', 'playerSpots', 'freeAgentSpots', 'teamSpots', 'maxPlayers', 'maxFreeAgents', 'maxTeams', 'teamPrice', 'teamPlayerPrice', 'code', 'site' ), array_keys( $opts ) ) ), 13 );

echo "the script\n";
$js = file_get_contents( __DIR__ . '/../modules/ds-programs/js/frontend.js' );
chk( 'moves to the next price on a cached page (data-ds-tiers)', false !== strpos( $js, "querySelectorAll('[data-ds-tiers]')" ), true );
$blk = substr( $js, (int) strpos( $js, 'function tiers(root)' ), 1600 );
chk( 'the tier code has no backslash (Beaver Builder strips them from module JS)', array( strlen( $blk ) > 800, substr_count( $blk, chr( 92 ) ) ), array( true, 0 ) );

echo "\n" . ( $fails ? "$fails FAILED" : "all passed" ) . "\n";
exit( $fails ? 1 : 0 );
