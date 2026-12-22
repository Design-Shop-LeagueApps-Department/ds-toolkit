<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * ds-menu: the mobile drill drawer's ROOT rows must carry their own colour.
 *
 *   php tests/ds-menu-drill-root-colour-test.php
 *
 * The bug this guards (absolutevb.com 2026-10-08, dsstormbball 2026-09-22): the template
 * emitted a colour for `.ds-drill-panel:not(.is-root)` and for `.is-root ...:hover`, but
 * never a resting colour for `.is-root`. The label is a <span> inside a <button>, so with no
 * rule it inherits Beaver Builder's global button TEXT colour. On a site whose global button
 * text is dark (set for AA on a light brand button) the whole mobile menu renders dark on a
 * dark drawer: measured 1.14:1 and 1.12:1 — an invisible main navigation on phones.
 *
 * The same trap one level down (bearcreeklax 2026-12-22): the sub-panel rule was only emitted
 * when Overlay Subtext differed from Overlay Text, so with it blank or equal a sub-panel row
 * that opens a third level (also a <button>) measured 1:1. It must always be emitted.
 */

define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'DS_TOOLKIT_PATH', dirname( __DIR__ ) . '/' );

// Global Styles, for a drawer background set to a global colour.
function get_option( $k ) {
	return '_fl_builder_styles' === $k ? (object) array( 'colors' => array(
		array( 'label' => 'Dark Background', 'color' => '#0e120f' ),
		array( 'label' => 'Light Background', 'color' => '#f4f6f4' ),
	) ) : array();
}
function sanitize_title( $s ) { return strtolower( preg_replace( '/\s+/', '-', $s ) ); }

class DS_Module_UI {
	/** The real one normalises a colour field; a hex gains its '#', a var() passes through. */
	public static function color( $v ) {
		$v = trim( (string) $v );
		if ( '' === $v ) { return ''; }
		if ( preg_match( '/^[0-9a-fA-F]{3,8}$/', $v ) ) { return '#' . $v; }
		return $v;
	}
	public static function breakpoints() { return array( 992, 768 ); }
	public static function global_button_css( $a = null, $b = null, $c = true ) { return ''; }
}
class FLBuilderModel {
	public static function get_global_settings() { return (object) array( 'large_breakpoint' => 1200 ); }
}

$fails = 0; $checks = 0;
function ok( $cond, $msg ) {
	global $fails, $checks; $checks++;
	if ( $cond ) { echo "  ok   $msg\n"; return; }
	$fails++; echo "  FAIL $msg\n";
}

/** Render the module CSS for one settings object. */
function render( array $over = array() ) {
	$id       = 'testnode1';
	$defaults = array( 'mobile_menu_style' => 'drill' );
	$settings = (object) array_merge( $defaults, $over );
	$module   = new stdClass();
	ob_start();
	include __DIR__ . '/../modules/ds-menu/includes/frontend.css.php';
	return (string) ob_get_clean();
}

/** Collapse whitespace so selector lists can be matched across the template's newlines. */
function flat( $css ) { return preg_replace( '/\s+/', ' ', $css ); }

echo "Root drill rows get a resting colour\n";
$css = flat( render() );
ok( false !== strpos( $css, '.ds-drill-panel.is-root .ds-drill-row:not(.ds-drill-cta) .ds-drill-label { color:' ),
	'default settings: the root LABEL is given a colour' );
ok( false !== strpos( $css, '.ds-drill-panel.is-root .ds-drill-row:not(.ds-drill-cta), ' ),
	'default settings: the root ROW is in the same rule' );
ok( false !== strpos( $css, 'var(--fl-global-white)' ),
	'default settings: that colour is the overlay_text default (white)' );

echo "\nIt follows the Mobile Overlay Text setting, not a hardcoded value\n";
$css = flat( render( array( 'overlay_text' => '#ff0088' ) ) );
ok( preg_match( '/\.ds-drill-panel\.is-root \.ds-drill-row:not\(\.ds-drill-cta\) \.ds-drill-label \{ color: #ff0088/', $css ) === 1,
	'overlay_text #ff0088 reaches the root label' );

echo "\nThe deeper panels still follow Mobile Overlay Subtext, label included\n";
$css = flat( render( array( 'overlay_text' => '#ffffff', 'overlay_subtext' => '#cccccc' ) ) );
ok( preg_match( '/\.ds-drill-panel:not\(\.is-root\) \.ds-drill-row:not\(\.ds-drill-cta\) \.ds-drill-label \{ color: #cccccc/', $css ) === 1,
	'overlay_subtext reaches the sub-panel label' );

echo "\nThe deeper panels get a colour even when Subtext is blank or equal to Text\n";
$sub_label = '\.ds-drill-panel:not\(\.is-root\) \.ds-drill-row:not\(\.ds-drill-cta\)';
$cases     = array(
	'default settings'       => array( array(), 'var\(--fl-global-white\)' ),
	'subtext blank'          => array( array( 'overlay_text' => '#ff0088', 'overlay_subtext' => '' ), '#ff0088' ),
	'subtext equal to text'  => array( array( 'overlay_text' => '#ffffff', 'overlay_subtext' => '#ffffff' ), '#ffffff' ),
);
foreach ( $cases as $name => $c ) {
	$css = flat( render( $c[0] ) );
	ok( preg_match( "/$sub_label, \S+ \.ds-drill $sub_label \.ds-drill-label \{ color: {$c[1]} !important/", $css ) === 1,
		"$name: the sub-panel row and label carry the colour" );
}

echo "\nSubtext hover reaches the label, which now always has a colour of its own\n";
foreach ( array( '', '#ffffff', '#cccccc' ) as $sub ) {
	$css = flat( render( array( 'overlay_text' => '#ffffff', 'overlay_subtext' => $sub, 'overlay_subtext_hover' => '#ffd400' ) ) );
	ok( preg_match( "/$sub_label:hover, \S+ \.ds-drill $sub_label:hover \.ds-drill-label \{ color: #ffd400 !important/", $css ) === 1,
		'subtext "' . $sub . '": hover colours the sub-panel row and label' );
}

echo "\nThe CTA pill is never repainted by these rules\n";
foreach ( array( array(), array( 'overlay_text' => '#ffffff' ) ) as $i => $o ) {
	$css = flat( render( $o ) );
	ok( false === strpos( $css, '.is-root .ds-drill-row .ds-drill-label {' ),
		"case $i: no rule targets the row without excluding .ds-drill-cta" );
	ok( false === strpos( $css, '.ds-drill-panel:not(.is-root) .ds-drill-row .ds-drill-label {' ),
		"case $i: same for the deeper panels" );
}

echo "\nMenu Item Hover reaches the root label, which has had a colour of its own since 1.10.32\n";
$root_hov = '\.ds-drill-panel\.is-root \.ds-drill-row:not\(\.ds-drill-cta\):hover';
$css      = flat( render( array( 'overlay_text_hover' => '#00ff00' ) ) );
ok( preg_match( "/$root_hov, \S+ \.ds-drill $root_hov \.ds-drill-label \{ color: #00ff00 !important/", $css ) === 1,
	'overlay_text_hover colours the root row and label' );
$css = flat( render() );
ok( 0 === preg_match( "/$root_hov/", $css ), 'no hover colour set: no root hover rule' );

echo "\nMenu Item Colour cleared: white or dark, whichever reads on the drawer\n";
$cleared = array(
	'default background'            => array( array(), '#ffffff' ),
	'background cleared too'        => array( array( 'overlay_bg' => '' ), '#ffffff' ),
	'dark hex'                      => array( array( 'overlay_bg' => '#0e120f' ), '#ffffff' ),
	'light hex'                     => array( array( 'overlay_bg' => '#ffffff' ), '#0e1b2f' ),
	'light global colour'           => array( array( 'overlay_bg' => 'var(--fl-global-light-background)' ), '#0e1b2f' ),
);
foreach ( $cleared as $name => $c ) {
	$css = flat( render( array_merge( array( 'overlay_text' => '' ), $c[0] ) ) );
	ok( false !== strpos( $css, "--ds-drill-text: {$c[1]};" ) && false !== strpos( $css, "--ds-drill-cta-bg: {$c[1]};" ),
		"$name: text and CTA pill are {$c[1]}" );
	ok( preg_match_all( "/\.ds-drill-label \{ color: {$c[1]} !important/", $css ) === 2, "$name: root and sub-panel labels follow" );
}
$css = flat( render( array( 'overlay_text' => '', 'overlay_bg' => 'var(--not-a-global)' ) ) );
ok( false !== strpos( $css, '--ds-drill-text: ;' ), 'a background it cannot read: nothing is guessed' );
$css = flat( render( array( 'overlay_text' => '#123456', 'overlay_bg' => '#ffffff' ) ) );
ok( false !== strpos( $css, '--ds-drill-text: #123456;' ), 'a colour that is set is never replaced' );
$css = flat( render( array( 'overlay_text' => '', 'overlay_bg' => '#0e120f', 'mobile_menu_style' => 'overlay' ) ) );
ok( false === strpos( $css, 'color: #ffffff' ), 'mobile_menu_style=overlay still inherits the bar colours when cleared' );

echo "\nThe close X and its label follow Menu Item Colour, whatever the Icon / Label Colour\n";
$open_x = '.ds-menu-wrap.ds-menu-open .ds-menu-toggle * { color: inherit !important; }';
foreach ( array( 'drill' => array(), 'overlay' => array( 'mobile_menu_style' => 'overlay' ), 'off-canvas' => array( 'layout' => 'offcanvas' ), 'icon colour set' => array( 'toggle_color' => '#c81e1e' ) ) as $name => $o ) {
	ok( false !== strpos( flat( render( $o ) ), $open_x ), "$name: everything inside the open toggle inherits its colour" );
}
ok( false === strpos( flat( render() ), '.ds-menu-wrap .ds-menu-toggle * {' ), 'icon colour blank: the closed hamburger is left alone' );

echo "\nThe overlay style is unaffected (it has its own rules)\n";
$css = flat( render( array( 'mobile_menu_style' => 'overlay' ) ) );
ok( false === strpos( $css, 'ds-drill-panel.is-root' ),
	'mobile_menu_style=overlay emits no drill rules at all' );

echo "\n$checks checks, $fails failed\n";
exit( $fails ? 1 : 0 );
