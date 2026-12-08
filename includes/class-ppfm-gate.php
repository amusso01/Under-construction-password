<?php
/**
 * Gate: sends visitors to the maintenance page and handles the password form.
 *
 * @package PasswordProtectionForMaintenance
 */

defined( 'ABSPATH' ) || exit;

/**
 * Intercepts front-end requests on `template_redirect`.
 *
 * Only front-end page rendering reaches `template_redirect`, so wp-admin, wp-login.php, the
 * REST API, admin-ajax, admin-post, cron and XML-RPC are never affected.
 */
final class PPFM_Gate {

	public const PREVIEW_ARG    = 'ppfm_preview';
	public const PASSWORD_FIELD = 'ppfm_password';
	public const NONCE_FIELD    = 'ppfm_nonce';
	public const NONCE_ACTION   = 'ppfm_unlock';

	/**
	 * Error shown on the maintenance page after a failed attempt.
	 *
	 * @var string
	 */
	private string $error = '';

	/**
	 * Constructor.
	 *
	 * @param PPFM_Access $access Password and cookie checks.
	 */
	public function __construct( private PPFM_Access $access ) {}

	/**
	 * URL that shows administrators the maintenance page as visitors see it.
	 */
	public static function preview_url(): string {
		return add_query_arg( self::PREVIEW_ARG, '1', home_url( '/' ) );
	}

	/**
	 * Register the front-end hook. Priority 1 runs before other redirects.
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'handle_request' ), 1 );
	}

	/**
	 * Decide what this front-end request gets.
	 */
	public function handle_request(): void {
		$is_preview = $this->is_preview();

		if ( ( ! $is_preview && ! PPFM_Settings::is_enabled() ) || $this->is_exempt() ) {
			return;
		}

		if ( $is_preview ) {
			$this->render();
		}

		if ( $this->access->has_valid_cookie() ) {
			// A page cache must never store an unlocked page and serve it to strangers.
			$this->prevent_caching();
			return;
		}

		/**
		 * Filters whether this request skips the maintenance page.
		 *
		 * Off by default: the password is the only way in, even for signed-in users. Return true
		 * to let a request through, for example from an allowlisted IP address or for a role.
		 *
		 * @param bool $bypass Default false.
		 */
		if ( apply_filters( 'ppfm_bypass', false ) ) {
			return;
		}

		if ( $this->is_unlock_attempt() ) {
			$this->handle_unlock();
			$this->render();
		}

		if ( $this->is_home_request() ) {
			$this->render();
		}

		$this->prevent_caching();
		// 302, never 301: browsers cache a 301 for good and would keep redirecting after launch.
		wp_safe_redirect( home_url( '/' ), 302, 'Password Protection for Maintenance' );
		exit;
	}

	/**
	 * Whether an administrator asked to preview the maintenance page.
	 */
	private function is_preview(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display switch, limited to administrators.
		return isset( $_GET[ self::PREVIEW_ARG ] ) && current_user_can( 'manage_options' );
	}

	/**
	 * Requests that must keep working while maintenance mode is on.
	 */
	private function is_exempt(): bool {
		return is_admin()
			|| wp_doing_ajax()
			|| wp_doing_cron()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
			|| ( defined( 'WP_CLI' ) && WP_CLI )
			|| is_robots()
			|| is_favicon()
			|| is_customize_preview();
	}

	/**
	 * Whether this request is a submission of the password form.
	 */
	private function is_unlock_attempt(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Presence check only; handle_unlock() verifies the nonce.
		return isset( $_SERVER['REQUEST_METHOD'], $_POST[ self::PASSWORD_FIELD ] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
	}

	/**
	 * Check the submitted password. On success, grant access and go to the home page.
	 * On failure, set the error to show.
	 */
	private function handle_unlock(): void {
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_string( $_POST[ self::NONCE_FIELD ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			$this->error = __( 'This page expired. Please enter the password again.', 'password-protection-for-maintenance' );
			return;
		}

		if ( $this->access->is_rate_limited() ) {
			$this->error = __( 'Too many attempts. Please try again in a few minutes.', 'password-protection-for-maintenance' );
			return;
		}

		$password = isset( $_POST[ self::PASSWORD_FIELD ] ) && is_string( $_POST[ self::PASSWORD_FIELD ] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- A password is compared, never stored or printed; sanitising would change it.
			? PPFM_Settings::normalize_password( wp_unslash( $_POST[ self::PASSWORD_FIELD ] ) )
			: '';

		if ( ! $this->access->check_password( $password ) ) {
			$this->access->record_failure();
			$this->error = __( 'That password is not correct.', 'password-protection-for-maintenance' );
			return;
		}

		$this->access->clear_failures();
		$this->access->grant();
		$this->prevent_caching();
		wp_safe_redirect( home_url( '/' ), 303, 'Password Protection for Maintenance' );
		exit;
	}

	/**
	 * Whether the request is for the home URL itself (any query string included).
	 */
	private function is_home_request(): bool {
		global $wp;

		return $wp instanceof WP && '' === trim( (string) $wp->request, '/' );
	}

	/**
	 * Tell browsers, proxies and caching plugins not to store this response.
	 */
	private function prevent_caching(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant read by caching plugins.
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();
	}

	/**
	 * Send the maintenance page and stop.
	 */
	private function render(): void {
		$this->prevent_caching();

		/**
		 * Filters the HTTP status of the maintenance page.
		 *
		 * 503 tells search engines the site is down for a while, so they keep it indexed.
		 *
		 * @param int $status Default 503.
		 */
		$status = (int) apply_filters( 'ppfm_status_code', 503 );
		status_header( $status );

		if ( 503 === $status ) {
			/**
			 * Filters the Retry-After header sent with a 503.
			 *
			 * @param int $seconds Default one hour.
			 */
			header( 'Retry-After: ' . absint( apply_filters( 'ppfm_retry_after', HOUR_IN_SECONDS ) ) );
		}

		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex, nofollow' );

		wp_register_style( 'ppfm-holding-page', PPFM_URL . 'assets/css/holding-page.css', array(), PPFM_VERSION );

		$view = $this->view_data();

		require PPFM_DIR . 'templates/holding-page.php';
		exit;
	}

	/**
	 * Data for the maintenance page template.
	 *
	 * @return array{site_name: string, title: string, logo_id: int, logo_attr: array<string, string>, message: string, has_password: bool, form_action: string, error: string}
	 */
	private function view_data(): array {
		$settings  = PPFM_Settings::get();
		$site_name = wp_strip_all_tags( get_bloginfo( 'name' ) );
		$message   = '' !== $settings['message'] ? $settings['message'] : PPFM_Settings::default_message();

		// A logo deleted from the media library falls back to the site name.
		$logo_id = $settings['logo_id'] && wp_get_attachment_image_url( $settings['logo_id'], 'full' ) ? $settings['logo_id'] : 0;

		return array(
			'site_name'    => $site_name,
			'title'        => '' !== $site_name ? $site_name . ' – ' . $message : $message,
			'logo_id'      => $logo_id,
			'logo_attr'    => array(
				'class'         => 'ppfm-logo',
				'alt'           => $site_name,
				'loading'       => 'eager',
				'decoding'      => 'async',
				'fetchpriority' => 'high',
				'sizes'         => '(max-width: 400px) 80vw, 320px',
			),
			'message'      => $message,
			'has_password' => '' !== $settings['password'],
			'form_action'  => home_url( '/' ),
			'error'        => $this->error,
		);
	}
}
