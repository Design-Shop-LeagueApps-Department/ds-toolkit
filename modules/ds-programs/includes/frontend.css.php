<?php
/**
 * LeagueApps Programs, dynamic node-scoped CSS. In scope: $module, $settings, $id.
 *
 * Everything colour-ish and every dimension a partner might want to change is
 * emitted from here so the Style tab actually drives it; css/frontend.css
 * holds structure only. The phone card layout lives here too, not in the
 * static file, because its breakpoint must follow the site's Beaver Builder
 * setting rather than a hardcoded 767px.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$node = ".fl-node-$id";
$col  = array( 'DS_Module_UI', 'color' );
$st   = function ( $key, $default = '' ) use ( $module ) { return $module->style( $key, $default ); };
$sc   = function ( $key ) use ( $st, $col ) { return call_user_func( $col, $st( $key ) ); };
$px   = function ( $key, $default = '' ) use ( $st ) { $v = $st( $key, $default ); return ( '' !== $v && is_numeric( $v ) ) ? (int) $v . 'px' : ''; };
list( $bp_md, $bp_sm ) = DS_Module_UI::breakpoints();
$bp_lg = DS_Module_UI::breakpoint_map()['_large']; // this site's Large breakpoint: a value typed under Large was saved and never used before the 2026-11 audit

/* ---------- Modern preset (the default for new modules) ----------
 * Only what the preset fields cannot carry: small-caps headings and labels, the dropdown arrow
 * and search icon, tidy numbers, and the site's Primary colour (made readable on white) for the
 * current page, the active sort arrow and focus. Emitted first, at the weight of the Style
 * fields below, so a field the editor sets still wins. Modules saved on another preset never
 * get these rules. */
$modern = 'modern' === (string) ( $settings->style_preset ?? '' );
if ( $modern ) {
	require_once DS_TOOLKIT_PATH . 'includes/class-ds-la-colors.php';
	$pal = DS_LA_Colors::palette( '', '#ffffff' );
	$ink = $pal ? $pal['ink'] : '#1f2937';
	$arrow = "url(\"data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%235b6472' d='M4 6l4 4 4-4z'/%3E%3C/svg%3E\")";
	$lens  = "url(\"data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='%235b6472' d='M8.5 3a5.5 5.5 0 014.38 8.82l3.65 3.65-1.06 1.06-3.65-3.65A5.5 5.5 0 118.5 3zm0 1.5a4 4 0 100 8 4 4 0 000-8z'/%3E%3C/svg%3E\")";
	echo "$node .ds-programs-th{font-size:12px;letter-spacing:.06em;text-transform:uppercase;}\n";
	echo "$node .ds-programs-th .ds-programs-sortbtn{text-transform:inherit !important;letter-spacing:inherit !important;}\n";
	echo "$node .ds-programs-label{font-size:12px;letter-spacing:.06em;text-transform:uppercase;}\n";
	// The count and Clear sit on the dropdowns' line, not halfway up their labels.
	echo "$node .ds-programs-bar .ds-programs-count{align-self:flex-end;margin-bottom:13px;}\n";
	echo "$node .ds-programs-bar .ds-programs-clear{align-self:flex-end;margin:0 0 7px !important;}\n";
	echo "$node .ds-programs-td{line-height:1.45;}\n";
	echo "$node .ds-programs-td--dateRange,$node .ds-programs-td--price,$node .ds-programs-td--spots{font-variant-numeric:tabular-nums;}\n";
	echo "$node .ds-programs-td--price{font-weight:700;}\n";
	// Wide screens only: long program names and places otherwise wrap to four lines beside a
	// no-wrap date range. Narrower, the table must still fit its box with the Register column.
	echo "@media(min-width:1200px){{$node} .ds-programs-td--program{min-width:220px;}{$node} .ds-programs-td--location{min-width:150px;}}\n";
	echo "$node .ds-programs-table tbody tr{transition:background-color .15s ease;}\n";
	echo "$node .ds-programs-field .ds-programs-select{padding:11px 38px 11px 14px !important;background-image:$arrow !important;background-repeat:no-repeat !important;background-position:right 12px center !important;background-size:16px 16px !important;}\n";
	echo "$node .ds-programs-field .ds-programs-input{padding:11px 14px 11px 38px !important;background-image:$lens !important;background-repeat:no-repeat !important;background-position:12px center !important;background-size:17px 17px !important;}\n";
	echo "$node .ds-programs-field .ds-programs-select:focus,$node .ds-programs-field .ds-programs-input:focus{outline:2px solid $ink;outline-offset:1px;border-color:$ink;}\n";
	echo "$node .ds-programs-pager .ds-programs-page.is-current{background-color:$ink;border-color:$ink;color:#ffffff;text-decoration:none;}\n";
	echo "$node .ds-programs-sortbtn.is-asc .ds-programs-sorticon,$node .ds-programs-sortbtn.is-desc .ds-programs-sorticon{color:$ink;}\n";
}

/* ---------- table frame ---------- */
$table_bg = $sc( 'table_bg' );
$tprops   = array();
if ( $table_bg ) { $tprops[] = "background-color:$table_bg"; }
$radius = $px( 'table_radius' );
// No overflow:hidden with the radius: the box already scrolls (overflow-x:auto in css/frontend.css),
// which clips the rows to the rounded corners just the same. overflow:hidden here cut a wide table
// off at the box edge on every tablet, with no way to scroll to the Register column (until 1.17.1).
if ( $radius ) {
	$tprops[] = "border-radius:$radius";
	echo "$node .ds-programs-frame::before{border-radius:$radius 0 0 $radius;}\n$node .ds-programs-frame::after{border-radius:0 $radius $radius 0;}\n";
}
$shadow = (string) $st( 'table_shadow', 'none' );
if ( 'soft' === $shadow )   { $tprops[] = 'box-shadow:0 2px 10px rgba(0,0,0,.08)'; }
if ( 'medium' === $shadow ) { $tprops[] = 'box-shadow:0 6px 24px rgba(0,0,0,.14)'; }
if ( 'subtle' === $shadow ) { $tprops[] = 'box-shadow:0 1px 2px rgba(16,24,40,.04),0 4px 14px rgba(16,24,40,.05)'; }

$bmode = (string) $st( 'table_border', 'none' );
$bw    = $px( 'table_border_width', 1 ) ?: '1px';
$bc    = $sc( 'table_border_color' ) ?: 'rgba(0,0,0,.1)';
if ( in_array( $bmode, array( 'outer', 'outer_horizontal', 'grid' ), true ) ) { $tprops[] = "border:$bw solid $bc"; }
if ( $tprops ) { echo "$node .ds-programs-scroll{" . implode( ';', $tprops ) . ";}\n"; }

if ( in_array( $bmode, array( 'horizontal', 'outer_horizontal', 'grid' ), true ) ) {
	echo "$node .ds-programs-td{border-bottom:$bw solid $bc;}\n";
	echo "$node .ds-programs-table tbody tr:last-child .ds-programs-td{border-bottom:0;}\n";
}
if ( 'grid' === $bmode ) {
	echo "$node .ds-programs-th,$node .ds-programs-td{border-right:$bw solid $bc;}\n";
	echo "$node .ds-programs-th:last-child,$node .ds-programs-td:last-child{border-right:0;}\n";
}

/* ---------- header row ---------- */
$hp = array();
/* Header background. 'preset' is the historic behaviour (the editor's colour if set, else the
 * preset's faint tint) and is what every module saved before this control renders, whether the
 * key is absent or defaulted in. 'none' is the escape a blank colour field could never give:
 * clearing a colour means "unset", which falls straight back to the preset. */
$hmode = (string) ( $settings->head_bg_style ?? 'preset' );
if ( 'none' === $hmode )        { $v = ''; }
elseif ( 'custom' === $hmode )  { $v = call_user_func( $col, $settings->head_bg ?? '' ); }
else                            { $v = $sc( 'head_bg' ); }
if ( $v ) { $hp[] = "background-color:$v"; }
$v = $sc( 'head_color' ); if ( $v ) { $hp[] = "color:$v"; }
$hbw = $px( 'head_border_width' );
if ( $hbw ) { $hp[] = "border-bottom:$hbw solid " . ( $sc( 'head_border_color' ) ?: $bc ); }
elseif ( in_array( $bmode, array( 'horizontal', 'outer_horizontal', 'grid' ), true ) ) { $hp[] = "border-bottom:$bw solid $bc"; }
if ( $hp ) { echo "$node .ds-programs-th{" . implode( ';', $hp ) . ";}\n"; }

/* ---------- rows ---------- */
$v = $sc( 'row_bg' );     if ( $v ) { echo "$node .ds-programs-table tbody tr{background-color:$v;}\n"; }
$v = $sc( 'row_stripe' ); if ( $v ) { echo "$node .ds-programs-table tbody tr:nth-child(even):not(.is-hidden){background-color:$v;}\n"; }
$v = $sc( 'row_hover' );  if ( $v ) { echo "$node .ds-programs-table tbody tr:hover{background-color:$v;}\n"; }
$v = $sc( 'row_color' );  if ( $v ) { echo "$node .ds-programs-td{color:$v;}\n"; }
// In-season schedule/standings links: node + three classes beats the static inherit rule.
$v = $sc( 'season_link_color' ); if ( $v ) { echo "$node .ds-programs-seasonlinks a.ds-programs-seasonlink{color:$v;}\n"; }

// Program-name emphasis. Emitted with the column class so it out-specifies
// the row typography rule (two classes vs three) instead of being flattened by it.
$nw = (string) $st( 'name_weight', '600' );
if ( 'inherit' !== $nw && is_numeric( $nw ) ) { echo "$node .ds-programs-td.ds-programs-td--program{font-weight:$nw;}\n"; }
$nested = ( 'both' === (string) ( $settings->grouping ?? 'children' ) );
// Nested sub-programs read as the main program's lines, not as more programs.
if ( $nested ) { echo "$node .ds-programs-row.is-child .ds-programs-td.ds-programs-td--program{font-weight:400;}\n"; }

/* cell padding: responsive; the preset supplies a default the field may be blank on */
$pad_base = $px( 'cell_pad', 12 );
if ( $pad_base ) { echo "$node .ds-programs-th,$node .ds-programs-td{padding:$pad_base;}\n"; }
// Modern, under 1200px: tighter cells so a full LeagueApps table (8 columns) still fits its box
// with the Register column in view. The editor's own tablet / phone padding, emitted next, wins.
if ( $modern && '' === (string) ( $settings->cell_pad ?? '' ) ) { echo "@media(max-width:1199px){{$node} .ds-programs-th,{$node} .ds-programs-td{padding:12px 10px;}}\n"; }
foreach ( array( 'large' => $bp_lg, 'medium' => $bp_md, 'responsive' => $bp_sm ) as $suffix => $bp ) {
	$pv = $settings->{"cell_pad_$suffix"} ?? '';
	if ( '' !== $pv && is_numeric( $pv ) ) { echo "@media(max-width:{$bp}px){{$node} .ds-programs-th,{$node} .ds-programs-td{padding:" . (int) $pv . "px;}}\n"; }
}

/* per-column alignment, width, wrapping (from the Columns repeater) */
foreach ( $module->chosen_columns() as $ckey => $c ) {
	$props = array();
	if ( ! empty( $c['align'] ) && 'left' !== $c['align'] ) { $props[] = 'text-align:' . $c['align']; }
	if ( ! empty( $c['width'] ) ) { $props[] = 'width:' . $c['width']; }
	if ( ! empty( $c['nowrap'] ) ) { $props[] = 'white-space:nowrap'; }
	if ( $props ) { echo "$node .ds-programs-th--$ckey,$node .ds-programs-td--$ckey{" . implode( ';', $props ) . ";}\n"; }
}
// Modern, under 1200px: the date range may break after its dash ("10/03/2026-" / "11/20/2026")
// unless the editor chose "Keep on one line" for that column.
if ( $modern ) {
	$date_kept = false;
	foreach ( (array) ( $settings->columns ?? array() ) as $row ) {
		$row = (array) $row;
		if ( 'dateRange' === ( $row['col_key'] ?? '' ) && 'yes' === ( $row['col_nowrap'] ?? '' ) ) { $date_kept = true; }
	}
	if ( ! $date_kept ) { echo "@media(max-width:1199px){{$node} .ds-programs-td--dateRange{white-space:normal;min-width:7em;}}\n"; }
	echo "@media(max-width:1199px){{$node} .ds-programs-th,{$node} .ds-programs-th .ds-programs-sortbtn{white-space:normal !important;}}\n";
}

/* ---------- filter bar ---------- */
$v = $sc( 'filter_color' ); if ( $v ) { echo "$node .ds-programs-label,$node .ds-programs-count{color:$v;}\n$node .ds-programs-bar .ds-programs-clear{color:$v;}\n"; }
$sp = array();
$v = $sc( 'select_bg' );     if ( $v ) { $sp[] = "background-color:$v"; }
$v = $sc( 'select_color' );  if ( $v ) { $sp[] = "color:$v"; }
$v = $sc( 'select_border' ); if ( $v ) { $sp[] = "border-color:$v"; }
$v = $px( 'select_radius' ); if ( $v ) { $sp[] = "border-radius:$v"; }
// Three classes, matching the theme-proof reset in css/frontend.css so these still win.
if ( $sp ) { echo "$node .ds-programs-field .ds-programs-select,$node .ds-programs-field .ds-programs-input{" . implode( ';', $sp ) . ";}\n"; }
$v = $px( 'select_width' );  if ( $v ) { echo "$node .ds-programs-field{flex:0 0 $v;max-width:$v;}\n"; }
$v = $px( 'search_width' );  if ( $v ) { echo "$node .ds-programs-field--search{flex:0 0 $v;max-width:$v;}\n"; }
/* pager + sort arrows */
$pp = array();
$v = $sc( 'pager_color' );  if ( $v ) { $pp[] = "color:$v"; }
$v = $sc( 'pager_border' ); if ( $v ) { $pp[] = "border-color:$v"; }
$v = $px( 'pager_radius' ); if ( $v ) { $pp[] = "border-radius:$v"; }
if ( $pp ) { echo "$node .ds-programs-pager .ds-programs-page{" . implode( ';', $pp ) . ";}\n"; }
$v = $sc( 'pager_color' );  if ( $v ) { echo "$node .ds-programs-page-range,$node .ds-programs-page-gap{color:$v;}\n"; }
$ap = array();
$v = $sc( 'pager_active_bg' );    if ( $v ) { $ap[] = "background-color:$v"; $ap[] = "border-color:$v"; }
$v = $sc( 'pager_active_color' ); if ( $v ) { $ap[] = "color:$v"; }
if ( $ap ) { echo "$node .ds-programs-pager .ds-programs-page.is-current{" . implode( ';', $ap ) . ";}\n"; }
$v = $sc( 'sort_icon_color' ); if ( $v ) { echo "$node .ds-programs-sortbtn.is-asc .ds-programs-sorticon,$node .ds-programs-sortbtn.is-desc .ds-programs-sorticon{color:$v;}\n"; }
$v = $px( 'bar_gap' );       if ( $v ) { echo "$node .ds-programs-bar{gap:$v;}\n"; }
$v = $px( 'bar_space' );     if ( $v ) { echo "$node .ds-programs-bar{margin-bottom:$v;}\n"; }
foreach ( array( 'large' => $bp_lg, 'medium' => $bp_md, 'responsive' => $bp_sm ) as $suffix => $bp ) {
	$pv = $settings->{"bar_space_$suffix"} ?? '';
	if ( '' !== $pv && is_numeric( $pv ) ) { echo "@media(max-width:{$bp}px){{$node} .ds-programs-bar{margin-bottom:" . (int) $pv . "px;}}\n"; }
}

/* ---------- typography ---------- */
foreach ( array(
	'head_typo'   => "$node .ds-programs-th",
	'row_typo'    => "$node .ds-programs-td",
	'filter_typo' => "$node .ds-programs-label",
	'empty_typo'  => "$node .ds-programs-empty, $node .ds-programs-none",
) as $field => $selector ) {
	if ( ! empty( $settings->{$field} ) ) {
		FLBuilderCSS::typography_field_rule( array( 'settings' => $settings, 'setting_name' => $field, 'selector' => $selector ) );
	}
}
$v = $sc( 'empty_color' ); if ( $v ) { echo "$node .ds-programs-empty,$node .ds-programs-none{color:$v;}\n"; }

/* ---------- register button ---------- */
$btn = "$node .ds-programs-btn";
if ( 'custom' !== ( $settings->btn_global ?? 'global' ) ) {
	// House rule: an in-house filled button matches the site's global Button by default.
	$gs = class_exists( 'FLBuilderGlobalStyles' ) ? FLBuilderGlobalStyles::get_settings( false ) : null;
	$has_global_bg = $gs && '' !== trim( (string) ( $gs->button_background ?? '' ) );
	if ( $has_global_bg ) {
		DS_Module_UI::global_button_css( $btn, "$node a.ds-programs-btn:hover, $node a.ds-programs-btn:focus" );
	} else {
		// Global Styles' button fields are frequently EMPTY (saltcitysports among
		// others): the visible site button colour then comes from the bb-theme
		// Customizer, the button-specific mods if set and otherwise the theme
		// ACCENT. The shared helper reports success even when it emits nothing,
		// so this branch is chosen on the actual value, not on the return.
		$acc = call_user_func( $col, get_theme_mod( 'fl-button-background', '' ) ?: get_theme_mod( 'fl-accent', '' ) );
		$fg  = call_user_func( $col, get_theme_mod( 'fl-button-text', '' ) ) ?: '#ffffff';
		$ach = call_user_func( $col, get_theme_mod( 'fl-button-background-hover', '' ) ?: get_theme_mod( 'fl-accent-hover', '' ) );
		$fgh = call_user_func( $col, get_theme_mod( 'fl-button-text-hover', '' ) ) ?: $fg;
		if ( $acc ) { echo "$btn{background-color:$acc !important;color:$fg !important;}\n"; }
		if ( $ach ) { echo "$node a.ds-programs-btn:hover,$node a.ds-programs-btn:focus{background-color:$ach !important;color:$fgh !important;}\n"; }
		$rad = get_theme_mod( 'fl-button-radius', '' );
		if ( '' !== $rad && is_numeric( $rad ) ) { echo "$btn{border-radius:" . (int) $rad . "px;}\n"; }
		if ( $gs && ! empty( $gs->button_typography ) && class_exists( 'FLBuilderCSS' ) ) {
			FLBuilderCSS::typography_field_rule( array( 'settings' => (object) array( 'gbtypo' => $gs->button_typography, 'gbtypo_large' => $gs->button_typography_large ?? '', 'gbtypo_medium' => $gs->button_typography_medium ?? '', 'gbtypo_responsive' => $gs->button_typography_responsive ?? '' ), 'setting_name' => 'gbtypo', 'selector' => $btn ) );
		}
	}
} else {
	$bp = array();
	$v = $sc( 'btn_bg' );    if ( $v ) { $bp[] = "background-color:$v !important"; }
	$v = $sc( 'btn_color' ); if ( $v ) { $bp[] = "color:$v !important"; }
	$v = $px( 'btn_radius' ); if ( $v ) { $bp[] = "border-radius:$v"; }
	$py = $px( 'btn_pad_y' ); $pxx = $px( 'btn_pad_x' );
	if ( $py || $pxx ) { $bp[] = 'padding:' . ( $py ?: '8px' ) . ' ' . ( $pxx ?: '16px' ); }
	if ( $bp ) { echo "$btn{" . implode( ';', $bp ) . ";}\n"; }
	$hp = array();
	$v = $sc( 'btn_bg_hover' );    if ( $v ) { $hp[] = "background-color:$v !important"; }
	$v = $sc( 'btn_color_hover' ); if ( $v ) { $hp[] = "color:$v !important"; }
	if ( $hp ) { echo "$node a.ds-programs-btn:hover,$node a.ds-programs-btn:focus{" . implode( ';', $hp ) . ";}\n"; }
	if ( ! empty( $settings->btn_typo ) ) {
		FLBuilderCSS::typography_field_rule( array( 'settings' => $settings, 'setting_name' => 'btn_typo', 'selector' => $btn ) );
	}
}

/* Cancelled chip: neutral and inert, never the live button's colour.
   The register-button rules above are emitted at NODE level with !important
   (Global Styles, the bb-theme Customizer mods, or the module's own colours),
   so the static stylesheet can never win this - it has to be emitted here,
   after them, at the same specificity. The sold-out "Own colours" block below
   comes later still, so a partner who set those keeps overriding both. */
echo "$node .ds-programs-btn--canceled{background:#e9e9ea !important;background-color:#e9e9ea !important;color:#3a3a3f !important;opacity:1;cursor:default;box-shadow:inset 0 0 0 1px rgba(0,0,0,.18);}\n";
echo "$node .ds-programs-full--canceled{color:#3a3a3f !important;opacity:1;}\n";

/* sold-out */
$fm = (string) ( $settings->btn_full_style ?? 'fade' );
if ( 'colors' === $fm ) {
	$fp = array( 'opacity:1', 'cursor:default' );
	$v = $sc( 'btn_full_bg' );    if ( $v ) { $fp[] = "background-color:$v !important"; }
	$v = $sc( 'btn_full_color' ); if ( $v ) { $fp[] = "color:$v !important"; }
	echo "$node .ds-programs-btn--full{" . implode( ';', $fp ) . ";}\n";
} elseif ( 'text' === $fm ) {
	$v = $sc( 'btn_full_color' ); if ( $v ) { echo "$node .ds-programs-full{color:$v;}\n"; }
}

/* ---------- card layout ---------- */
if ( 'cards' === ( $settings->layout ?? 'table' ) ) {
	$cols_base = max( 1, min( 4, (int) ( $st( 'card_cols', 3 ) ?: 3 ) ) );
	$cols_md   = ( '' !== ( $settings->card_cols_medium ?? '' ) ) ? max( 1, min( 4, (int) $settings->card_cols_medium ) ) : min( 2, $cols_base );
	$cols_sm   = ( '' !== ( $settings->card_cols_responsive ?? '' ) ) ? max( 1, min( 4, (int) $settings->card_cols_responsive ) ) : 1;
	$gap       = $px( 'card_gap' ) ?: '20px';
	$gap_md    = ( '' !== ( $settings->card_gap_medium ?? '' ) && is_numeric( $settings->card_gap_medium ) ) ? (int) $settings->card_gap_medium . 'px' : '';
	$gap_sm    = ( '' !== ( $settings->card_gap_responsive ?? '' ) && is_numeric( $settings->card_gap_responsive ) ) ? (int) $settings->card_gap_responsive . 'px' : '';
	echo "$node .ds-programs-grid{--ds-card-cols:$cols_base;--ds-card-gap:$gap;}\n";
	// Large screens (the site's own Large breakpoint): only when the editor typed a value there. Until the
	// 2026-11 audit a Cards per row or Gap typed under Large was saved and never used.
	$cols_lg = ( '' !== ( $settings->card_cols_large ?? '' ) ) ? max( 1, min( 4, (int) $settings->card_cols_large ) ) : '';
	$gap_lg  = ( '' !== ( $settings->card_gap_large ?? '' ) && is_numeric( $settings->card_gap_large ) ) ? (int) $settings->card_gap_large . 'px' : '';
	if ( '' !== $cols_lg || '' !== $gap_lg ) {
		echo "@media(max-width:{$bp_lg}px){{$node} .ds-programs-grid{" . ( '' !== $cols_lg ? "--ds-card-cols:$cols_lg;" : '' ) . ( '' !== $gap_lg ? "--ds-card-gap:$gap_lg;" : '' ) . "}}\n";
	}
	echo "@media(max-width:{$bp_md}px){{$node} .ds-programs-grid{--ds-card-cols:$cols_md;" . ( $gap_md ? "--ds-card-gap:$gap_md;" : '' ) . "}}\n";
	echo "@media(max-width:{$bp_sm}px){{$node} .ds-programs-grid{--ds-card-cols:$cols_sm;" . ( $gap_sm ? "--ds-card-gap:$gap_sm;" : '' ) . "}}\n";

	$cpad   = $px( 'card_pad' ) ?: '18px';
	$cp     = array( "padding:$cpad" );
	$cp[]   = 'background-color:' . ( $sc( 'card_bg' ) ?: '#ffffff' );
	$cb     = $sc( 'card_border' ); $cp[] = 'border:1px solid ' . ( $cb ?: 'rgba(0,0,0,.08)' );
	$cp[]   = 'border-radius:' . ( $px( 'card_radius' ) ?: '14px' );
	$shadow = (string) $st( 'card_shadow', 'soft' );
	if ( 'soft' === $shadow || 'lift' === $shadow ) { $cp[] = 'box-shadow:0 2px 10px rgba(0,0,0,.06)'; }
	if ( 'medium' === $shadow ) { $cp[] = 'box-shadow:0 8px 28px rgba(0,0,0,.12)'; }
	echo "$node .ds-programs-card{" . implode( ';', $cp ) . ";}\n";
	if ( 'lift' === $shadow ) { echo "$node .ds-programs-card:hover{transform:translateY(-3px);box-shadow:0 12px 30px rgba(0,0,0,.14);}\n"; }
	$v = $sc( 'card_value_color' ); if ( $v ) { echo "$node .ds-programs-card{color:$v;}\n"; }

	// Title area: the band and underline borrow the table's Header row colours so one
	// site keeps one look across both layouts; the site accent is the last fallback.
	// Only a header colour the editor SET counts as a fallback; the presets' faint
	// header tint (rgba(0,0,0,.06)) must never become a band with white text on it.
	// Fallback order after an explicit header colour: whatever the site's BUTTONS are
	// painted with (Global Styles, then the bb-theme button mod), so the band matches
	// the register button on the same card, and only then the theme accent.
	$gs_btn   = class_exists( 'FLBuilderGlobalStyles' ) ? FLBuilderGlobalStyles::get_settings( false ) : null;
	$accent   = call_user_func( $col, $gs_btn->button_background ?? '' )
		?: ( call_user_func( $col, get_theme_mod( 'fl-button-background', '' ) )
		?: ( call_user_func( $col, get_theme_mod( 'fl-accent', '' ) ) ?: 'var(--fl-global-accent, #1a1a1a)' ) );
	$set_hbg  = call_user_func( $col, $settings->head_bg ?? '' );
	$set_hfg  = call_user_func( $col, $settings->head_color ?? '' );
	$band_bg  = $sc( 'card_head_bg' ) ?: ( $set_hbg ?: $accent );
	$band_fg  = $sc( 'card_head_color' ) ?: ( $set_hfg ?: '#ffffff' );
	$head    = (string) $st( 'card_head', 'band' );
	if ( 'band' === $head ) {
		echo "$node .ds-programs-card-head{margin:-$cpad -$cpad 14px;padding:14px $cpad;background-color:$band_bg;color:$band_fg;}\n";
		echo "$node .ds-programs-card-title,$node .ds-programs-card-title a{color:$band_fg;}\n";
		echo "$node .ds-programs-card-badge{background-color:" . ( $sc( 'card_badge_bg' ) ?: 'rgba(0,0,0,.28)' ) . ";color:" . ( $sc( 'card_badge_color' ) ?: $band_fg ) . ";}\n";
	} else {
		if ( 'rule' === $head ) { echo "$node .ds-programs-card-head{padding-bottom:10px;margin-bottom:12px;border-bottom:3px solid $band_bg;}\n"; }
		else { echo "$node .ds-programs-card-head{margin-bottom:12px;}\n"; }
		$v = $sc( 'card_title_color' ); if ( $v ) { echo "$node .ds-programs-card-title,$node .ds-programs-card-title a{color:$v;}\n"; }
		echo "$node .ds-programs-card-badge{background-color:" . ( $sc( 'card_badge_bg' ) ?: DS_Module_UI::mix( $band_bg, 14 ) ) . ";color:" . ( $sc( 'card_badge_color' ) ?: $band_bg ) . ";}\n";
	}
	// A site's own global CSS may underline .ds-programs-link with a 3-class selector; in the
	// card head the title is the link, so out-specify that here rather than in the static file.
	echo "$node .ds-programs-card .ds-programs-card-title .ds-programs-link{text-decoration:none;}\n";
	echo "$node .ds-programs-card .ds-programs-card-title .ds-programs-link:hover{text-decoration:underline;text-underline-offset:3px;}\n";
	// Responsive padding: the band's negative margins must track the padding at each breakpoint
	// or it stops being edge to edge on tablets and phones.
	foreach ( array( 'large' => $bp_lg, 'medium' => $bp_md, 'responsive' => $bp_sm ) as $suffix => $bp ) {
		$pv = $settings->{"card_pad_$suffix"} ?? '';
		if ( '' === $pv || ! is_numeric( $pv ) ) { continue; }
		$pv = (int) $pv . 'px';
		echo "@media(max-width:{$bp}px){{$node} .ds-programs-card{padding:$pv;}" . ( 'band' === $head ? "{$node} .ds-programs-card-head{margin:-$pv -$pv 14px;padding:14px $pv;}" : '' ) . "}\n";
	}
	if ( ! empty( $settings->card_title_typo ) ) { FLBuilderCSS::typography_field_rule( array( 'settings' => $settings, 'setting_name' => 'card_title_typo', 'selector' => "$node .ds-programs-card-title" ) ); }

	$lp = array();
	$v = $sc( 'card_label_color' ); if ( $v ) { $lp[] = "color:$v"; $lp[] = 'opacity:1'; }
	$v = $px( 'card_label_size' );  if ( $v ) { $lp[] = "font-size:$v"; }
	if ( $lp ) { echo "$node .ds-programs-card-field dt{" . implode( ';', $lp ) . ";}\n"; }
	if ( ! empty( $settings->card_value_typo ) ) { FLBuilderCSS::typography_field_rule( array( 'settings' => $settings, 'setting_name' => 'card_value_typo', 'selector' => "$node .ds-programs-card-body dd" ) ); }
	$v = $sc( 'card_border' ); echo "$node .ds-programs-card-field + .ds-programs-card-field{border-top:1px solid " . ( $v ?: 'rgba(0,0,0,.06)' ) . ";}\n";
	echo "$node .ds-programs-card-foot{margin-top:14px;padding-top:14px;border-top:1px solid " . ( $v ?: 'rgba(0,0,0,.08)' ) . ";}\n";
	$pp = array();
	$v = $px( 'card_price_size' );  if ( $v ) { $pp[] = "font-size:$v"; }
	$v = $sc( 'card_price_color' ); if ( $v ) { $pp[] = "color:$v"; }
	if ( $pp ) { echo "$node .ds-programs-card-price{" . implode( ';', $pp ) . ";}\n"; }
}

/* ---------- cards on phones AND tablets (breakpoints follow Beaver Builder) ----------
 * Up to the medium (tablet) breakpoint, 992px by default, the table becomes one card per program with
 * every value labelled: nothing the partner chose is dropped. Phones get one card per row, tablets as
 * many side by side as fit (two on a portrait iPad). Until 1.17.2 only phones got cards and a full
 * LeagueApps table ran past its box on every tablet (ethosvolleyball /register/ at 800-1024px). A fixed
 * breakpoint, not a JS measurement, so the layout never changes while a visitor filters or pages and
 * nothing flashes on load. Wider than that the table shows, and scrolls inside its box if it still
 * does not fit. The filter fields go full width on phones only. */
$m = array();
$m[] = ".ds-programs-scroll{overflow:visible;border:0;box-shadow:none;background:none;border-radius:0;}";
// Stacked cards never scroll sideways, so no scroll shadows.
$m[] = ".ds-programs-frame::before{display:none;}";
$m[] = ".ds-programs-frame::after{display:none;}";
$m[] = ".ds-programs-table,.ds-programs-table tbody{display:block;width:auto;}";
$m[] = ".ds-programs-table tr{display:flex;flex-direction:column;width:auto;}";
$m[] = ".ds-programs-table thead{display:none;}";
$card = array( 'margin:0 0 ' . ( $px( 'mob_card_gap' ) ?: '18px' ), 'padding:' . ( $px( 'mob_card_pad' ) ?: ( $modern ? '4px 16px 16px' : '2px 0 12px' ) ) );
$mcb = $st( 'mob_card_border', '2' );
// Modern: a framed card unless the editor set the bottom line's width themselves.
$card[] = ( $modern && '' === (string) ( $settings->mob_card_border ?? '' ) ) ? 'border-width:1px;box-shadow:0 1px 2px rgba(16,24,40,.05)' : 'border-width:0 0 ' . ( is_numeric( $mcb ) ? (int) $mcb : 2 ) . 'px';
$card[] = 'border-style:solid';
$card[] = 'border-color:' . ( $sc( 'table_border_color' ) ?: 'rgba(0,0,0,.12)' );
// Card background: the Card background field, else the row or table background the EDITOR set (raw settings,
// not the preset), else the preset's card colour. A dark table used to become transparent or white cards
// while its rows kept their white text.
$raw     = function ( $k ) use ( $settings, $col ) { return call_user_func( $col, $settings->{$k} ?? '' ); };
$card_bg = $raw( 'mob_card_bg' ) ?: ( $raw( 'row_bg' ) ?: ( $raw( 'table_bg' ) ?: $sc( 'mob_card_bg' ) ) );
if ( $card_bg ) { $card[] = "background-color:$card_bg"; }
$v = $px( 'mob_card_radius' ); if ( $v ) { $card[] = "border-radius:$v"; }
$m[] = ".ds-programs-row{" . implode( ';', $card ) . ";}";
$m[] = ".ds-programs-table tbody tr:nth-child(even):not(.is-hidden){background-color:" . ( $card_bg ?: 'transparent' ) . ";}";
// overflow-wrap: a long unbroken value (an email, a URL) breaks instead of pushing the card wider than the phone.
$m[] = ".ds-programs-table .ds-programs-td{display:flex;justify-content:space-between;align-items:baseline;gap:16px;width:auto;padding:5px 0;white-space:normal;text-align:left;border:0;overflow-wrap:anywhere;}";
$m[] = ".ds-programs-table .ds-programs-td:empty{display:none;}";
// 1.24.2: the price is three lines (amount, processing fee, tier); the value sits at the card's right edge, so its
// lines line up on that edge too, or the amount floats left of the fee under it.
$m[] = ".ds-programs-table .ds-programs-td .ds-programs-price{text-align:right;}";
$lbl = array( 'content:attr(data-label)', 'flex:0 0 auto', 'font-weight:700', 'letter-spacing:.03em' );
$lbl[] = 'font-size:' . ( $px( 'mob_label_size' ) ?: '12px' );
$lbl[] = ( 'none' === $st( 'mob_label_case', 'upper' ) ) ? 'text-transform:none' : 'text-transform:uppercase';
$v = $sc( 'mob_label_color' ); $lbl[] = $v ? "color:$v;opacity:1" : 'opacity:.65';
$m[] = ".ds-programs-td::before{" . implode( ';', $lbl ) . ";}";
$m[] = ".ds-programs-table .ds-programs-td--program{display:block;order:-1;padding:6px 0;font-size:" . ( $px( 'mob_name_size' ) ?: '19px' ) . ";line-height:1.25;font-weight:" . ( is_numeric( $nw ) ? $nw : 700 ) . ";}";
$m[] = ".ds-programs-td--program::before{display:none;}";
if ( $modern ) { $m[] = ".ds-programs-table .ds-programs-td--program{padding:14px 0 10px;margin-bottom:4px;border-bottom:1px solid #eef1f4;}"; }
if ( $nested ) {
	// A phone card stands alone, so the main program's name becomes an eyebrow
	// and the tree indent goes.
	$m[] = ".ds-programs-row.is-child .ds-programs-parent{display:block;margin:0 0 3px;font-size:12px;font-weight:700;letter-spacing:.03em;text-transform:uppercase;opacity:.65;}";
	$m[] = ".ds-programs-row.is-child .ds-programs-sub{display:inline;padding-left:0;}";
	$m[] = ".ds-programs-row.is-child .ds-programs-sub::before{display:none;}";
}
$m[] = ".ds-programs-table .ds-programs-td--register{display:block;padding-top:12px;}";
$m[] = ".ds-programs-td--register::before{display:none;}";
$m[] = ".ds-programs-btn{display:block;width:100%;padding:13px 16px;}";
// Phone card: the in-season buttons stack full width like the single register button.
$m[] = ".ds-programs-actions{display:flex;flex-direction:column;align-items:stretch;gap:4px;width:100%;}";
// Phone card: the two links sit side by side under the button, each a 44px tap target. They wrap onto
// two lines when they do not fit (a 320px phone, large text): side by side and no-wrap, they ran 13px
// past the card on ethosvolleyball at 320px.
$m[] = ".ds-programs-seasonlinks{flex-direction:row;flex-wrap:wrap;justify-content:center;column-gap:24px;row-gap:0;}";
$m[] = ".ds-programs-seasonlinks a.ds-programs-seasonlink{display:inline-flex;align-items:center;min-height:44px;font-size:15px;white-space:normal;text-align:center;}";
$m[] = ".ds-programs-table .ds-programs-td--spots:has(.ds-programs-dash){display:none;}";
// Node-scoped so it out-specifies the `tr{display:flex}` card rule above (the static
// .is-hidden rule loses to it); without this, phones ignore filters and paging.
$m[] = ".ds-programs-table tr.ds-programs-row.is-hidden,.ds-programs-table tr.ds-programs-row.is-paged{display:none;}";

/** Every selector in a rule's list gets the prefix. Until 1.17.2 only the first one did, so the
 *  `.ds-programs-table tbody` in a list reached every Programs table on the page. */
$scoped = function ( $rule, $prefix ) {
	$at  = strpos( $rule, '{' );
	$sel = array_map( function ( $x ) use ( $prefix ) { return $prefix . ' ' . trim( $x ); }, explode( ',', substr( $rule, 0, $at ) ) );
	return implode( ',', $sel ) . substr( $rule, $at );
};

// Phones: the filter fields go full width (both layouts).
echo "@media(max-width:{$bp_sm}px){\n$node .ds-programs-field{max-width:none;flex-basis:100%;}\n}\n";
// Phones and tablets: TABLE rows become cards. Scoped to the table layout so the Cards layout, whose grid
// shares the row class, is untouched. The column headings are hidden, so Sort by moves into the bar.
echo "@media(max-width:{$bp_md}px){\n$node .ds-programs-field--sort{display:flex;}\n";
foreach ( $m as $rule ) { echo $scoped( $rule, "$node .ds-programs--table" ) . "\n"; }
echo "}\n";
// Tablets: the cards side by side, as many as fit at 300px or wider, Register at the foot of each so the
// buttons line up across a row. Framed or tinted cards sit a card-gap apart; bottom-line cards need a wider gutter.
$tg     = $px( 'mob_card_gap' ) ?: '18px';
$framed = ( $modern && '' === (string) ( $settings->mob_card_border ?? '' ) ) || $card_bg;
$tb     = "$node .ds-programs--table";
echo '@media(min-width:' . ( $bp_sm + 1 ) . "px) and (max-width:{$bp_md}px){\n";
echo "$tb .ds-programs-table tbody{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:$tg " . ( $framed ? $tg : '40px' ) . ";}\n";
echo "$tb .ds-programs-table tbody .ds-programs-row{margin:0;}\n";
echo "$tb .ds-programs-table .ds-programs-td--register{margin-top:auto;}\n";
echo "}\n";
