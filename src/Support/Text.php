<?php
/**
 * Plain text helpers for building messenger messages.
 *
 * @package Balepress
 */

namespace Balepress\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Multibyte-safe text utilities.
 */
final class Text {

	/**
	 * Latin digit => Persian digit.
	 */
	private const PERSIAN_DIGITS = array(
		'0' => '۰',
		'1' => '۱',
		'2' => '۲',
		'3' => '۳',
		'4' => '۴',
		'5' => '۵',
		'6' => '۶',
		'7' => '۷',
		'8' => '۸',
		'9' => '۹',
	);

	/**
	 * Converts HTML (with shortcodes and entities) to clean plain text.
	 *
	 * @param string $html HTML or text.
	 * @return string
	 */
	public static function plain( string $html ): string {
		$text = wp_strip_all_tags( strip_shortcodes( $html ) );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( array( "\xC2\xA0", "\r\n", "\r" ), array( ' ', "\n", "\n" ), $text );
		$text = (string) preg_replace( '/[ \t]+/', ' ', $text );
		$text = (string) preg_replace( '/ *\n */', "\n", $text );
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( $text );
	}

	/**
	 * Number of characters (not bytes).
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function length( string $text ): int {
		return mb_strlen( $text, 'UTF-8' );
	}

	/**
	 * Shortens a text to the limit, ending with an ellipsis.
	 *
	 * @param string $text  Text.
	 * @param int    $limit Maximum number of characters.
	 * @return string
	 */
	public static function truncate( string $text, int $limit ): string {
		if ( $limit <= 0 || self::length( $text ) <= $limit ) {
			return $text;
		}

		return rtrim( mb_substr( $text, 0, $limit - 1, 'UTF-8' ) ) . '…';
	}

	/**
	 * Replaces Latin digits with Persian digits.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function persian_digits( string $text ): string {
		return strtr( $text, self::PERSIAN_DIGITS );
	}
}
