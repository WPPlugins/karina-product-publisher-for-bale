<?php
/**
 * Composition root: builds the object graph and registers hooks.
 *
 * @package Balepress
 */

namespace Balepress;

use Balepress\Contracts\HookableInterface;
use Balepress\Controllers\Admin\BulkActionController;
use Balepress\Controllers\Admin\ConnectionTestController;
use Balepress\Controllers\Admin\NoticeController;
use Balepress\Controllers\Admin\ProductMetaBoxController;
use Balepress\Controllers\Admin\SettingsController;
use Balepress\Controllers\ProductPublishController;
use Balepress\Core\View;
use Balepress\Repositories\OptionSettingsRepository;
use Balepress\Repositories\ProductMetaRepository;
use Balepress\Repositories\TransientNoticeRepository;
use Balepress\Services\BaleClientFactory;
use Balepress\Services\PreviewDataProvider;
use Balepress\Services\ProductMessageBuilder;
use Balepress\Services\ProductSender;
use Balepress\Services\ResultReporter;
use Balepress\Services\SendQueue;
use Balepress\Services\SettingsSanitizer;
use Balepress\Services\TemplateRenderer;
use Balepress\Services\WcLogger;
use Balepress\Support\LegacyDataGuard;
use Balepress\Support\SendOnSaveRequest;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap (singleton).
 */
final class Plugin {

	/**
	 * Menu slug of the settings page.
	 */
	public const SETTINGS_PAGE = 'balepress';

	/**
	 * The single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Returns the single plugin instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * URL of the settings page.
	 *
	 * @return string
	 */
	public static function settings_url(): string {
		return admin_url( 'admin.php?page=' . self::SETTINGS_PAGE );
	}

	/**
	 * Registers all hooks once WooCommerce is known to be available.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// Keeps the shared settings when the former Balepress plugin is deleted.
		( new LegacyDataGuard() )->register();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'render_missing_woocommerce_notice' ) );
			return;
		}

		foreach ( $this->create_hookables() as $hookable ) {
			$hookable->register();
		}
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 */
	public function render_missing_woocommerce_notice(): void {
		// Only on the Plugins screen, where the admin can act on it.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Karina Product Publisher for Bale requires WooCommerce to be installed and active.', 'karina-product-publisher-for-bale' )
		);
	}

	/**
	 * Builds the services and the components that hook into WordPress.
	 *
	 * @return HookableInterface[]
	 */
	private function create_hookables(): array {
		$settings        = new OptionSettingsRepository();
		$product_state   = new ProductMetaRepository();
		$notices         = new TransientNoticeRepository();
		$client_factory  = new BaleClientFactory();
		$message_builder = new ProductMessageBuilder( new TemplateRenderer() );
		$reporter        = new ResultReporter( $notices );
		$send_request    = new SendOnSaveRequest();
		$sender          = new ProductSender( $settings, $message_builder, $client_factory, $product_state, new WcLogger() );
		$queue           = new SendQueue( $sender, $reporter );

		$hookables = array(
			$queue,
			new ProductPublishController( $settings, $queue, $send_request ),
		);

		if ( is_admin() ) {
			$view      = new View( BALEPRESS_PATH . 'views' );
			$sanitizer = new SettingsSanitizer( $settings );

			$hookables[] = new NoticeController( $notices );
			$hookables[] = new SettingsController( $settings, $sanitizer, $message_builder, new PreviewDataProvider( $message_builder ), $view );
			$hookables[] = new ConnectionTestController( $settings, $sanitizer, $client_factory );
			$hookables[] = new ProductMetaBoxController( $settings, $product_state, $view );
			$hookables[] = new BulkActionController( $settings, $sender, $reporter, $notices );
		}

		return $hookables;
	}
}
