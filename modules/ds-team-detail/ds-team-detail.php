<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * LeagueApps Team Detail — the single-team body, rendered from the current
 * team post's ACF fields. Built for the Single Teams template (gen 6+).
 *
 * Behaviour (mirrors the DS5 build):
 *  - LEFT column is the team's FEATURED IMAGE. If the team has no featured image
 *    the column is dropped entirely and the content spans 100%.
 *  - RIGHT column stacks Roster / Schedule / Coaches sections. EACH section is
 *    omitted (heading included) when its field is empty, so nothing shows for
 *    a team that hasn't filled that field in.
 *
 * No UABB dependency; fully SSH-editable (markup here, styles in css/ + includes/).
 *
 * @class DS_Team_Detail_Module
 */
class DS_Team_Detail_Module extends FLBuilderModule {

	public function __construct() {
		parent::__construct( array(
			'name'            => __( 'Team Detail', 'ds-toolkit' ),
			'description'     => __( 'Single-team body: featured image (auto-hidden when absent) + Roster / Schedule / Coaches sections that hide when empty.', 'ds-toolkit' ),
			'category'        => __( 'LeagueApps', 'ds-toolkit' ),
			'dir'             => DS_TOOLKIT_PATH . 'modules/ds-team-detail/',
			'url'             => DS_TOOLKIT_URL . 'modules/ds-team-detail/',
			'partial_refresh' => true,
			'editor_export'   => false,
		) );
	}

	/**
	 * Line thickness defaults to 2px since 1.10.8 (it was 3). A module saved before the
	 * field existed has no value, and Beaver would fill it from the new default; pin those
	 * to the old 3 so nothing already on a site changes. Saved modules store their own value.
	 */
	public function filter_raw_settings_defaults( $settings, $defaults ) {
		if ( is_object( $settings ) && ! property_exists( $settings, 'divider_thickness' ) ) { $settings->divider_thickness = '3'; }
		return $settings;
	}

	/** Beaver Builder before 2.9 calls this one instead. */
	public function filter_raw_settings( $settings ) {
		return $this->filter_raw_settings_defaults( $settings, null );
	}

	/** True when a wysiwyg/text value carries real, visible content. */
	private function has_content( $raw ) {
		$raw = (string) $raw;
		if ( preg_match( '/<(img|iframe|video|audio|embed|table|ul|ol|blockquote)\b/i', $raw ) ) { return true; }
		$plain = trim( str_replace( "\xc2\xa0", '', wp_strip_all_tags( $raw ) ) );
		return '' !== $plain;
	}

	/** A titled section wrapper (heading + divider + body). */
	private function section_html( $title, $tag, $body, $extra_class = '' ) {
		$head = '';
		if ( '' !== trim( (string) $title ) ) {
			$head  = '<' . $tag . ' class="ds-teamdetail-title">' . self::title_html( $title ) . '</' . $tag . '>';
			if ( ( $this->settings->divider_show ?? 'yes' ) === 'yes' ) {
				$head .= '<span class="ds-teamdetail-divider" aria-hidden="true"></span>';
			}
		}
		$cls = 'ds-teamdetail-section' . ( $extra_class ? ' ' . $extra_class : '' );
		return '<section class="' . esc_attr( $cls ) . '">' . $head . '<div class="ds-teamdetail-body">' . $body . '</div></section>';
	}

	/** Roster / Schedule — a wysiwyg ACF field, rendered only when filled. */
	private function wysiwyg_section( $key, $def_title, $def_field, $tag, $pid ) {
		$s = $this->settings;
		if ( ( $s->{ $key . '_show' } ?? 'yes' ) !== 'yes' ) { return ''; }
		$field = trim( (string) ( $s->{ $key . '_field' } ?? '' ) );
		if ( '' === $field ) { $field = $def_field; }
		$raw = function_exists( 'get_field' ) ? get_field( $field, $pid ) : get_post_meta( $pid, $field, true );
		$raw = is_scalar( $raw ) ? (string) $raw : ''; // a repeater or array value has nothing to print here
		if ( ! $this->has_content( $raw ) ) { return ''; }
		// Post meta is not filtered by WordPress the way post content is: filter it like content when the
		// team's author could not have posted unfiltered HTML (embeds and tables from admins and partners stay).
		if ( ! user_can( (int) get_post_field( 'post_author', $pid ), 'unfiltered_html' ) ) {
			$raw = wp_kses_post( $raw );
		}
		$title = (string) ( $s->{ $key . '_title' } ?? $def_title );
		return $this->section_html( $title, $tag, apply_filters( 'the_content', $raw ) );
	}

	/** Coaches — the team_coach relationship, rendered as staff cards. */
	private function coaches_section( $tag, $pid ) {
		$s = $this->settings;
		if ( ( $s->coach_show ?? 'yes' ) !== 'yes' ) { return ''; }
		$field = trim( (string) ( $s->coach_field ?? '' ) ); if ( '' === $field ) { $field = 'team_coach'; }
		$rel = function_exists( 'get_field' ) ? get_field( $field, $pid ) : get_post_meta( $pid, $field, true );

		$ids = array();
		if ( is_array( $rel ) ) {
			foreach ( $rel as $r ) {
				if ( is_object( $r ) && isset( $r->ID ) ) { $ids[] = (int) $r->ID; }
				elseif ( is_array( $r ) && isset( $r['ID'] ) ) { $ids[] = (int) $r['ID']; }
				elseif ( is_numeric( $r ) ) { $ids[] = (int) $r; }
			}
		} elseif ( is_numeric( $rel ) ) { $ids[] = (int) $rel; }
		$ids = array_filter( array_unique( $ids ) );
		if ( empty( $ids ) ) { return ''; }

		$show_contact = ( $s->coach_show_contact ?? 'yes' ) === 'yes';

		// Photo fallback for coaches with no featured image = the Theme Setting Social Card.
		$ph = DS_Card::placeholder_image();

		// Photo Style "Small circle" (1.16.0): a small round photo inside the card body, so a small or
		// low-quality headshot is never stretched across the card; no photo = the coach's initials.
		$avatar = ( $s->coach_photo_style ?? 'card' ) === 'avatar';
		$av_img = ( (int) ( $s->coach_avatar_size ?? 96 ) > 110 ) ? 'medium_large' : 'medium';

		$cards = '';
		foreach ( $ids as $cid ) {
			if ( 'publish' !== get_post_status( $cid ) ) { continue; }
			$img  = get_the_post_thumbnail_url( $cid, $avatar ? $av_img : 'large' );
			$name = get_the_title( $cid );
			$role = (string) get_post_meta( $cid, 'staff_title', true );

			$icons = '';
			if ( $show_contact ) {
				$icons .= DS_Card::contact_link( get_post_meta( $cid, 'staff_email', true ),     DS_Card::icon( 'mail' ),      __( 'Email', 'ds-toolkit' ), 'mail' );
				$icons .= DS_Card::contact_link( get_post_meta( $cid, 'staff_phone', true ),     DS_Card::icon( 'phone' ),     __( 'Phone', 'ds-toolkit' ), 'tel' );
				$icons .= DS_Card::contact_link( get_post_meta( $cid, 'staff_instagram', true ), DS_Card::icon( 'instagram' ), 'Instagram' );
				$icons .= DS_Card::contact_link( get_post_meta( $cid, 'staff_linkedin', true ),  DS_Card::icon( 'linkedin' ),  'LinkedIn' );
				$icons .= DS_Card::contact_link( get_post_meta( $cid, 'staff_facebook', true ),  DS_Card::icon( 'facebook' ),  'Facebook' );
				$icons .= DS_Card::contact_link( get_post_meta( $cid, 'staff_x', true ),         DS_Card::icon( 'x' ),         'X' );
			}

			// Featured image, else the Social Card; the Photo Placeholder Background
			// colour shows only if neither resolves.
			$src = $img ?: $ph;
			$bg  = $src ? ' style="background-image:url(' . esc_url( $src ) . ')"' : '';
			// Stretched link over the whole card -> the coach's profile (contact icons
			// stay clickable above it via z-index). Off when "Link Card to Profile" = No.
			$link = ( ( $s->coach_card_link ?? 'yes' ) === 'yes' )
				? DS_Card::stretched_link( get_permalink( $cid ), $name )
				: '';
			if ( $avatar ) {
				$circle = $img
					? '<div class="ds-people-avatar" style="background-image:url(' . esc_url( $img ) . ')"></div>'
					: '<div class="ds-people-avatar ds-people-avatar--initials" aria-hidden="true">' . esc_html( DS_Card::initials( $name ) ) . '</div>';
				$cards .= '<div class="ds-people-card ds-people-card--avatar">'
					. $link
					. '<div class="ds-people-body">' . $circle;
			} else {
				$cards .= '<div class="ds-people-card">'
					. $link
					. '<div class="ds-people-photo"' . $bg . '></div>'
					. '<div class="ds-people-body">';
			}
			$cards .= ''
				. ( '' !== $name ? '<h3 class="ds-people-name">' . DS_Module_UI::inline( $name ) . '</h3>' : '' )
				. ( '' !== $role ? '<span class="ds-people-role">' . esc_html( $role ) . '</span>' : '' )
				. ( '' !== $icons ? '<div class="ds-people-contacts">' . $icons . '</div>' : '' )
				. '</div></div>';
		}
		if ( '' === $cards ) { return ''; }

		$title = (string) ( $s->coach_title ?? 'Coaches' );
		$head  = '';
		if ( '' !== trim( $title ) ) {
			$head  = '<' . $tag . ' class="ds-teamdetail-title">' . self::title_html( $title ) . '</' . $tag . '>';
			if ( ( $s->divider_show ?? 'yes' ) === 'yes' ) { $head .= '<span class="ds-teamdetail-divider" aria-hidden="true"></span>'; }
		}
		return '<section class="ds-teamdetail-section ds-teamdetail-section--coaches">' . $head . '<div class="ds-people-grid ds-people-grid--coaches">' . $cards . '</div></section>';
	}

	/**
	 * Section title markup: the usual inline formatting, plus {a}..{/a} for the accent word, the same markup the
	 * LeagueApps Heading uses, so team pages built from either module read alike. A title without {a} is unchanged.
	 */
	private static function title_html( $title ) {
		return str_replace( array( '{a}', '{/a}' ), array( '<span class="ds-teamdetail-accent">', '</span>' ), DS_Module_UI::inline( $title ) );
	}

	/** Entry point (called by includes/frontend.php). */
	public function render_body() {
		$s   = $this->settings;
		$pid = get_the_ID();
		if ( ! $pid ) { return; }

		$tag = in_array( $s->heading_tag ?? 'h3', array( 'h2', 'h3', 'h4', 'h5' ), true ) ? ( $s->heading_tag ?? 'h3' ) : 'h3';

		$has_img = has_post_thumbnail( $pid );
		$img     = $has_img ? get_the_post_thumbnail_url( $pid, 'large' ) : '';

		$out  = $this->wysiwyg_section( 'roster', __( 'Team Roster', 'ds-toolkit' ), 'team_roster', $tag, $pid );
		$out .= $this->wysiwyg_section( 'sched', __( 'Schedule', 'ds-toolkit' ), 'schedule', $tag, $pid );
		$out .= $this->coaches_section( $tag, $pid );

		// Nothing filled in yet. A blank team page reads as broken, so unless the
		// notice is switched off we show a "Coming Soon" placeholder instead of
		// leaving the page empty. Fires whenever the sections are empty — a team
		// with only a featured image is still a team with no information on it.
		if ( '' === $out ) {
			$empty_show = ( $s->empty_show ?? 'yes' ) === 'yes';
			$empty_text = trim( (string) ( $s->empty_text ?? '' ) );
			if ( '' === $empty_text ) {
				$empty_text = __( 'Coming Soon', 'ds-toolkit' );
			}

			if ( $empty_show ) {
				$heading = trim( (string) ( $s->empty_heading ?? '' ) );
				$desc    = trim( (string) ( $s->empty_desc ?? '' ) );
				$align   = ( ( $s->empty_align ?? 'center' ) === 'left' ) ? 'left' : 'center';

				$out = '<div class="ds-teamdetail-empty ds-teamdetail-empty--' . esc_attr( $align ) . '">';
				if ( '' !== $empty_text ) {
					$out .= '<span class="ds-teamdetail-soon">' . esc_html( $empty_text ) . '</span>';
				}
				if ( '' !== $heading ) {
					$out .= '<' . $tag . ' class="ds-teamdetail-empty-title">' . DS_Module_UI::inline( $heading ) . '</' . $tag . '>';
				}
				if ( '' !== $desc ) {
					$out .= '<div class="ds-teamdetail-empty-desc">' . wpautop( wp_kses_post( $desc ) ) . '</div>';
				}
				$out .= '</div>';
			} elseif ( ! $has_img ) {
				// Notice off and nothing to show at all — keep the old behaviour of
				// rendering nothing live, with a builder-only explanation.
				if ( FLBuilderModel::is_builder_active() ) {
					echo '<div class="ds-teamdetail"><div class="ds-teamdetail-main"><p style="padding:14px;opacity:.7">'
						. esc_html__( 'This team has no roster, schedule, coaches or featured image yet — nothing renders on the live page.', 'ds-toolkit' )
						. '</p></div></div>';
				}
				return;
			}
		}

		$cls = 'ds-teamdetail' . ( $has_img ? ' ds-teamdetail--hasimg' : '' );
		echo '<div class="' . esc_attr( $cls ) . '">';
		if ( $has_img ) {
			// The alt text saved on the photo in the Media Library; the team's title only when it has none (#368).
			$alt = trim( (string) get_post_meta( (int) get_post_thumbnail_id( $pid ), '_wp_attachment_image_alt', true ) );
			if ( '' === $alt ) { $alt = get_the_title( $pid ); }
			echo '<div class="ds-teamdetail-media"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" /></div>';
		}
		echo '<div class="ds-teamdetail-main">' . $out . '</div>';
		echo '</div>';
	}
}

// Reads the current team's fields, so it only belongs in the Single Teams template (a saved
// template the Content Router inserts) or a Themer layout. Hidden from the module list on ordinary pages.
DS_Module_UI::offer_only_in_templates( 'ds-team-detail' );

FLBuilder::register_module( 'DS_Team_Detail_Module', array(
	'content' => array(
		'title'    => __( 'Content', 'ds-toolkit' ),
		'sections' => array(
			'layout' => array(
				'title'  => __( 'Layout', 'ds-toolkit' ),
				'fields' => array(
					'media_width'  => array( 'type' => 'unit', 'label' => __( 'Image Column Width', 'ds-toolkit' ), 'default' => '38', 'description' => '%', 'slider' => array( 'min' => 20, 'max' => 60, 'step' => 1 ), 'help' => __( 'Width of the featured-image column. When the team has NO featured image the column is removed and the content spans 100%.', 'ds-toolkit' ) ),
					'media_gap'    => array( 'type' => 'unit', 'label' => __( 'Column Gap', 'ds-toolkit' ), 'default' => '40', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 100, 'step' => 1 ) ),
					'heading_tag'  => array( 'type' => 'select', 'label' => __( 'Section Heading Tag', 'ds-toolkit' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3 (default)', 'h4' => 'H4', 'h5' => 'H5' ) ),
					'divider_show' => array( 'type' => 'select', 'label' => __( 'Section Divider', 'ds-toolkit' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) ) ),
				),
			),
			'empty_cfg' => array(
				'title'       => __( 'Empty Team Notice', 'ds-toolkit' ),
				'description' => __( 'What a team page shows before its roster, schedule or coaches have been filled in.', 'ds-toolkit' ),
				'fields'      => array(
					'empty_show' => array(
						'type'    => 'select',
						'label'   => __( 'Show notice when the team is empty', 'ds-toolkit' ),
						'default' => 'yes',
						'options' => array( 'yes' => __( 'Yes — show the placeholder', 'ds-toolkit' ), 'no' => __( 'No — leave the page blank', 'ds-toolkit' ) ),
						'toggle'  => array( 'yes' => array( 'fields' => array( 'empty_text', 'empty_heading', 'empty_desc', 'empty_align' ) ) ),
						'help'    => __( 'A team with nothing filled in renders as an empty page, which reads as broken. This shows a proper placeholder instead.', 'ds-toolkit' ),
					),
					'empty_text' => array(
						'type'        => 'text',
						'label'       => __( 'Badge', 'ds-toolkit' ),
						'default'     => 'Coming Soon',
						'connections' => array( 'string' ),
						'help'        => __( 'Small pill above the heading. Leave blank to hide it.', 'ds-toolkit' ),
					),
					'empty_heading' => array(
						'type'        => 'text',
						'label'       => __( 'Heading', 'ds-toolkit' ),
						'default'     => 'Roster and Schedule Coming Soon',
						'connections' => array( 'string' ),
						'help'        => __( 'Leave blank to hide. Wrap a word in {a}…{/a} to accent it.', 'ds-toolkit' ),
					),
					'empty_desc' => array(
						'type'          => 'editor',
						'label'         => __( 'Description', 'ds-toolkit' ),
						'media_buttons' => false,
						'rows'          => 4,
						'wpautop'       => false,
						'default'       => "This team's roster, coaching staff and game schedule will be published here shortly. Rosters and registration are managed on our LeagueApps site in the meantime.",
						'connections'   => array( 'string' ),
					),
					'empty_align' => array(
						'type'    => 'select',
						'label'   => __( 'Alignment', 'ds-toolkit' ),
						'default' => 'center',
						'options' => array( 'center' => __( 'Center', 'ds-toolkit' ), 'left' => __( 'Left', 'ds-toolkit' ) ),
					),
				),
			),
			'sections_cfg' => array(
				'title'  => __( 'Sections (auto-hide when empty)', 'ds-toolkit' ),
				'fields' => array(
					'roster_show'  => array( 'type' => 'select', 'label' => __( 'Roster Section', 'ds-toolkit' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) ), 'toggle' => array( 'yes' => array( 'fields' => array( 'roster_title', 'roster_field' ) ) ) ),
					'roster_title' => array( 'type' => 'text', 'label' => __( 'Roster Title', 'ds-toolkit' ), 'default' => 'Team Roster', 'help' => __( 'Wrap a word in {a}…{/a} to colour it with the accent, e.g. Team {a}Roster{/a}.', 'ds-toolkit' ) ),
					'roster_field' => array( 'type' => 'text', 'label' => __( 'Roster ACF Field', 'ds-toolkit' ), 'default' => 'team_roster' ),
					'sched_show'   => array( 'type' => 'select', 'label' => __( 'Schedule Section', 'ds-toolkit' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) ), 'toggle' => array( 'yes' => array( 'fields' => array( 'sched_title', 'sched_field' ) ) ) ),
					'sched_title'  => array( 'type' => 'text', 'label' => __( 'Schedule Title', 'ds-toolkit' ), 'default' => 'Schedule', 'help' => __( 'Wrap a word in {a}…{/a} to colour it with the accent, e.g. Team {a}Roster{/a}.', 'ds-toolkit' ) ),
					'sched_field'  => array( 'type' => 'text', 'label' => __( 'Schedule ACF Field', 'ds-toolkit' ), 'default' => 'schedule' ),
					'coach_show'   => array( 'type' => 'select', 'label' => __( 'Coaches Section', 'ds-toolkit' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) ), 'toggle' => array( 'yes' => array( 'fields' => array( 'coach_title', 'coach_field', 'coach_cols', 'coach_card_link', 'coach_show_contact' ) ) ) ),
					'coach_title'  => array( 'type' => 'text', 'label' => __( 'Coaches Title', 'ds-toolkit' ), 'default' => 'Coaches', 'help' => __( 'Wrap a word in {a}…{/a} to colour it with the accent, e.g. Team {a}Roster{/a}.', 'ds-toolkit' ) ),
					'coach_field'  => array( 'type' => 'text', 'label' => __( 'Coaches ACF Field (relationship)', 'ds-toolkit' ), 'default' => 'team_coach' ),
					'coach_cols'   => array( 'type' => 'unit', 'label' => __( 'Coach Columns', 'ds-toolkit' ), 'default' => '2', 'slider' => array( 'min' => 1, 'max' => 4, 'step' => 1 ) ),
					'coach_card_link' => array( 'type' => 'select', 'label' => __( 'Link Card to Profile', 'ds-toolkit' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) ), 'help' => __( 'Makes the whole coach card click through to that staff member’s page. Contact icons stay independently clickable.', 'ds-toolkit' ) ),
					'coach_show_contact' => array( 'type' => 'select', 'label' => __( 'Coach Contact Icons', 'ds-toolkit' ), 'default' => 'yes', 'options' => array( 'yes' => __( 'Yes', 'ds-toolkit' ), 'no' => __( 'No', 'ds-toolkit' ) ), 'toggle' => array( 'yes' => array( 'sections' => array( 'coach_icons' ) ) ), 'help' => __( 'Mail / phone / social buttons. Style them under the Style tab → Coach Icons.', 'ds-toolkit' ) ),
				),
			),
		),
	),
	'style'   => array(
		'title'    => __( 'Style', 'ds-toolkit' ),
		'sections' => array(
			'colors' => array(
				'title'  => __( 'Section Colours', 'ds-toolkit' ),
				'fields' => array(
					'title_color'   => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Section Title', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'title_accent_color' => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Section Title Accent {a}…{/a}', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true, 'help' => __( 'Blank = the site Accent colour, like the LeagueApps Heading.', 'ds-toolkit' ) ),
					'body_color'    => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Body Text', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'divider_color' => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Divider', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
				),
			),
			'divider' => array(
				'title'  => __( 'Divider', 'ds-toolkit' ),
				'fields' => array(
					'divider_width'     => array( 'type' => 'unit', 'label' => __( 'Length', 'ds-toolkit' ), 'default' => '48', 'description' => 'px', 'slider' => array( 'min' => 8, 'max' => 300, 'step' => 1 ) ),
					'divider_thickness' => array( 'type' => 'unit', 'label' => __( 'Thickness', 'ds-toolkit' ), 'default' => '2', 'description' => 'px', 'slider' => array( 'min' => 1, 'max' => 12, 'step' => 1 ) ),
				),
			),
			'spacing' => array(
				'title'  => __( 'Spacing', 'ds-toolkit' ),
				'fields' => array(
					'section_gap'  => array( 'type' => 'unit', 'label' => __( 'Section Gap', 'ds-toolkit' ), 'default' => '36', 'description' => 'px', 'responsive' => true, 'slider' => array( 'min' => 8, 'max' => 90, 'step' => 1 ) ),
					'media_radius' => array( 'type' => 'unit', 'label' => __( 'Image Corner Radius', 'ds-toolkit' ), 'default' => '', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 40, 'step' => 1 ), 'help' => __( 'Blank inherits the global Corner Radius theme setting.', 'ds-toolkit' ) ),
				),
			),
			'typography' => array(
				'title'  => __( 'Section Typography', 'ds-toolkit' ),
				'fields' => array(
					'title_typography' => array( 'type' => 'typography', 'label' => __( 'Section Title', 'ds-toolkit' ), 'responsive' => true, 'preview' => array( 'type' => 'css', 'selector' => '.ds-teamdetail-title' ) ),
					'body_typography'  => array( 'type' => 'typography', 'label' => __( 'Body Text', 'ds-toolkit' ), 'responsive' => true, 'preview' => array( 'type' => 'css', 'selector' => '.ds-teamdetail-body' ) ),
				),
			),
			'coach_card' => array(
				'title'  => __( 'Coach Card', 'ds-toolkit' ),
				'fields' => array(
					'coach_card_bg'           => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Card Background', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true, 'help' => __( 'Blank uses a light grey.', 'ds-toolkit' ) ),
					'coach_card_radius'       => array( 'type' => 'unit', 'label' => __( 'Card Corner Radius', 'ds-toolkit' ), 'default' => '', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 40, 'step' => 1 ), 'help' => __( 'Blank inherits the global Corner Radius theme setting.', 'ds-toolkit' ) ),
					'coach_card_padding'      => array( 'type' => 'dimension', 'label' => __( 'Card Body Padding', 'ds-toolkit' ), 'default' => '', 'units' => array( 'px' ), 'slider' => true, 'responsive' => true, 'help' => __( 'Blank keeps the default 18 / 16 / 22.', 'ds-toolkit' ) ),
					'coach_card_border_width' => array( 'type' => 'unit', 'label' => __( 'Card Border Width', 'ds-toolkit' ), 'default' => '0', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 6, 'step' => 1 ), 'help' => __( '0 = no border.', 'ds-toolkit' ) ),
					'coach_card_border_color' => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Card Border Colour', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'coach_card_shadow'       => array( 'type' => 'select', 'label' => __( 'Card Shadow', 'ds-toolkit' ), 'default' => 'none', 'options' => array( 'none' => __( 'None', 'ds-toolkit' ), 'sm' => __( 'Subtle', 'ds-toolkit' ), 'md' => __( 'Medium', 'ds-toolkit' ), 'lg' => __( 'Large', 'ds-toolkit' ) ) ),
					'coach_card_hover_lift'   => array( 'type' => 'select', 'label' => __( 'Card Hover Lift', 'ds-toolkit' ), 'default' => 'no', 'options' => array( 'no' => __( 'No', 'ds-toolkit' ), 'yes' => __( 'Yes', 'ds-toolkit' ) ) ),
					'coach_gap'               => array( 'type' => 'unit', 'label' => __( 'Card Grid Gap', 'ds-toolkit' ), 'default' => '20', 'description' => 'px', 'responsive' => true, 'slider' => array( 'min' => 0, 'max' => 60, 'step' => 1 ) ),
				),
			),
			'coach_photo' => array(
				'title'  => __( 'Coach Photo', 'ds-toolkit' ),
				'fields' => array(
					'coach_photo_style'     => array(
						'type'    => 'select',
						'label'   => __( 'Photo Style', 'ds-toolkit' ),
						'default' => 'card',
						'options' => array( 'card' => __( 'Full card (photo on top)', 'ds-toolkit' ), 'avatar' => __( 'Small circle', 'ds-toolkit' ) ),
						'toggle'  => array( 'card' => array( 'fields' => array( 'coach_photo_ratio' ) ), 'avatar' => array( 'fields' => array( 'coach_avatar_size' ) ) ),
						'help'    => __( 'Small circle suits small or low-quality headshots: the photo shows as a small round avatar above the name instead of filling the top of the card. A coach without a photo gets their initials in the circle, on the Photo Placeholder Background colour.', 'ds-toolkit' ),
					),
					'coach_avatar_size'     => array( 'type' => 'unit', 'label' => __( 'Circle Size', 'ds-toolkit' ), 'default' => '96', 'description' => 'px', 'slider' => array( 'min' => 56, 'max' => 160, 'step' => 2 ), 'help' => __( 'Diameter of the photo circle.', 'ds-toolkit' ) ),
					'coach_photo_ratio'     => array( 'type' => 'select', 'label' => __( 'Photo Aspect Ratio', 'ds-toolkit' ), 'default' => '3/4', 'options' => array( '3/4' => __( 'Portrait (3:4)', 'ds-toolkit' ), '1/1' => __( 'Square (1:1)', 'ds-toolkit' ), '4/5' => __( 'Tall (4:5)', 'ds-toolkit' ), '4/3' => __( 'Landscape (4:3)', 'ds-toolkit' ), '16/9' => __( 'Wide (16:9)', 'ds-toolkit' ) ) ),
					'coach_photo_bg'        => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Photo Placeholder Background', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true, 'help' => __( 'Shown for coaches with no photo (behind the initials in Small circle). Blank uses the global Headings colour.', 'ds-toolkit' ) ),
					'coach_photo_grayscale' => array( 'type' => 'select', 'label' => __( 'Photo Grayscale', 'ds-toolkit' ), 'default' => 'no', 'options' => array( 'no' => __( 'Off', 'ds-toolkit' ), 'always' => __( 'Always Grayscale', 'ds-toolkit' ), 'hover' => __( 'Colour on Hover', 'ds-toolkit' ) ) ),
				),
			),
			'coach_text' => array(
				'title'  => __( 'Coach Text', 'ds-toolkit' ),
				'fields' => array(
					'coach_text_align'      => array( 'type' => 'select', 'label' => __( 'Text Alignment', 'ds-toolkit' ), 'default' => 'center', 'options' => array( 'center' => __( 'Center', 'ds-toolkit' ), 'left' => __( 'Left', 'ds-toolkit' ) ) ),
					'coach_text_gap'        => array( 'type' => 'unit', 'label' => __( 'Name / Role Spacing', 'ds-toolkit' ), 'default' => '5', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 24, 'step' => 1 ) ),
					'coach_name_color'      => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Coach Name Colour', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'coach_name_typography' => array( 'type' => 'typography', 'label' => __( 'Coach Name Typography', 'ds-toolkit' ), 'responsive' => true, 'preview' => array( 'type' => 'css', 'selector' => '.ds-people-name' ) ),
					'coach_role_color'      => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Coach Role Colour', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'coach_role_typography' => array( 'type' => 'typography', 'label' => __( 'Coach Role Typography', 'ds-toolkit' ), 'responsive' => true, 'preview' => array( 'type' => 'css', 'selector' => '.ds-people-role' ) ),
				),
			),
			'coach_icons' => array(
				'title'  => __( 'Coach Icons', 'ds-toolkit' ),
				'fields' => array(
					'coach_icon_color'        => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Glyph Colour', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true, 'help' => __( 'Blank = white.', 'ds-toolkit' ) ),
					'coach_icon_color_hover'  => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Glyph Colour (Hover)', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'coach_icon_bg'           => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Button Background', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true, 'help' => __( 'Blank uses the global Accent colour.', 'ds-toolkit' ) ),
					'coach_icon_bg_hover'     => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Button Background (Hover)', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'coach_icon_size'         => array( 'type' => 'unit', 'label' => __( 'Button Size', 'ds-toolkit' ), 'default' => '38', 'description' => 'px', 'responsive' => true, 'slider' => array( 'min' => 28, 'max' => 64, 'step' => 1 ) ),
					'coach_icon_glyph_size'   => array( 'type' => 'unit', 'label' => __( 'Glyph Size', 'ds-toolkit' ), 'default' => '18', 'description' => 'px', 'slider' => array( 'min' => 12, 'max' => 32, 'step' => 1 ), 'help' => __( 'Keep below the button size.', 'ds-toolkit' ) ),
					'coach_icon_radius'       => array( 'type' => 'unit', 'label' => __( 'Corner Radius', 'ds-toolkit' ), 'default' => '50', 'description' => '%', 'slider' => array( 'min' => 0, 'max' => 50, 'step' => 1 ), 'help' => __( '50% = circle; lower for a rounded square.', 'ds-toolkit' ) ),
					'coach_icon_border_width' => array( 'type' => 'unit', 'label' => __( 'Border Width', 'ds-toolkit' ), 'default' => '0', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 4, 'step' => 1 ), 'help' => __( '0 = no border (use with a transparent background for ghost icons).', 'ds-toolkit' ) ),
					'coach_icon_border_color' => array( 'type' => 'color', 'connections' => array( 'color' ), 'label' => __( 'Border Colour', 'ds-toolkit' ), 'default' => '', 'show_reset' => true, 'show_alpha' => true ),
					'coach_icon_hover_lift'   => array( 'type' => 'unit', 'label' => __( 'Hover Lift', 'ds-toolkit' ), 'default' => '2', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 8, 'step' => 1 ), 'help' => __( 'How far the icon rises on hover. 0 = none.', 'ds-toolkit' ) ),
					'coach_icon_gap'          => array( 'type' => 'unit', 'label' => __( 'Icon Spacing', 'ds-toolkit' ), 'default' => '10', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 30, 'step' => 1 ) ),
					'coach_icon_top_gap'      => array( 'type' => 'unit', 'label' => __( 'Icons Top Spacing', 'ds-toolkit' ), 'default' => '12', 'description' => 'px', 'slider' => array( 'min' => 0, 'max' => 40, 'step' => 1 ) ),
					'coach_icon_align'        => array( 'type' => 'select', 'label' => __( 'Icons Alignment', 'ds-toolkit' ), 'default' => 'center', 'options' => array( 'flex-start' => __( 'Left', 'ds-toolkit' ), 'center' => __( 'Center', 'ds-toolkit' ), 'flex-end' => __( 'Right', 'ds-toolkit' ) ) ),
				),
			),
		),
	),
) );
