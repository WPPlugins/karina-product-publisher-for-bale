<?php
/**
 * Turns a product into an outgoing channel message.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

use Balepress\Models\OutgoingMessage;
use Balepress\Models\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Builds channel messages from products.
 */
interface MessageBuilderInterface {

	/**
	 * Builds the message (text, image and button) of a product.
	 *
	 * @param \WC_Product $product  Product to send.
	 * @param Settings    $settings Plugin settings.
	 * @return OutgoingMessage
	 */
	public function build( \WC_Product $product, Settings $settings ): OutgoingMessage;

	/**
	 * Values of the template placeholders for a product.
	 *
	 * @param \WC_Product $product  Product to send.
	 * @param Settings    $settings Plugin settings.
	 * @return array<string, string> Placeholder name => value.
	 */
	public function placeholder_values( \WC_Product $product, Settings $settings ): array;

	/**
	 * Placeholders supported in the message template.
	 *
	 * @return array<string, string> Placeholder name => human readable description.
	 */
	public function placeholders(): array;
}
