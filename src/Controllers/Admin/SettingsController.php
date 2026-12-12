<?php
/**
 * The Karina Product Publisher for Bale settings page.
 *
 * @package Balepress
 */

namespace Balepress\Controllers\Admin;

use Balepress\Contracts\HookableInterface;
use Balepress\Contracts\MessageBuilderInterface;
use Balepress\Contracts\SettingsRepositoryInterface;
use Balepress\Core\View;
use Balepress\Models\Settings;
use Balepress\Plugin;
use Balepress\Services\PreviewDataProvider;
use Balepress\Services\ProductSender;
use Balepress\Services\SettingsSanitizer;
use Balepress\Support\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the setting, the admin menu page and its assets.
 */
final class SettingsController implements HookableInterface {

	/**
	 * Settings API option group.
	 */
	private const OPTION_GROUP = 'balepress_settings_group';

	/**
	 * Capability required to see and save the settings.
	 */
	private const CAPABILITY = 'manage_options';

	/**
	 * Settings source.
	 *
	 * @var SettingsRepositoryInterface
	 */
	private SettingsRepositoryInterface $settings;

	/**
	 * Input sanitizer.
	 *
	 * @var SettingsSanitizer
	 */
	private SettingsSanitizer $sanitizer;

	/**
	 * Message builder (placeholder list).
	 *
	 * @var MessageBuilderInterface
	 */
	private MessageBuilderInterface $builder;

	/**
	 * Live preview data source.
	 *
	 * @var PreviewDataProvider
	 */
	private PreviewDataProvider $preview;

	/**
	 * Template renderer.
	 *
	 * @var View
	 */
	private View $view;

	/**
	 * Hook suffix of the settings page, set when the menu is added.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Preview data, computed once per request.
	 *
	 * @var array|null
	 */
	private $preview_data = null;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepositoryInterface $settings  Settings source.
	 * @param SettingsSanitizer           $sanitizer Input sanitizer.
	 * @param MessageBuilderInterface     $builder   Message builder.
	 * @param PreviewDataProvider         $preview   Preview data source.
	 * @param View                        $view      Template renderer.
	 */
	public function __construct(
		SettingsRepositoryInterface $settings,
		SettingsSanitizer $sanitizer,
		MessageBuilderInterface $builder,
		PreviewDataProvider $preview,
		View $view
	) {
		$this->settings  = $settings;
		$this->sanitizer = $sanitizer;
		$this->builder   = $builder;
		$this->preview   = $preview;
		$this->view      = $view;
	}

	/**
	 * Hooks the menu, setting, assets and plugin action link.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BALEPRESS_FILE ), array( $this, 'add_action_link' ) );
	}

	/**
	 * Adds the settings page under the WooCommerce menu.
	 */
	public function add_page(): void {
		$this->hook_suffix = (string) add_submenu_page(
			'woocommerce',
			__( 'Karina Product Publisher for Bale settings', 'karina-product-publisher-for-bale' ),
			__( 'Product Publisher for Bale', 'karina-product-publisher-for-bale' ),
			self::CAPABILITY,
			Plugin::SETTINGS_PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Registers the option with its sanitize callback (not exposed in the REST API).
	 */
	public function register_setting(): void {
		register_setting(
			self::OPTION_GROUP,
			Settings::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->sanitizer, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Prints the settings page.
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$settings  = $this->settings->get();
		$site_name = Text::plain( get_bloginfo( 'name' ) );

		$this->view->render(
			'admin/settings-page',
			array(
				'settings'         => $settings,
				'status'           => $this->status( $settings ),
				'option_name'      => Settings::OPTION_NAME,
				'option_group'     => self::OPTION_GROUP,
				'placeholders'     => $this->builder->placeholders(),
				'default_template' => Settings::default_template(),
				'preview_source'   => $this->preview_data( $settings )['source'],
				'site_name'        => $site_name,
				'site_initial'     => '' === $site_name ? 'B' : mb_substr( $site_name, 0, 1, 'UTF-8' ),
				'products_url'     => admin_url( 'edit.php?post_type=product' ),
			)
		);
	}

	/**
	 * Loads the settings page CSS and JS (with its data) on that page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_assets( $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		$preview = $this->preview_data( $this->settings->get() );

		wp_enqueue_style( 'balepress-admin', BALEPRESS_URL . 'assets/css/admin.css', array( 'dashicons' ), BALEPRESS_VERSION );
		wp_enqueue_script( 'balepress-admin', BALEPRESS_URL . 'assets/js/admin.js', array(), BALEPRESS_VERSION, true );
		wp_localize_script(
			'balepress-admin',
			'balepressAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'action'       => ConnectionTestController::AJAX_ACTION,
				'nonce'        => wp_create_nonce( ConnectionTestController::NONCE_ACTION ),
				'captionLimit' => ProductSender::caption_limit(),
				'preview'      => array(
					'values' => $preview['values'],
					'image'  => $preview['image'],
				),
				'i18n'         => array(
					'testing'       => __( 'Checking the connection…', 'karina-product-publisher-for-bale' ),
					'sending'       => __( 'Sending the test message…', 'karina-product-publisher-for-bale' ),
					'requestFailed' => __( 'The request failed. Please try again.', 'karina-product-publisher-for-bale' ),
					'confirmReset'  => __( 'Replace the current template with the default template?', 'karina-product-publisher-for-bale' ),
					/* translators: 1: number of characters, 2: caption limit. */
					'characters'    => __( '%1$s / %2$s characters', 'karina-product-publisher-for-bale' ),
					'longCaption'   => __( 'Longer than a photo caption: the text will be sent as a separate message after the photo.', 'karina-product-publisher-for-bale' ),
					'showToken'     => __( 'Show token', 'karina-product-publisher-for-bale' ),
					'hideToken'     => __( 'Hide token', 'karina-product-publisher-for-bale' ),
				),
			)
		);
	}

	/**
	 * Adds a "Settings" link to the plugin row.
	 *
	 * @param string[] $links Plugin action links.
	 * @return string[]
	 */
	public function add_action_link( $links ): array {
		$links = (array) $links;

		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( Plugin::settings_url() ), esc_html__( 'Settings', 'karina-product-publisher-for-bale' ) )
		);

		return $links;
	}

	/**
	 * Status badge shown in the page header.
	 *
	 * @param Settings $settings Current settings.
	 * @return array{key: string, label: string}
	 */
	private function status( Settings $settings ): array {
		if ( ! $settings->is_enabled() ) {
			return array(
				'key'   => 'disabled',
				'label' => __( 'Disabled', 'karina-product-publisher-for-bale' ),
			);
		}

		if ( ! $settings->is_configured() ) {
			return array(
				'key'   => 'pending',
				'label' => __( 'Not configured', 'karina-product-publisher-for-bale' ),
			);
		}

		return array(
			'key'   => 'active',
			'label' => __( 'Active', 'karina-product-publisher-for-bale' ),
		);
	}

	/**
	 * Preview data, loaded once per request.
	 *
	 * @param Settings $settings Current settings.
	 * @return array{source: string, values: array<string, string>, image: string}
	 */
	private function preview_data( Settings $settings ): array {
		if ( null === $this->preview_data ) {
			$this->preview_data = $this->preview->get( $settings );
		}

		return $this->preview_data;
	}
}
