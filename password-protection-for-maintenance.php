<?php
/**
 * Plugin Name:       Password Protection for Maintenance
 * Description:       Shows visitors a simple maintenance page with your logo, a short message and a password field. Anyone with the password sees the whole site.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Andrea Musso
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       password-protection-for-maintenance
 *
 * @package PasswordProtectionForMaintenance
 */

defined( 'ABSPATH' ) || exit;

define( 'PPFM_VERSION', '1.0.0' );
define( 'PPFM_FILE', __FILE__ );
define( 'PPFM_DIR', plugin_dir_path( __FILE__ ) );
define( 'PPFM_URL', plugin_dir_url( __FILE__ ) );

require_once PPFM_DIR . 'includes/class-ppfm-settings.php';
require_once PPFM_DIR . 'includes/class-ppfm-access.php';
require_once PPFM_DIR . 'includes/class-ppfm-gate.php';
require_once PPFM_DIR . 'includes/class-ppfm-admin-bar.php';

register_activation_hook( __FILE__, array( 'PPFM_Settings', 'activate' ) );

/**
 * Wire up the plugin once all plugins are loaded.
 */
function ppfm_init(): void {
	( new PPFM_Settings() )->register_hooks();
	( new PPFM_Gate( new PPFM_Access() ) )->register_hooks();
	( new PPFM_Admin_Bar() )->register_hooks();
}
add_action( 'plugins_loaded', 'ppfm_init' );
