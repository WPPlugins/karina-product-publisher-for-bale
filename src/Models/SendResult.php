<?php
/**
 * Outcome of sending one product.
 *
 * @package Balepress
 */

namespace Balepress\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Result of a product send, used for admin notices.
 */
final class SendResult {

	/**
	 * Product ID.
	 *
	 * @var int
	 */
	private int $product_id;

	/**
	 * Product name.
	 *
	 * @var string
	 */
	private string $title;

	/**
	 * Whether the product was sent.
	 *
	 * @var bool
	 */
	private bool $success;

	/**
	 * Error message of a failed send.
	 *
	 * @var string
	 */
	private string $error;

	/**
	 * Constructor; use sent() or failed().
	 *
	 * @param int    $product_id Product ID.
	 * @param string $title      Product name.
	 * @param bool   $success    Whether the product was sent.
	 * @param string $error      Error message.
	 */
	private function __construct( int $product_id, string $title, bool $success, string $error ) {
		$this->product_id = $product_id;
		$this->title      = $title;
		$this->success    = $success;
		$this->error      = $error;
	}

	/**
	 * Creates a successful result.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $title      Product name.
	 * @return self
	 */
	public static function sent( int $product_id, string $title ): self {
		return new self( $product_id, $title, true, '' );
	}

	/**
	 * Creates a failed result.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $title      Product name.
	 * @param string $error      Error message.
	 * @return self
	 */
	public static function failed( int $product_id, string $title, string $error ): self {
		return new self( $product_id, $title, false, $error );
	}

	/**
	 * Product ID.
	 *
	 * @return int
	 */
	public function product_id(): int {
		return $this->product_id;
	}

	/**
	 * Product name.
	 *
	 * @return string
	 */
	public function title(): string {
		return $this->title;
	}

	/**
	 * Whether the product was sent.
	 *
	 * @return bool
	 */
	public function is_success(): bool {
		return $this->success;
	}

	/**
	 * Error message, empty on success.
	 *
	 * @return string
	 */
	public function error(): string {
		return $this->error;
	}
}
