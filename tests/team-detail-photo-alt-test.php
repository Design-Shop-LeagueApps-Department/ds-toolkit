<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * LeagueApps Team Detail: the team photo's alt is the alt text saved on the image, the team's title only when the
 * image has none. Stub-style, no WordPress:
 *
 *   php tests/team-detail-photo-alt-test.php
 *
 * Why (issue #368, Lou, 2026-12-07): bakesbaseball.com/teams/7u/ printed alt="7U" on a photo whose Media Library
 * alt reads "Young Bakes players in light blue uniforms under the Brewed to Win sign" (same on 8U and 14U). The
 * module always used get_the_title() and had no setting for it.
 */
define( 'ABSPATH', '/tmp/fake-wp/' );
define( 'DS_TOOLKIT_PATH', dirname( __DIR__ ) . '/' );
define( 'DS_TOOLKIT_URL', 'https://example.test/wp-content/plugins/ds-toolkit/' );

// One team (post 10) with a photo (attachment 20). $GLOBALS['alt'] is the alt saved on the photo.
$GLOBALS['alt']   = '';
$GLOBALS['thumb'] = 20;
function __( $s, $d = null ) { return $s; }
function esc_html__( $s, $d = null ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
// WordPress's esc_attr() does not encode an entity twice; get_the_title() returns texturized text ("O&#8217;Brien").
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); }
function wp_kses( $s, $a ) { return (string) $s; }
function wp_kses_post( $s ) { return (string) $s; }
function wpautop( $s ) { return '<p>' . $s . '</p>'; }
function add_action() {} function add_filter() {}
function get_the_ID() { return 10; }
function has_post_thumbnail( $p ) { return 10 === $p && $GLOBALS['thumb']; }
function get_post_thumbnail_id( $p ) { return 10 === $p ? $GLOBALS['thumb'] : 0; }
function get_the_post_thumbnail_url( $p, $size = '' ) { return 'https://example.test/wp-content/uploads/team-' . $size . '.webp'; }
function get_the_title( $p ) { return 10 === $p ? 'Tom O&#8217;Brien&#8217;s 7U' : ''; }
function get_post_meta( $id, $key, $single = false ) {
	if ( 20 === $id && '_wp_attachment_image_alt' === $key ) { return $GLOBALS['alt']; }
	return $id ? '' : false;
}
class FLBuilderModule { public $settings; public function __construct( $a = array() ) {} }
class FLBuilderModel { public static function is_builder_active() { return false; } }
class FLBuilder { public static function register_module( $c, $f ) {} public static function __callStatic( $n, $a ) {} }

require DS_TOOLKIT_PATH . 'includes/class-ds-module-ui.php';
require DS_TOOLKIT_PATH . 'modules/ds-team-detail/ds-team-detail.php';

$fails = 0;
function chk( $l, $g, $w ) { global $fails; $ok = ( $g === $w ); if ( ! $ok ) { $fails++; } printf( "  %-62s %s\n", $l, $ok ? 'ok' : 'FAIL got=' . var_export( $g, true ) . ' want=' . var_export( $w, true ) ); }

/** The alt attribute(s) on the team photo, from the real render_body(). Sections off, so only the photo and the notice print. */
function photo_alts() {
	$m = ( new ReflectionClass( 'DS_Team_Detail_Module' ) )->newInstanceWithoutConstructor();
	$m->settings = (object) array( 'roster_show' => 'no', 'sched_show' => 'no', 'coach_show' => 'no' );
	ob_start(); $m->render_body(); $html = ob_get_clean();
	preg_match_all( '/<div class="ds-teamdetail-media"><img [^>]*\balt="([^"]*)"/', $html, $x );
	return $x[1];
}

echo "the alt saved on the photo wins\n";
$GLOBALS['alt'] = 'Young Bakes players in light blue uniforms under the Brewed to Win sign';
chk( 'Bakes 7U photo alt', photo_alts(), array( 'Young Bakes players in light blue uniforms under the Brewed to Win sign' ) );
$GLOBALS['alt'] = 'Coach "Bakes" & the 8U team';
chk( 'quotes and ampersand escaped once', photo_alts(), array( 'Coach &quot;Bakes&quot; &amp; the 8U team' ) );
$GLOBALS['alt'] = "  Bakes players in navy uniforms \n";
chk( 'surrounding spaces trimmed', photo_alts(), array( 'Bakes players in navy uniforms' ) );

echo "no alt on the photo: the team's title, as before\n";
$GLOBALS['alt'] = '';
chk( 'empty alt falls back to the title', photo_alts(), array( 'Tom O&#8217;Brien&#8217;s 7U' ) );
$GLOBALS['alt'] = "   \n ";
chk( 'blank alt falls back to the title', photo_alts(), array( 'Tom O&#8217;Brien&#8217;s 7U' ) );

echo "no photo: no img at all\n";
$GLOBALS['thumb'] = 0;
chk( 'team without a featured image prints no photo', photo_alts(), array() );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
