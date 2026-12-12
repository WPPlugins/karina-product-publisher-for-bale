<?php
/**
 * Collects products to be sent once the current request has saved them.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Deferred send queue.
 */
interface SendQueueInterface {

	/**
	 * Adds a product to the queue (once per request).
	 *
	 * @param int $product_id Product ID.
	 */
	public function push( int $product_id ): void;
}
