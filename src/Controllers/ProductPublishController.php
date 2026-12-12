<?php
/**
 * Queues products for sending when they are published or saved with the checkbox ticked.
 *
 * @package Balepress
 */

namespace Balepress\Controllers;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\SendQueueInterface;
use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Support\SendOnSaveRequest;

defined( 'ABSPATH' ) || exit;

/**
 * Decides when a product goes to the channel.
 */
final class ProductPublishController implements HookableInterface {

	/**
	 * Settings source.
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Products waiting to be sent at the end of the request.
	 *
	 * @var SendQueueInterface
	 */
	private SendQueueInterface $queue;

	/**
	 * Reader of the "send on save" checkbox.
	 *
	 * @var SendOnSaveRequest
	 */
	private SendOnSaveRequest $request;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface $settings Settings source.
	 * @param SendQueueInterface          $queue    Send queue.
	 * @param SendOnSaveRequest           $request  Checkbox reader.
	 */
	public function __construct( SettingsRepositoryInterface $settings, SendQueueInterface $queue, SendOnSaveRequest $request ) {
		$this->settings = $settings;
		$this->queue    = $queue;
		$this->request  = $request;
	}

	/**
	 * Hooks into post status changes and product saves.
	 */
	public function register(): void {
		add_action( 'transition_post_status', array( $this, 'handle_status_transition' ), 10, 3 );
		add_action( 'save_post_product', array( $this, 'handle_product_save' ), 20, 2 );
	}

	/**
	 * First publish (including scheduled products going live): send when
	 * auto-send is enabled or the checkbox was ticked on the edit screen.
	 *
	 * @param string   $new_status New post status.
	 * @param string   $old_status Previous post status.
	 * @param \WP_Post $post       Post object.
	 */
	public function handle_status_transition( $new_status, $old_status, $post ): void {
		if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type ) {
			return;
		}

		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}

		$settings = $this->settings->get();
		if ( ! $settings->is_active() ) {
			return;
		}

		if ( $settings->send_on_publish() || $this->request->is_requested( (int) $post->ID ) ) {
			$this->queue->push( (int) $post->ID );
		}
	}

	/**
	 * Update of a published product: send only when the checkbox was ticked.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function handle_product_save( $post_id, $post ): void {
		$post_id = (int) $post_id;

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
			return;
		}

		if ( $this->request->is_requested( $post_id ) && $this->settings->get()->is_active() ) {
			$this->queue->push( $post_id );
		}
	}
}
