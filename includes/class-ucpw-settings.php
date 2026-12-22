<?php
/**
 * Settings: the stored option and the Settings → Under Construction screen.
 *
 * @package UnderConstructionPassword
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads, sanitises and edits the plugin's single option.
 */
final class UCPW_Settings {

	public const OPTION = 'ucpw_settings';
	public const PAGE   = 'ucpw-settings';

	private const GROUP               = 'ucpw_settings_group';
	private const PASSWORD_MAX_LENGTH = 200;

	/**
	 * Values used when nothing is stored yet.
	 *
	 * The message stays empty, which shows `default_message()`: storing the translated text would
	 * freeze it in the language the site had when the plugin was activated.
	 *
	 * @return array{enabled: bool, logo_id: int, message: string, password: string}
	 */
	public static function defaults(): array {
		return array(
			'enabled'  => false,
			'logo_id'  => 0,
			'message'  => '',
			'password' => '',
		);
	}

	/**
	 * The message shown when none is set.
	 */
	public static function default_message(): string {
		return __( 'Website under construction', 'under-construction-password' );
	}

	/**
	 * The stored settings, merged with the defaults and typed.
	 *
	 * @return array{enabled: bool, logo_id: int, message: string, password: string}
	 */
	public static function get(): array {
		$stored   = get_option( self::OPTION, array() );
		$settings = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );

		return array(
			// Also reads "false", "0", "off" and "no" as off, e.g. after `wp option patch … enabled false`.
			'enabled'  => filter_var( $settings['enabled'], FILTER_VALIDATE_BOOLEAN ),
			'logo_id'  => absint( $settings['logo_id'] ),
			'message'  => (string) $settings['message'],
			'password' => (string) $settings['password'],
		);
	}

	/**
	 * Whether visitors are currently sent to the maintenance page.
	 */
	public static function is_enabled(): bool {
		return self::get()['enabled'];
	}

	/**
	 * The visitor password, or an empty string when none is set.
	 */
	public static function password(): string {
		return self::get()['password'];
	}

	/**
	 * Normalise a password the same way on save and on check, so the two always match.
	 *
	 * Only surrounding whitespace is removed (it usually comes from copy and paste). Characters
	 * such as `<` are kept, which `sanitize_text_field()` would strip.
	 *
	 * @param string $password Unslashed password.
	 */
	public static function normalize_password( string $password ): string {
		return mb_substr( trim( $password ), 0, self::PASSWORD_MAX_LENGTH );
	}

	/**
	 * URL of the settings screen.
	 */
	public static function page_url(): string {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	/**
	 * Activation: store the defaults, with maintenance mode off.
	 */
	public static function activate(): void {
		add_option( self::OPTION, self::defaults(), '', true );
	}

	/**
	 * Register the admin hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( UCPW_FILE ), array( $this, 'add_action_link' ) );
	}

	/**
	 * Register the option with the Settings API.
	 */
	public function register_setting(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitise the submitted settings.
	 *
	 * The Settings API has already unslashed the values. This runs twice when the option is first
	 * created, so it must give the same result when fed its own output.
	 *
	 * Maintenance mode never goes on without a password, since nobody could get in. An empty
	 * password while it is on keeps the stored one, so a cleared field never opens the site; with
	 * no stored password, maintenance mode stays off.
	 *
	 * @param mixed $input Submitted values.
	 * @return array{enabled: bool, logo_id: int, message: string, password: string}
	 */
	public function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();

		$logo_id = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : 0;
		if ( $logo_id && ! str_starts_with( (string) get_post_mime_type( $logo_id ), 'image/' ) ) {
			$logo_id = 0;
		}

		$message  = isset( $input['message'] ) && is_string( $input['message'] ) ? sanitize_text_field( $input['message'] ) : '';
		$password = isset( $input['password'] ) && is_string( $input['password'] ) ? self::normalize_password( $input['password'] ) : '';
		$enabled  = ! empty( $input['enabled'] );

		if ( $enabled && '' === $password ) {
			// Still the stored value: the option is written after this callback returns.
			$password = self::password();

			if ( '' !== $password ) {
				add_settings_error( self::OPTION, 'ucpw-password-kept', esc_html__( 'The password can’t be empty while maintenance mode is on, so the current one was kept. Your other changes were saved.', 'under-construction-password' ) );
			} else {
				$enabled = false;
				add_settings_error( self::OPTION, 'ucpw-no-password', esc_html__( 'Maintenance mode is still off because no password is set. Your other changes were saved.', 'under-construction-password' ) );
			}
		}

		return array(
			'enabled'  => $enabled,
			'logo_id'  => $logo_id,
			'message'  => $message,
			'password' => $password,
		);
	}

	/**
	 * Add Settings → Under Construction.
	 */
	public function add_page(): void {
		add_options_page(
			__( 'Under Construction Password', 'under-construction-password' ),
			__( 'Under Construction', 'under-construction-password' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load the media picker and the screen's styles, on this screen only.
	 *
	 * @param string $hook_suffix Current admin screen.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::PAGE !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'ucpw-admin', UCPW_URL . 'assets/css/admin.css', array(), UCPW_VERSION );
		wp_enqueue_script( 'ucpw-admin', UCPW_URL . 'assets/js/admin.js', array( 'media-views' ), UCPW_VERSION, true );
	}

	/**
	 * Put a Settings link on the Plugins screen.
	 *
	 * @param array<int|string, string> $links Existing action links.
	 * @return array<int|string, string>
	 */
	public function add_action_link( array $links ): array {
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( self::page_url() ),
			esc_html__( 'Settings', 'under-construction-password' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Render the settings screen.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		$logo_url = $settings['logo_id'] ? wp_get_attachment_image_url( $settings['logo_id'], 'medium' ) : '';

		$view = array(
			'group'       => self::GROUP,
			'option'      => self::OPTION,
			'enabled'     => $settings['enabled'],
			'logo_id'     => $settings['logo_id'],
			'logo_url'    => is_string( $logo_url ) ? $logo_url : '',
			'message'     => $settings['message'],
			'placeholder' => self::default_message(),
			'password'    => $settings['password'],
			'preview_url' => UCPW_Gate::preview_url(),
		);

		require UCPW_DIR . 'templates/admin-settings.php';
	}
}
