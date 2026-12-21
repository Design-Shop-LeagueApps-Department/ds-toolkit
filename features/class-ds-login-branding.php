<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * The WordPress login page, branded for LeagueApps Design Shop.
 *
 * Two designs (setting login_design):
 *   'classic'    the LeagueApps logo, "Powered by LeagueApps Design Shop" and a help link on WordPress's own grey
 *                page. Every site before blueprint 8 keeps this until someone switches it.
 *   'designshop' a full-page Design Shop layout (LP8): a deep-green brand panel with the site's name and the newest
 *                Design Academy tutorials beside a clean sign-in form. Rendered on the server (login_header and
 *                login_message), so nothing moves after the page loads and no script is needed.
 *
 * The tutorial list is only ever READ here (DS_Design_Academy's saved copy): a visitor never waits on the academy.
 * When nothing is saved yet, one background refresh is queued for cron.
 */
class DS_Login_Branding {

    const ACADEMY_URL = 'https://designacademy.leagueapps.com/';

    private $settings;

    public function __construct( $settings = array() ) {
        $this->settings = $settings;
    }

    public function init() {
        require_once __DIR__ . '/class-ds-design-academy.php';
        add_action( DS_Design_Academy::REFRESH_HOOK, array( 'DS_Design_Academy', 'refresh' ) );
        add_action( 'login_enqueue_scripts', array( $this, 'enqueue_login_assets' ) );
        add_filter( 'login_headerurl', array( $this, 'login_logo_url' ) );
        add_filter( 'login_headertext', array( $this, 'login_logo_text' ) );

        if ( $this->designshop() ) {
            add_filter( 'login_body_class', array( $this, 'body_class' ) );
            add_action( 'login_header', array( $this, 'render_brand' ) );
            add_filter( 'login_message', array( $this, 'heading' ) );
            add_filter( 'login_site_html_link', array( $this, 'back_link' ) );
            add_filter( 'login_title', array( $this, 'tab_title' ), 10, 2 );
        }
    }

    /** True when this site uses the Design Shop login layout. */
    public function designshop() {
        return 'designshop' === ( $this->settings['login_design'] ?? 'classic' );
    }

    public function enqueue_login_assets() {
        if ( $this->designshop() ) {
            wp_enqueue_style( 'ds-toolkit-login', DS_TOOLKIT_URL . 'assets/css/login-designshop.css', array( 'login' ), DS_TOOLKIT_VERSION );
            return;
        }

        wp_enqueue_style(
            'ds-toolkit-login',
            DS_TOOLKIT_URL . 'assets/css/login.css',
            array(),
            DS_TOOLKIT_VERSION
        );

        $logo_url = $this->logo_url();
        wp_add_inline_style(
            'ds-toolkit-login',
            'body.login div#login h1 a {
                background-image: url("' . esc_url( $logo_url ) . '") !important;
                background-size: contain;
                background-repeat: no-repeat;
                background-position: center;
                width: 100%;
                height: 90px;
                margin: 0 auto 10px;
                padding: 0;
            }'
        );

        wp_enqueue_script(
            'ds-toolkit-login',
            DS_TOOLKIT_URL . 'assets/js/login.js',
            array(),
            DS_TOOLKIT_VERSION,
            true
        );

        wp_localize_script( 'ds-toolkit-login', 'dstLogin', array(
            'academyUrl' => self::ACADEMY_URL,
        ) );
    }

    /** The custom login logo (Settings > LeagueApps Custom Login), else the LeagueApps circle. */
    private function logo_url() {
        $logo_id = ! empty( $this->settings['login_logo_id'] ) ? absint( $this->settings['login_logo_id'] ) : 0;
        return $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : DS_TOOLKIT_URL . 'assets/images/cropped-LA-circle-logo-1.png';
    }

    public function body_class( $classes ) {
        $classes[] = 'ds-login-v2';
        return $classes;
    }

    /* ------------------------------------------------------------------ */
    /* Design Shop layout                                                   */
    /* ------------------------------------------------------------------ */

    /** The brand panel and the Design Academy block, printed right after <body> (login_header). */
    public function render_brand() {
        $powered = DS_TOOLKIT_URL . 'assets/images/powered-by-leagueapps-white.png';
        $card    = $this->card_data();
        $arrow   = '<svg class="ds-login-arrow" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M6 3.5 10.5 8 6 12.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $newtab  = '<span class="screen-reader-text"> (opens in a new tab)</span>';
        ?>
<aside class="ds-login-brand" aria-label="<?php esc_attr_e( 'LeagueApps Design Shop', 'ds-toolkit' ); ?>">
	<div class="ds-login-brand__mark">
		<span class="ds-login-brand__name"><?php esc_html_e( 'Design Shop', 'ds-toolkit' ); ?></span>
		<img class="ds-login-brand__powered" src="<?php echo esc_url( $powered ); ?>" width="446" height="67" alt="<?php esc_attr_e( 'Powered by LeagueApps', 'ds-toolkit' ); ?>">
	</div>
	<div class="ds-login-brand__intro">
		<p class="ds-login-brand__title"><?php esc_html_e( 'Manage your website', 'ds-toolkit' ); ?></p>
		<p class="ds-login-brand__lead">
			<?php esc_html_e( 'Log in to update your pages, programs, news and photos.', 'ds-toolkit' ); ?>
		</p>
	</div>
</aside>
<section class="ds-login-academy" aria-labelledby="ds-login-academy-label">
	<p class="ds-login-academy__label" id="ds-login-academy-label"><?php esc_html_e( 'Design Shop Academy', 'ds-toolkit' ); ?></p>
	<div class="ds-login-academy__list">
		<?php if ( ! empty( $card['latest'] ) ) : ?>
		<a class="ds-login-academy__item" href="<?php echo esc_url( $card['latest']['link'] ); ?>" target="_blank" rel="noopener noreferrer">
			<span class="ds-login-academy__text">
				<span class="ds-login-academy__kicker"><?php esc_html_e( 'New tutorial', 'ds-toolkit' ); ?></span>
				<span class="ds-login-academy__title"><?php echo esc_html( $card['latest']['title'] ); ?></span>
				<?php if ( '' !== $card['latest']['date'] ) : ?>
				<span class="ds-login-academy__meta"><?php echo esc_html( $card['latest']['date'] ); ?></span>
				<?php endif; ?>
			</span>
			<?php echo $arrow . $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup above ?>
		</a>
		<?php endif; ?>
		<a class="ds-login-academy__item" href="<?php echo esc_url( $card['pinUrl'] ); ?>" target="_blank" rel="noopener noreferrer">
			<span class="ds-login-academy__text">
				<span class="ds-login-academy__kicker"><?php esc_html_e( 'New to your site? Start here', 'ds-toolkit' ); ?></span>
				<span class="ds-login-academy__title"><?php echo esc_html( $card['pinLabel'] ); ?></span>
			</span>
			<?php echo $arrow . $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup above ?>
		</a>
	</div>
	<a class="ds-login-academy__all" href="<?php echo esc_url( $card['allUrl'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Browse all tutorials', 'ds-toolkit' ); ?><?php echo $arrow . $newtab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
	<p class="ds-login-academy__foot">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> LeagueApps</p>
</section>
        <?php
    }

    /**
     * The heading above each form (login_message). WordPress's own message for the screen (the lost-password
     * instructions, "Check your email") is kept after it. Screens this does not know (another plugin's step, such
     * as a two-factor code) get no heading.
     */
    public function heading( $message ) {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read only, picks a heading
        $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
        if ( 'login' === $action && isset( $_GET['checkemail'] ) ) {
            $action = 'checkemail'; // "Check your email" after a reset request arrives as ?checkemail=confirm, not an action
        }
        // phpcs:enable
        $head   = self::heading_for( $action );
        if ( ! $head ) {
            return $message;
        }
        $logo = '';
        if ( ! empty( $this->settings['login_logo_id'] ) ) {
            $logo = '<img class="ds-login-head__logo" src="' . esc_url( $this->logo_url() ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
        }
        $html  = '<div class="ds-login-head">' . $logo . '<h2 class="ds-login-head__title">' . esc_html( $head[0] ) . '</h2>';
        $html .= '' !== $head[1] ? '<p class="ds-login-head__sub">' . esc_html( $head[1] ) . '</p>' : '';
        return $html . '</div>' . $message;
    }

    /**
     * [ title, subtitle ] for a wp-login.php action, or null for a screen this layout does not title. Pure.
     * No site name in it: the people logging in are coaches and club staff, and on a blueprint or a fresh clone the
     * site name is still our internal one ("DS LaunchPad 8"). Alipio, 2026-12-21: "its just wordpress website".
     */
    public static function heading_for( $action ) {
        switch ( (string) $action ) {
            case '':
            case 'login':
                return array( __( 'Log in', 'ds-toolkit' ), '' );
            case 'lostpassword':
            case 'retrievepassword':
                return array( __( 'Reset your password', 'ds-toolkit' ), '' );
            case 'rp':
            case 'resetpass':
                return array( __( 'Choose a new password', 'ds-toolkit' ), '' );
            case 'checkemail':
                return array( __( 'Check your email', 'ds-toolkit' ), '' );
            case 'register':
                return array( __( 'Create an account', 'ds-toolkit' ), '' );
        }
        return null;
    }

    /**
     * The Design Academy block: the newest tutorial (saved list only, never a remote call here), the pinned
     * "start here" course and the all-tutorials link.
     */
    public function card_data() {
        $saved = DS_Design_Academy::cached_tutorials();
        if ( empty( $saved ) && ! wp_next_scheduled( DS_Design_Academy::REFRESH_HOOK ) ) {
            wp_schedule_single_event( time(), DS_Design_Academy::REFRESH_HOOK );
        }
        return self::build_card( $saved, $this->settings );
    }

    /** Pure: the block from a saved tutorial list and the settings. Only academy links are shown. */
    public static function build_card( $tutorials, $settings ) {
        $latest = null;
        foreach ( (array) $tutorials as $t ) {
            $link = isset( $t['link'] ) ? (string) $t['link'] : '';
            if ( 'designacademy.leagueapps.com' !== strtolower( (string) wp_parse_url( $link, PHP_URL_HOST ) ) || empty( $t['title'] ) ) {
                continue;
            }
            $date   = ! empty( $t['date'] ) ? strtotime( (string) $t['date'] ) : false;
            $latest = array(
                'title' => (string) $t['title'],
                'link'  => esc_url_raw( $link ),
                'date'  => $date ? date_i18n( get_option( 'date_format' ), $date ) : '',
            );
            break;
        }
        $pin_url   = ! empty( $settings['academy_pinned_url'] ) ? esc_url_raw( $settings['academy_pinned_url'] ) : DS_Design_Academy::DEFAULT_PIN_URL;
        $pin_label = ! empty( $settings['academy_pinned_label'] ) ? (string) $settings['academy_pinned_label'] : DS_Design_Academy::DEFAULT_PIN_LABEL;
        return array(
            'latest'   => $latest,
            'pinUrl'   => $pin_url ? $pin_url : DS_Design_Academy::DEFAULT_PIN_URL,
            'pinLabel' => $pin_label,
            'allUrl'   => DS_Design_Academy::SITE . '/all-tutorials/',
        );
    }

    /** "Back to website" under the form, instead of WordPress's "Go to <site name>" (same reason as heading_for()). */
    public function back_link() {
        return '<a href="' . esc_url( home_url( '/' ) ) . '">&larr; ' . esc_html__( 'Back to website', 'ds-toolkit' ) . '</a>';
    }

    /** Browser tab: just the screen ("Log In"), not WordPress's "Log In < Site name - WordPress". */
    public function tab_title( $login_title, $title ) {
        return '' !== (string) $title ? $title : $login_title;
    }

    public function login_logo_url() {
        return home_url( '/' );
    }

    /** The (screen-reader only, in the Design Shop layout) logo link to the home page. */
    public function login_logo_text() {
        return $this->designshop() ? __( 'Website home', 'ds-toolkit' ) : get_bloginfo( 'name' );
    }
}
