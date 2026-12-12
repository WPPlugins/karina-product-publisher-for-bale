<?php
/**
 * Replaces {placeholders} in a message template.
 *
 * @package Balepress
 */

namespace Balepress\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Plain text template engine.
 */
final class TemplateRenderer {

	/**
	 * Renders the template. A line is dropped when every known placeholder on it is empty,
	 * so labels like "Sale price: {sale_price}" disappear for products without a value.
	 *
	 * @param string                $template Message template.
	 * @param array<string, string> $values   Placeholder name => value.
	 * @return string
	 */
	public function render( string $template, array $values ): string {
		$replacements = array();
		foreach ( $values as $name => $value ) {
			$replacements[ '{' . $name . '}' ] = (string) $value;
		}

		$lines = array();
		foreach ( explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $template ) ) as $line ) {
			if ( $this->has_only_empty_placeholders( $line, $values ) ) {
				continue;
			}

			$lines[] = rtrim( strtr( $line, $replacements ) );
		}

		$text = (string) preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $lines ) );

		return trim( $text );
	}

	/**
	 * Whether every known placeholder on the line has an empty value.
	 *
	 * @param string $line   Template line.
	 * @param array  $values Placeholder name => value.
	 * @return bool False when the line has no known placeholder.
	 */
	private function has_only_empty_placeholders( string $line, array $values ): bool {
		if ( ! preg_match_all( '/\{([a-z0-9_]+)\}/', $line, $matches ) ) {
			return false;
		}

		$known = array_intersect( $matches[1], array_keys( $values ) );
		if ( ! $known ) {
			return false;
		}

		foreach ( $known as $name ) {
			if ( '' !== trim( (string) $values[ $name ] ) ) {
				return false;
			}
		}

		return true;
	}
}
