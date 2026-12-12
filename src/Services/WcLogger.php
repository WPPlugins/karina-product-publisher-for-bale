<?php
/**
 * Logs to WooCommerce > Status > Logs (source "balepress").
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\LoggerInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Logger backed by the WooCommerce logger.
 */
final class WcLogger implements LoggerInterface {

	/**
	 * Log source shown in WooCommerce > Status > Logs.
	 */
	private const SOURCE = 'balepress';

	/**
	 * Logs an error.
	 *
	 * @param string $message Message.
	 */
	public function error( string $message ): void {
		$this->log( 'error', $message );
	}

	/**
	 * Logs a warning.
	 *
	 * @param string $message Message.
	 */
	public function warning( string $message ): void {
		$this->log( 'warning', $message );
	}

	/**
	 * Logs an informational message.
	 *
	 * @param string $message Message.
	 */
	public function info( string $message ): void {
		$this->log( 'info', $message );
	}

	/**
	 * Writes the entry; does nothing when WooCommerce is unavailable.
	 *
	 * @param string $level   Log level.
	 * @param string $message Message.
	 */
	private function log( string $level, string $message ): void {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $level, $message, array( 'source' => self::SOURCE ) );
		}
	}
}
