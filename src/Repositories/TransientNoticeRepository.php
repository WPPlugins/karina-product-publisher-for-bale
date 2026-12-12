<?php
/**
 * Keeps admin notices per user in a transient so they survive redirects.
 *
 * @package Balepress
 */

namespace Balepress\Repositories;

use Balepress\Contracts\NoticeRepositoryInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Notice queue stored in a short-lived transient per user.
 */
final class TransientNoticeRepository implements NoticeRepositoryInterface {

	/**
	 * Transient name prefix; the user ID is appended.
	 */
	public const KEY_PREFIX = 'balepress_notices_';

	/**
	 * Lifetime of unread notices.
	 */
	private const TTL = 10 * MINUTE_IN_SECONDS;

	/**
	 * Queues a notice for the current user.
	 *
	 * @param string $type    One of success, error, warning, info.
	 * @param string $message Plain text message.
	 */
	public function add( string $type, string $message ): void {
		$key = $this->key();
		if ( '' === $key ) {
			return;
		}

		$notices   = $this->read( $key );
		$notices[] = array(
			'type'    => $type,
			'message' => $message,
		);

		set_transient( $key, $notices, self::TTL );
	}

	/**
	 * Returns and removes all pending notices of the current user.
	 *
	 * @return array<int, array{type: string, message: string}>
	 */
	public function pull(): array {
		$key = $this->key();
		if ( '' === $key ) {
			return array();
		}

		$notices = $this->read( $key );
		if ( $notices ) {
			delete_transient( $key );
		}

		return $notices;
	}

	/**
	 * Transient name of the current user, empty when logged out.
	 *
	 * @return string
	 */
	private function key(): string {
		$user_id = get_current_user_id();

		return $user_id > 0 ? self::KEY_PREFIX . $user_id : '';
	}

	/**
	 * Reads the stored notices.
	 *
	 * @param string $key Transient name.
	 * @return array
	 */
	private function read( string $key ): array {
		$notices = get_transient( $key );

		return is_array( $notices ) ? $notices : array();
	}
}
