<?php
/**
 * Admin bar: a warning while maintenance mode is on.
 *
 * @package PasswordProtectionForMaintenance
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows administrators that visitors are being sent to the maintenance page.
 */
final class PPFM_Admin_Bar {

	private const NODE_ID = 'ppfm-status';

	/**
	 * Register the hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_bar_menu', array( $this, 'add_nodes' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_style' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'add_style' ) );
	}

	/**
	 * Add the warning and its links.
	 *
	 * @param WP_Admin_Bar $admin_bar The admin bar.
	 */
	public function add_nodes( WP_Admin_Bar $admin_bar ): void {
		if ( ! $this->should_show() ) {
			return;
		}

		$admin_bar->add_node(
			array(
				'id'    => self::NODE_ID,
				'title' => esc_html__( 'Maintenance mode: ON', 'password-protection-for-maintenance' ),
				'href'  => PPFM_Settings::page_url(),
				'meta'  => array(
					'title' => __( 'Visitors without the password see the maintenance page.', 'password-protection-for-maintenance' ),
				),
			)
		);

		$admin_bar->add_node(
			array(
				'parent' => self::NODE_ID,
				'id'     => self::NODE_ID . '-preview',
				'title'  => esc_html__( 'Preview what visitors see', 'password-protection-for-maintenance' ),
				'href'   => PPFM_Gate::preview_url(),
				'meta'   => array( 'target' => '_blank' ),
			)
		);

		$admin_bar->add_node(
			array(
				'parent' => self::NODE_ID,
				'id'     => self::NODE_ID . '-settings',
				'title'  => esc_html__( 'Settings', 'password-protection-for-maintenance' ),
				'href'   => PPFM_Settings::page_url(),
			)
		);
	}

	/**
	 * Colour the warning red.
	 */
	public function add_style(): void {
		if ( ! is_admin_bar_showing() || ! $this->should_show() ) {
			return;
		}

		$node = '#wpadminbar #wp-admin-bar-' . self::NODE_ID;
		$css  = $node . ' > .ab-item, '
			. $node . ':hover > .ab-item, '
			. $node . '.hover > .ab-item, '
			. $node . ' > .ab-item:focus { background: #b32d2e; color: #fff; }';

		wp_add_inline_style( 'admin-bar', $css );
	}

	/**
	 * Whether the current user should see the warning.
	 */
	private function should_show(): bool {
		return current_user_can( 'manage_options' ) && PPFM_Settings::is_enabled();
	}
}
