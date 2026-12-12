<?php
/**
 * Creates Bale API clients.
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\MessengerClientFactoryInterface;
use Balepress\Contracts\MessengerClientInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Builds BaleClient instances with the filtered endpoint and timeout.
 */
final class BaleClientFactory implements MessengerClientFactoryInterface {

	/**
	 * Official Bale Bot API endpoint.
	 */
	private const DEFAULT_BASE_URL = 'https://tapi.bale.ai';

	/**
	 * Default HTTP timeout in seconds.
	 */
	private const DEFAULT_TIMEOUT = 30;

	/**
	 * Creates a client for the given bot token.
	 *
	 * @param string $token Bot token.
	 * @return MessengerClientInterface
	 */
	public function create( string $token ): MessengerClientInterface {
		/**
		 * Filters the base URL of the Bale Bot API.
		 *
		 * @param string $base_url Base URL without trailing slash.
		 */
		$base_url = (string) apply_filters( 'balepress_api_base_url', self::DEFAULT_BASE_URL );

		/**
		 * Filters the HTTP timeout (seconds) of Bale API requests.
		 *
		 * @param int $timeout Timeout in seconds.
		 */
		$timeout = (int) apply_filters( 'balepress_request_timeout', self::DEFAULT_TIMEOUT );

		return new BaleClient( $token, $base_url, $timeout );
	}
}
