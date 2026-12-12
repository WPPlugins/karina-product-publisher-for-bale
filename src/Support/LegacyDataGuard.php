<?php
/**
 * Keeps the shared settings and product status when the former Balepress plugin is deleted.
 *
 * Balepress (the previous name of this plugin) stores its data under the same option and
 * meta keys, and its uninstall.php deletes them. While this plugin is active, that data is
 * copied right before Balepress uninstalls and written back right after it is deleted.
 *
 * @package Balepress
 */

namespace Balepress\Support;

use Balepress\Contracts\HookableInterface;
use Balepress\Models\Settings;
use Balepress\Repositories\ProductMetaRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Restores shared data deleted by the uninstaller of the former Balepress plugin.
 */
final class LegacyDataGuard implements HookableInterface {

	/**
	 * Basename of the former plugin.
	 */
	public const LEGACY_PLUGIN = 'balepress/balepress.php';

	/**
	 * Saved settings, null when there is nothing to restore.
	 *
	 * @var array|null
	 */
	private $settings = null;

	/**
	 * Saved product meta rows, grouped by meta key.
	 *
	 * @var array<string, array<int, array{post_id: int, value: string}>>
	 */
	private array $meta = array();

	/**
	 * Hooks into the plugin uninstaller.
	 */
	public function register(): void {
		add_action( 'pre_uninstall_plugin', array( $this, 'snapshot' ) );
	}

	/**
	 * Copies the shared data before the former plugin's uninstall.php runs.
	 *
	 * @param string $plugin Basename of the plugin being uninstalled.
	 */
	public function snapshot( $plugin ): void {
		if ( self::LEGACY_PLUGIN !== plugin_basename( (string) $plugin ) ) {
			return;
		}

		$settings       = get_option( Settings::OPTION_NAME, null );
		$this->settings = is_array( $settings ) ? $settings : null;
		$this->meta     = $this->read_meta();

		add_action( 'deleted_option', array( $this, 'restore_settings' ) );
		add_action( 'deleted_post_meta', array( $this, 'restore_meta' ), 10, 3 );
	}

	/**
	 * Writes the settings back after the uninstaller deleted them.
	 *
	 * @param string $option Name of the deleted option.
	 */
	public function restore_settings( $option ): void {
		if ( Settings::OPTION_NAME !== $option || null === $this->settings ) {
			return;
		}

		$settings       = $this->settings;
		$this->settings = null;

		add_option( Settings::OPTION_NAME, $settings );
	}

	/**
	 * Writes the product meta back after the uninstaller deleted a key.
	 *
	 * @param string[] $meta_ids  Deleted meta IDs.
	 * @param int      $object_id Post ID, 0 when the key was deleted for all posts.
	 * @param string   $meta_key  Deleted meta key.
	 */
	public function restore_meta( $meta_ids, $object_id, $meta_key ): void {
		if ( 0 !== (int) $object_id || empty( $this->meta[ $meta_key ] ) ) {
			return;
		}

		$rows = $this->meta[ $meta_key ];
		unset( $this->meta[ $meta_key ] );

		foreach ( $rows as $row ) {
			add_post_meta( $row['post_id'], $meta_key, wp_slash( maybe_unserialize( $row['value'] ) ) );
		}
	}

	/**
	 * Reads every product status row stored by the plugin.
	 *
	 * @return array<string, array<int, array{post_id: int, value: string}>>
	 */
	private function read_meta(): array {
		global $wpdb;

		$keys = array( ProductMetaRepository::META_SENT_AT, ProductMetaRepository::META_MESSAGE_ID, ProductMetaRepository::META_LAST_ERROR );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off read of all rows of three meta keys during an uninstall; no API returns them across posts.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ( %s, %s, %s )",
				$keys[0],
				$keys[1],
				$keys[2]
			),
			ARRAY_A
		);

		$meta = array();
		foreach ( (array) $rows as $row ) {
			$meta[ (string) $row['meta_key'] ][] = array(
				'post_id' => (int) $row['post_id'],
				'value'   => (string) $row['meta_value'],
			);
		}

		return $meta;
	}
}
