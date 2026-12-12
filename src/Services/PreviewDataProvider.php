<?php
/**
 * Supplies placeholder values for the live message preview on the settings page.
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\MessageBuilderInterface;
use Balepress\Models\Settings;
use Balepress\Support\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Data for the settings page preview.
 */
final class PreviewDataProvider {

	/**
	 * Message builder.
	 *
	 * @var MessageBuilderInterface
	 */
	private MessageBuilderInterface $builder;

	/**
	 * Constructor.
	 *
	 * @param MessageBuilderInterface $builder Message builder.
	 */
	public function __construct( MessageBuilderInterface $builder ) {
		$this->builder = $builder;
	}

	/**
	 * Uses the latest published product, or sample data when the store has none.
	 * Digits are left Latin: the preview converts them live when the option is toggled.
	 *
	 * @param Settings $settings Current settings.
	 * @return array{source: string, values: array<string, string>, image: string}
	 */
	public function get( Settings $settings ): array {
		$ids = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 1,
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'ids',
			)
		);

		$product = $ids ? wc_get_product( (int) reset( $ids ) ) : null;
		if ( ! $product instanceof \WC_Product ) {
			return array(
				'source' => '',
				'values' => $this->sample_values(),
				'image'  => '',
			);
		}

		$latin_digits = Settings::from_array( array( 'persian_digits' => false ) + $settings->to_array() );

		return array(
			'source' => $product->get_name(),
			'values' => array_map( 'strval', $this->builder->placeholder_values( $product, $latin_digits ) ),
			'image'  => (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'medium_large' ),
		);
	}

	/**
	 * Placeholder values of an imaginary product.
	 *
	 * @return array<string, string>
	 */
	private function sample_values(): array {
		$category = __( 'Clothing', 'karina-product-publisher-for-bale' );
		$tag      = __( 'New arrivals', 'karina-product-publisher-for-bale' );
		$price    = Text::plain( wc_price( 1250000 ) );

		return array(
			'title'             => __( 'Sample product', 'karina-product-publisher-for-bale' ),
			'price'             => $price,
			'regular_price'     => Text::plain( wc_price( 1490000 ) ),
			'sale_price'        => $price,
			'sku'               => 'SKU-1001',
			'link'              => home_url( '/product/sample-product/' ),
			'short_link'        => home_url( '/?p=1' ),
			'short_description' => __( 'A short description of the product appears here.', 'karina-product-publisher-for-bale' ),
			'description'       => __( 'The full description of the product appears here.', 'karina-product-publisher-for-bale' ),
			'categories'        => $category,
			'tags'              => $tag,
			'hashtags'          => '#' . str_replace( ' ', '_', $category ) . ' #' . str_replace( ' ', '_', $tag ),
			'stock_status'      => __( 'In stock', 'karina-product-publisher-for-bale' ),
			'site_name'         => Text::plain( get_bloginfo( 'name' ) ),
			'site_url'          => home_url( '/' ),
			'product_id'        => '1',
		);
	}
}
