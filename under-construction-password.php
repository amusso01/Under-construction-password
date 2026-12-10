<?php
/**
 * Plugin Name:       Under Construction Password
 * Plugin URI:        https://github.com/amusso01/Under-construction-password
 * Description:       Shows visitors an under construction page with your logo, a short message and a password field. Anyone with the password sees the whole site.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Andrea Musso
 * Author URI:        https://andreamusso.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       under-construction-password
 *
 * @package UnderConstructionPassword
 */

defined( 'ABSPATH' ) || exit;

define( 'UCPW_VERSION', '1.0.0' );
define( 'UCPW_FILE', __FILE__ );
define( 'UCPW_DIR', plugin_dir_path( __FILE__ ) );
define( 'UCPW_URL', plugin_dir_url( __FILE__ ) );

require_once UCPW_DIR . 'includes/class-ucpw-settings.php';
require_once UCPW_DIR . 'includes/class-ucpw-access.php';
require_once UCPW_DIR . 'includes/class-ucpw-gate.php';
require_once UCPW_DIR . 'includes/class-ucpw-admin-bar.php';

register_activation_hook( __FILE__, array( 'UCPW_Settings', 'activate' ) );

/**
 * Wire up the plugin once all plugins are loaded.
 */
function ucpw_init(): void {
	( new UCPW_Settings() )->register_hooks();
	( new UCPW_Gate( new UCPW_Access() ) )->register_hooks();
	( new UCPW_Admin_Bar() )->register_hooks();
}
add_action( 'plugins_loaded', 'ucpw_init' );
