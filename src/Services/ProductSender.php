<?php
/**
 * Sends a product to the configured Bale channel.
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\LoggerInterface;
use Balepress\Contracts\MessageBuilderInterface;
use Balepress\Contracts\MessengerClientFactoryInterface;
use Balepress\Contracts\MessengerClientInterface;
use Balepress\Contracts\ProductSenderInterface;
use Balepress\Contracts\ProductStateRepositoryInterface;
use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Models\ApiResponse;
use Balepress\Models\OutgoingMessage;
use Balepress\Models\SendResult;
use Balepress\Support\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the message of a product and posts it to the channel.
 */
final class ProductSender implements ProductSenderInterface {

	/**
	 * Default longest photo caption (characters).
	 */
	public const CAPTION_LIMIT = 1024;

	/**
	 * Longest text message (characters).
	 */
	private const TEXT_LIMIT = 4096;

	/**
	 * Settings source.
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Message builder.
	 *
	 * @var MessageBuilderInterface
	 */
	private MessageBuilderInterface $builder;

	/**
	 * API client factory.
	 *
	 * @var MessengerClientFactoryInterface
	 */
	private MessengerClientFactoryInterface $clients;

	/**
	 * Product send state.
	 *
	 * @var ProductStateRepositoryInterface
	 */
	private ProductStateRepositoryInterface $state;

	/**
	 * Logger.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface     $settings Settings source.
	 * @param MessageBuilderInterface         $builder  Message builder.
	 * @param MessengerClientFactoryInterface $clients  API client factory.
	 * @param ProductStateRepositoryInterface $state    Product send state.
	 * @param LoggerInterface                 $logger   Logger.
	 */
	public function __construct(
		SettingsRepositoryInterface $settings,
		MessageBuilderInterface $builder,
		MessengerClientFactoryInterface $clients,
		ProductStateRepositoryInterface $state,
		LoggerInterface $logger
	) {
		$this->settings = $settings;
		$this->builder  = $builder;
		$this->clients  = $clients;
		$this->state    = $state;
		$this->logger   = $logger;
	}

	/**
	 * Longest text sent as a photo caption; longer texts follow the photo as a separate message.
	 *
	 * @return int
	 */
	public static function caption_limit(): int {
		/**
		 * Filters the longest text sent as a photo caption.
		 *
		 * @param int $limit Number of characters.
		 */
		return (int) apply_filters( 'balepress_caption_max_length', self::CAPTION_LIMIT );
	}

	/**
	 * Sends one published product and records the outcome.
	 *
	 * @param int $product_id Product ID.
	 * @return SendResult
	 */
	public function send( int $product_id ): SendResult {
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product ) {
			return SendResult::failed( $product_id, '#' . $product_id, __( 'Product not found.', 'karina-product-publisher-for-bale' ) );
		}

		$title    = $product->get_name();
		$settings = $this->settings->get();

		if ( ! $settings->is_active() ) {
			return SendResult::failed( $product_id, $title, __( 'Karina Product Publisher for Bale is disabled or the bot token and channel ID are not set.', 'karina-product-publisher-for-bale' ) );
		}

		if ( 'publish' !== $product->get_status() ) {
			return SendResult::failed( $product_id, $title, __( 'Only published products can be sent.', 'karina-product-publisher-for-bale' ) );
		}

		$message  = $this->builder->build( $product, $settings );
		$response = $this->dispatch( $this->clients->create( $settings->bot_token() ), $settings->chat_id(), $message );

		if ( $response->is_ok() ) {
			$result = $response->result();
			$this->state->mark_sent( $product_id, isset( $result['message_id'] ) ? (string) $result['message_id'] : '' );

			/**
			 * Fires after a product has been sent to the Bale channel.
			 *
			 * @param int   $product_id Product ID.
			 * @param array $result     Message object returned by the API.
			 */
			do_action( 'balepress_product_sent', $product_id, $result );

			return SendResult::sent( $product_id, $title );
		}

		$this->state->mark_failed( $product_id, $response->description() );
		$this->logger->error( sprintf( 'Sending product #%d failed: %s', $product_id, $response->description() ) );

		return SendResult::failed( $product_id, $title, $response->description() );
	}

	/**
	 * Sends the photo with the text as caption. Long texts are sent as a separate message
	 * after the photo, and a failed photo falls back to a text-only message.
	 *
	 * @param MessengerClientInterface $client  API client.
	 * @param string                   $chat_id Channel.
	 * @param OutgoingMessage          $message Message to send.
	 * @return ApiResponse
	 */
	private function dispatch( MessengerClientInterface $client, string $chat_id, OutgoingMessage $message ): ApiResponse {
		$markup = $this->reply_markup( $message );
		$text   = $message->text();

		if ( $message->has_image() ) {
			$fits     = Text::length( $text ) <= self::caption_limit();
			$response = $this->send_photo( $client, $chat_id, $message, $fits ? $text : '', $fits ? $markup : array() );

			if ( $response->is_ok() ) {
				return $fits ? $response : $this->send_text( $client, $chat_id, $text, $markup );
			}

			$this->logger->warning( sprintf( 'Sending the product image failed, falling back to a text message: %s', $response->description() ) );
		}

		return $this->send_text( $client, $chat_id, $text, $markup );
	}

	/**
	 * Uploads the local image, falling back to the image URL.
	 *
	 * @param MessengerClientInterface $client  API client.
	 * @param string                   $chat_id Channel.
	 * @param OutgoingMessage          $message Message with the image.
	 * @param string                   $caption Caption.
	 * @param array                    $markup  Inline keyboard.
	 * @return ApiResponse
	 */
	private function send_photo( MessengerClientInterface $client, string $chat_id, OutgoingMessage $message, string $caption, array $markup ): ApiResponse {
		if ( '' !== $message->image_path() ) {
			$response = $client->send_photo_file( $chat_id, $message->image_path(), $caption, $markup );

			if ( $response->is_ok() || '' === $message->image_url() ) {
				return $response;
			}
		}

		return $client->send_photo( $chat_id, $message->image_url(), $caption, $markup );
	}

	/**
	 * Sends a text message, retrying without the button when the API rejects it.
	 *
	 * @param MessengerClientInterface $client  API client.
	 * @param string                   $chat_id Channel.
	 * @param string                   $text    Message text.
	 * @param array                    $markup  Inline keyboard.
	 * @return ApiResponse
	 */
	private function send_text( MessengerClientInterface $client, string $chat_id, string $text, array $markup ): ApiResponse {
		$text     = Text::truncate( $text, self::TEXT_LIMIT );
		$response = $client->send_message( $chat_id, $text, $markup );

		// The API rejects buttons with URLs it cannot use (e.g. localhost); retry without them.
		if ( ! $response->is_ok() && $markup && 400 === $response->error_code() ) {
			$this->logger->warning( sprintf( 'Sending with the product button failed, retrying without it: %s', $response->description() ) );
			$response = $client->send_message( $chat_id, $text );
		}

		return $response;
	}

	/**
	 * Inline keyboard with the product page button.
	 *
	 * @param OutgoingMessage $message Message.
	 * @return array Empty when the message has no button.
	 */
	private function reply_markup( OutgoingMessage $message ): array {
		if ( ! $message->has_button() ) {
			return array();
		}

		return array(
			'inline_keyboard' => array(
				array(
					array(
						'text' => $message->button_text(),
						'url'  => $message->button_url(),
					),
				),
			),
		);
	}
}
