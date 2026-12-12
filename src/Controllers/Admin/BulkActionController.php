<?php
/**
 * "Send to Bale channel" bulk action on the products list.
 *
 * @package Balepress
 */

namespace Balepress\Controllers\Admin;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\NoticeRepositoryInterface;
use Balepress\Contracts\ProductSenderInterface;
use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Services\ResultReporter;

defined( 'ABSPATH' ) || exit;

/**
 * Adds and handles the bulk action.
 */
final class BulkActionController implements HookableInterface {

	/**
	 * Bulk action name.
	 */
	public const ACTION = 'balepress_send';

	/**
	 * Pause between two messages (milliseconds) to stay under the API rate limit.
	 */
	private const DELAY_MS = 300;

	/**
	 * Settings source.
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Product sender.
	 *
	 * @var ProductSenderInterface
	 */
	private ProductSenderInterface $sender;

	/**
	 * Turns results into notices.
	 *
	 * @var ResultReporter
	 */
	private ResultReporter $reporter;

	/**
	 * Admin notice storage.
	 *
	 * @var NoticeRepositoryInterface
	 */
	private NoticeRepositoryInterface $notices;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface $settings Settings source.
	 * @param ProductSenderInterface      $sender   Product sender.
	 * @param ResultReporter              $reporter Result reporter.
	 * @param NoticeRepositoryInterface   $notices  Notice storage.
	 */
	public function __construct( SettingsRepositoryInterface $settings, ProductSenderInterface $sender, ResultReporter $reporter, NoticeRepositoryInterface $notices ) {
		$this->settings = $settings;
		$this->sender   = $sender;
		$this->reporter = $reporter;
		$this->notices  = $notices;
	}

	/**
	 * Hooks into the products list bulk actions.
	 */
	public function register(): void {
		add_filter( 'bulk_actions-edit-product', array( $this, 'add_action' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle' ), 10, 3 );
	}

	/**
	 * Adds the action for users who can edit products.
	 *
	 * @param array<string, string> $actions Bulk actions.
	 * @return array<string, string>
	 */
	public function add_action( $actions ): array {
		$actions = (array) $actions;

		if ( $this->can_edit_products() ) {
			$actions[ self::ACTION ] = __( 'Send to Bale channel', 'karina-product-publisher-for-bale' );
		}

		return $actions;
	}

	/**
	 * Sends the selected published products the current user may edit.
	 *
	 * @param string $redirect_to URL to redirect to.
	 * @param string $action      Selected bulk action.
	 * @param int[]  $post_ids    Selected products.
	 * @return string
	 */
	public function handle( $redirect_to, $action, $post_ids ): string {
		if ( self::ACTION !== $action ) {
			return (string) $redirect_to;
		}

		// WordPress verifies this nonce before the filter runs; checked again in case another caller fires it.
		check_admin_referer( 'bulk-posts' );

		if ( ! $this->can_edit_products() ) {
			return (string) $redirect_to;
		}

		if ( ! $this->settings->get()->is_active() ) {
			$this->notices->add( 'error', __( 'Karina Product Publisher for Bale is disabled or the bot token and channel ID are not set.', 'karina-product-publisher-for-bale' ) );
			return (string) $redirect_to;
		}

		if ( function_exists( 'wc_set_time_limit' ) ) {
			wc_set_time_limit( 0 );
		}

		/**
		 * Filters the pause between two products sent in bulk.
		 *
		 * @param int $delay Milliseconds.
		 */
		$delay   = max( 0, (int) apply_filters( 'balepress_bulk_delay_ms', self::DELAY_MS ) );
		$results = array();
		$skipped = 0;

		foreach ( array_map( 'intval', (array) $post_ids ) as $product_id ) {
			if ( ! current_user_can( 'edit_post', $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
				++$skipped;
				continue;
			}

			if ( $results && $delay > 0 ) {
				usleep( $delay * 1000 );
			}

			$results[] = $this->sender->send( $product_id );
		}

		$this->reporter->report( $results, $skipped );

		return (string) $redirect_to;
	}

	/**
	 * Whether the current user can edit products (the WooCommerce "edit_products" capability).
	 *
	 * @return bool
	 */
	private function can_edit_products(): bool {
		$type = get_post_type_object( 'product' );

		return $type instanceof \WP_Post_Type && current_user_can( $type->cap->edit_posts );
	}
}
