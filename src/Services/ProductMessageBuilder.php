<?php
/**
 * Builds the channel message of a WooCommerce product.
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\MessageBuilderInterface;
use Balepress\Models\OutgoingMessage;
use Balepress\Models\Settings;
use Balepress\Support\LocalImage;
use Balepress\Support\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the template and picks the product image and button.
 */
final class ProductMessageBuilder implements MessageBuilderInterface {

	/**
	 * Largest photo (bytes) the Bale API accepts as an upload.
	 */
	private const MAX_UPLOAD_SIZE = 10 * MB_IN_BYTES;

	/**
	 * Template renderer.
	 *
	 * @var TemplateRenderer
	 */
	private TemplateRenderer $renderer;

	/**
	 * Constructor.
	 *
	 * @param TemplateRenderer $renderer Template renderer.
	 */
	public function __construct( TemplateRenderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Placeholders supported in the message template.
	 *
	 * @return array<string, string> Placeholder name => human readable description.
	 */
	public function placeholders(): array {
		return array(
			'title'             => __( 'Product name', 'karina-product-publisher-for-bale' ),
			'price'             => __( 'Current price (or price range)', 'karina-product-publisher-for-bale' ),
			'regular_price'     => __( 'Regular price', 'karina-product-publisher-for-bale' ),
			'sale_price'        => __( 'Sale price', 'karina-product-publisher-for-bale' ),
			'sku'               => __( 'SKU', 'karina-product-publisher-for-bale' ),
			'link'              => __( 'Product link', 'karina-product-publisher-for-bale' ),
			'short_link'        => __( 'Short product link', 'karina-product-publisher-for-bale' ),
			'short_description' => __( 'Short description', 'karina-product-publisher-for-bale' ),
			'description'       => __( 'Full description', 'karina-product-publisher-for-bale' ),
			'categories'        => __( 'Categories', 'karina-product-publisher-for-bale' ),
			'tags'              => __( 'Tags', 'karina-product-publisher-for-bale' ),
			'hashtags'          => __( 'Categories and tags as hashtags', 'karina-product-publisher-for-bale' ),
			'stock_status'      => __( 'Stock status', 'karina-product-publisher-for-bale' ),
			'site_name'         => __( 'Site name', 'karina-product-publisher-for-bale' ),
			'site_url'          => __( 'Site address', 'karina-product-publisher-for-bale' ),
			'product_id'        => __( 'Product ID', 'karina-product-publisher-for-bale' ),
		);
	}

	/**
	 * Builds the message (text, image and button) of a product.
	 *
	 * @param \WC_Product $product  Product to send.
	 * @param Settings    $settings Plugin settings.
	 * @return OutgoingMessage
	 */
	public function build( \WC_Product $product, Settings $settings ): OutgoingMessage {
		$text = $this->renderer->render( $settings->template(), $this->placeholder_values( $product, $settings ) );

		/**
		 * Filters the final message text.
		 *
		 * @param string      $text     Rendered message.
		 * @param \WC_Product $product  Product being sent.
		 * @param Settings    $settings Plugin settings.
		 */
		$text = (string) apply_filters( 'balepress_message_text', $text, $product, $settings );

		$image_path = '';
		$image_url  = '';
		if ( $settings->include_image() ) {
			list( $image_path, $image_url ) = $this->image( $product );
		}

		return new OutgoingMessage(
			$text,
			$image_path,
			$image_url,
			$settings->include_button() ? $settings->button_text() : '',
			$settings->include_button() ? (string) get_permalink( $product->get_id() ) : ''
		);
	}

	/**
	 * Values of the template placeholders for a product.
	 *
	 * @param \WC_Product $product  Product to send.
	 * @param Settings    $settings Plugin settings.
	 * @return array<string, string> Placeholder name => value.
	 */
	public function placeholder_values( \WC_Product $product, Settings $settings ): array {
		/**
		 * Filters the placeholder values used to render the message template.
		 *
		 * @param array<string, string> $values   Placeholder name => value.
		 * @param \WC_Product           $product  Product being sent.
		 * @param Settings              $settings Plugin settings.
		 */
		return (array) apply_filters( 'balepress_placeholders', $this->values( $product, $settings ), $product, $settings );
	}

	/**
	 * Unfiltered placeholder values.
	 *
	 * @param \WC_Product $product  Product to send.
	 * @param Settings    $settings Plugin settings.
	 * @return array<string, string>
	 */
	private function values( \WC_Product $product, Settings $settings ): array {
		$product_id = $product->get_id();
		$categories = $this->term_names( $product_id, 'product_cat' );
		$tags       = $this->term_names( $product_id, 'product_tag' );
		/* translators: Separator between items of a list, e.g. categories. */
		$separator = _x( ', ', 'list separator', 'karina-product-publisher-for-bale' );

		$prices = $this->prices( $product );
		if ( $settings->use_persian_digits() ) {
			$prices = array_map( array( Text::class, 'persian_digits' ), $prices );
		}

		return array_merge(
			$prices,
			array(
				'title'             => Text::plain( $product->get_name() ),
				'sku'               => (string) $product->get_sku(),
				'link'              => (string) get_permalink( $product_id ),
				'short_link'        => (string) wp_get_shortlink( $product_id ),
				'short_description' => Text::plain( $product->get_short_description() ),
				'description'       => Text::plain( $product->get_description() ),
				'categories'        => implode( $separator, $categories ),
				'tags'              => implode( $separator, $tags ),
				'hashtags'          => $this->hashtags( array_merge( $categories, $tags ) ),
				'stock_status'      => $this->stock_status( $product ),
				'site_name'         => Text::plain( get_bloginfo( 'name' ) ),
				'site_url'          => home_url( '/' ),
				'product_id'        => (string) $product_id,
			)
		);
	}

	/**
	 * Formatted prices as displayed in the shop.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{price: string, regular_price: string, sale_price: string}
	 */
	private function prices( \WC_Product $product ): array {
		if ( $product instanceof \WC_Product_Variable ) {
			$price   = $this->range( $product->get_variation_price( 'min', true ), $product->get_variation_price( 'max', true ) );
			$regular = $this->range( $product->get_variation_regular_price( 'min', true ), $product->get_variation_regular_price( 'max', true ) );

			return array(
				'price'         => $price,
				'regular_price' => $regular,
				'sale_price'    => $product->is_on_sale() ? $price : '',
			);
		}

		if ( '' === (string) $product->get_price() ) {
			// Grouped products and products without a price.
			return array(
				'price'         => Text::plain( (string) $product->get_price_html() ),
				'regular_price' => '',
				'sale_price'    => '',
			);
		}

		$regular = (string) $product->get_regular_price();
		$sale    = (string) $product->get_sale_price();

		return array(
			'price'         => $this->format_price( (float) wc_get_price_to_display( $product ) ),
			'regular_price' => '' === $regular ? '' : $this->format_price( (float) wc_get_price_to_display( $product, array( 'price' => $regular ) ) ),
			'sale_price'    => ( '' === $sale || ! $product->is_on_sale() ) ? '' : $this->format_price( (float) wc_get_price_to_display( $product, array( 'price' => $sale ) ) ),
		);
	}

	/**
	 * Price range such as "10 – 20", or a single price when both ends match.
	 *
	 * @param string|float $min Lowest price.
	 * @param string|float $max Highest price.
	 * @return string
	 */
	private function range( $min, $max ): string {
		if ( '' === (string) $min ) {
			return '';
		}

		if ( (float) $min === (float) $max ) {
			return $this->format_price( (float) $min );
		}

		return $this->format_price( (float) $min ) . ' – ' . $this->format_price( (float) $max );
	}

	/**
	 * Price with the store currency, as plain text.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private function format_price( float $amount ): string {
		return Text::plain( wc_price( $amount ) );
	}

	/**
	 * Names of the product terms in a taxonomy.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $taxonomy   Taxonomy name.
	 * @return string[]
	 */
	private function term_names( int $product_id, string $taxonomy ): array {
		$terms = get_the_terms( $product_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map(
					static function ( \WP_Term $term ): string {
						return Text::plain( $term->name );
					},
					$terms
				)
			)
		);
	}

	/**
	 * Turns term names into unique hashtags.
	 *
	 * @param string[] $names Term names.
	 * @return string
	 */
	private function hashtags( array $names ): string {
		$hashtags = array();

		foreach ( $names as $name ) {
			$tag = (string) preg_replace( '/[\s\-\x{200C}]+/u', '_', trim( $name ) );
			$tag = trim( (string) preg_replace( '/[^\p{L}\p{N}_]/u', '', $tag ), '_' );

			if ( '' !== $tag ) {
				$hashtags[ '#' . $tag ] = true;
			}
		}

		return implode( ' ', array_keys( $hashtags ) );
	}

	/**
	 * Translated stock status label.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private function stock_status( \WC_Product $product ): string {
		$options = function_exists( 'wc_get_product_stock_status_options' ) ? wc_get_product_stock_status_options() : array();

		return (string) ( $options[ $product->get_stock_status() ] ?? '' );
	}

	/**
	 * Featured image of the product.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{0: string, 1: string} Local file path and URL of the product image.
	 */
	private function image( \WC_Product $product ): array {
		$attachment_id = (int) $product->get_image_id();
		if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
			return array( '', '' );
		}

		/**
		 * Filters the image size sent to the channel.
		 *
		 * @param string      $size    Registered image size name.
		 * @param \WC_Product $product Product being sent.
		 */
		$size = (string) apply_filters( 'balepress_image_size', 'large', $product );

		return array(
			$this->image_path( $attachment_id, $size ),
			(string) wp_get_attachment_image_url( $attachment_id, $size ),
		);
	}

	/**
	 * Local file of the attachment in the requested size (or the original), when it is an
	 * image inside the uploads directory and small enough to upload.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size name.
	 * @return string Absolute path, empty when no suitable file exists.
	 */
	private function image_path( int $attachment_id, string $size ): string {
		$original = (string) get_attached_file( $attachment_id );
		if ( '' === $original ) {
			return '';
		}

		$candidates = array();
		$metadata   = wp_get_attachment_metadata( $attachment_id );
		if ( is_array( $metadata ) && ! empty( $metadata['sizes'][ $size ]['file'] ) ) {
			$candidates[] = path_join( dirname( $original ), wp_basename( (string) $metadata['sizes'][ $size ]['file'] ) );
		}
		$candidates[] = $original;

		foreach ( $candidates as $file ) {
			if ( LocalImage::is_allowed( $file ) && filesize( $file ) <= self::MAX_UPLOAD_SIZE ) {
				return $file;
			}
		}

		return '';
	}
}
