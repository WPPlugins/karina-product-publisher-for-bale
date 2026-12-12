<?php
/**
 * A message ready to be posted to the channel.
 *
 * @package Balepress
 */

namespace Balepress\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Text, optional image and optional button of a channel post.
 */
final class OutgoingMessage {

	/**
	 * Message text.
	 *
	 * @var string
	 */
	private string $text;

	/**
	 * Absolute path of the image in the uploads directory.
	 *
	 * @var string
	 */
	private string $image_path;

	/**
	 * Public URL of the image.
	 *
	 * @var string
	 */
	private string $image_url;

	/**
	 * Button label.
	 *
	 * @var string
	 */
	private string $button_text;

	/**
	 * Button link (product page).
	 *
	 * @var string
	 */
	private string $button_url;

	/**
	 * Constructor.
	 *
	 * @param string $text        Message text.
	 * @param string $image_path  Local image path.
	 * @param string $image_url   Image URL.
	 * @param string $button_text Button label.
	 * @param string $button_url  Button link.
	 */
	public function __construct( string $text, string $image_path = '', string $image_url = '', string $button_text = '', string $button_url = '' ) {
		$this->text        = $text;
		$this->image_path  = $image_path;
		$this->image_url   = $image_url;
		$this->button_text = $button_text;
		$this->button_url  = $button_url;
	}

	/**
	 * Message text.
	 *
	 * @return string
	 */
	public function text(): string {
		return $this->text;
	}

	/**
	 * Absolute path of a local image file, empty when unavailable.
	 *
	 * @return string
	 */
	public function image_path(): string {
		return $this->image_path;
	}

	/**
	 * Image URL, empty when unavailable.
	 *
	 * @return string
	 */
	public function image_url(): string {
		return $this->image_url;
	}

	/**
	 * Whether an image (file or URL) is available.
	 *
	 * @return bool
	 */
	public function has_image(): bool {
		return '' !== $this->image_path || '' !== $this->image_url;
	}

	/**
	 * Button label.
	 *
	 * @return string
	 */
	public function button_text(): string {
		return $this->button_text;
	}

	/**
	 * Button link.
	 *
	 * @return string
	 */
	public function button_url(): string {
		return $this->button_url;
	}

	/**
	 * Whether the message has a button.
	 *
	 * @return bool
	 */
	public function has_button(): bool {
		return '' !== $this->button_text && '' !== $this->button_url;
	}
}
