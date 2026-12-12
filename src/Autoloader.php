<?php
/**
 * PSR-4 autoloader for the plugin classes.
 *
 * @package Balepress
 */

namespace Balepress;

defined( 'ABSPATH' ) || exit;

/**
 * Loads plugin classes from the src directory on demand.
 */
final class Autoloader {

	/**
	 * Registers an autoloader that maps the namespace prefix to the base directory.
	 *
	 * @param string $prefix   Namespace prefix, e.g. "Balepress\".
	 * @param string $base_dir Directory that holds the classes of the prefix.
	 */
	public static function register( string $prefix, string $base_dir ): void {
		spl_autoload_register(
			static function ( string $class_name ) use ( $prefix, $base_dir ): void {
				if ( 0 !== strpos( $class_name, $prefix ) ) {
					return;
				}

				$relative = substr( $class_name, strlen( $prefix ) );
				$file     = $base_dir . str_replace( '\\', '/', $relative ) . '.php';

				if ( is_readable( $file ) ) {
					require_once $file;
				}
			}
		);
	}
}
