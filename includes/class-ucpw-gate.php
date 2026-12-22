<?php
/**
 * Gate: shows visitors the maintenance page, handles the password form and refuses comments.
 *
 * @package UnderConstructionPassword
 */

defined( 'ABSPATH' ) || exit;

/**
 * Intercepts front-end requests on `template_redirect`, closes WordPress's own REST API content
 * routes on `rest_pre_dispatch`, and refuses comments and pings from visitors who can't see the
 * site.
 *
 * Only front-end page rendering reaches `template_redirect`, so wp-admin, wp-login.php,
 * admin-ajax, admin-post and cron are never affected, and neither is XML-RPC, apart from
 * pingbacks. In the REST API, only the core content routes (`/wp/v2/…`, oEmbed) are closed, and
 * only to visitors who are not signed in and have not entered the password. Other plugins' routes
 * keep working, so their webhooks do too.
 */
final class UCPW_Gate {

	public const PREVIEW_ARG    = 'ucpw_preview';
	public const PASSWORD_FIELD = 'ucpw_password';
	public const NONCE_FIELD    = 'ucpw_nonce';
	public const NONCE_ACTION   = 'ucpw_unlock';

	/**
	 * Error shown on the maintenance page after a failed attempt.
	 *
	 * @var string
	 */
	private string $error = '';

	/**
	 * Constructor.
	 *
	 * @param UCPW_Access $access Password and cookie checks.
	 */
	public function __construct( private UCPW_Access $access ) {}

	/**
	 * URL that shows administrators the maintenance page as visitors see it.
	 */
	public static function preview_url(): string {
		return add_query_arg( self::PREVIEW_ARG, '1', home_url( '/' ) );
	}

	/**
	 * Register the front-end hook (priority 1 runs before other redirects), the REST API gate and
	 * the comment gates (priority 1 runs before captcha and anti-spam checks).
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'handle_request' ), 1 );
		add_filter( 'rest_pre_dispatch', array( $this, 'handle_rest_request' ), 10, 3 );
		add_action( 'pre_comment_on_post', array( $this, 'handle_comment' ), 1 );
		add_filter( 'pings_open', array( $this, 'filter_pings_open' ) );
	}

	/**
	 * Decide what this front-end request gets.
	 */
	public function handle_request(): void {
		$is_preview = $this->is_preview();

		if ( ( ! $is_preview && ! UCPW_Settings::is_enabled() ) || $this->is_exempt() ) {
			return;
		}

		if ( $is_preview ) {
			$this->render();
		}

		if ( $this->access->has_valid_cookie() || $this->is_bypassed() ) {
			// A page cache must never store an unlocked page and serve it to strangers.
			$this->prevent_caching();
			return;
		}

		if ( $this->is_unlock_attempt() ) {
			$this->handle_unlock();
		}

		// Every locked URL shows the maintenance page itself, with no redirect, so visitors who
		// enter the password stay on the page they opened (block editor previews included).
		$this->render();
	}

	/**
	 * Close WordPress's own content routes in the REST API to visitors who can't see the site.
	 *
	 * The REST API is served on `parse_request`, before `template_redirect`, so without this
	 * anyone could read published pages and posts at /wp-json/wp/v2/. `rest_pre_dispatch` also
	 * runs for each batch sub-request and each embedded link, so neither gets round it.
	 *
	 * @param mixed           $result  Response to send instead of dispatching, or null.
	 * @param WP_REST_Server  $server  REST server.
	 * @param WP_REST_Request $request Request being dispatched.
	 * @return mixed `$result`, or a 401 error response for visitors without access.
	 */
	public function handle_rest_request( mixed $result, WP_REST_Server $server, WP_REST_Request $request ): mixed {
		// Internal rest_do_request() calls (cron, WP-CLI) define no REST_REQUEST and are left alone.
		if ( ! UCPW_Settings::is_enabled()
			|| ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ! $this->is_protected_route( $request->get_route() ) ) {
			return $result;
		}

		// A cache must never store content served to an unlocked visitor and replay it to strangers.
		$this->prevent_caching();

		// Signed-in users (the block editor, apps with application passwords) keep full access.
		if ( is_user_logged_in() || $this->access->has_valid_cookie() || $this->is_bypassed() ) {
			return $result;
		}

		// A response, not a WP_Error: batch requests pass this value to `rest_post_dispatch`
		// unconverted, and core callbacks there require a WP_REST_Response.
		return rest_convert_error_to_response(
			new WP_Error(
				'ucpw_locked',
				__( 'This site is not public yet.', 'under-construction-password' ),
				array( 'status' => rest_authorization_required_code() )
			)
		);
	}

	/**
	 * Refuse a comment from a visitor who can't see the site.
	 *
	 * The comment form posts to wp-comments-post.php, which never reaches `template_redirect`, so
	 * without this bots could comment on hidden posts and learn their address from the redirect
	 * that follows. `pre_comment_on_post` fires only for submitted comment forms: dashboard
	 * replies, editor notes and comments that plugins store themselves are not affected.
	 */
	public function handle_comment(): void {
		if ( ! UCPW_Settings::is_enabled() || $this->access->has_valid_cookie() || $this->is_bypassed() ) {
			return;
		}

		wp_die(
			esc_html__( 'This site is not public yet.', 'under-construction-password' ),
			'',
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}

	/**
	 * Close trackbacks and pingbacks, which other sites (and bots) send without seeing the page.
	 *
	 * Signed-in users get the real value: XML-RPC apps read it along with a page and can save it
	 * back, which would otherwise close that page's pings for good.
	 *
	 * @param mixed $open Whether the post accepts pings.
	 * @return mixed `$open`, or false for visitors without access.
	 */
	public function filter_pings_open( mixed $open ): mixed {
		if ( ! $open
			|| ! UCPW_Settings::is_enabled()
			|| is_user_logged_in()
			|| $this->access->has_valid_cookie()
			|| $this->is_bypassed() ) {
			return $open;
		}

		return false;
	}

	/**
	 * Whether a REST route belongs to WordPress's own content routes.
	 *
	 * @param string $route Route such as /wp/v2/pages.
	 */
	private function is_protected_route( string $route ): bool {
		// Core matches routes case-insensitively, so /WP/V2/pages must be caught too.
		$route = trailingslashit( strtolower( $route ) );

		return str_starts_with( $route, '/wp/v2/' ) || str_starts_with( $route, '/oembed/' );
	}

	/**
	 * Whether this request is let through without the password.
	 */
	private function is_bypassed(): bool {
		/**
		 * Filters whether this request skips the maintenance page.
		 *
		 * Off by default: the password is the only way in, even for signed-in users. Return true
		 * to let a request through, for example from an allowlisted IP address or for a role.
		 * It also applies to WordPress's REST API content routes (/wp-json/wp/v2/…, oEmbed), and
		 * to comments, trackbacks and pingbacks.
		 *
		 * @param bool $bypass Default false.
		 */
		return (bool) apply_filters( 'ucpw_bypass', false );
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
	 * Check the submitted password. On success, grant access and reload the page the visitor
	 * asked for. On failure, set the error to show.
	 */
	private function handle_unlock(): void {
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_string( $_POST[ self::NONCE_FIELD ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			$this->error = __( 'This page expired. Please enter the password again.', 'under-construction-password' );
			return;
		}

		if ( $this->access->is_rate_limited() ) {
			$this->error = __( 'Too many attempts. Please try again in a few minutes.', 'under-construction-password' );
			return;
		}

		$password = isset( $_POST[ self::PASSWORD_FIELD ] ) && is_string( $_POST[ self::PASSWORD_FIELD ] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- A password is compared, never stored or printed; sanitising would change it.
			? UCPW_Settings::normalize_password( wp_unslash( $_POST[ self::PASSWORD_FIELD ] ) )
			: '';

		if ( ! $this->access->check_password( $password ) ) {
			$this->access->record_failure();
			$this->error = __( 'That password is not correct.', 'under-construction-password' );
			return;
		}

		$this->access->clear_failures();
		$this->access->grant();
		$this->prevent_caching();
		wp_safe_redirect( $this->current_url(), 303, 'Under Construction Password' );
		exit;
	}

	/**
	 * This request's URL on the site's own scheme and host: where the form posts to, and where
	 * the visitor comes back to after the password.
	 *
	 * Built with home_url(), so the access cookie is always set on the host the site is served
	 * from (a request can arrive on another one, such as the non-www host, before WordPress's
	 * canonical redirect), and the password is sent over HTTPS when the site uses it. A path
	 * outside the site's own falls back to the home page.
	 */
	private function current_url(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] )
			? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '';

		// "/" for a site at the domain root, "/blog/" for one in a subdirectory.
		$home_path = trailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );

		if ( ! str_starts_with( $uri, $home_path ) ) {
			return home_url( '/' );
		}

		return home_url( '/' . substr( $uri, strlen( $home_path ) ) );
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

		// WordPress sends no-store and private to every visitor only since 6.8 (before, only to
		// signed-in users). Without them, some proxies and CDNs may keep a copy of the page.
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private' );
		}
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
		$status = (int) apply_filters( 'ucpw_status_code', 503 );
		status_header( $status );

		if ( 503 === $status ) {
			/**
			 * Filters the Retry-After header sent with a 503.
			 *
			 * @param int $seconds Default one hour.
			 */
			header( 'Retry-After: ' . absint( apply_filters( 'ucpw_retry_after', HOUR_IN_SECONDS ) ) );
		}

		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		header( 'X-Robots-Tag: noindex, nofollow' );

		wp_register_style( 'ucpw-holding-page', UCPW_URL . 'assets/css/holding-page.css', array(), UCPW_VERSION );

		$view = $this->view_data();

		require UCPW_DIR . 'templates/holding-page.php';
		exit;
	}

	/**
	 * Data for the maintenance page template.
	 *
	 * @return array{site_name: string, title: string, logo_id: int, logo_attr: array<string, string>, message: string, has_password: bool, form_action: string, error: string}
	 */
	private function view_data(): array {
		$settings  = UCPW_Settings::get();
		$site_name = wp_strip_all_tags( get_bloginfo( 'name' ) );
		$message   = '' !== $settings['message'] ? $settings['message'] : UCPW_Settings::default_message();

		// A logo deleted from the media library falls back to the site name.
		$logo_id = $settings['logo_id'] && wp_get_attachment_image_url( $settings['logo_id'], 'full' ) ? $settings['logo_id'] : 0;

		return array(
			'site_name'    => $site_name,
			'title'        => '' !== $site_name ? $site_name . ' – ' . $message : $message,
			'logo_id'      => $logo_id,
			'logo_attr'    => array(
				'class'         => 'ucpw-logo',
				'alt'           => $site_name,
				'loading'       => 'eager',
				'decoding'      => 'async',
				'fetchpriority' => 'high',
				'sizes'         => '(max-width: 400px) 80vw, 320px',
			),
			'message'      => $message,
			'has_password' => '' !== $settings['password'],
			// A preview posts to the home page, so the password unlocks the site from there too.
			'form_action'  => $this->is_preview() ? home_url( '/' ) : $this->current_url(),
			'error'        => $this->error,
		);
	}
}
