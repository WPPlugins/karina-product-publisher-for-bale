<?php
/**
 * Defers sending until the end of the request, when WooCommerce has saved
 * all product data (price, images, terms).
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\ProductSenderInterface;
use Balepress\Contracts\SendQueueInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Sends queued products on shutdown.
 */
final class SendQueue implements SendQueueInterface, HookableInterface {

	/**
	 * Product sender.
	 *
	 * @var ProductSenderInterface
	 */
	private ProductSenderInterface $sender;

	/**
	 * Turns results into notices.
	 *
	 * @var ResultReporter
	 */
	private ResultReporter $reporter;

	/**
	 * Queued product IDs, keyed by ID to avoid duplicates.
	 *
	 * @var array<int, int>
	 */
	private array $product_ids = array();

	/**
	 * Constructor.
	 *
	 * @param ProductSenderInterface $sender   Product sender.
	 * @param ResultReporter         $reporter Result reporter.
	 */
	public function __construct( ProductSenderInterface $sender, ResultReporter $reporter ) {
		$this->sender   = $sender;
		$this->reporter = $reporter;
	}

	/**
	 * Flushes the queue when the request ends.
	 */
	public function register(): void {
		add_action( 'shutdown', array( $this, 'flush' ) );
	}

	/**
	 * Adds a product to the queue (once per request).
	 *
	 * @param int $product_id Product ID.
	 */
	public function push( int $product_id ): void {
		$this->product_ids[ $product_id ] = $product_id;
	}

	/**
	 * Sends all queued products and reports the results.
	 */
	public function flush(): void {
		if ( ! $this->product_ids ) {
			return;
		}

		$product_ids       = array_values( $this->product_ids );
		$this->product_ids = array();

		ignore_user_abort( true );

		$results = array();
		foreach ( $product_ids as $product_id ) {
			$results[] = $this->sender->send( $product_id );
		}

		$this->reporter->report( $results );
	}
}
