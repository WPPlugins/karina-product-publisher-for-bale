<?php
/**
 * Sends a single product to the channel.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

use Balepress\Models\SendResult;

defined( 'ABSPATH' ) || exit;

/**
 * Sends products to the channel.
 */
interface ProductSenderInterface {

	/**
	 * Sends one product and records the outcome.
	 *
	 * @param int $product_id Product ID.
	 * @return SendResult
	 */
	public function send( int $product_id ): SendResult;
}
