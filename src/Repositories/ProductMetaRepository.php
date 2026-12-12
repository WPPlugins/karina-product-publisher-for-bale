<?php
/**
 * Keeps the sending state of products in post meta.
 *
 * @package Balepress
 */

namespace Balepress\Repositories;

use Balepress\Contracts\ProductStateRepositoryInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Send state stored as hidden product meta.
 */
final class ProductMetaRepository implements ProductStateRepositoryInterface {

	/**
	 * Meta key: Unix time of the last successful send.
	 */
	public const META_SENT_AT = '_balepress_sent_at';

	/**
	 * Meta key: message ID of the last successful send.
	 */
	public const META_MESSAGE_ID = '_balepress_message_id';

	/**
	 * Meta key: error of the last failed send.
	 */
	public const META_LAST_ERROR = '_balepress_last_error';

	/**
	 * Records a successful send and clears the last error.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $message_id Message ID returned by the API.
	 */
	public function mark_sent( int $product_id, string $message_id ): void {
		update_post_meta( $product_id, self::META_SENT_AT, time() );
		update_post_meta( $product_id, self::META_MESSAGE_ID, $message_id );
		delete_post_meta( $product_id, self::META_LAST_ERROR );
	}

	/**
	 * Records the error of a failed send.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $error      Error message.
	 */
	public function mark_failed( int $product_id, string $error ): void {
		update_post_meta( $product_id, self::META_LAST_ERROR, $error );
	}

	/**
	 * Time of the last successful send.
	 *
	 * @param int $product_id Product ID.
	 * @return int Unix timestamp, 0 if never sent.
	 */
	public function last_sent_at( int $product_id ): int {
		return (int) get_post_meta( $product_id, self::META_SENT_AT, true );
	}

	/**
	 * Error of the last failed send.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	public function last_error( int $product_id ): string {
		return (string) get_post_meta( $product_id, self::META_LAST_ERROR, true );
	}
}
