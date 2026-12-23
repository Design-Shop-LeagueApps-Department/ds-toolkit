<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * LeagueApps Programs: the recurring billing price ("$125 / month"), read from the program's public page. Stub-style:
 *
 *   php tests/programs-recurring-price-test.php
 *
 * Why (DHR Sports Center, LeagueApps site 20796, Dec 2026): families pay $125 a month, and the module showed $104,
 * the base fee, because the public API has no recurring price at all. The page fragments below are LeagueApps' own
 * markup, shortened. The other half of what is checked here is restraint: which pages are asked for, how often, and
 * what happens when LeagueApps says no.
 */
define('ABSPATH', '/tmp/fake-wp/');
define('MINUTE_IN_SECONDS', 60); define('HOUR_IN_SECONDS', 3600); define('DAY_IN_SECONDS', 86400);

$GLOBALS['tr'] = array(); $GLOBALS['opts'] = array(); $GLOBALS['pages'] = array(); $GLOBALS['urls'] = array();
$GLOBALS['sched'] = array(); $GLOBALS['purged'] = 0; $GLOBALS['feed'] = '[]';

function get_transient($k){ return array_key_exists($k,$GLOBALS['tr']) ? $GLOBALS['tr'][$k][0] : false; }
function set_transient($k,$v,$ttl=0){ $GLOBALS['tr'][$k]=array($v,$ttl); return true; }
function delete_transient($k){ unset($GLOBALS['tr'][$k]); return true; }
function get_option($k,$d=''){ return array_key_exists($k,$GLOBALS['opts'])?$GLOBALS['opts'][$k]:$d; }
function update_option($k,$v,$autoload=null){ $GLOBALS['opts'][$k]=$v; $GLOBALS['autoload'][$k]=$autoload; return true; }
function do_action($h,$a=null){}
function has_action($h,$c=null){ return isset($GLOBALS['hooks'][$h]); }
function add_action($h,$c){ $GLOBALS['hooks'][$h]=$c; }
function wp_next_scheduled($h,$a=array()){ return isset($GLOBALS['sched'][$h.serialize($a)]) ? 1 : false; }
function wp_schedule_single_event($t,$h,$a=array()){ $GLOBALS['sched'][$h.serialize($a)]=$t; return true; }
function is_wp_error($e){ return $e instanceof WP_Error; }
class WP_Error { private $m; function __construct($c='',$m='',$d=null){ $this->m=$m; } function get_error_message(){ return $this->m; } function get_error_data(){ return null; } }
function wp_remote_get($url,$args=array()){
  if ( false !== strpos($url,'public.leagueapps.io') ) { return array('code'=>200,'body'=>$GLOBALS['feed'],'headers'=>array()); }
  $GLOBALS['urls'][]=$url; $GLOBALS['args']=$args;
  $r=$GLOBALS['pages'][ preg_match('#/(\d+)\?#',$url,$m) ? (int)$m[1] : 0 ] ?? 404;
  if ( $r instanceof WP_Error || is_array($r) ) { return $r; }
  return is_int($r) ? array('code'=>$r,'body'=>'','headers'=>array()) : array('code'=>200,'body'=>$r,'headers'=>array());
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
class WpeCommon { static function purge_varnish_cache(){ $GLOBALS['purged']++; } }
$wpdb = null; // DS_Lock: no database, nothing to race with

require __DIR__ . '/../includes/class-ds-programs-data.php';

$fails = 0;
function chk($l,$g,$w){ global $fails; $ok=($g===$w); if(!$ok)$fails++; printf("  %-86s %s\n",$l,$ok?'ok':"FAIL got=".var_export($g,true)); }

$dl = function ( $heading, array $spans ) {
	$s = '';
	foreach ( $spans as $x ) { $s .= "\n      <span>$x</span>"; }
	return '<dl class="first"><dt>' . $heading . '</dt><dd class="regular-price"><link href="https://x.example/program-fees.css?v=1" rel="stylesheet" />'
		. "\n<div class=\"recurringBillingFees\">\n  <span class=\"tag\">Recurring</span>\n  <div class=\"fees\">$s\n  </div>\n</div></dd></dl>";
};
$page = function ( $fees ) {
	return '<html><body><div class="mod"><div class="base-fees clr">' . $fees . '</div></div><!-- League Description (if included) --><div class="mod"><p>Tuition was Monthly: $999.00 last year</p></div></body></html>';
};
$installments = $page( '<dl class="first"><dt>Group Fees</dt><dd><span class="tag">Price per group may vary</span></dd><dd><span class="tag">Payment Plans Available</span></dd></dl>' );

echo "reading the page\n";
$P = 'DS_Program_Plans';
chk('monthly', $P::parse($page($dl('Individual Fees',array('Monthly: $125.00')))), array(array('Individual Fees',array(array(125.0,125.0,'month')))));
chk('yearly', $P::parse($page($dl('Individual Fees',array('Yearly: $75.00')))), array(array('Individual Fees',array(array(75.0,75.0,'year')))));
chk('a range and a thousands comma', $P::parse($page($dl('Team Fees',array('Monthly: $1,000.00 - $1,250.50')))), array(array('Team Fees',array(array(1000.0,1250.5,'month')))));
chk('a cadence we have not seen keeps its own word', $P::parse($page($dl('Individual Fees',array('Every 2 weeks: $40.00')))), array(array('Individual Fees',array(array(40.0,40.0,'every 2 weeks')))));
chk('two sections', count($P::parse($page($dl('Team Fees',array('Monthly: $500.00')).$dl('Individual Fees',array('Monthly: $50.00'))))), 2);
chk('an installment program has fees and nothing recurring', $P::parse($installments), array());
chk('the club\'s own description is never read as a price', $P::parse($page('<dl><dt>Individual Fees</dt></dl>')), array());
chk('no fee block (a sign-in page, a new design): not recognised', $P::parse('<html><body>Sign in</body></html>'), null);
chk('a recurring block without an amount: not recognised', $P::parse($page($dl('Individual Fees',array('Monthly')))), null);

echo "how it reads\n";
chk('one price', $P::text(array(array(125.0,125.0,'month'))), '$125 / month');
chk('cents are kept', $P::text(array(array(83.2,83.2,'month'))), DS_Programs_Data::money(83.2) . ' / month');
chk('two monthly plans become a range', $P::text(array(array(70.0,70.0,'month'),array(50.0,50.0,'month'))), '$50-$70 / month');
chk('two cadences', $P::text(array(array(75.0,75.0,'year'),array(100.0,125.0,'month'))), '$75 / year or $100-$125 / month');
chk('an unknown cadence', $P::text(array(array(40.0,40.0,'every 2 weeks'))), '$40 every 2 weeks');

echo "which address is asked for\n";
$u = function ( $html, $id = 7 ) use ( $P ) { return $P::page_url( array( 'programId' => $id, 'programUrlHtml' => $html ) ); };
chk('the program page, without its name', $u('//dhr.leagueapps.com/clubteams/7-⭐-2nd to 5th'), 'https://dhr.leagueapps.com/clubteams/7?ngmp_2023_iframe_transition=1');
chk('another host: never', $u('//evil.example/clubteams/7-x'), '');
chk('a host that only ends like it: never', $u('//leagueapps.com.evil.example/clubteams/7'), '');
chk('a login in the address: never', $u('//a@b.leagueapps.com/clubteams/7'), '');
chk('another program\'s page: never', $u('//dhr.leagueapps.com/clubteams/8-x'), '');

// ---- through the module's own data call
$site = array( 'site_id' => '20796', 'api_key' => 'k', 'label' => 'T' );
$GLOBALS['opts']['ds_toolkit_settings'] = array( 'leagueapps_sites' => array( $site ) );
$ms = function ( $d ) { return (int) ( ( time() + $d * 86400 ) * 1000 ); };
$row = function ( $id, $name, $extra ) use ( $ms ) {
	return array_merge( array( 'programId' => $id, 'name' => $name, 'type' => 'CLUBTEAM', 'mode' => 'YOUTH', 'state' => 'UPCOMING', 'sport' => 'Basketball', 'visibility' => 'Public',
		'masterProgramId' => 0, 'isMaster' => false, 'startTime' => $ms( 10 ), 'endTime' => $ms( 90 ), 'lastUpdated' => 1, 'percentageProcessingFee' => 4.0, 'teamLabel' => 'Team',
		'programUrlHtml' => "//dhr.leagueapps.com/clubteams/$id-x", 'registerUrlHtml' => "//dhr.leagueapps.com/registration/init?bid=$id" ), $extra );
};
$rows = array(
	1 => $row( 1, 'Monthly', array( 'freeAgentFee' => 104.0, 'hasPaymentPlans' => true ) ),
	2 => $row( 2, 'Installments', array( 'freeAgentFee' => 300.0, 'hasPaymentPlans' => true ) ),
	3 => $row( 3, 'Plain', array( 'freeAgentFee' => 60.0 ) ),
	4 => $row( 4, 'Redesigned', array( 'freeAgentFee' => 88.0, 'hasPaymentPlans' => true ) ),
	5 => $row( 5, 'Tiers', array( 'freeAgentFee' => 219.0, 'earlyFreeAgentFee' => 199.0, 'lateFreeAgentFee' => 249.0, 'hasPaymentPlans' => true,
		'earlyRegistrationTime' => $ms( -9 ), 'regularRegistrationTime' => $ms( -3 ), 'lateRegistrationTime' => $ms( 4 ) ) ),
	6 => $row( 6, 'Hidden', array( 'freeAgentFee' => 10.0, 'hasPaymentPlans' => true, 'visibility' => 'Private' ) ),
);
$std = array( 1 => $page( $dl( 'Individual Fees', array( 'Monthly: $125.00' ) ) ), 2 => $installments, 4 => '<html>new design</html>', 5 => $page( $dl( 'Individual Fees', array( 'Monthly: $45.00' ) ) ) );
$get = function ( $overrides = array() ) use ( $site ) {
	$o = array();
	foreach ( DS_Programs_Data::get( array( $site ), $overrides )['programs'] as $p ) { $o[ $p['program'] ] = $p; }
	return $o;
};
$fresh = function ( array $rows ) { // the feed changed at LeagueApps and the ten minutes are over
	$GLOBALS['feed'] = json_encode( array_values( $rows ) );
	foreach ( array_keys( $GLOBALS['tr'] ) as $k ) { if ( preg_match( '/^ds_programs_[0-9a-f]{32}/', $k ) ) { unset( $GLOBALS['tr'][ $k ] ); } }
	foreach ( array_keys( $GLOBALS['opts'] ) as $k ) { if ( 0 === strpos( $k, 'ds_programs_good_' ) ) { unset( $GLOBALS['opts'][ $k ] ); } }
};
$age = function ( $sec ) { foreach ( $GLOBALS['opts']['ds_programs_plans'] as $k => $e ) { foreach ( array( 'a', 't' ) as $f ) { if ( isset( $e[ $f ] ) ) { $GLOBALS['opts']['ds_programs_plans'][ $k ][ $f ] -= $sec; } } } };
$run = function () use ( $P ) { $GLOBALS['urls'] = array(); $GLOBALS['sched'] = array(); $P::run( array( '20796' ) ); return count( $GLOBALS['urls'] ); };
$job = $P::HOOK . serialize( array( array( '20796' ) ) );

echo "a page view\n";
$fresh( $rows ); $GLOBALS['pages'] = $std;
$g = $get();
chk('asks for no program page itself', $GLOBALS['urls'], array());
chk('queues one background read, naming site ids only', array_keys( $GLOBALS['sched'] ), array( $job ) );
chk('until it ran, the price is the API\'s', $g['Monthly']['price'], '$104');
DS_Programs_Data::hooks();
chk('the cron request has a handler for it', $GLOBALS['hooks'][ $P::HOOK ] ?? null, array( 'DS_Program_Plans', 'run' ));

echo "after the background read\n";
chk('only public programs with payment plans were read', array( $run(), array_map( function ( $x ) { return (int) preg_replace( '#.*/(\d+)\?.*#', '$1', $x ); }, $GLOBALS['urls'] ) ), array( 4, array( 1, 2, 4, 5 ) ));
chk('safe address check, small body, 8 seconds', array( $GLOBALS['args']['reject_unsafe_urls'], $GLOBALS['args']['limit_response_size'], $GLOBALS['args']['timeout'] ), array( true, 1048576, 8 ));
$g = $get();
chk('recurring: the recurring price, no processing fee', array( $g['Monthly']['price'], $g['Monthly']['priceFee'] ), array( '$125 / month', '' ));
chk('installments: unchanged, fee line and all', array( $g['Installments']['price'], $g['Installments']['priceFee'] ), array( '$300', '4%' ));
chk('no payment plans: unchanged', array( $g['Plain']['price'], $g['Plain']['priceFee'] ), array( '$60', '4%' ));
chk('fees not recognised: no price', $g['Redesigned']['price'], '');
chk('recurring drops the early bird and late tiers of the base fee', array( $g['Tiers']['price'], $g['Tiers']['priceTiers'] ), array( '$45 / month', array() ));
chk('the page cache is cleared once', $GLOBALS['purged'], 1);
chk('kept in an option that is not autoloaded', $GLOBALS['autoload']['ds_programs_plans'], false);
$led = DS_Programs_Data::ledger()[0];
chk('in the fetch log, as its own kind', array( $led['why'], $led['tries'], $led['ok'] ), array( 'plans', 4, true ));
chk('not counted against the feed\'s budget', DS_Programs_Data::ledger_summary()['fetches'], 1);
chk('a partner\'s own price field still wins', $get( array( 'price' => 'sport' ) )['Monthly']['price'], 'Basketball');

echo "how often\n";
$GLOBALS['sched'] = array(); $get();
chk('nothing is queued while it is recent', $GLOBALS['sched'], array());
$age( 90000 ); $GLOBALS['sched'] = array(); $get();
chk('a day later, one job', count( $GLOBALS['sched'] ), 1);
chk('and only what is not a plain fee is read again', $run(), 3);
chk('unchanged prices leave the page cache alone', $GLOBALS['purged'], 1);
$age( 1800 ); $r2 = $rows; $r2[1]['lastUpdated'] = 2; $fresh( $r2 ); $GLOBALS['sched'] = array(); $get();
chk('a change at LeagueApps within the hour waits', $GLOBALS['sched'], array());
$age( 1900 ); $get();
$GLOBALS['pages'][1] = $page( $dl( 'Individual Fees', array( 'Monthly: $130.00' ) ) );
chk('then only that program is read', array( $run(), $get()['Monthly']['price'], $GLOBALS['purged'] ), array( 1, '$130 / month', 2 ));

echo "when LeagueApps does not answer\n";
$age( 90000 ); $GLOBALS['pages'] = array( 1 => 503, 4 => 503, 5 => 503 );
chk('the first 503 ends the run', $run(), 1);
chk('and pauses for half an hour', $GLOBALS['tr'][ $P::PAUSE ][1], 1800);
chk('what was known stays', $get()['Monthly']['price'], '$130 / month');
chk('nothing is queued or read meanwhile', array( isset( $GLOBALS['sched'][ $job ] ), $run() ), array( false, 0 ));
unset( $GLOBALS['tr'][ $P::PAUSE ] ); $age( 4000 );
$GLOBALS['pages'] = array( 1 => array( 'code' => 429, 'body' => '', 'headers' => array( 'retry-after' => '7200' ) ), 4 => 429, 5 => 429 ); $GLOBALS['pages'][5] = $GLOBALS['pages'][4] = $GLOBALS['pages'][1];
$run();
chk('a 429 is obeyed for as long as it asks', $GLOBALS['tr'][ $P::PAUSE ][1], 7200);
unset( $GLOBALS['tr'][ $P::PAUSE ] ); $age( 4000 ); $GLOBALS['pages'] = array( 1 => 404, 4 => 404, 5 => 404 );
chk('a 404 is that page only: the others are still read', array( $run(), isset( $GLOBALS['tr'][ $P::PAUSE ] ) ), array( 3, false ));
$age( 4000 ); $GLOBALS['pages'] = array( 1 => '<html>new design</html>' ); $run();
chk('a page we stop recognising keeps the last clear answer', $get()['Monthly']['price'], '$130 / month');
$age( 8 * 86400 );
chk('but not for more than a week: then no price', $get()['Monthly']['price'], '');

echo "manual refresh\n";
$GLOBALS['opts']['ds_programs_plans'] = array(); $fresh( $rows ); $GLOBALS['pages'] = $std; $get(); $run();
$P::expire(); $GLOBALS['sched'] = array();
chk('what is known keeps showing', $get()['Monthly']['price'], '$125 / month');
chk('every page is read again', $run(), 4);
$P::expire();
chk('pressed again within ten minutes: nothing', $run(), 0);

echo "many programs\n";
$many = array(); $GLOBALS['pages'] = array();
for ( $i = 100; $i < 145; $i++ ) { $many[ $i ] = $row( $i, "P$i", array( 'freeAgentFee' => 5.0, 'hasPaymentPlans' => true ) ); $GLOBALS['pages'][ $i ] = $std[1]; }
$GLOBALS['opts']['ds_programs_plans'] = array(); $fresh( $many ); $get();
$n1 = $run(); $again = isset( $GLOBALS['sched'][ $job ] ); $n2 = $run(); $n3 = $run();
chk('20 at a time, the rest a minute later, then done', array( $n1, $again, $n2, $n3, isset( $GLOBALS['sched'][ $job ] ), $get()['P144']['price'] ), array( 20, true, 20, 5, false, '$125 / month' ));

echo "a group with its sub-programs on one row\n";
$grp = array(
	50 => $row( 50, 'Academy', array( 'isMaster' => true, 'freeAgentFee' => 104.0 ) ),
	51 => $row( 51, 'Young', array( 'masterProgramId' => 50, 'freeAgentFee' => 83.2, 'hasPaymentPlans' => true ) ),
	52 => $row( 52, 'Older', array( 'masterProgramId' => 50, 'freeAgentFee' => 104.0, 'hasPaymentPlans' => true ) ),
);
$GLOBALS['pages'] = array( 51 => $page( $dl( 'Individual Fees', array( 'Monthly: $100.00' ) ) ), 52 => $std[1] );
$GLOBALS['opts']['ds_programs_plans'] = array(); $fresh( $grp );
$one = function () use ( $site ) { foreach ( DS_Programs_Data::get( array( $site ), array(), array(), 'master' )['programs'] as $p ) { return array( $p['program'], $p['price'], $p['priceFee'] ); } };
$one(); $run();
chk('a range of the recurring prices', $one(), array( 'Academy', '$100-$125 / month', '' ));

echo "team and player prices\n";
$both = array( 60 => $row( 60, 'League', array( 'type' => 'LEAGUE', 'teamFee' => 900.0, 'freeAgentFee' => 90.0, 'hasPaymentPlans' => true ) ), 61 => $row( 61, 'Club', array( 'teamFee' => 900.0, 'freeAgentFee' => 90.0, 'hasPaymentPlans' => true ) ) );
$GLOBALS['pages'][60] = $GLOBALS['pages'][61] = $page( $dl( 'Team Fees', array( 'Monthly: $500.00' ) ) . $dl( 'Individual Fees', array( 'Monthly: $50.00' ) ) );
$GLOBALS['opts']['ds_programs_plans'] = array(); $fresh( $both ); $get(); $run(); $g = $get();
chk('a league shows the team price, a club team the player price, as with one-time fees', array( $g['League']['price'], $g['Club']['price'] ), array( '$500 / month', '$50 / month' ));

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
