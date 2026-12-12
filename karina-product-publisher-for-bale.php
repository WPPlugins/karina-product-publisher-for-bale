<?php
/**
 * Plugin Name:       Karina Product Publisher for Bale
 * Plugin URI:        https://karinaco.net/
 * Description:       Send WooCommerce products to a Bale messenger channel automatically on publish, on update, or in bulk.
 * Version:           1.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Mohsen Hasanpour
 * Author URI:        https://mohsen-hasanpour.ir
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       karina-product-publisher-for-bale
 * Domain Path:       /languages
 * WC requires at least: 5.0
 *
 * @package Balepress
 */

defined( 'ABSPATH' ) || exit;

// The former "Balepress" plugin shares this code base. If it is still active, stay idle
// (settings are shared, so nothing is lost) and ask the admin to remove it.
if ( defined( 'BALEPRESS_VERSION' ) || class_exists( 'Balepress\Plugin', false ) ) {
	add_action(
		'admin_notices',
		static function () {
			// Only on the Plugins screen, where the admin can act on it.
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( $screen && 'plugins' === $screen->id && current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Karina Product Publisher for Bale is the new version of Balepress. Deactivate and delete Balepress; your settings are kept. Until then, Karina Product Publisher for Bale does nothing.', 'karina-product-publisher-for-bale' ) . '</p></div>';
			}
		}
	);
	return;
}

define( 'BALEPRESS_VERSION', '1.1.0' );
define( 'BALEPRESS_FILE', __FILE__ );
define( 'BALEPRESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'BALEPRESS_URL', plugin_dir_url( __FILE__ ) );

require_once BALEPRESS_PATH . 'src/Autoloader.php';

\Balepress\Autoloader::register( 'Balepress\\', BALEPRESS_PATH . 'src/' );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BALEPRESS_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		\Balepress\Plugin::instance()->boot();
	}
);
