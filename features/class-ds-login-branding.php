<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class DS_Login_Branding {

    const ACADEMY_URL = 'https://designacademy.leagueapps.com/';

    private $settings;

    public function __construct( $settings = array() ) {
        $this->settings = $settings;
    }

    public function init() {
        require_once __DIR__ . '/class-ds-design-academy.php';
        // The login card only ever reads what is saved. When nothing is saved yet (no one has opened the dashboard),
        // it asks cron to fetch the list, so the next visitor gets the card and no visitor waits on the academy.
        add_action( DS_Design_Academy::REFRESH_HOOK, array( 'DS_Design_Academy', 'refresh' ) );
        add_action( 'login_enqueue_scripts', array( $this, 'enqueue_login_assets' ) );
        add_filter( 'login_headerurl', array( $this, 'login_logo_url' ) );
        add_filter( 'login_headertext', array( $this, 'login_logo_text' ) );
    }

    public function enqueue_login_assets() {
        wp_enqueue_style(
            'ds-toolkit-login',
            DS_TOOLKIT_URL . 'assets/css/login.css',
            array(),
            DS_TOOLKIT_VERSION
        );

        $logo_id  = ! empty( $this->settings['login_logo_id'] ) ? absint( $this->settings['login_logo_id'] ) : 0;
        $logo_url = $logo_id
            ? wp_get_attachment_image_url( $logo_id, 'full' )
            : DS_TOOLKIT_URL . 'assets/images/cropped-LA-circle-logo-1.png';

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
            'card'       => $this->card_data(),
        ) );
    }

    /**
     * What the Design Academy card on the login form shows: the newest tutorial (saved list only, never a remote
     * call here), the pinned "start here" course and the all-tutorials link. False when the card is switched off,
     * and the page keeps the one-line help link instead.
     */
    public function card_data() {
        if ( isset( $this->settings['login_tutorial_card'] ) && ! $this->settings['login_tutorial_card'] ) {
            return false;
        }
        $saved = DS_Design_Academy::cached_tutorials();
        if ( empty( $saved ) && ! wp_next_scheduled( DS_Design_Academy::REFRESH_HOOK ) ) {
            wp_schedule_single_event( time(), DS_Design_Academy::REFRESH_HOOK );
        }
        return self::build_card( $saved, $this->settings );
    }

    /** Pure: the card from a saved tutorial list and the settings. Only academy links are shown. */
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

    public function login_logo_url() {
        return home_url( '/' );
    }

    public function login_logo_text() {
        return get_bloginfo( 'name' );
    }
}
