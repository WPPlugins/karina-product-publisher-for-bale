<?php
/**
 * Immutable value object for the plugin settings.
 *
 * @package Balepress
 */

namespace Balepress\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Typed access to the stored settings.
 */
final class Settings {

	/**
	 * Option that stores the settings (shared with the former Balepress plugin).
	 */
	public const OPTION_NAME = 'balepress_settings';

	/**
	 * Keys stored as booleans.
	 */
	private const BOOLEAN_KEYS = array(
		'enabled',
		'send_on_publish',
		'update_checkbox_default',
		'include_image',
		'include_button',
		'persian_digits',
	);

	/**
	 * Keys stored as strings.
	 */
	private const STRING_KEYS = array(
		'bot_token',
		'chat_id',
		'template',
		'button_text',
	);

	/**
	 * Normalized settings.
	 *
	 * @var array
	 */
	private array $data;

	/**
	 * Constructor; use from_array().
	 *
	 * @param array $data Normalized settings.
	 */
	private function __construct( array $data ) {
		$this->data = $data;
	}

	/**
	 * Default value of every setting.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'enabled'                 => true,
			'bot_token'               => '',
			'chat_id'                 => '',
			'send_on_publish'         => true,
			'update_checkbox_default' => false,
			'template'                => self::default_template(),
			'include_image'           => true,
			'include_button'          => true,
			'button_text'             => self::default_button_text(),
			'persian_digits'          => false,
		);
	}

	/**
	 * Default message template.
	 *
	 * @return string
	 */
	public static function default_template(): string {
		return __( "*{title}*\n\n💰 Price: {price}\n\n{short_description}\n\n🛒 Order: {link}\n\n{hashtags}", 'karina-product-publisher-for-bale' );
	}

	/**
	 * Default button label.
	 *
	 * @return string
	 */
	public static function default_button_text(): string {
		return __( 'View product', 'karina-product-publisher-for-bale' );
	}

	/**
	 * Creates settings from stored data, filling in defaults and fixing types.
	 *
	 * @param array $data Raw settings.
	 * @return self
	 */
	public static function from_array( array $data ): self {
		$defaults = self::defaults();
		$data     = array_merge( $defaults, array_intersect_key( $data, $defaults ) );

		foreach ( self::BOOLEAN_KEYS as $key ) {
			$data[ $key ] = (bool) $data[ $key ];
		}

		foreach ( self::STRING_KEYS as $key ) {
			$data[ $key ] = is_scalar( $data[ $key ] ) ? (string) $data[ $key ] : '';
		}

		if ( '' === trim( $data['template'] ) ) {
			$data['template'] = $defaults['template'];
		}

		if ( '' === trim( $data['button_text'] ) ) {
			$data['button_text'] = $defaults['button_text'];
		}

		return new self( $data );
	}

	/**
	 * All settings as an array (the stored format).
	 *
	 * @return array
	 */
	public function to_array(): array {
		return $this->data;
	}

	/**
	 * Whether sending is switched on.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return $this->data['enabled'];
	}

	/**
	 * Bot token. Never print it.
	 *
	 * @return string
	 */
	public function bot_token(): string {
		return $this->data['bot_token'];
	}

	/**
	 * Channel username or numeric ID.
	 *
	 * @return string
	 */
	public function chat_id(): string {
		return $this->data['chat_id'];
	}

	/**
	 * Whether products are sent automatically on first publish.
	 *
	 * @return bool
	 */
	public function send_on_publish(): bool {
		return $this->data['send_on_publish'];
	}

	/**
	 * Default state of the "send on save" checkbox on the product edit screen.
	 *
	 * @return bool
	 */
	public function update_checkbox_default(): bool {
		return $this->data['update_checkbox_default'];
	}

	/**
	 * Message template.
	 *
	 * @return string
	 */
	public function template(): string {
		return $this->data['template'];
	}

	/**
	 * Whether the product image is sent.
	 *
	 * @return bool
	 */
	public function include_image(): bool {
		return $this->data['include_image'];
	}

	/**
	 * Whether the product page button is added.
	 *
	 * @return bool
	 */
	public function include_button(): bool {
		return $this->data['include_button'];
	}

	/**
	 * Button label.
	 *
	 * @return string
	 */
	public function button_text(): string {
		return $this->data['button_text'];
	}

	/**
	 * Whether prices use Persian digits.
	 *
	 * @return bool
	 */
	public function use_persian_digits(): bool {
		return $this->data['persian_digits'];
	}

	/**
	 * Whether a token and a channel are saved.
	 *
	 * @return bool
	 */
	public function is_configured(): bool {
		return '' !== $this->bot_token() && '' !== $this->chat_id();
	}

	/**
	 * Whether products can be sent (enabled and configured).
	 *
	 * @return bool
	 */
	public function is_active(): bool {
		return $this->is_enabled() && $this->is_configured();
	}
}
