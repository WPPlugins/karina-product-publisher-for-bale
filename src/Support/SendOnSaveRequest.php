<?php
/**
 * Reads the "send to Bale channel on save" checkbox of the product edit form.
 *
 * @package Balepress
 */

namespace Balepress\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Verified access to the meta box checkbox.
 */
final class SendOnSaveRequest {

	/**
	 * Checkbox field name.
	 */
	public const FIELD = 'balepress_send_on_save';

	/**
	 * Nonce field name.
	 */
	public const NONCE_FIELD = 'balepress_meta_box_nonce';

	/**
	 * Nonce action.
	 */
	public const NONCE_ACTION = 'balepress_meta_box';

	/**
	 * Whether the current request is the edit form of the product with the checkbox ticked,
	 * with a valid nonce, submitted by a user who can edit the product.
	 *
	 * @param int $product_id Product being saved.
	 * @return bool
	 */
	public function is_requested( int $product_id ): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified below.
		if ( ! isset( $_POST[ self::NONCE_FIELD ], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== $product_id ) {
			return false;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) );
		// phpcs:enable

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $product_id ) ) {
			return false;
		}

		return ! empty( $_POST[ self::FIELD ] );
	}
}
