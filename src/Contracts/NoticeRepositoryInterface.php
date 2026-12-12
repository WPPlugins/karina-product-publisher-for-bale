<?php
/**
 * Stores admin notices for the current user until they are displayed.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Per-user queue of admin notices.
 */
interface NoticeRepositoryInterface {

	/**
	 * Queues a notice for the current user.
	 *
	 * @param string $type    One of success, error, warning, info.
	 * @param string $message Plain text message.
	 */
	public function add( string $type, string $message ): void;

	/**
	 * Returns and removes all pending notices.
	 *
	 * @return array<int, array{type: string, message: string}>
	 */
	public function pull(): array;
}
