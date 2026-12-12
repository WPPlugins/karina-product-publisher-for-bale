<?php
/**
 * AJAX endpoint that verifies the bot token and channel access.
 *
 * @package Balepress
 */

namespace Balepress\Controllers\Admin;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\MessengerClientFactoryInterface;
use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Services\SettingsSanitizer;
use Balepress\Support\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the "Test connection" and "Send test message" buttons.
 */
final class ConnectionTestController implements HookableInterface {

	/**
	 * AJAX action name.
	 */
	public const AJAX_ACTION = 'balepress_test_connection';

	/**
	 * Nonce action of the settings page requests.
	 */
	public const NONCE_ACTION = 'balepress_admin';

	/**
	 * Settings source.
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Input sanitizer.
	 *
	 * @var SettingsSanitizer
	 */
	private SettingsSanitizer $sanitizer;

	/**
	 * API client factory.
	 *
	 * @var MessengerClientFactoryInterface
	 */
	private MessengerClientFactoryInterface $clients;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface     $settings  Settings source.
	 * @param SettingsSanitizer               $sanitizer Input sanitizer.
	 * @param MessengerClientFactoryInterface $clients   API client factory.
	 */
	public function __construct( SettingsRepositoryInterface $settings, SettingsSanitizer $sanitizer, MessengerClientFactoryInterface $clients ) {
		$this->settings  = $settings;
		$this->sanitizer = $sanitizer;
		$this->clients   = $clients;
	}

	/**
	 * Registers the AJAX handler (logged-in users only).
	 */
	public function register(): void {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Checks the token and channel, optionally sends a test message, and replies with JSON.
	 */
	public function handle(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'karina-product-publisher-for-bale' ) ), 403 );
		}

		// Values typed in the form are tested before they are saved; empty fields fall back to saved values.
		$saved     = $this->settings->get();
		$token     = $this->sanitizer->sanitize_token( sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) ) );
		$chat_id   = $this->sanitizer->sanitize_chat_id( sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ) ) );
		$send_test = ! empty( $_POST['send_test'] );
		$token     = '' === $token ? $saved->bot_token() : $token;
		$chat_id   = '' === $chat_id ? $saved->chat_id() : $chat_id;

		if ( '' === $token ) {
			wp_send_json_error( array( 'message' => __( 'Please enter the bot token.', 'karina-product-publisher-for-bale' ) ) );
		}

		$client = $this->clients->create( $token );
		$lines  = array();

		$bot = $client->get_me();
		if ( ! $bot->is_ok() ) {
			/* translators: %s: error message. */
			wp_send_json_error( array( 'message' => sprintf( __( 'The bot token is not valid: %s', 'karina-product-publisher-for-bale' ), $bot->description() ) ) );
		}

		$bot_info = $bot->result();
		/* translators: %s: bot name. */
		$lines[] = sprintf( __( 'Connected to the bot: %s', 'karina-product-publisher-for-bale' ), $this->bot_label( $bot_info ) );

		if ( '' === $chat_id ) {
			$lines[] = __( 'The channel ID is empty, so channel access was not checked.', 'karina-product-publisher-for-bale' );
			wp_send_json_success( array( 'lines' => $lines ) );
		}

		$chat = $client->get_chat( $chat_id );
		if ( ! $chat->is_ok() ) {
			wp_send_json_error(
				array(
					/* translators: 1: channel ID, 2: error message. */
					'message' => sprintf( __( 'The bot cannot access the channel "%1$s": %2$s', 'karina-product-publisher-for-bale' ), $chat_id, $chat->description() ),
					'lines'   => $lines,
				)
			);
		}

		$chat_info = $chat->result();
		/* translators: %s: channel title. */
		$lines[] = sprintf( __( 'Channel found: %s', 'karina-product-publisher-for-bale' ), (string) ( $chat_info['title'] ?? $chat_id ) );

		if ( $send_test ) {
			/* translators: %s: site name. */
			$text    = sprintf( __( '✅ Karina Product Publisher for Bale test message from %s', 'karina-product-publisher-for-bale' ), Text::plain( get_bloginfo( 'name' ) ) );
			$message = $client->send_message( $chat_id, $text );

			if ( ! $message->is_ok() ) {
				wp_send_json_error(
					array(
						/* translators: %s: error message. */
						'message' => sprintf( __( 'Sending the test message failed: %s', 'karina-product-publisher-for-bale' ), $message->description() ),
						'lines'   => $lines,
					)
				);
			}

			$lines[] = __( 'The test message was sent successfully.', 'karina-product-publisher-for-bale' );
		}

		wp_send_json_success( array( 'lines' => $lines ) );
	}

	/**
	 * Display name of the bot, e.g. "Shop bot (@shop_bot)".
	 *
	 * @param array $bot User object returned by getMe.
	 * @return string
	 */
	private function bot_label( array $bot ): string {
		$name = trim( (string) ( $bot['first_name'] ?? '' ) );

		if ( ! empty( $bot['username'] ) ) {
			$name = trim( $name . ' (@' . $bot['username'] . ')' );
		}

		return $name;
	}
}
