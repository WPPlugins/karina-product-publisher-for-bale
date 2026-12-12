<?php
/**
 * Creates messenger clients for a bot token.
 *
 * @package Balepress
 */

namespace Balepress\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Factory of messenger API clients.
 */
interface MessengerClientFactoryInterface {

	/**
	 * Creates a client that authenticates with the given bot token.
	 *
	 * @param string $token Bot token.
	 * @return MessengerClientInterface
	 */
	public function create( string $token ): MessengerClientInterface;
}
