<?php
/**
 * Renders PHP view templates.
 *
 * @package Balepress
 */

namespace Balepress\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Includes templates from the views directory.
 */
final class View {

	/**
	 * Views directory with a trailing slash.
	 *
	 * @var string
	 */
	private string $base_path;

	/**
	 * Constructor.
	 *
	 * @param string $base_path Views directory.
	 */
	public function __construct( string $base_path ) {
		$this->base_path = trailingslashit( $base_path );
	}

	/**
	 * Includes a template and exposes the given data as local variables.
	 *
	 * @param string $template Template path relative to the views directory, without extension.
	 * @param array  $data     Variables available inside the template.
	 */
	public function render( string $template, array $data = array() ): void {
		$file = $this->base_path . $template . '.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		( static function ( string $__file, array $__data ): void {
			extract( $__data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Plugin-built data, isolated in this closure scope and never overwriting existing variables.
			include $__file;
		} )( $file, $data );
	}
}
