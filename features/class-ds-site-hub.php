<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Site Hub: the WordPress dashboard (wp-admin/index.php) replaced by a Design Shop home screen (LP8).
 *
 * The people who log in are coaches and club staff. WordPress's dashboard gave them Site Health, WordPress news,
 * Quick Draft and plugin adverts; the Design Academy box was the only thing meant for them. The hub shows what
 * they come to do:
 *
 *   - quick actions (Edit your Home page, Pages, a news post, Teams/Staff/Athletes/Events, photos, menus, site
 *     details, colours and fonts), each shown only when that screen is in the user's admin menu, so the hub never
 *     offers a screen the menu (or DS_User_Roles / DS_Admin_Menu) hides;
 *   - "Recently updated", to pick up where they left off (Beaver Builder pages open in the builder);
 *   - "Your site details" from Partner Setting, with a "Sample" badge on values still carried over from the
 *     blueprint (designshop@ email, 01 2345678, New York, LeagueApps socials, the LA circle logo);
 *   - the Design Academy (the saved tutorial list; one fetch only when nothing is saved yet) and the support email.
 *
 * LeagueApps staff get the hub with WordPress's widgets underneath (Bot Shield and the rest), under a staff-only
 * heading. The page is rendered on load-index.php and exits, so WordPress's widgets (and their remote calls) never
 * run for partners. Everything a partner can reach is unchanged: this replaces one screen, it grants nothing.
 */
class DS_Site_Hub {

    const SUPPORT_EMAIL = 'designsupport@leagueapps.com';

    /** Blueprint sample values, per Partner Setting field (see is_sample()). */
    const SAMPLE_LOGO_FILE = 'LA-circle-logo';

    private $settings;

    public function __construct( $settings = array() ) {
        $this->settings = $settings;
    }

    public function init() {
        require_once __DIR__ . '/class-ds-design-academy.php';
        add_action( 'load-index.php', array( $this, 'render_page' ), 9999 );
    }

    /* ------------------------------------------------------------------ */
    /* Page                                                                 */
    /* ------------------------------------------------------------------ */

    public function render_page() {
        global $title, $parent_file, $submenu_file;

        $staff = DS_Toolkit::is_leagueapps_user();
        $title        = __( 'Dashboard' );
        $parent_file  = 'index.php';
        $submenu_file = 'index.php';

        if ( $staff ) {
            // WordPress's widgets, for the staff-only section under the hub (what index.php itself does).
            require_once ABSPATH . 'wp-admin/includes/dashboard.php';
            wp_dashboard_setup();
            remove_meta_box( 'ds_design_academy', 'dashboard', 'normal' ); // the hub already shows the academy
            // Media Library Organizer's "WordPress Guides/Tutorials" box: plugin adverts and unrelated articles, and its
            // white-on-blue dates fail contrast (2.93:1).
            remove_meta_box( 'themeisle', 'dashboard', 'normal' );
            wp_enqueue_script( 'dashboard' );
            add_thickbox();
        }

        wp_enqueue_style( 'ds-site-hub', DS_TOOLKIT_URL . 'assets/css/site-hub.css', array(), DS_TOOLKIT_VERSION );
        add_filter( 'admin_footer_text', '__return_empty_string', 99 );
        add_filter( 'screen_options_show_screen', '__return_false' ); // its float pushed the hero aside; partners have no widgets to arrange
        add_filter( 'admin_body_class', static function ( $classes ) {
            return $classes . ' ds-hub-screen';
        } );

        require_once ABSPATH . 'wp-admin/admin-header.php';
        $this->render_hub( $staff );
        require_once ABSPATH . 'wp-admin/admin-footer.php';
        exit;
    }

    private function render_hub( $staff ) {
        $user    = wp_get_current_user();
        $name    = '' !== trim( (string) $user->first_name ) ? $user->first_name : $user->display_name;
        $actions = self::visible_actions( $this->action_candidates(), $GLOBALS['menu'] ?? array(), $GLOBALS['submenu'] ?? array() );
        $newtab  = '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'ds-toolkit' ) . '</span>';
        ?>
<div class="wrap ds-hub">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Dashboard' ); ?></h1>
	<hr class="wp-header-end">

	<header class="ds-hub-hero">
		<div class="ds-hub-hero__text">
			<p class="ds-hub-hero__title">
				<?php
				/* translators: %s: the user's first name */
				echo esc_html( sprintf( __( 'Welcome back, %s', 'ds-toolkit' ), $name ) );
				?>
			</p>
			<p class="ds-hub-hero__lead"><?php esc_html_e( 'What would you like to work on today?', 'ds-toolkit' ); ?></p>
		</div>
		<a class="ds-hub-btn ds-hub-btn--light" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View website', 'ds-toolkit' ); ?><?php echo self::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?><?php echo $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	</header>

	<?php if ( $actions ) : ?>
	<section class="ds-hub-section" aria-labelledby="ds-hub-actions">
		<h2 class="ds-hub-section__title" id="ds-hub-actions"><?php esc_html_e( 'Quick actions', 'ds-toolkit' ); ?></h2>
		<ul class="ds-hub-actions">
			<?php foreach ( $actions as $a ) : ?>
			<li>
				<a class="ds-hub-action" href="<?php echo esc_url( $a['url'] ); ?>">
					<span class="ds-hub-action__icon dashicons dashicons-<?php echo esc_attr( $a['icon'] ); ?>" aria-hidden="true"></span>
					<span class="ds-hub-action__text">
						<span class="ds-hub-action__title"><?php echo esc_html( $a['title'] ); ?></span>
						<span class="ds-hub-action__desc"><?php echo esc_html( $a['desc'] ); ?></span>
					</span>
				</a>
			</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>

	<div class="ds-hub-columns">
		<section class="ds-hub-panel" aria-labelledby="ds-hub-recent">
			<h2 class="ds-hub-panel__title" id="ds-hub-recent"><?php esc_html_e( 'Recently updated', 'ds-toolkit' ); ?></h2>
			<?php $this->render_recent(); ?>
		</section>

		<div class="ds-hub-side">
			<?php $this->render_details(); ?>
			<section class="ds-hub-panel ds-hub-help" aria-labelledby="ds-hub-help">
				<h2 class="ds-hub-panel__title" id="ds-hub-help"><?php esc_html_e( 'Need a hand?', 'ds-toolkit' ); ?></h2>
				<p class="ds-hub-help__text"><?php esc_html_e( 'Your LeagueApps Design Shop team can help with anything on your website.', 'ds-toolkit' ); ?></p>
				<a class="ds-hub-btn ds-hub-btn--outline" href="<?php echo esc_url( 'mailto:' . self::SUPPORT_EMAIL ); ?>"><?php echo self::icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( self::SUPPORT_EMAIL ); ?></a>
			</section>
		</div>
	</div>

	<?php $this->render_academy( $newtab ); ?>

	<?php if ( $staff ) : ?>
	<section class="ds-hub-staff" aria-labelledby="ds-hub-staff">
		<h2 class="ds-hub-section__title" id="ds-hub-staff"><?php esc_html_e( 'LeagueApps staff', 'ds-toolkit' ); ?></h2>
		<p class="ds-hub-staff__note"><?php esc_html_e( 'Only LeagueApps staff see the WordPress widgets below. Partners see the hub above.', 'ds-toolkit' ); ?></p>
		<div id="dashboard-widgets-wrap">
			<?php wp_dashboard(); ?>
		</div>
	</section>
	<?php endif; ?>
</div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /* Quick actions                                                        */
    /* ------------------------------------------------------------------ */

    /**
     * Every action the hub can offer, in order. 'menu' lists the admin-menu slugs that stand for the screen (Nested
     * Pages renames Pages to "nestedpages", Posts to "nestedpages-post", a post type to "nestedpages-<type>");
     * 'parent' is set when it is a submenu item. visible_actions() drops the rest, and 'follow' sends the link to
     * whichever screen the user's own menu opens.
     */
    private function action_candidates() {
        $out   = array();
        $front = (int) get_option( 'page_on_front' );
        if ( 'page' === get_option( 'show_on_front' ) && $front && current_user_can( 'edit_post', $front ) ) {
            $out[] = array(
                'menu' => array( 'edit.php?post_type=page', 'nestedpages' ), 'parent' => '', 'icon' => 'admin-home',
                'url'  => $this->edit_url( $front ),
                'title' => __( 'Edit your Home page', 'ds-toolkit' ),
                'desc'  => __( 'The first page visitors see', 'ds-toolkit' ),
            );
        }
        $out[] = array( 'menu' => array( 'edit.php?post_type=page', 'nestedpages' ), 'follow' => true, 'parent' => '', 'icon' => 'admin-page', 'url' => admin_url( 'edit.php?post_type=page' ),
            'title' => __( 'Pages', 'ds-toolkit' ), 'desc' => __( 'Update any page on your site', 'ds-toolkit' ) );
        $out[] = array( 'menu' => array( 'edit.php', 'nestedpages-post' ), 'parent' => '', 'icon' => 'megaphone', 'url' => admin_url( 'post-new.php' ),
            'title' => __( 'Write a news post', 'ds-toolkit' ), 'desc' => __( 'News, results, announcements', 'ds-toolkit' ) );

        $types = array(
            'teams'   => array( 'groups', __( 'Team pages, rosters, schedules', 'ds-toolkit' ) ),
            'staff'   => array( 'id-alt', __( 'Coaches, board and staff', 'ds-toolkit' ) ),
            'athlete' => array( 'awards', __( 'Player profiles and commitments', 'ds-toolkit' ) ),
            'event'   => array( 'calendar-alt', __( 'Tryouts, camps and events', 'ds-toolkit' ) ),
        );
        foreach ( $types as $type => $meta ) {
            $obj = get_post_type_object( $type );
            if ( ! $obj ) {
                continue;
            }
            $out[] = array( 'menu' => array( 'edit.php?post_type=' . $type, 'nestedpages-' . $type ), 'follow' => true, 'parent' => '', 'icon' => $meta[0], 'url' => admin_url( 'edit.php?post_type=' . $type ),
                'title' => $obj->labels->name, 'desc' => $meta[1] );
        }

        $out[] = array( 'menu' => 'upload.php', 'parent' => '', 'icon' => 'format-image', 'url' => admin_url( 'upload.php' ),
            'title' => __( 'Photos and files', 'ds-toolkit' ), 'desc' => __( 'Upload and manage images', 'ds-toolkit' ) );
        $out[] = array( 'menu' => 'nav-menus.php', 'parent' => 'themes.php', 'icon' => 'menu', 'url' => admin_url( 'nav-menus.php' ),
            'title' => __( 'Menus', 'ds-toolkit' ), 'desc' => __( 'Header and footer links', 'ds-toolkit' ) );
        $out[] = array( 'menu' => 'partner', 'parent' => '', 'icon' => 'id', 'url' => admin_url( 'admin.php?page=partner' ),
            'title' => __( 'Site details', 'ds-toolkit' ), 'desc' => __( 'Logo, contact info and socials', 'ds-toolkit' ) );
        $out[] = array( 'menu' => 'ds-theme-setting', 'parent' => '', 'icon' => 'admin-customizer', 'url' => admin_url( 'admin.php?page=ds-theme-setting' ),
            'title' => __( 'Colours and fonts', 'ds-toolkit' ), 'desc' => __( 'Brand colours and typefaces', 'ds-toolkit' ) );
        return $out;
    }

    /**
     * Pure: the candidates whose screen is in this user's admin menu. WordPress has already removed the entries the
     * user cannot open, and the toolkit has removed the ones it hides from partners, so the hub follows the menu.
     */
    public static function visible_actions( $candidates, $menu, $submenu ) {
        $top = array();
        foreach ( (array) $menu as $item ) {
            if ( isset( $item[2] ) ) {
                $top[ (string) $item[2] ] = true;
            }
        }
        $out = array();
        foreach ( (array) $candidates as $c ) {
            $found = '';
            foreach ( (array) $c['menu'] as $slug ) {
                if ( '' === $c['parent'] ) {
                    $found = isset( $top[ $slug ] ) ? $slug : '';
                } elseif ( isset( $top[ $c['parent'] ] ) ) {
                    foreach ( (array) ( $submenu[ $c['parent'] ] ?? array() ) as $sub ) {
                        if ( isset( $sub[2] ) && $sub[2] === $slug ) {
                            $found = $slug;
                            break;
                        }
                    }
                }
                if ( '' !== $found ) {
                    break;
                }
            }
            if ( '' === $found ) {
                continue;
            }
            if ( ! empty( $c['follow'] ) ) {
                $c['url'] = self::menu_url( $found );
            }
            $out[] = $c;
        }
        return $out;
    }

    /** The screen a menu slug opens: a file ("upload.php", "edit.php?post_type=x") or a plugin page ("nestedpages"). */
    public static function menu_url( $slug ) {
        return admin_url( false !== strpos( $slug, '.php' ) ? $slug : 'admin.php?page=' . $slug );
    }

    /** Beaver Builder pages open in the builder; everything else in WordPress's editor. */
    private function edit_url( $post_id ) {
        if ( class_exists( 'FLBuilderModel' ) && get_post_meta( $post_id, '_fl_builder_enabled', true ) ) {
            return FLBuilderModel::get_edit_url( $post_id );
        }
        return (string) get_edit_post_link( $post_id, 'raw' );
    }

    /* ------------------------------------------------------------------ */
    /* Recently updated                                                     */
    /* ------------------------------------------------------------------ */

    private function render_recent() {
        $types = array_values( array_filter( array( 'page', 'post', 'teams', 'staff', 'athlete', 'event' ), static function ( $t ) {
            $o = get_post_type_object( $t );
            return $o && current_user_can( $o->cap->edit_posts );
        } ) );
        $posts = $types ? get_posts( array(
            'post_type'        => $types,
            'post_status'      => array( 'publish', 'draft', 'future', 'pending', 'private' ),
            'orderby'          => 'modified',
            'order'            => 'DESC',
            'posts_per_page'   => 6,
            'no_found_rows'    => true,
            'suppress_filters' => false,
        ) ) : array();

        if ( ! $posts ) {
            echo '<p class="ds-hub-empty">' . esc_html__( 'Nothing edited yet. Your recent changes will show here.', 'ds-toolkit' ) . '</p>';
            return;
        }
        $statuses = array(
            'draft'   => __( 'Draft', 'ds-toolkit' ),
            'future'  => __( 'Scheduled', 'ds-toolkit' ),
            'pending' => __( 'Pending', 'ds-toolkit' ),
            'private' => __( 'Private', 'ds-toolkit' ),
        );
        echo '<ul class="ds-hub-recent">';
        foreach ( $posts as $p ) {
            if ( ! current_user_can( 'edit_post', $p->ID ) ) {
                continue;
            }
            $type  = 'post' === $p->post_type ? __( 'News post', 'ds-toolkit' ) : get_post_type_object( $p->post_type )->labels->singular_name;
            $title = '' !== trim( $p->post_title ) ? $p->post_title : __( '(no title)', 'ds-toolkit' );
            /* translators: %s: a time span such as "3 days" */
            $when = sprintf( __( '%s ago', 'ds-toolkit' ), human_time_diff( (int) get_post_modified_time( 'U', true, $p ), time() ) );
            echo '<li><a class="ds-hub-recent__item" href="' . esc_url( $this->edit_url( $p->ID ) ) . '">';
            echo '<span class="ds-hub-recent__title">' . esc_html( $title ) . '</span>';
            echo '<span class="ds-hub-recent__meta">' . esc_html( $type ) . ' &middot; ' . esc_html( $when );
            if ( isset( $statuses[ $p->post_status ] ) ) {
                echo ' <span class="ds-hub-badge">' . esc_html( $statuses[ $p->post_status ] ) . '</span>';
            }
            echo '</span>';
            echo self::icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</a></li>';
        }
        echo '</ul>';
    }

    /* ------------------------------------------------------------------ */
    /* Your site details (Partner Setting)                                  */
    /* ------------------------------------------------------------------ */

    private function render_details() {
        if ( ! function_exists( 'get_field' ) || ! function_exists( 'acf_get_options_page' ) || ! acf_get_options_page( 'partner' ) ) {
            return;
        }
        $logo_id = get_field( 'partner_logo', 'option', false );
        $logo_id = is_array( $logo_id ) ? (int) ( $logo_id['ID'] ?? 0 ) : (int) $logo_id;
        $logo    = $logo_id ? (string) wp_get_attachment_url( $logo_id ) : '';
        $socials = array( 'partner_fb', 'partner_instagram', 'partner_x', 'partner_youtube', 'partner_linkedin', 'partner_tiktok' );
        $rows    = array(
            array( __( 'Email', 'ds-toolkit' ), 'email', (string) get_field( 'partner_email', 'option' ) ),
            array( __( 'Phone', 'ds-toolkit' ), 'phone', (string) get_field( 'partner_phone', 'option' ) ),
            array( __( 'Address', 'ds-toolkit' ), 'address', (string) get_field( 'partner_address', 'option' ) ),
            array( __( 'LeagueApps link', 'ds-toolkit' ), 'leagueapps', (string) get_field( 'partner_leagueapps', 'option' ) ),
        );
        $social_set    = 0;
        $social_sample = 0;
        foreach ( $socials as $key ) {
            $v = (string) get_field( $key, 'option' );
            if ( '' !== $v ) {
                $social_set++;
                $social_sample += self::is_sample( 'social', $v ) ? 1 : 0;
            }
        }
        $can_edit = current_user_can( 'edit_posts' ) && self::visible_actions( array( array( 'menu' => 'partner', 'parent' => '' ) ), $GLOBALS['menu'] ?? array(), array() );
        ?>
<section class="ds-hub-panel ds-hub-details" aria-labelledby="ds-hub-details">
	<h2 class="ds-hub-panel__title" id="ds-hub-details"><?php esc_html_e( 'Your site details', 'ds-toolkit' ); ?></h2>
	<dl class="ds-hub-dl">
		<div class="ds-hub-dl__row ds-hub-dl__row--logo">
			<dt><?php esc_html_e( 'Logo', 'ds-toolkit' ); ?></dt>
			<dd>
				<?php if ( $logo ) : ?>
				<span class="ds-hub-logo"><img src="<?php echo esc_url( $logo ); ?>" alt=""></span>
					<?php if ( self::is_sample( 'logo', $logo ) ) : ?><span class="ds-hub-badge ds-hub-badge--sample"><?php esc_html_e( 'Sample', 'ds-toolkit' ); ?></span><?php endif; ?>
				<?php else : ?>
				<span class="ds-hub-missing"><?php esc_html_e( 'Not set', 'ds-toolkit' ); ?></span>
				<?php endif; ?>
			</dd>
		</div>
		<?php foreach ( $rows as $r ) : ?>
		<div class="ds-hub-dl__row">
			<dt><?php echo esc_html( $r[0] ); ?></dt>
			<dd>
				<?php if ( '' === trim( $r[2] ) ) : ?>
				<span class="ds-hub-missing"><?php esc_html_e( 'Not set', 'ds-toolkit' ); ?></span>
				<?php else : ?>
				<span class="ds-hub-value"><?php echo esc_html( $r[2] ); ?></span>
					<?php if ( self::is_sample( $r[1], $r[2] ) ) : ?><span class="ds-hub-badge ds-hub-badge--sample"><?php esc_html_e( 'Sample', 'ds-toolkit' ); ?></span><?php endif; ?>
				<?php endif; ?>
			</dd>
		</div>
		<?php endforeach; ?>
		<div class="ds-hub-dl__row">
			<dt><?php esc_html_e( 'Social links', 'ds-toolkit' ); ?></dt>
			<dd>
				<?php if ( ! $social_set ) : ?>
				<span class="ds-hub-missing"><?php esc_html_e( 'Not set', 'ds-toolkit' ); ?></span>
				<?php else : ?>
				<span class="ds-hub-value">
					<?php
					/* translators: %d: number of social links filled in */
					echo esc_html( sprintf( _n( '%d link', '%d links', $social_set, 'ds-toolkit' ), $social_set ) );
					?>
				</span>
					<?php if ( $social_sample ) : ?><span class="ds-hub-badge ds-hub-badge--sample"><?php esc_html_e( 'Sample', 'ds-toolkit' ); ?></span><?php endif; ?>
				<?php endif; ?>
			</dd>
		</div>
	</dl>
	<?php if ( $can_edit ) : ?>
	<a class="ds-hub-btn ds-hub-btn--primary" href="<?php echo esc_url( admin_url( 'admin.php?page=partner' ) ); ?>"><?php esc_html_e( 'Update site details', 'ds-toolkit' ); ?></a>
	<?php endif; ?>
</section>
        <?php
    }

    /**
     * Pure: true when a Partner Setting value is still the blueprint's sample (so the partner sees it needs
     * changing). Matches only what the blueprint ships: a LeagueApps address or account where the partner's own
     * belongs, the 01 2345678 / 555 phone, "New York, NY", the leagueapps.com/login link and the LA circle logo.
     */
    public static function is_sample( $field, $value ) {
        $v = strtolower( trim( (string) $value ) );
        if ( '' === $v ) {
            return false;
        }
        switch ( $field ) {
            case 'email':
                $domain = substr( strrchr( $v, '@' ), 1 );
                return in_array( $domain, array( 'leagueapps.com', 'example.com', 'loremipsum.com' ), true );
            case 'phone':
                $digits = preg_replace( '/\D+/', '', $v );
                return false !== strpos( $digits, '12345678' ) || (bool) preg_match( '/(^|\D)555[\s.\-]?\d{4}(\D|$)/', $v );
            case 'address':
                return 'new york, ny' === $v;
            case 'leagueapps':
                return (bool) preg_match( '#^https?://(www\.)?leagueapps\.com(/|$)#', $v );
            case 'social':
                return (bool) preg_match( '#/(company/)?@?leagueapps/?$#', rtrim( $v, '/' ) . '/' );
            case 'logo':
                return false !== strpos( $v, strtolower( self::SAMPLE_LOGO_FILE ) );
        }
        return false;
    }

    /* ------------------------------------------------------------------ */
    /* Design Academy                                                       */
    /* ------------------------------------------------------------------ */

    private function render_academy( $newtab ) {
        // Nothing saved yet (a fresh site): fetch once now, as the old dashboard widget did (8s timeout, then cached
        // for 6 hours, 15 minutes after a failure). Not through cron: this feature only loads in wp-admin.
        $saved = DS_Design_Academy::cached_tutorials();
        if ( empty( $saved ) ) {
            DS_Design_Academy::refresh();
            $saved = DS_Design_Academy::cached_tutorials();
        }
        $tutorials = array();
        foreach ( (array) $saved as $t ) {
            $link = isset( $t['link'] ) ? (string) $t['link'] : '';
            if ( 'designacademy.leagueapps.com' !== strtolower( (string) wp_parse_url( $link, PHP_URL_HOST ) ) || empty( $t['title'] ) ) {
                continue;
            }
            $date        = ! empty( $t['date'] ) ? strtotime( (string) $t['date'] ) : false;
            $tutorials[] = array( 'title' => (string) $t['title'], 'link' => $link, 'date' => $date ? date_i18n( get_option( 'date_format' ), $date ) : '' );
            if ( 3 === count( $tutorials ) ) {
                break;
            }
        }
        $pin_url   = ! empty( $this->settings['academy_pinned_url'] ) ? $this->settings['academy_pinned_url'] : DS_Design_Academy::DEFAULT_PIN_URL;
        $pin_label = ! empty( $this->settings['academy_pinned_label'] ) ? $this->settings['academy_pinned_label'] : DS_Design_Academy::DEFAULT_PIN_LABEL;
        ?>
<section class="ds-hub-section ds-hub-academy" aria-labelledby="ds-hub-academy">
	<div class="ds-hub-section__head">
		<h2 class="ds-hub-section__title" id="ds-hub-academy"><?php esc_html_e( 'Design Shop Academy', 'ds-toolkit' ); ?></h2>
		<a class="ds-hub-link" href="<?php echo esc_url( DS_Design_Academy::SITE . '/all-tutorials/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Browse all tutorials', 'ds-toolkit' ); ?><?php echo self::icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	</div>
	<ul class="ds-hub-tutorials">
		<li>
			<a class="ds-hub-tutorial ds-hub-tutorial--pin" href="<?php echo esc_url( $pin_url ); ?>" target="_blank" rel="noopener noreferrer">
				<span class="ds-hub-tutorial__kicker"><?php esc_html_e( 'Start here', 'ds-toolkit' ); ?></span>
				<span class="ds-hub-tutorial__title"><?php echo esc_html( $pin_label ); ?></span>
				<span class="ds-hub-tutorial__meta"><?php esc_html_e( 'Beginner course', 'ds-toolkit' ); ?></span>
				<?php echo $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</li>
		<?php foreach ( $tutorials as $t ) : ?>
		<li>
			<a class="ds-hub-tutorial" href="<?php echo esc_url( $t['link'] ); ?>" target="_blank" rel="noopener noreferrer">
				<span class="ds-hub-tutorial__kicker"><?php esc_html_e( 'New tutorial', 'ds-toolkit' ); ?></span>
				<span class="ds-hub-tutorial__title"><?php echo esc_html( $t['title'] ); ?></span>
				<?php if ( '' !== $t['date'] ) : ?><span class="ds-hub-tutorial__meta"><?php echo esc_html( $t['date'] ); ?></span><?php endif; ?>
				<?php echo $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</li>
		<?php endforeach; ?>
	</ul>
</section>
        <?php
    }

    /** Small inline icons (fixed markup, decorative). */
    private static function icon( $name ) {
        $paths = array(
            'external' => '<path d="M9 3h4v4M13 3 7.5 8.5M11 9.5V13H3V5h3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
            'chevron'  => '<path d="M6 3.5 10.5 8 6 12.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>',
            'mail'     => '<path d="M2.5 4h11v8h-11zM2.5 4.5 8 9l5.5-4.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        );
        return '<svg class="ds-hub-icon ds-hub-icon--' . $name . '" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
    }
}
