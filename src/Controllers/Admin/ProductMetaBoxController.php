<?php
/**
 * "Bale channel" meta box on the product edit screen.
 *
 * @package Balepress
 */

namespace Balepress\Controllers\Admin;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\ProductStateRepositoryInterface;
use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Core\View;
use Balepress\Plugin;
use Balepress\Support\SendOnSaveRequest;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the meta box with the "send on save" checkbox and the send status.
 */
final class ProductMetaBoxController implements HookableInterface {

	/**
	 * Settings source.
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Product send state.
	 *
	 * @var ProductStateRepositoryInterface
	 */
	private ProductStateRepositoryInterface $state;

	/**
	 * Template renderer.
	 *
	 * @var View
	 */
	private View $view;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface     $settings Settings source.
	 * @param ProductStateRepositoryInterface $state    Product send state.
	 * @param View                            $view     Template renderer.
	 */
	public function __construct( SettingsRepositoryInterface $settings, ProductStateRepositoryInterface $state, View $view ) {
		$this->settings = $settings;
		$this->state    = $state;
		$this->view     = $view;
	}

	/**
	 * Hooks the meta box and its stylesheet.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes_product', array( $this, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Registers the meta box in the side column.
	 */
	public function add_meta_box(): void {
		add_meta_box(
			'balepress-product',
			__( 'Bale channel', 'karina-product-publisher-for-bale' ),
			array( $this, 'render' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Prints the meta box.
	 *
	 * @param \WP_Post $post Product being edited.
	 */
	public function render( $post ): void {
		$settings = $this->settings->get();

		$this->view->render(
			'admin/meta-box',
			array(
				'settings'     => $settings,
				// The checkbox state is never stored per product: it always starts from the settings page default.
				'checked'      => $settings->update_checkbox_default(),
				'is_published' => 'publish' === $post->post_status,
				'last_sent_at' => $this->state->last_sent_at( (int) $post->ID ),
				'last_error'   => $this->state->last_error( (int) $post->ID ),
				'settings_url' => Plugin::settings_url(),
				'field_name'   => SendOnSaveRequest::FIELD,
				'nonce_field'  => SendOnSaveRequest::NONCE_FIELD,
				'nonce_action' => SendOnSaveRequest::NONCE_ACTION,
			)
		);
	}

	/**
	 * Loads the admin stylesheet on the product edit screen only.
	 */
	public function enqueue_assets(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && 'post' === $screen->base && 'product' === $screen->post_type ) {
			wp_enqueue_style( 'balepress-admin', BALEPRESS_URL . 'assets/css/admin.css', array(), BALEPRESS_VERSION );
		}
	}
}
