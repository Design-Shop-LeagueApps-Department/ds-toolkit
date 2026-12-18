<?php
/**
 * Issue #373: no ds-toolkit module may register a settings section keyed 'data'. Beaver Builder 2.12's Design System
 * script hides #fl-builder-settings-section-data on module settings forms, so that section would never show.
 * Run: php tests/bb-section-id-collision-test.php
 */
$root = dirname( __DIR__ );
$fail = 0;
$chk  = function ( $label, $ok ) use ( &$fail ) {
	printf( "  %-90s %s\n", $label, $ok ? 'ok' : 'FAIL' );
	if ( ! $ok ) { $fail++; }
};
echo "settings section keys Beaver Builder hides\n";
$hits = array();
foreach ( glob( $root . '/modules/*/*.php' ) as $f ) {
	$src = file_get_contents( $f );
	if ( false === strpos( $src, 'register_module' ) && false === strpos( $src, 'register_settings_form' ) ) { continue; }
	if ( preg_match_all( "/'sections'\\s*=>\\s*array\\((?:\\s*\\/\\/[^\\n]*)*\\s*'data'\\s*=>/", $src, $m ) ) { $hits[] = basename( $f ); }
	if ( preg_match( "/^\\t+'data'\\s*=>\\s*array\\(\\s*$/m", $src ) ) { $hits[] = basename( $f ); }
}
$chk( 'no module registers a section keyed data (found: ' . implode( ', ', array_unique( $hits ) ) . ')', ! $hits );
$tbl = file_get_contents( $root . '/modules/ds-table/ds-table.php' );
$chk( 'the Table module\'s section is ds_table_data', false !== strpos( $tbl, "'ds_table_data' => array(" ) );
$chk( 'its fields keep their saved names (source, csv_url, table_data)', false !== strpos( $tbl, "'source'     => array(" ) && false !== strpos( $tbl, "'csv_url'    => array(" ) );
echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );
