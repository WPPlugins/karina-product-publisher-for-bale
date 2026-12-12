<?php
/**
 * Sanitizes the settings submitted from the settings page.
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Models\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Cleans settings input before it is stored or used.
 */
final class SettingsSanitizer {

	/**
	 * Settings source (for the saved token).
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface $settings Settings source.
	 */
	public function __construct( SettingsRepositoryInterface $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Sanitize callback of register_setting().
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();

		// An empty token field keeps the saved token, so it never has to be printed in the form.
		$token = $this->sanitize_token( (string) ( $input['bot_token'] ?? '' ) );
		if ( '' === $token ) {
			$token = $this->settings->get()->bot_token();
		}

		return Settings::from_array(
			array(
				'enabled'                 => ! empty( $input['enabled'] ),
				'bot_token'               => $token,
				'chat_id'                 => $this->sanitize_chat_id( (string) ( $input['chat_id'] ?? '' ) ),
				'send_on_publish'         => ! empty( $input['send_on_publish'] ),
				'update_checkbox_default' => ! empty( $input['update_checkbox_default'] ),
				'template'                => sanitize_textarea_field( (string) ( $input['template'] ?? '' ) ),
				'include_image'           => ! empty( $input['include_image'] ),
				'include_button'          => ! empty( $input['include_button'] ),
				'button_text'             => sanitize_text_field( (string) ( $input['button_text'] ?? '' ) ),
				'persian_digits'          => ! empty( $input['persian_digits'] ),
			)
		)->to_array();
	}

	/**
	 * Keeps only the characters a bot token can contain.
	 *
	 * @param string $token Raw token.
	 * @return string
	 */
	public function sanitize_token( string $token ): string {
		return (string) preg_replace( '/[^A-Za-z0-9:_\-]/', '', trim( $token ) );
	}

	/**
	 * Accepts "@channel", "channel", "https://ble.ir/channel" or a numeric chat ID.
	 *
	 * @param string $chat_id Raw channel ID.
	 * @return string "@username", a numeric ID, or empty.
	 */
	public function sanitize_chat_id( string $chat_id ): string {
		$chat_id = (string) preg_replace( '/\s+/', '', wp_strip_all_tags( $chat_id ) );
		if ( '' === $chat_id ) {
			return '';
		}

		if ( preg_match( '#ble\.ir/([A-Za-z0-9_]+)#i', $chat_id, $matches ) ) {
			$chat_id = $matches[1];
		}

		if ( preg_match( '/^-?\d+$/', $chat_id ) ) {
			return $chat_id;
		}

		$username = (string) preg_replace( '/[^A-Za-z0-9_]/', '', ltrim( $chat_id, '@' ) );

		return '' === $username ? '' : '@' . $username;
	}
}
