<?php
/**
 * Minimal logger abstraction.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Writes diagnostic messages.
 */
interface LoggerInterface {

	/**
	 * Logs an error.
	 *
	 * @param string $message Message; must not contain the bot token.
	 */
	public function error( string $message ): void;

	/**
	 * Logs a warning.
	 *
	 * @param string $message Message; must not contain the bot token.
	 */
	public function warning( string $message ): void;

	/**
	 * Logs an informational message.
	 *
	 * @param string $message Message; must not contain the bot token.
	 */
	public function info( string $message ): void;
}
