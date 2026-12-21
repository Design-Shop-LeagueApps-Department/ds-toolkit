<?php
if ( 'cli' !== PHP_SAPI ) { exit; } // a php script: does nothing over HTTP
/**
 * LP8 quick wins: `wp ds tripwire ack` refuses anything that could be a shell, and the pure parts of
 * `wp ds clone-init` (step picking, the Test Data org, the 12h cache, missing rewrite rules). Plain PHP:
 *   php tests/clone-init-ack-test.php
 * Exit code 1 on any failure.
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'DS_TOOLKIT_PATH', dirname( __DIR__ ) . '/' );
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); }
require __DIR__ . '/../features/class-ds-tripwire.php';
require __DIR__ . '/../includes/class-ds-cli.php';

$fail = 0; $n = 0;
$is = function ( $label, $got, $want ) use ( &$fail, &$n ) { $n++; $ok = $got === $want; if ( ! $ok ) { $fail++; } echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . ( $ok ? '' : ' got=' . var_export( $got, true ) ) . "\n"; };

$dir = sys_get_temp_dir() . '/ds-ack-test-' . getmypid();
@mkdir( $dir );
file_put_contents( "$dir/bluebanner-speed.php", "<?php\n// ours\nadd_filter( 'x', '__return_true' );\n" );
file_put_contents( "$dir/wdg-loader.php", "<?php \$f='base'.'64_decode'; eval(base64_decode('ZWNobyAx'));\n" );
file_put_contents( "$dir/spaced.php", "<?php eval  (\$_POST['x']);\n" );
file_put_contents( "$dir/rot.php", "<?php \$a=str_rot13('flfgrz');\n" );
file_put_contents( "$dir/gz.php", "<?php \$a=gzinflate(\$b);\n" );
file_put_contents( "$dir/jump.php", "<?php goto Xq1; Xq1: echo 1;\n" );
symlink( "$dir/bluebanner-speed.php", "$dir/link.php" );

echo "tripwire ack refusals\n";
$is( 'a plain file of ours may be acknowledged', DS_Tripwire::ack_refusal( $dir, 'bluebanner-speed.php' ), '' );
foreach ( array( 'wdg-loader.php' => 'eval + base64_decode', 'spaced.php' => 'eval with spaces', 'rot.php' => 'str_rot13', 'gz.php' => 'gzinflate', 'jump.php' => 'goto' ) as $f => $what ) {
	$is( "refused: $what ($f)", (bool) preg_match( '/obfuscation/', DS_Tripwire::ack_refusal( $dir, $f ) ), true );
}
$is( 'refused: a path, not a file name', DS_Tripwire::ack_refusal( $dir, '../etc/passwd' ), 'not a plain file name' );
$is( 'refused: quotes in the name', DS_Tripwire::ack_refusal( $dir, "x'.php" ), 'not a plain file name' );
$is( 'refused: a dot file', DS_Tripwire::ack_refusal( $dir, '.htaccess' ), 'not a plain file name' );
$is( 'refused: a missing file', 0 === strpos( DS_Tripwire::ack_refusal( $dir, 'nope.php' ), 'no such file' ), true );
$is( 'refused: a symlink', 0 === strpos( DS_Tripwire::ack_refusal( $dir, 'link.php' ), 'no such file' ), true );
foreach ( glob( "$dir/*" ) as $f ) { unlink( $f ); }
rmdir( $dir );

echo "clone-init steps\n";
$is( 'all steps in order by default', DS_CLI::pick_steps( '', '' ), DS_CLI::STEPS );
$is( '--skip=uabb,acf leaves the licences out', in_array( 'uabb', DS_CLI::pick_steps( '', 'uabb, ACF' ), true ) || in_array( 'acf', DS_CLI::pick_steps( '', 'uabb,acf' ), true ), false );
$is( '--only keeps the fixed order', DS_CLI::pick_steps( 'tripwire,cache', '' ), array( 'cache', 'tripwire' ) );
$is( 'unknown step names are ignored', DS_CLI::pick_steps( 'nope', '' ), array() );

echo "test data org\n";
$rows = array( array( 'site_id' => '24474', 'api_key' => 'abc', 'label' => 'Test Data' ), array( 'site_id' => '5501', 'api_key' => 'def', 'label' => 'Partner' ) );
$is( 'only the blueprint Test Data org is removed', DS_CLI::without_test_data( $rows ), array( $rows[1] ) );
$is( 'a partner-only list is kept as is', DS_CLI::without_test_data( array( $rows[1] ) ), array( $rows[1] ) );

echo "page cache\n";
list( $cfg, $short ) = DS_CLI::cache_config_12h( array( 'page_cache_expires_value' => '600', 'teams_cache_expires_value' => '43200', 'event_cache_expires_value' => '86400' ) );
$is( 'short lifetimes are listed', $short, array( 'page', 'post', 'staff' ) );
$is( 'short ones become 12h', array( $cfg['page_cache_expires_value'], $cfg['post_cache_expires_value'] ), array( '43200', '43200' ) );
$is( 'a longer lifetime is kept', $cfg['event_cache_expires_value'], '86400' );
list( , $short ) = DS_CLI::cache_config_12h( $cfg );
$is( 'a second pass finds nothing', $short, array() );

echo "rewrites\n";
$types = array( 'post' => false, 'page' => false, 'teams' => array( 'slug' => 'teams' ), 'fl-theme-layout' => array( 'slug' => 'fl-theme-layout' ), 'attachment' => array( 'slug' => 'x' ), 'plain' => true );
$rules = array( 'teams/([^/]+)/?$' => 'index.php?teams=$matches[1]' );
$is( 'Themer layouts with no rules are reported', DS_CLI::missing_rewrites( $types, $rules ), array( 'fl-theme-layout (/fl-theme-layout/)' ) );
$is( 'nothing missing when every slug has a rule', DS_CLI::missing_rewrites( $types, $rules + array( 'fl-theme-layout/([^/]+)/?$' => 'x' ) ), array() );

echo "$n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
