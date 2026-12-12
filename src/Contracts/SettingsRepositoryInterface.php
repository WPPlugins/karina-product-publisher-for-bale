<?php
/**
 * Read access to the plugin settings.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

use Balepress\Models\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin settings.
 */
interface SettingsRepositoryInterface {

	/**
	 * Returns the current settings merged with the defaults.
	 *
	 * @return Settings
	 */
	public function get(): Settings;
}
