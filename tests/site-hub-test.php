<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * Site Hub (LP8 dashboard): quick actions follow the user's admin menu (including Nested Pages' renamed entries and
 * submenu items such as Menus), so the hub never offers a screen the menu hides; Partner Setting values still carried
 * over from the blueprint are flagged as samples, and real partner values are not. Plain PHP, no WordPress:
 *   php tests/site-hub-test.php
 * Exit code 1 on any failure.
 */
define( 'ABSPATH', __DIR__ . '/' );
function admin_url( $p = '' ) { return 'https://x.test/wp-admin/' . $p; }
function add_action() {}
function add_filter() {}
require __DIR__ . '/../features/class-ds-site-hub.php';

$fail = 0; $n = 0;
$is = function ( $label, $got, $want ) use ( &$fail, &$n ) { $n++; $ok = $got === $want; if ( ! $ok ) { $fail++; } echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . ( $ok ? '' : ' got=' . var_export( $got, true ) ) . "\n"; };

echo "quick actions follow the menu\n";
$cands = array(
	array( 'title' => 'Pages', 'menu' => array( 'edit.php?post_type=page', 'nestedpages' ), 'follow' => true, 'parent' => '', 'url' => 'core' ),
	array( 'title' => 'News', 'menu' => array( 'edit.php', 'nestedpages-post' ), 'parent' => '', 'url' => 'https://x.test/wp-admin/post-new.php' ),
	array( 'title' => 'Teams', 'menu' => array( 'edit.php?post_type=teams', 'nestedpages-teams' ), 'follow' => true, 'parent' => '', 'url' => 'core' ),
	array( 'title' => 'Menus', 'menu' => 'nav-menus.php', 'parent' => 'themes.php', 'url' => 'm' ),
	array( 'title' => 'Site details', 'menu' => 'partner', 'parent' => '', 'url' => 'p' ),
);
$nested  = array( array( 'Pages', 'edit_pages', 'nestedpages' ), array( 'Posts', 'edit_posts', 'nestedpages-post' ), array( 'Teams', 'edit_posts', 'nestedpages-teams' ), array( 'Appearance', 'edit_theme_options', 'themes.php' ), array( 'Partner', 'edit_posts', 'partner' ) );
$submenu = array( 'themes.php' => array( array( 'Menus', 'edit_theme_options', 'nav-menus.php' ) ) );
$got = DS_Site_Hub::visible_actions( $cands, $nested, $submenu );
$is( 'Nested Pages names count as Pages, Posts and Teams', array_column( $got, 'title' ), array( 'Pages', 'News', 'Teams', 'Menus', 'Site details' ) );
$is( 'Pages links to the screen the menu opens (Nested Pages)', $got[0]['url'], 'https://x.test/wp-admin/admin.php?page=nestedpages' );
$is( 'a post type follows its Nested Pages screen too', $got[2]['url'], 'https://x.test/wp-admin/admin.php?page=nestedpages-teams' );
$is( 'Write a news post keeps its own link (post-new.php)', $got[1]['url'], 'https://x.test/wp-admin/post-new.php' );

$core = array( array( 'Pages', 'edit_pages', 'edit.php?post_type=page' ), array( 'Posts', 'edit_posts', 'edit.php' ) );
$got  = DS_Site_Hub::visible_actions( $cands, $core, array() );
$is( 'without Nested Pages the core screens are used', array_column( $got, 'url' ), array( 'https://x.test/wp-admin/edit.php?post_type=page', 'https://x.test/wp-admin/post-new.php' ) );
$is( 'no Teams, Appearance or Partner Setting in the menu = not offered', array_column( $got, 'title' ), array( 'Pages', 'News' ) );

$no_sub = DS_Site_Hub::visible_actions( $cands, $nested, array( 'themes.php' => array( array( 'Customize', 'customize', 'customize.php' ) ) ) );
$is( 'Menus hidden from the Appearance submenu = not offered', in_array( 'Menus', array_column( $no_sub, 'title' ), true ), false );
$is( 'an empty menu offers nothing', DS_Site_Hub::visible_actions( $cands, array(), array() ), array() );
$is( 'menu_url: a plugin page goes through admin.php', DS_Site_Hub::menu_url( 'ds-theme-setting' ), 'https://x.test/wp-admin/admin.php?page=ds-theme-setting' );
$is( 'menu_url: a file stays a file', DS_Site_Hub::menu_url( 'upload.php' ), 'https://x.test/wp-admin/upload.php' );

echo "blueprint samples are flagged, real values are not\n";
$cases = array(
	array( 'email', 'designshop@leagueapps.com', true ),
	array( 'email', 'hi@loremipsum.com', true ),
	array( 'email', 'info@capecodwhalers.com', false ),
	array( 'phone', '01 2345678', true ),
	array( 'phone', '(508) 555-0142', true ),
	array( 'phone', '(508) 362-4512', false ),
	array( 'phone', '+1 555 123 9876', false ),
	array( 'address', 'New York, NY', true ),
	array( 'address', '12 Main St, New York, NY 10001', false ),
	array( 'leagueapps', 'https://leagueapps.com/login', true ),
	array( 'leagueapps', 'https://capecodwhalers.leagueapps.com/', false ),
	array( 'social', 'https://www.facebook.com/leagueapps', true ),
	array( 'social', 'https://www.youtube.com/@leagueapps', true ),
	array( 'social', 'https://www.linkedin.com/company/leagueapps/', true ),
	array( 'social', 'https://www.instagram.com/capecodwhalers', false ),
	array( 'social', 'https://www.facebook.com/leagueappsfans', false ),
	array( 'logo', 'https://x.test/wp-content/uploads/2026/06/cropped-LA-circle-logo-1.png', true ),
	array( 'logo', 'https://x.test/wp-content/uploads/2026/12/whalers-logo.png', false ),
	array( 'email', '', false ),
);
foreach ( $cases as $c ) {
	$is( sprintf( '%s %s = %s', $c[0], '' === $c[1] ? '(empty)' : $c[1], $c[2] ? 'sample' : 'real' ), DS_Site_Hub::is_sample( $c[0], $c[1] ), $c[2] );
}

echo "$n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
