<?php
/**
 * Turns send results into admin notices.
 *
 * @package Balepress
 */

namespace Balepress\Services;

use Balepress\Contracts\NoticeRepositoryInterface;
use Balepress\Models\SendResult;

defined( 'ABSPATH' ) || exit;

/**
 * Summarizes sent, failed and skipped products.
 */
final class ResultReporter {

	/**
	 * Failed products listed one by one; the rest are counted.
	 */
	private const MAX_LISTED_ERRORS = 5;

	/**
	 * Notice storage.
	 *
	 * @var NoticeRepositoryInterface
	 */
	private NoticeRepositoryInterface $notices;

	/**
	 * Constructor.
	 *
	 * @param NoticeRepositoryInterface $notices Notice storage.
	 */
	public function __construct( NoticeRepositoryInterface $notices ) {
		$this->notices = $notices;
	}

	/**
	 * Queues notices for the given results.
	 *
	 * @param SendResult[] $results Send results.
	 * @param int          $skipped Number of products that were not sent at all.
	 */
	public function report( array $results, int $skipped = 0 ): void {
		$sent   = array_filter( $results, static fn( SendResult $result ): bool => $result->is_success() );
		$failed = array_values( array_filter( $results, static fn( SendResult $result ): bool => ! $result->is_success() ) );

		if ( $sent ) {
			$this->notices->add(
				'success',
				sprintf(
					/* translators: %s: number of products. */
					_n( '%s product was sent to the Bale channel.', '%s products were sent to the Bale channel.', count( $sent ), 'karina-product-publisher-for-bale' ),
					number_format_i18n( count( $sent ) )
				)
			);
		}

		foreach ( array_slice( $failed, 0, self::MAX_LISTED_ERRORS ) as $result ) {
			$this->notices->add(
				'error',
				/* translators: 1: product name, 2: error message. */
				sprintf( __( 'Sending "%1$s" to the Bale channel failed: %2$s', 'karina-product-publisher-for-bale' ), $result->title(), $result->error() )
			);
		}

		$not_listed = count( $failed ) - self::MAX_LISTED_ERRORS;
		if ( $not_listed > 0 ) {
			$this->notices->add(
				'error',
				sprintf(
					/* translators: %s: number of products. */
					_n( '%s more product failed to send.', '%s more products failed to send.', $not_listed, 'karina-product-publisher-for-bale' ),
					number_format_i18n( $not_listed )
				)
			);
		}

		if ( $skipped > 0 ) {
			$this->notices->add(
				'warning',
				sprintf(
					/* translators: %s: number of products. */
					_n( '%s product was skipped because it is not published or you cannot edit it.', '%s products were skipped because they are not published or you cannot edit them.', $skipped, 'karina-product-publisher-for-bale' ),
					number_format_i18n( $skipped )
				)
			);
		}
	}
}
