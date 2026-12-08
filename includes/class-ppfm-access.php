<?php
/**
 * Access: the password check, the access cookie and the failed-attempt limit.
 *
 * @package PasswordProtectionForMaintenance
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether a visitor may see the site.
 *
 * The cookie holds an expiry time and an HMAC of it, keyed with the site's auth salt and the
 * current password. It never contains the password, and changing the password invalidates
 * every cookie issued for the old one.
 */
final class PPFM_Access {

	private const COOKIE_PREFIX   = 'ppfm_access_';
	private const FAILURES_PREFIX = 'ppfm_failures_';

	/**
	 * Whether the given password matches the one set in the settings.
	 *
	 * @param string $password Normalised password from the form.
	 */
	public function check_password( string $password ): bool {
		$stored = PPFM_Settings::password();

		return '' !== $stored && '' !== $password && hash_equals( $stored, $password );
	}

	/**
	 * Whether the visitor holds a valid access cookie for the current password.
	 */
	public function has_valid_cookie(): bool {
		$password = PPFM_Settings::password();
		$name     = $this->cookie_name();

		if ( '' === $password || ! isset( $_COOKIE[ $name ] ) || ! is_string( $_COOKIE[ $name ] ) ) {
			return false;
		}

		$value = sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) );
		$parts = explode( '.', $value, 2 );

		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) || (int) $parts[0] < time() ) {
			return false;
		}

		return hash_equals( $this->sign( $parts[0], $password ), $parts[1] );
	}

	/**
	 * Give the visitor an access cookie.
	 */
	public function grant(): void {
		/**
		 * Filters how long a visitor keeps access after entering the password.
		 *
		 * @param int $seconds Duration in seconds. Default 30 days.
		 */
		$duration = (int) apply_filters( 'ppfm_access_duration', 30 * DAY_IN_SECONDS );
		$expiry   = (string) ( time() + max( MINUTE_IN_SECONDS, $duration ) );

		setcookie(
			$this->cookie_name(),
			$expiry . '.' . $this->sign( $expiry, PPFM_Settings::password() ),
			array(
				'expires'  => (int) $expiry,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Whether this visitor has used up their failed attempts.
	 */
	public function is_rate_limited(): bool {
		return $this->failures() >= $this->max_attempts();
	}

	/**
	 * Count one failed attempt for this visitor.
	 */
	public function record_failure(): void {
		/**
		 * Filters how long failed attempts are remembered, counted from the latest one.
		 *
		 * @param int $seconds Duration in seconds. Default 15 minutes.
		 */
		$window = (int) apply_filters( 'ppfm_lockout_duration', 15 * MINUTE_IN_SECONDS );

		set_transient( $this->failures_key(), $this->failures() + 1, max( MINUTE_IN_SECONDS, $window ) );
	}

	/**
	 * Forget this visitor's failed attempts.
	 */
	public function clear_failures(): void {
		delete_transient( $this->failures_key() );
	}

	/**
	 * Name of the access cookie, unique to this site.
	 */
	private function cookie_name(): string {
		return self::COOKIE_PREFIX . COOKIEHASH;
	}

	/**
	 * HMAC of an expiry time.
	 *
	 * @param string $expiry   Unix timestamp.
	 * @param string $password Current password.
	 */
	private function sign( string $expiry, string $password ): string {
		return hash_hmac( 'sha256', $expiry, wp_salt( 'auth' ) . $password );
	}

	/**
	 * Failed attempts recorded for this visitor.
	 */
	private function failures(): int {
		return (int) get_transient( $this->failures_key() );
	}

	/**
	 * Failed attempts allowed before the form is blocked.
	 */
	private function max_attempts(): int {
		/**
		 * Filters how many wrong passwords a visitor may enter before being blocked for a while.
		 *
		 * @param int $attempts Default 5.
		 */
		return max( 1, (int) apply_filters( 'ppfm_max_attempts', 5 ) );
	}

	/**
	 * Transient key for this visitor's failed attempts.
	 */
	private function failures_key(): string {
		return self::FAILURES_PREFIX . md5( $this->client_ip() );
	}

	/**
	 * The visitor's IP address.
	 *
	 * Only `REMOTE_ADDR` is used by default, because forwarding headers can be forged. Sites
	 * behind a trusted proxy can supply the real address with the `ppfm_client_ip` filter.
	 */
	private function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : false;

		/**
		 * Filters the IP address used to count failed attempts.
		 *
		 * @param string $ip Validated `REMOTE_ADDR`, or an empty string.
		 */
		return (string) apply_filters( 'ppfm_client_ip', is_string( $ip ) ? $ip : '' );
	}
}
