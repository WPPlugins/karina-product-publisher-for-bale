<?php
/**
 * Displays notices stored by earlier requests (redirects, bulk actions, background sends).
 *
 * @package Balepress
 */

namespace Balepress\Controllers\Admin;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\NoticeRepositoryInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Prints queued notices on the next admin page.
 */
final class NoticeController implements HookableInterface {

	/**
	 * Allowed notice types.
	 */
	private const TYPES = array( 'success', 'error', 'warning', 'info' );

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
	 * Hooks into admin_notices.
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Prints and clears the notices of the current user.
	 */
	public function render(): void {
		foreach ( $this->notices->pull() as $notice ) {
			$type = in_array( $notice['type'] ?? '', self::TYPES, true ) ? $notice['type'] : 'info';

			printf(
				'<div class="notice notice-%1$s is-dismissible"><p><strong>%2$s</strong> %3$s</p></div>',
				esc_attr( $type ),
				esc_html__( 'Karina Product Publisher for Bale:', 'karina-product-publisher-for-bale' ),
				esc_html( (string) ( $notice['message'] ?? '' ) )
			);
		}
	}
}
