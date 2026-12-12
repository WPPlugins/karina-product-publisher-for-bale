<?php
/**
 * HTTP client for the Bale Bot API (https://docs.bale.ai).
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\MessengerClientInterface;
use Balepress\Models\ApiResponse;
use Balepress\Support\LocalImage;

defined( 'ABSPATH' ) || exit;

/**
 * Calls the Bale Bot API with the WordPress HTTP API.
 */
final class BaleClient implements MessengerClientInterface {

	/**
	 * Longest rate limit wait (seconds) honoured with an automatic retry.
	 */
	private const MAX_RETRY_WAIT = 5;

	/**
	 * Bot token. Only used in the request URL; masked in every error message.
	 *
	 * @var string
	 */
	private string $token;

	/**
	 * API base URL without trailing slash.
	 *
	 * @var string
	 */
	private string $base_url;

	/**
	 * HTTP timeout in seconds.
	 *
	 * @var int
	 */
	private int $timeout;

	/**
	 * Constructor.
	 *
	 * @param string $token    Bot token.
	 * @param string $base_url API base URL.
	 * @param int    $timeout  HTTP timeout in seconds.
	 */
	public function __construct( string $token, string $base_url, int $timeout ) {
		$this->token    = $token;
		$this->base_url = untrailingslashit( $base_url );
		$this->timeout  = $timeout;
	}

	/**
	 * Returns the bot account (validates the token).
	 *
	 * @return ApiResponse
	 */
	public function get_me(): ApiResponse {
		return $this->call( 'getMe' );
	}

	/**
	 * Returns a chat the bot can access.
	 *
	 * @param string $chat_id Channel username or numeric ID.
	 * @return ApiResponse
	 */
	public function get_chat( string $chat_id ): ApiResponse {
		return $this->call( 'getChat', array( 'chat_id' => $chat_id ) );
	}

	/**
	 * Sends a text message.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $text         Message text.
	 * @param array  $reply_markup Optional inline keyboard.
	 * @return ApiResponse
	 */
	public function send_message( string $chat_id, string $text, array $reply_markup = array() ): ApiResponse {
		$params = array(
			'chat_id' => $chat_id,
			'text'    => $text,
		);

		if ( $reply_markup ) {
			$params['reply_markup'] = $reply_markup;
		}

		return $this->call( 'sendMessage', $params );
	}

	/**
	 * Sends a photo by URL or file_id.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $photo        Photo URL or file_id.
	 * @param string $caption      Optional caption.
	 * @param array  $reply_markup Optional inline keyboard.
	 * @return ApiResponse
	 */
	public function send_photo( string $chat_id, string $photo, string $caption = '', array $reply_markup = array() ): ApiResponse {
		return $this->call( 'sendPhoto', $this->photo_params( $chat_id, $caption, $reply_markup ) + array( 'photo' => $photo ) );
	}

	/**
	 * Sends a photo by uploading a local image from the uploads directory.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $file_path    Absolute path of the image.
	 * @param string $caption      Optional caption.
	 * @param array  $reply_markup Optional inline keyboard.
	 * @return ApiResponse
	 */
	public function send_photo_file( string $chat_id, string $file_path, string $caption = '', array $reply_markup = array() ): ApiResponse {
		if ( ! LocalImage::is_allowed( $file_path ) ) {
			return ApiResponse::failure( __( 'The image file is not readable.', 'karina-product-publisher-for-bale' ) );
		}

		return $this->call( 'sendPhoto', $this->photo_params( $chat_id, $caption, $reply_markup ), array( 'photo' => $file_path ) );
	}

	/**
	 * Common sendPhoto parameters.
	 *
	 * @param string $chat_id      Channel username or numeric ID.
	 * @param string $caption      Caption, omitted when empty.
	 * @param array  $reply_markup Inline keyboard, omitted when empty.
	 * @return array
	 */
	private function photo_params( string $chat_id, string $caption, array $reply_markup ): array {
		$params = array( 'chat_id' => $chat_id );

		if ( '' !== $caption ) {
			$params['caption'] = $caption;
		}

		if ( $reply_markup ) {
			$params['reply_markup'] = $reply_markup;
		}

		return $params;
	}

	/**
	 * Performs an API call and retries once when the API asks for a short wait.
	 *
	 * @param string $method API method name.
	 * @param array  $params Request parameters.
	 * @param array  $files  Field name => local file path to upload.
	 * @return ApiResponse
	 */
	private function call( string $method, array $params = array(), array $files = array() ): ApiResponse {
		$response = $this->request( $method, $params, $files );

		if ( ! $response->is_ok() && 429 === $response->error_code() && $response->retry_after() > 0 && $response->retry_after() <= self::MAX_RETRY_WAIT ) {
			sleep( $response->retry_after() );
			$response = $this->request( $method, $params, $files );
		}

		return $response;
	}

	/**
	 * Sends one HTTP request: JSON body, or multipart when files are uploaded.
	 *
	 * @param string $method API method name.
	 * @param array  $params Request parameters.
	 * @param array  $files  Field name => local file path to upload.
	 * @return ApiResponse
	 */
	private function request( string $method, array $params, array $files ): ApiResponse {
		$args = array(
			'timeout' => $this->timeout,
			'headers' => array( 'Accept' => 'application/json' ),
		);

		if ( $files ) {
			$boundary                        = 'balepress' . wp_generate_password( 24, false );
			$args['headers']['Content-Type'] = 'multipart/form-data; boundary=' . $boundary;
			$args['body']                    = $this->multipart_body( $params, $files, $boundary );
		} else {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = (string) wp_json_encode( $params ? $params : new \stdClass() );
		}

		return $this->parse( wp_remote_post( $this->base_url . '/bot' . $this->token . '/' . $method, $args ) );
	}

	/**
	 * Builds a multipart/form-data body.
	 *
	 * @param array  $params   Form fields; arrays are JSON encoded.
	 * @param array  $files    Field name => image path, checked with LocalImage::is_allowed().
	 * @param string $boundary Multipart boundary.
	 * @return string
	 */
	private function multipart_body( array $params, array $files, string $boundary ): string {
		$eol  = "\r\n";
		$body = '';

		foreach ( $params as $name => $value ) {
			if ( is_array( $value ) ) {
				$value = (string) wp_json_encode( $value );
			}

			$body .= '--' . $boundary . $eol
				. 'Content-Disposition: form-data; name="' . $name . '"' . $eol . $eol
				. $value . $eol;
		}

		foreach ( $files as $name => $path ) {
			if ( ! LocalImage::is_allowed( $path ) ) {
				continue;
			}

			$type = wp_check_filetype( $path );

			$body .= '--' . $boundary . $eol
				. 'Content-Disposition: form-data; name="' . $name . '"; filename="' . $name . '.' . $type['ext'] . '"' . $eol
				. 'Content-Type: ' . $type['type'] . $eol . $eol
				. file_get_contents( $path ) . $eol; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local image inside the uploads directory, never a URL.
		}

		return $body . '--' . $boundary . '--' . $eol;
	}

	/**
	 * Converts the HTTP response into an ApiResponse.
	 *
	 * @param array|\WP_Error $raw Result of wp_remote_post().
	 * @return ApiResponse
	 */
	private function parse( $raw ): ApiResponse {
		if ( is_wp_error( $raw ) ) {
			return ApiResponse::failure( $this->mask_token( $raw->get_error_message() ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $raw );
		$data   = json_decode( wp_remote_retrieve_body( $raw ), true );

		if ( ! is_array( $data ) ) {
			/* translators: %d: HTTP status code. */
			return ApiResponse::failure( sprintf( __( 'Unexpected response from Bale (HTTP %d).', 'karina-product-publisher-for-bale' ), $status ), $status );
		}

		if ( ! empty( $data['ok'] ) ) {
			return ApiResponse::success( $data['result'] ?? array() );
		}

		$description = isset( $data['description'] )
			? (string) $data['description']
			/* translators: %d: HTTP status code. */
			: sprintf( __( 'Unknown error (HTTP %d).', 'karina-product-publisher-for-bale' ), $status );

		return ApiResponse::failure(
			$this->mask_token( $description ),
			isset( $data['error_code'] ) ? (int) $data['error_code'] : $status,
			isset( $data['parameters']['retry_after'] ) ? (int) $data['parameters']['retry_after'] : 0
		);
	}

	/**
	 * Replaces the bot token in a text, so it never reaches notices, meta or logs.
	 *
	 * @param string $text Text that may contain the request URL.
	 * @return string
	 */
	private function mask_token( string $text ): string {
		return '' === $this->token ? $text : str_replace( $this->token, '***', $text );
	}
}
