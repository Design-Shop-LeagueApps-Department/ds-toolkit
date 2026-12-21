<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * The Design Shop login layout (LP8): the Design Academy block is built from the SAVED tutorial list only, shows
 * only academy links and falls back to the pinned defaults; each screen gets the right heading; the layout is the
 * default from blueprint 8 only, so existing sites keep the classic page. Plain PHP, no WordPress:
 *   php tests/login-academy-card-test.php
 * Exit code 1 on any failure.
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['lac_transient'] = false; $GLOBALS['lac_options'] = array(); $GLOBALS['lac_scheduled'] = array();
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function esc_url_raw( $u, $p = null ) { $u = trim( (string) $u ); return preg_match( '#^https?://[^\s<>"]+$#i', $u ) ? $u : ''; }
function get_option( $k, $d = false ) { return 'date_format' === $k ? 'F j, Y' : ( $GLOBALS['lac_options'][ $k ] ?? $d ); }
function date_i18n( $f, $t ) { return date( $f, $t ); }
function get_transient( $k ) { return $GLOBALS['lac_transient']; }
function wp_next_scheduled( $h ) { return in_array( $h, $GLOBALS['lac_scheduled'], true ) ? time() : false; }
function wp_schedule_single_event( $t, $h ) { $GLOBALS['lac_scheduled'][] = $h; return true; }
function add_action() {}
function add_filter() {}
function __( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
require __DIR__ . '/../features/class-ds-design-academy.php';
require __DIR__ . '/../features/class-ds-login-branding.php';

$fail = 0; $n = 0;
$is = function ( $label, $got, $want ) use ( &$fail, &$n ) { $n++; $ok = $got === $want; if ( ! $ok ) { $fail++; } echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . ( $ok ? '' : ' got=' . var_export( $got, true ) ) . "\n"; };

$list = array(
	array( 'title' => 'Evil', 'link' => 'https://example.com/phish/', 'date' => '2026-12-01' ),
	array( 'title' => 'How Your LeagueApps Calendar Works', 'link' => 'https://designacademy.leagueapps.com/tutorial/how-your-leagueapps-calendar-works/', 'date' => '2026-10-27' ),
	array( 'title' => 'Older', 'link' => 'https://designacademy.leagueapps.com/tutorial/older/', 'date' => '2026-09-01' ),
);
$c = DS_Login_Branding::build_card( $list, array() );
$is( 'a link off the academy is skipped, the first academy tutorial is shown', $c['latest']['title'], 'How Your LeagueApps Calendar Works' );
$is( 'its date is formatted with the site format', $c['latest']['date'], 'October 27, 2026' );
$is( 'no pinned course set = the default course', $c['pinUrl'], DS_Design_Academy::DEFAULT_PIN_URL );
$is( 'no pinned title set = the default title', $c['pinLabel'], DS_Design_Academy::DEFAULT_PIN_LABEL );
$is( 'the all-tutorials link', $c['allUrl'], 'https://designacademy.leagueapps.com/all-tutorials/' );

$c = DS_Login_Branding::build_card( array(), array( 'academy_pinned_url' => 'https://designacademy.leagueapps.com/course/x/', 'academy_pinned_label' => 'Course X' ) );
$is( 'nothing saved = no latest tutorial, the card still shows', $c['latest'], null );
$is( 'the pinned course from the Design Academy settings', array( $c['pinUrl'], $c['pinLabel'] ), array( 'https://designacademy.leagueapps.com/course/x/', 'Course X' ) );
$c = DS_Login_Branding::build_card( array(), array( 'academy_pinned_url' => 'javascript:alert(1)' ) );
$is( 'a javascript: pinned link falls back to the default', $c['pinUrl'], DS_Design_Academy::DEFAULT_PIN_URL );

$is( 'no design saved = classic (sites before blueprint 8)', ( new DS_Login_Branding( array() ) )->designshop(), false );
$is( 'login_design designshop = the new layout', ( new DS_Login_Branding( array( 'login_design' => 'designshop' ) ) )->designshop(), true );
$is( 'login_design classic = the classic page', ( new DS_Login_Branding( array( 'login_design' => 'classic' ) ) )->designshop(), false );

echo "headings\n";
$is( 'login screen: just Log in, no site name (coaches never see our internal names)', DS_Login_Branding::heading_for( 'login' ), array( 'Log in', '' ) );
$is( 'no action = the login screen', DS_Login_Branding::heading_for( '' )[0], 'Log in' );
$is( 'lost password', DS_Login_Branding::heading_for( 'lostpassword' ), array( 'Reset your password', '' ) );
$is( 'reset password', DS_Login_Branding::heading_for( 'rp' )[0], 'Choose a new password' );
$is( 'check your email', DS_Login_Branding::heading_for( 'checkemail' )[0], 'Check your email' );
$is( 'a screen another plugin owns (two-factor) gets no heading', DS_Login_Branding::heading_for( 'defender-verify-otp' ), null );

$GLOBALS['lac_options']['ds_academy_tutorials_backup'] = array( $list[1] );
$lb = new DS_Login_Branding( array() );
$is( 'no 6h list = the last good list is used (no remote call)', $lb->card_data()['latest']['title'], 'How Your LeagueApps Calendar Works' );
$is( 'something saved = no refresh queued', $GLOBALS['lac_scheduled'], array() );
$GLOBALS['lac_options'] = array();
$lb->card_data();
$is( 'nothing saved at all = one refresh queued for cron', $GLOBALS['lac_scheduled'], array( DS_Design_Academy::REFRESH_HOOK ) );
$lb->card_data();
$is( 'not queued twice', count( $GLOBALS['lac_scheduled'] ), 1 );

$p = DS_Design_Academy::parse( array( array( 'title' => array( 'rendered' => 'A &amp; B' ), 'link' => 'https://designacademy.leagueapps.com/t/', 'date' => '2026-10-27T18:33:58' ), array( 'title' => array( 'rendered' => '' ), 'link' => 'https://x/' ) ) );
$is( 'the feed parse keeps titled rows, decodes entities, trims the date', $p, array( array( 'title' => 'A & B', 'link' => 'https://designacademy.leagueapps.com/t/', 'date' => '2026-10-27' ) ) );

echo "$n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
