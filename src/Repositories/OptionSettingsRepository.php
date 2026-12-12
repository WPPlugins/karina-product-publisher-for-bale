<?php
/**
 * Reads the settings from the wp_options table.
 *
 * @package Balepress
 */

namespace Balepress\Repositories;

use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Models\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings stored in a single option.
 */
final class OptionSettingsRepository implements SettingsRepositoryInterface {

	/**
	 * Returns the stored settings merged with the defaults.
	 *
	 * @return Settings
	 */
	public function get(): Settings {
		$raw = get_option( Settings::OPTION_NAME, array() );

		return Settings::from_array( is_array( $raw ) ? $raw : array() );
	}
}
