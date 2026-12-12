<?php
/**
 * A component that attaches itself to WordPress hooks.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Component with WordPress hooks.
 */
interface HookableInterface {

	/**
	 * Adds the actions and filters of the component.
	 */
	public function register(): void;
}
