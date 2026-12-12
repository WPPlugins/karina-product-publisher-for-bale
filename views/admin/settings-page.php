<?php
/**
 * Settings page view.
 *
 * @package Balepress
 *
 * @var \Balepress\Models\Settings $settings
 * @var array{key: string, label: string} $status
 * @var string                     $option_name
 * @var string                     $option_group
 * @var array<string, string>      $placeholders
 * @var string                     $default_template
 * @var string                     $preview_source
 * @var string                     $site_name
 * @var string                     $site_initial
 * @var string                     $products_url
 */

defined( 'ABSPATH' ) || exit;

$balepress_field = static function ( string $key ) use ( $option_name ): string {
	return $option_name . '[' . $key . ']';
};

$balepress_switch = static function ( string $key, bool $checked, string $label, string $help = '' ) use ( $balepress_field ): void {
	$id = 'balepress-' . str_replace( '_', '-', $key );
	?>
	<div class="bp-row">
		<div class="bp-row__text">
			<label class="bp-row__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( '' !== $help ) : ?>
				<p class="bp-help"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</div>
		<span class="bp-switch">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $balepress_field( $key ) ); ?>" value="1" <?php checked( $checked ); ?>>
			<span class="bp-switch__track" aria-hidden="true"></span>
		</span>
	</div>
	<?php
};

$balepress_has_token = '' !== $settings->bot_token();
$balepress_has_chat  = '' !== $settings->chat_id();
?>
<div class="wrap balepress-wrap">
	<header class="bp-hero">
		<div class="bp-hero__brand">
			<span class="bp-hero__logo" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg>
			</span>
			<div>
				<h1 class="bp-hero__title"><?php esc_html_e( 'Karina Product Publisher for Bale', 'karina-product-publisher-for-bale' ); ?></h1>
				<p class="bp-hero__subtitle"><?php esc_html_e( 'Send your WooCommerce products to a Bale messenger channel.', 'karina-product-publisher-for-bale' ); ?></p>
			</div>
		</div>
		<div class="bp-hero__meta">
			<span class="bp-status bp-status--<?php echo esc_attr( $status['key'] ); ?>">
				<span class="bp-status__dot" aria-hidden="true"></span>
				<?php echo esc_html( $status['label'] ); ?>
			</span>
			<span class="bp-version">v<?php echo esc_html( BALEPRESS_VERSION ); ?></span>
		</div>
	</header>

	<hr class="wp-header-end">
	<?php settings_errors(); ?>

	<form method="post" action="options.php" class="bp-form" id="balepress-form">
		<?php settings_fields( $option_group ); ?>

		<div class="bp-layout">
			<div class="bp-main">

				<section class="bp-card">
					<header class="bp-card__header">
						<span class="bp-card__icon dashicons dashicons-admin-links" aria-hidden="true"></span>
						<div>
							<h2 class="bp-card__title"><?php esc_html_e( 'Channel connection', 'karina-product-publisher-for-bale' ); ?></h2>
							<p class="bp-card__subtitle"><?php esc_html_e( 'Connect your Bale bot to the channel.', 'karina-product-publisher-for-bale' ); ?></p>
						</div>
					</header>
					<div class="bp-card__body">
						<?php $balepress_switch( 'enabled', $settings->is_enabled(), __( 'Enable sending products to Bale', 'karina-product-publisher-for-bale' ), __( 'Turn off to pause all sending without losing your settings.', 'karina-product-publisher-for-bale' ) ); ?>

						<div class="bp-field">
							<label class="bp-label" for="balepress-bot-token">
								<?php esc_html_e( 'Bot token', 'karina-product-publisher-for-bale' ); ?>
								<?php if ( $balepress_has_token ) : ?>
									<span class="bp-badge"><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Saved', 'karina-product-publisher-for-bale' ); ?></span>
								<?php endif; ?>
							</label>
							<div class="bp-input-group">
								<input type="password" id="balepress-bot-token" class="bp-input bp-ltr" name="<?php echo esc_attr( $balepress_field( 'bot_token' ) ); ?>" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php echo esc_attr( $balepress_has_token ? '••••••••••••••••••••' : '123456789:AbCdEfGh...' ); ?>">
								<button type="button" class="bp-icon-button" id="balepress-toggle-token" aria-pressed="false">
									<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
									<span class="screen-reader-text"><?php esc_html_e( 'Show token', 'karina-product-publisher-for-bale' ); ?></span>
								</button>
							</div>
							<p class="bp-help">
								<?php esc_html_e( 'Create a bot with @botfather in Bale and paste its token here.', 'karina-product-publisher-for-bale' ); ?>
								<?php if ( $balepress_has_token ) : ?>
									<?php esc_html_e( 'A token is saved. Leave the field empty to keep it.', 'karina-product-publisher-for-bale' ); ?>
								<?php endif; ?>
							</p>
						</div>

						<div class="bp-field">
							<label class="bp-label" for="balepress-chat-id"><?php esc_html_e( 'Channel ID', 'karina-product-publisher-for-bale' ); ?></label>
							<div class="bp-input-group">
								<span class="bp-input-group__addon" aria-hidden="true"><span class="dashicons dashicons-megaphone"></span></span>
								<input type="text" id="balepress-chat-id" class="bp-input bp-ltr" name="<?php echo esc_attr( $balepress_field( 'chat_id' ) ); ?>" value="<?php echo esc_attr( $settings->chat_id() ); ?>" spellcheck="false" placeholder="@my_channel">
							</div>
							<p class="bp-help"><?php esc_html_e( 'Channel username such as @my_channel, or its numeric ID. The bot must be an admin of the channel.', 'karina-product-publisher-for-bale' ); ?></p>
						</div>

						<div class="bp-test">
							<div class="bp-test__actions">
								<button type="button" class="button bp-button" id="balepress-test-connection">
									<span class="dashicons dashicons-update" aria-hidden="true"></span>
									<?php esc_html_e( 'Test connection', 'karina-product-publisher-for-bale' ); ?>
								</button>
								<button type="button" class="button bp-button" id="balepress-send-test">
									<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
									<?php esc_html_e( 'Send test message', 'karina-product-publisher-for-bale' ); ?>
								</button>
							</div>
							<p class="bp-help"><?php esc_html_e( 'Uses the values typed above, even before saving.', 'karina-product-publisher-for-bale' ); ?></p>
							<div id="balepress-test-result" class="bp-test-result" aria-live="polite"></div>
						</div>
					</div>
				</section>

				<section class="bp-card">
					<header class="bp-card__header">
						<span class="bp-card__icon dashicons dashicons-share-alt2" aria-hidden="true"></span>
						<div>
							<h2 class="bp-card__title"><?php esc_html_e( 'Sending', 'karina-product-publisher-for-bale' ); ?></h2>
							<p class="bp-card__subtitle"><?php esc_html_e( 'Choose when products are sent to the channel.', 'karina-product-publisher-for-bale' ); ?></p>
						</div>
					</header>
					<div class="bp-card__body">
						<?php
						$balepress_switch( 'send_on_publish', $settings->send_on_publish(), __( 'Send products automatically when they are published', 'karina-product-publisher-for-bale' ), __( 'Also applies to scheduled products when they go live.', 'karina-product-publisher-for-bale' ) );
						$balepress_switch( 'update_checkbox_default', $settings->update_checkbox_default(), __( 'Tick "Send to Bale channel on save" by default on the product edit screen', 'karina-product-publisher-for-bale' ), __( 'Every product edit screen has this checkbox in the "Bale channel" box. When it is ticked, updating a published product sends it to the channel again.', 'karina-product-publisher-for-bale' ) );
						?>
					</div>
				</section>

				<section class="bp-card">
					<header class="bp-card__header">
						<span class="bp-card__icon dashicons dashicons-format-chat" aria-hidden="true"></span>
						<div>
							<h2 class="bp-card__title"><?php esc_html_e( 'Message', 'karina-product-publisher-for-bale' ); ?></h2>
							<p class="bp-card__subtitle"><?php esc_html_e( 'Design the post that appears in the channel.', 'karina-product-publisher-for-bale' ); ?></p>
						</div>
					</header>
					<div class="bp-card__body">
						<div class="bp-field">
							<div class="bp-field__head">
								<label class="bp-label" for="balepress-template"><?php esc_html_e( 'Message template', 'karina-product-publisher-for-bale' ); ?></label>
								<button type="button" class="bp-link-button" id="balepress-reset-template" data-default="<?php echo esc_attr( $default_template ); ?>">
									<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
									<?php esc_html_e( 'Restore the default template', 'karina-product-publisher-for-bale' ); ?>
								</button>
							</div>
							<textarea id="balepress-template" class="bp-textarea" name="<?php echo esc_attr( $balepress_field( 'template' ) ); ?>" rows="12" dir="auto"><?php echo esc_textarea( $settings->template() ); ?></textarea>
							<div class="bp-counter" id="balepress-counter" aria-live="polite"></div>
						</div>

						<div class="bp-field">
							<span class="bp-label"><?php esc_html_e( 'Placeholders', 'karina-product-publisher-for-bale' ); ?></span>
							<p class="bp-help"><?php esc_html_e( 'Click a placeholder to insert it. Lines whose placeholders are all empty are removed. Bale supports Markdown: *bold*, _italic_ and [text](link).', 'karina-product-publisher-for-bale' ); ?></p>
							<div class="bp-chips">
								<?php foreach ( $placeholders as $balepress_name => $balepress_label ) : ?>
									<button type="button" class="bp-chip" data-placeholder="<?php echo esc_attr( '{' . $balepress_name . '}' ); ?>" title="<?php echo esc_attr( '{' . $balepress_name . '}' ); ?>">
										<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
										<?php echo esc_html( $balepress_label ); ?>
									</button>
								<?php endforeach; ?>
							</div>
						</div>

						<?php $balepress_switch( 'include_image', $settings->include_image(), __( 'Send the product image with the message', 'karina-product-publisher-for-bale' ), __( 'The featured image is uploaded together with the text.', 'karina-product-publisher-for-bale' ) ); ?>
						<?php $balepress_switch( 'include_button', $settings->include_button(), __( 'Add a button that opens the product page', 'karina-product-publisher-for-bale' ) ); ?>

						<div class="bp-field bp-field--nested" id="balepress-button-text-field">
							<label class="bp-label" for="balepress-button-text"><?php esc_html_e( 'Button label', 'karina-product-publisher-for-bale' ); ?></label>
							<input type="text" id="balepress-button-text" class="bp-input" name="<?php echo esc_attr( $balepress_field( 'button_text' ) ); ?>" value="<?php echo esc_attr( $settings->button_text() ); ?>">
						</div>

						<?php $balepress_switch( 'persian_digits', $settings->use_persian_digits(), __( 'Show prices with Persian digits (۰۱۲۳۴۵۶۷۸۹)', 'karina-product-publisher-for-bale' ) ); ?>
					</div>
				</section>
			</div>

			<aside class="bp-side">
				<section class="bp-card bp-preview">
					<header class="bp-card__header">
						<span class="bp-card__icon dashicons dashicons-visibility" aria-hidden="true"></span>
						<div>
							<h2 class="bp-card__title"><?php esc_html_e( 'Live preview', 'karina-product-publisher-for-bale' ); ?></h2>
							<p class="bp-card__subtitle">
								<?php
								if ( '' !== $preview_source ) {
									/* translators: %s: product name. */
									echo esc_html( sprintf( __( 'Based on your latest product: %s', 'karina-product-publisher-for-bale' ), $preview_source ) );
								} else {
									esc_html_e( 'Based on sample data. Publish a product to preview real data.', 'karina-product-publisher-for-bale' );
								}
								?>
							</p>
						</div>
					</header>

					<div class="bp-chat">
						<div class="bp-chat__header">
							<span class="bp-chat__avatar" aria-hidden="true"><?php echo esc_html( $site_initial ); ?></span>
							<div class="bp-chat__channel">
								<strong><?php echo esc_html( '' !== $site_name ? $site_name : __( 'Bale channel', 'karina-product-publisher-for-bale' ) ); ?></strong>
								<span class="bp-ltr" id="balepress-preview-chat"><?php echo esc_html( $balepress_has_chat ? $settings->chat_id() : __( 'Bale channel', 'karina-product-publisher-for-bale' ) ); ?></span>
							</div>
						</div>
						<div class="bp-chat__body">
							<div class="bp-bubble">
								<div class="bp-bubble__image" id="balepress-preview-image">
									<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
								</div>
								<div class="bp-bubble__text" id="balepress-preview-text" dir="auto"></div>
								<div class="bp-bubble__meta" aria-hidden="true">
									<span class="dashicons dashicons-visibility"></span> 1.2K &middot; <?php echo esc_html( wp_date( get_option( 'time_format' ) ) ); ?>
								</div>
							</div>
							<div class="bp-bubble__button" id="balepress-preview-button"></div>
						</div>
					</div>
					<p class="bp-help bp-preview__note"><?php esc_html_e( 'The preview is approximate; Bale may show it slightly differently.', 'karina-product-publisher-for-bale' ); ?></p>
				</section>

				<section class="bp-card">
					<header class="bp-card__header">
						<span class="bp-card__icon dashicons dashicons-flag" aria-hidden="true"></span>
						<div>
							<h2 class="bp-card__title"><?php esc_html_e( 'Quick start', 'karina-product-publisher-for-bale' ); ?></h2>
						</div>
					</header>
					<ol class="bp-steps">
						<li class="<?php echo $balepress_has_token ? 'is-done' : ''; ?>"><?php esc_html_e( 'Create a bot with @botfather in Bale and copy its token.', 'karina-product-publisher-for-bale' ); ?></li>
						<li class="<?php echo $balepress_has_chat ? 'is-done' : ''; ?>"><?php esc_html_e( 'Add the bot to your channel as an admin.', 'karina-product-publisher-for-bale' ); ?></li>
						<li><?php esc_html_e( 'Enter the token and channel ID, then test the connection.', 'karina-product-publisher-for-bale' ); ?></li>
						<li><?php esc_html_e( 'Publish a product, or send existing ones from the Products list with the "Send to Bale channel" bulk action.', 'karina-product-publisher-for-bale' ); ?></li>
					</ol>
					<a class="button bp-button bp-button--block" href="<?php echo esc_url( $products_url ); ?>">
						<span class="dashicons dashicons-products" aria-hidden="true"></span>
						<?php esc_html_e( 'Go to products', 'karina-product-publisher-for-bale' ); ?>
					</a>
				</section>
			</aside>
		</div>

		<div class="bp-savebar">
			<span class="bp-savebar__dirty" id="balepress-dirty" hidden>
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<?php esc_html_e( 'You have unsaved changes.', 'karina-product-publisher-for-bale' ); ?>
			</span>
			<?php submit_button( __( 'Save settings', 'karina-product-publisher-for-bale' ), 'primary bp-save', 'submit', false ); ?>
		</div>
	</form>
</div>
