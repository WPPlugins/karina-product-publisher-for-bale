<?php
/**
 * Product edit screen meta box view.
 *
 * @package Balepress
 *
 * @var \Balepress\Models\Settings $settings
 * @var bool                       $checked
 * @var bool                       $is_published
 * @var int                        $last_sent_at
 * @var string                     $last_error
 * @var string                     $settings_url
 * @var string                     $field_name
 * @var string                     $nonce_field
 * @var string                     $nonce_action
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="balepress-meta-box">
	<?php wp_nonce_field( $nonce_action, $nonce_field ); ?>

	<?php if ( ! $settings->is_active() ) : ?>
		<p class="balepress-meta-box__warning">
			<?php esc_html_e( 'Karina Product Publisher for Bale is disabled or the bot token and channel ID are not set.', 'karina-product-publisher-for-bale' ); ?>
			<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Open settings', 'karina-product-publisher-for-bale' ); ?></a>
		</p>
	<?php endif; ?>

	<p>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $field_name ); ?>" value="1" <?php checked( $checked ); ?> <?php disabled( ! $settings->is_active() ); ?>>
			<?php esc_html_e( 'Send to Bale channel on save', 'karina-product-publisher-for-bale' ); ?>
		</label>
	</p>

	<p class="description">
		<?php
		if ( $is_published ) {
			esc_html_e( 'Tick this box to send the product to the channel again when you update it.', 'karina-product-publisher-for-bale' );
		} elseif ( $settings->send_on_publish() ) {
			esc_html_e( 'This product will be sent automatically when it is published.', 'karina-product-publisher-for-bale' );
		} else {
			esc_html_e( 'Automatic sending on publish is off. Tick this box to send the product when you publish it.', 'karina-product-publisher-for-bale' );
		}
		?>
	</p>

	<?php if ( $last_sent_at > 0 ) : ?>
		<p class="balepress-meta-box__status">
			<?php
			/* translators: %s: date and time. */
			echo esc_html( sprintf( __( 'Last sent: %s', 'karina-product-publisher-for-bale' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last_sent_at ) ) );
			?>
		</p>
	<?php endif; ?>

	<?php if ( '' !== $last_error ) : ?>
		<p class="balepress-meta-box__error">
			<?php
			/* translators: %s: error message. */
			echo esc_html( sprintf( __( 'Last error: %s', 'karina-product-publisher-for-bale' ), $last_error ) );
			?>
		</p>
	<?php endif; ?>
</div>
