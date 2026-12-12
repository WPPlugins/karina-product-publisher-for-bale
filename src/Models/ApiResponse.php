<?php
/**
 * Normalized response of a Bot API call.
 *
 * @package Balepress
 */

namespace Balepress\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Success flag, result and error details of one API call.
 */
final class ApiResponse {

	/**
	 * Whether the call succeeded.
	 *
	 * @var bool
	 */
	private bool $ok;

	/**
	 * The "result" field of a successful call.
	 *
	 * @var array
	 */
	private array $result;

	/**
	 * Error description (bot token masked).
	 *
	 * @var string
	 */
	private string $description;

	/**
	 * API or HTTP error code.
	 *
	 * @var int
	 */
	private int $error_code;

	/**
	 * Seconds to wait when rate limited.
	 *
	 * @var int
	 */
	private int $retry_after;

	/**
	 * Constructor; use success() or failure().
	 *
	 * @param bool   $ok          Whether the call succeeded.
	 * @param array  $result      Result data.
	 * @param string $description Error description.
	 * @param int    $error_code  Error code.
	 * @param int    $retry_after Seconds to wait before a retry.
	 */
	private function __construct( bool $ok, array $result, string $description, int $error_code, int $retry_after ) {
		$this->ok          = $ok;
		$this->result      = $result;
		$this->description = $description;
		$this->error_code  = $error_code;
		$this->retry_after = $retry_after;
	}

	/**
	 * Creates a successful response.
	 *
	 * @param mixed $result The "result" field of the API response.
	 * @return self
	 */
	public static function success( $result ): self {
		return new self( true, is_array( $result ) ? $result : array( 'value' => $result ), '', 0, 0 );
	}

	/**
	 * Creates a failed response.
	 *
	 * @param string $description Error description.
	 * @param int    $error_code  Error code.
	 * @param int    $retry_after Seconds to wait before a retry.
	 * @return self
	 */
	public static function failure( string $description, int $error_code = 0, int $retry_after = 0 ): self {
		return new self( false, array(), $description, $error_code, $retry_after );
	}

	/**
	 * Whether the call succeeded.
	 *
	 * @return bool
	 */
	public function is_ok(): bool {
		return $this->ok;
	}

	/**
	 * Result data of a successful call.
	 *
	 * @return array
	 */
	public function result(): array {
		return $this->result;
	}

	/**
	 * Error description, empty on success.
	 *
	 * @return string
	 */
	public function description(): string {
		return $this->description;
	}

	/**
	 * API or HTTP error code, 0 on success.
	 *
	 * @return int
	 */
	public function error_code(): int {
		return $this->error_code;
	}

	/**
	 * Seconds to wait before retrying when rate limited.
	 *
	 * @return int
	 */
	public function retry_after(): int {
		return $this->retry_after;
	}
}
