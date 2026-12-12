<?php
/**
 * Low level messenger Bot API client.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

use Balepress\Models\ApiResponse;

defined( 'ABSPATH' ) || exit;

/**
 * Bot API calls used by the plugin.
 */
interface MessengerClientInterface {

	/**
	 * Returns the bot account (validates the token).
	 *
	 * @return ApiResponse
	 */
	public function get_me(): ApiResponse;

	/**
	 * Returns a chat the bot can access.
	 *
	 * @param string $chat_id Channel username or numeric ID.
	 * @return ApiResponse
	 */
	public function get_chat( string $chat_id ): ApiResponse;

	/**
	 * Sends a text message.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $text         Message text.
	 * @param array  $reply_markup Optional inline keyboard.
	 * @return ApiResponse
	 */
	public function send_message( string $chat_id, string $text, array $reply_markup = array() ): ApiResponse;

	/**
	 * Sends a photo by URL or file_id.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $photo        Photo URL or file_id.
	 * @param string $caption      Optional caption.
	 * @param array  $reply_markup Optional inline keyboard.
	 * @return ApiResponse
	 */
	public function send_photo( string $chat_id, string $photo, string $caption = '', array $reply_markup = array() ): ApiResponse;

	/**
	 * Sends a photo by uploading a local file.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $file_path    Absolute path of an image in the uploads directory.
	 * @param string $caption      Optional caption.
	 * @param array  $reply_markup Optional inline keyboard.
	 * @return ApiResponse
	 */
	public function send_photo_file( string $chat_id, string $file_path, string $caption = '', array $reply_markup = array() ): ApiResponse;
}
