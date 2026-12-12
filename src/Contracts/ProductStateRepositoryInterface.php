<?php
/**
 * Stores the sending state of each product.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Persists when a product was sent and the last error.
 */
interface ProductStateRepositoryInterface {

	/**
	 * Records a successful send.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $message_id Message ID returned by the API.
	 */
	public function mark_sent( int $product_id, string $message_id ): void;

	/**
	 * Records a failed send.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $error      Error message.
	 */
	public function mark_failed( int $product_id, string $error ): void;

	/**
	 * Time of the last successful send.
	 *
	 * @param int $product_id Product ID.
	 * @return int Unix timestamp of the last successful send, 0 if never sent.
	 */
	public function last_sent_at( int $product_id ): int;

	/**
	 * Error of the last failed send.
	 *
	 * @param int $product_id Product ID.
	 * @return string Empty when the last send succeeded.
	 */
	public function last_error( int $product_id ): string;
}
