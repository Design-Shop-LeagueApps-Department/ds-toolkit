<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a WP-CLI / php script: does nothing over HTTP
/**
 * ds-menu: a menu link to a section of the page already open closes the mobile overlay.
 *
 *   php tests/ds-menu-same-page-anchor-test.php
 *
 * The bug (2026-12-10, absolutevb.com): the AVC North links in the phone menu point at sections of
 * /avc-north/ (#programs, #facility, #teams, #north-staff). On that page a tap is only a hash change,
 * so the page scrolled BEHIND the overlay and the overlay stayed up: the partner tapped again and again
 * and saw nothing. From any other page the same link loads a new page and worked, so it looked random.
 * Proven on the live page in Playwright (iPhone 13, Chromium and WebKit): before, overlay open and body
 * locked after the tap; after, overlay closed and the section 90px from the top. This test keeps the
 * handler and its guards in place, and runs the URL comparison itself in node when node is installed.
 */

$fails = 0; $checks = 0;
function ok( $cond, $msg ) {
	global $fails, $checks; $checks++;
	if ( $cond ) { echo "  ok   $msg\n"; return; }
	$fails++; echo "  FAIL $msg\n";
}
/** Strip comments so code mentioned only in a comment never counts as present. */
function code( $s ) { return preg_replace( '#/\*.*?\*/#s', '', $s ); }

$src = file_get_contents( __DIR__ . '/../modules/ds-menu/js/frontend.js' );
$js  = code( $src );

echo "The overlay closes on a link to a section of this page\n";
$ok_handler = preg_match(
	"/wrap\.addEventListener\( 'click', function \( e \) \{(?:(?!addEventListener).)*?isSamePageSection\( a \) \) \{ open\( false \); \}/s",
	$js, $m, PREG_OFFSET_CAPTURE
);
ok( 1 === $ok_handler, 'a click handler on the wrap calls open( false ) for a same-page section link' );
$h   = $ok_handler ? $m[0][0] : '';
$at  = $ok_handler ? $m[0][1] : -1;
ok( false !== strpos( $h, 'e.defaultPrevented' ), 'skips a click already handled (a parent row opening its submenu)' );
ok( false !== strpos( $h, "wrap.classList.contains( 'ds-menu-open' )" ), 'only while the overlay is open (the desktop bar is untouched)' );
ok( false !== strpos( $h, 'e.button' ) && false !== strpos( $h, 'e.metaKey' ) && false !== strpos( $h, 'e.ctrlKey' ), 'skips a middle click or ctrl/cmd click (new tab)' );
ok( false !== strpos( $h, "'_self' !== a.target" ), 'skips a link that opens in another window' );
ok( false !== strpos( $h, 'wrap.contains( a )' ), 'only links inside this menu' );

echo "It covers every mobile layout, drill-down included\n";
$p_init  = strpos( $js, 'function init( wrap )' );
$p_hover = strpos( $js, 'function initHoverIntent( wrap )' );
$p_nodrl = strpos( $js, 'if ( ! isDrill ) {', max( 0, (int) $p_init ) );
ok( false !== $p_init && $at > $p_init && $at < $p_hover, 'the handler is set up in init()' );
ok( false !== $p_nodrl && $at < $p_nodrl, 'it is not inside the accordion-only ( ! isDrill ) block' );
$p_off = strpos( $js, "if ( wrap.classList.contains( 'ds-menu-wrap--offcanvas' ) ) {" );
$off_end = false !== $p_off ? strpos( $js, "\n\t\t}\n", $p_off ) : false;
ok( false !== $off_end && $at > $off_end, 'it is not inside the off-canvas-only block' );

echo "Same page means the URL without its #part is identical\n";
$p_fn = strpos( $src, 'function isSamePageSection( a ) {' );
$fn   = false !== $p_fn ? substr( $src, $p_fn, strpos( $src, "\n\t}\n", $p_fn ) + 3 - $p_fn ) : '';
ok( '' !== $fn, 'isSamePageSection() found' );
ok( false !== strpos( $fn, 'a.hash.length < 2' ), 'a bare "#" or no #part is not a section link' );

$node = trim( (string) @shell_exec( 'node -v 2>&1' ) );
if ( '' === $fn || 0 !== strpos( $node, 'v' ) ) {
	echo "  skip node not installed: the comparison cases did not run\n";
} else {
	$cases = array(
		// here, link, expected
		array( 'https://x.test/avc-north/', '/avc-north/#facility', true ),
		array( 'https://x.test/avc-north/#teams', 'https://x.test/avc-north/#north-staff', true ),
		array( 'https://x.test/', '/avc-north/#facility', false ),            // another page: it loads
		array( 'https://x.test/avc-north/?nc=1', '/avc-north/#facility', false ), // query differs: it loads
		array( 'https://x.test/avc-north', '/avc-north/#facility', false ),   // path differs: it loads
		array( 'https://x.test/avc-north/', '/avc-north/', false ),           // no #part: it reloads
		array( 'https://x.test/avc-north/', '#', false ),
		array( 'https://x.test/avc-north/', 'https://y.test/avc-north/#facility', false ),
	);
	$script = "var window = { location: { href: '' } };\n" . $fn . "\n"
		. 'var cases = ' . json_encode( $cases ) . ";\n"
		. 'console.log( JSON.stringify( cases.map( function ( c ) {'
		. ' window.location.href = c[0]; var u = new URL( c[1], c[0] );'
		. ' return isSamePageSection( { href: u.href, hash: u.hash } ); } ) ) );';
	$tmp = tempnam( sys_get_temp_dir(), 'dsm' );
	file_put_contents( $tmp, $script );
	$got = json_decode( (string) shell_exec( 'node ' . escapeshellarg( $tmp ) . ' 2>&1' ), true );
	unlink( $tmp );
	ok( is_array( $got ) && count( $got ) === count( $cases ), 'node ran the cases' );
	foreach ( $cases as $i => $c ) {
		ok( is_array( $got ) && isset( $got[ $i ] ) && $got[ $i ] === $c[2], sprintf( 'on %s, %s -> %s', $c[0], $c[1], $c[2] ? 'close' : 'leave' ) );
	}
}

echo "\n$checks checks, $fails failed\n";
exit( $fails ? 1 : 0 );
