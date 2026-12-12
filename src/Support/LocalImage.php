<?php
/**
 * Validates local image files before they are uploaded to the messenger.
 *
 * @package Balepress
 */

namespace Balepress\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Only image files inside the uploads directory may leave the server.
 */
final class LocalImage {

	/**
	 * Image types the plugin uploads.
	 */
	private const MIME_TYPES = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

	/**
	 * Whether the path is a readable JPEG, PNG, GIF or WebP file inside the uploads directory.
	 *
	 * @param string $path Absolute file path.
	 * @return bool
	 */
	public static function is_allowed( string $path ): bool {
		if ( '' === $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			return false;
		}

		$uploads = wp_get_upload_dir();
		$real    = realpath( $path );
		$base    = empty( $uploads['basedir'] ) ? false : realpath( $uploads['basedir'] );

		if ( false === $real || false === $base ) {
			return false;
		}

		$real = wp_normalize_path( $real );
		$base = trailingslashit( wp_normalize_path( $base ) );

		if ( 0 !== strpos( $real, $base ) ) {
			return false;
		}

		$type = wp_check_filetype( $real );

		return in_array( $type['type'], self::MIME_TYPES, true );
	}
}
