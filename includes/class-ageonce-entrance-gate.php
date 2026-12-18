<?php
/**
 * Site-wide entrance gate.
 *
 * Withholds the whole front end from unverified visitors by rendering a
 * self-contained gate page (no theme, no menus, no previews) on
 * template_redirect, before the theme outputs anything. A short allowlist of
 * pages (gate landing, Terms, Privacy, 2257, Contact) and optional bypasses
 * (logged-in editors, search bots) stay reachable.
 *
 * The OAuth flow itself runs through admin-post.php (ageonce_start /
 * ageonce_callback), which never reaches template_redirect, so the gate never
 * interferes with verification. After a successful check the ageonce_verified
 * cookie is set and the gate lets the visitor through.
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;

class AgeOnce_Entrance_Gate {

	/** Option: master switch for the site-wide entrance gate. */
	const OPTION_ENABLED = 'ageonce_entrance_enabled';

	/** Option: minimum age required to enter the site. */
	const OPTION_AGE = 'ageonce_entrance_age';

	/** Option: page IDs that stay reachable without verification. */
	const OPTION_ALLOWED_PAGES = 'ageonce_entrance_allowed_pages';

	/** Option: links shown on the gate screen (array of array{label,url}). */
	const OPTION_LINKS = 'ageonce_entrance_links';

	/** Option: let logged-in users who can edit content bypass the gate. */
	const OPTION_BYPASS_LOGGED_IN = 'ageonce_entrance_bypass_logged_in';

	/** Option: let known search engine bots bypass the gate (SEO). */
	const OPTION_ALLOW_BOTS = 'ageonce_entrance_allow_bots';

	/** Option: custom gate heading. */
	const OPTION_HEADING = 'ageonce_entrance_heading';

	/** Option: custom gate message. */
	const OPTION_MESSAGE = 'ageonce_entrance_message';

	/** Allowed age thresholds. */
	const ALLOWED_AGES = array( '16', '18', '19', '20', '21' );

	/** Maximum number of gate links a merchant can configure. */
	const MAX_LINKS = 12;

	public function __construct() {
		// Priority 1: run before the content gate and most themes.
		add_action( 'template_redirect', array( $this, 'maybe_render_gate' ), 1 );
	}

	/**
	 * Default minimum age to enter the site, validated against the allowed list.
	 *
	 * @return int
	 */
	public static function get_entrance_age() {
		$age = (string) absint( get_option( self::OPTION_AGE, '18' ) );
		return in_array( $age, self::ALLOWED_AGES, true ) ? (int) $age : 18;
	}

	/**
	 * Whether the entrance gate is active (enabled, plugin on, credentials present).
	 *
	 * @return bool
	 */
	public static function is_active() {
		if ( 'yes' !== get_option( 'ageonce_enabled', 'no' ) ) {
			return false;
		}
		if ( 'yes' !== get_option( self::OPTION_ENABLED, 'no' ) ) {
			return false;
		}
		$client_id     = trim( (string) get_option( 'ageonce_client_id', '' ) );
		$client_secret = trim( (string) get_option( 'ageonce_client_secret', '' ) );

		// Fail open: never lock a site that has no working credentials.
		return $client_id !== '' && $client_secret !== '';
	}

	/**
	 * Page IDs allowed through the gate without verification.
	 *
	 * @return int[]
	 */
	public static function get_allowed_pages() {
		$pages = get_option( self::OPTION_ALLOWED_PAGES, array() );
		if ( ! is_array( $pages ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $pages ) ) ) );
	}

	/**
	 * Configured gate links.
	 *
	 * @return array<int,array{label:string,url:string}>
	 */
	public static function get_links() {
		$links = get_option( self::OPTION_LINKS, array() );
		$out   = array();
		if ( ! is_array( $links ) ) {
			return $out;
		}
		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}
			$label = isset( $link['label'] ) ? sanitize_text_field( (string) $link['label'] ) : '';
			$url   = isset( $link['url'] ) ? esc_url_raw( (string) $link['url'] ) : '';
			if ( $url === '' ) {
				continue;
			}
			if ( $label === '' ) {
				$label = $url;
			}
			$out[] = array(
				'label' => $label,
				'url'   => $url,
			);
			if ( count( $out ) >= self::MAX_LINKS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Entry point on template_redirect. Decides whether to withhold the page.
	 */
	public function maybe_render_gate() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		if ( ! self::is_active() ) {
			return;
		}
		if ( $this->is_request_allowed() ) {
			return;
		}

		$age = self::get_entrance_age();
		if ( AgeOnce_API::is_verified( true, $age, AgeOnce_API::SURFACE_CONTENT ) ) {
			return;
		}

		$this->render_gate_and_exit( $age );
	}

	/**
	 * Whether the current request is allowed through without verification.
	 *
	 * @return bool
	 */
	private function is_request_allowed() {
		// Logged-in editors can preview the site while building it.
		if ( 'no' !== get_option( self::OPTION_BYPASS_LOGGED_IN, 'yes' ) && current_user_can( 'edit_posts' ) ) {
			return true;
		}

		// Optional SEO bypass for known crawlers.
		if ( 'yes' === get_option( self::OPTION_ALLOW_BOTS, 'no' ) && $this->is_search_bot() ) {
			return true;
		}

		// Allowlisted pages (gate landing, legal, contact).
		$queried_id = (int) get_queried_object_id();
		if ( $queried_id > 0 && ( is_page() || is_singular() ) ) {
			if ( in_array( $queried_id, self::get_allowed_pages(), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Match a small allowlist of well-known search engine user agents.
	 *
	 * @return bool
	 */
	private function is_search_bot() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return false;
		}
		$ua = strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) );
		if ( $ua === '' ) {
			return false;
		}
		$bots = array( 'googlebot', 'bingbot', 'slurp', 'duckduckbot', 'baiduspider', 'yandex', 'applebot' );
		foreach ( $bots as $bot ) {
			if ( strpos( $ua, $bot ) !== false ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Current full URL, so the visitor returns here after verifying.
	 *
	 * @return string
	 */
	private function get_current_url() {
		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( (string) $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passed through esc_url_raw below.
		// Never carry one-time flash args (ageonce_err / ageonce_ok) into the next OAuth return URL.
		$url = AgeOnce_API::strip_flash_params( esc_url_raw( home_url( $request ) ) );
		return $url !== '' ? $url : home_url( '/' );
	}

	/**
	 * Render the self-contained gate page and stop WordPress.
	 *
	 * @param int $age Minimum age required.
	 */
	private function render_gate_and_exit( $age ) {
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
		status_header( 200 );

		$current_url = $this->get_current_url();

		$ageonce_gate = array(
			'age'            => absint( $age ),
			'verify_url'     => AgeOnce_API::get_verify_age_url( $current_url, 'content', absint( $age ) ),
			'links'          => self::get_links(),
			'heading'        => sanitize_text_field( (string) get_option( self::OPTION_HEADING, '' ) ),
			'message'        => sanitize_textarea_field( (string) get_option( self::OPTION_MESSAGE, '' ) ),
			'site_name'      => get_bloginfo( 'name' ),
			'logo_url'       => AgeOnce_Appearance::get_logo_url(),
			'logo_width'     => AgeOnce_Appearance::get_logo_width(),
			'bg_image_url'   => AgeOnce_Appearance::get_bg_image_url(),
			'error_code'     => $this->get_front_error_code(),
			'appearance_css' => AgeOnce_Appearance::get_frontend_css(),
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escapes its output.
		echo AgeOnce_Templates::get( 'entrance-gate', array( 'ageonce_gate' => $ageonce_gate ) );
		exit;
	}

	/**
	 * Whitelisted OAuth error code from the return URL, if any.
	 *
	 * @return string
	 */
	private function get_front_error_code() {
		if ( empty( $_GET['ageonce_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public flash param.
			// The check succeeded (ageonce_ok) but the gate still shows: the browser dropped the pass cookie.
			if ( ! empty( $_GET['ageonce_ok'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public flash param.
				return 'cookie';
			}
			return '';
		}
		$code    = sanitize_key( wp_unslash( $_GET['ageonce_err'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public flash param.
		$allowed = array( 'denied', 'csrf', 'connect', 'session', 'config', 'api', 'unknown', 'cookie' );
		return in_array( $code, $allowed, true ) ? $code : '';
	}
}
