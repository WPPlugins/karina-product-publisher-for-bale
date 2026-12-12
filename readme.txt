=== Karina Product Publisher for Bale ===
Contributors: mohsenhasanpour
Tags: woocommerce, bale, channel, messenger, auto post
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send WooCommerce products to a Bale messenger channel automatically on publish, on update, or in bulk.

== Description ==

Karina Product Publisher for Bale posts your WooCommerce products to a channel in the Bale messenger through your own Bale bot.

* Sends a product to your Bale channel when it is published (including scheduled products).
* "Send to Bale channel on save" checkbox on every product edit screen. Its default state comes from the settings page (unticked by default).
* "Send to Bale channel" bulk action on the Products list.
* Single settings page (WooCommerce > Product Publisher for Bale): bot token, channel ID, connection test, test message, message template with a live preview.
* Message template with placeholders: {title}, {price}, {regular_price}, {sale_price}, {sku}, {link}, {short_link},
  {short_description}, {description}, {categories}, {tags}, {hashtags}, {stock_status}, {site_name}, {site_url}, {product_id}.
* Sends the product image (uploaded from your server, so it also works on local sites) and an optional button to the product page.
* Optional Persian digits for prices.

The plugin needs WooCommerce and a Bale bot that is an admin of your channel. It uses the Bale Bot API; see "External services" below.

Karina Product Publisher for Bale is an independent plugin by Karina. It is not affiliated with, endorsed by or sponsored by Bale or WooCommerce; "Bale" and "WooCommerce" are used only to describe what the plugin works with.

= Languages =

English and Persian (فارسی), RTL ready. Translations are installed automatically from translate.wordpress.org.

== Installation ==

1. Install and activate WooCommerce.
2. Create a bot with @botfather in Bale and copy its token.
3. Add the bot to your channel as an admin.
4. Activate Karina Product Publisher for Bale, open WooCommerce > Product Publisher for Bale, enter the token and channel ID (e.g. @my_channel), and click "Test connection".

== Frequently Asked Questions ==

= I used Balepress. What should I do? =

Karina Product Publisher for Bale is the new name of Balepress.

1. Install and activate Karina Product Publisher for Bale. While Balepress is still active, Karina Product Publisher for Bale does nothing and shows a notice.
2. Deactivate and delete Balepress.

Your settings (bot token, channel ID, message template) and the send status of your products are kept automatically: both plugins use the same option and meta keys, and while Karina Product Publisher for Bale is active it restores that data when the Balepress uninstaller deletes it. Keep Karina Product Publisher for Bale active while you delete Balepress.

= When is a product sent? =

When it is published for the first time (if "Send products automatically when they are published" is on), when you save it with "Send to Bale channel on save" ticked, or when you use the "Send to Bale channel" bulk action. Only published products are sent.

= Is my bot token shown in the admin? =

No. After it is saved, the token field stays empty; leave it empty to keep the saved token. The token is never printed in pages, notices or logs.

= Where are errors logged? =

In WooCommerce > Status > Logs, source "balepress". The last error of a product is also shown in its "Bale channel" box.

== External services ==

This plugin connects to the Bale Bot API, a service of the Bale messenger (https://bale.ai), to post products to your Bale channel. Without it the plugin cannot work.

* Endpoint: https://tapi.bale.ai (developers can change it with the `balepress_api_base_url` filter). Requests are sent from your server with the WordPress HTTP API, so Bale also receives your server's IP address.
* Every request contains your bot token in the request URL (`https://tapi.bale.ai/bot{token}/{method}`).
* Nothing is sent automatically until a bot token and a channel ID are saved and sending is enabled. The only exception is the "Test connection" and "Send test message" buttons on the settings page: when an administrator clicks them, they use the values typed in the form, even before saving.

What is sent and when:

* "Test connection" (administrator clicks the button): the bot token (getMe) and the channel ID (getChat).
* "Send test message" (administrator clicks the button): the same, plus the channel ID and a short test text that contains your site name (sendMessage).
* Product sending, when a product is published (if automatic sending is on), updated with "Send to Bale channel on save" ticked, or sent with the bulk action: the channel ID; the message text built from your template (it can contain the product name, prices, SKU, short and full description, categories, tags, stock status, product links, site name and site address); the product's featured image, uploaded as a file from your uploads directory, or its public URL if the upload fails (if the image option is on); and the button label with the product page URL (if the button option is on).

No customer, order or visitor data is sent.

Bale terms of service: https://bale.ai/terms
Bale does not publish a separate privacy policy; its privacy terms are part of the terms of service page above.
Bale Bot API documentation: https://docs.bale.ai/

== Developer hooks ==

* `balepress_placeholders` (filter) – placeholder values for a product.
* `balepress_message_text` (filter) – final message text.
* `balepress_image_size` (filter) – image size to send, default "large".
* `balepress_caption_max_length` (filter) – longest text sent as a photo caption, default 1024. Longer texts are sent as a separate message.
* `balepress_bulk_delay_ms` (filter) – pause between products in a bulk send, default 300.
* `balepress_api_base_url` / `balepress_request_timeout` (filters) – API endpoint and HTTP timeout.
* `balepress_product_sent` (action) – fires after a product was sent.

== Screenshots ==

1. Settings page: channel connection, sending options and a live preview of the channel post.
2. Message template with clickable placeholders, plus the image, button and Persian digits options.
3. The "Bale channel" box on the product edit screen.
4. The "Send to Bale channel" bulk action on the Products list.

== Changelog ==

= 1.1.0 =
* Renamed from Balepress to Karina Product Publisher for Bale (new slug and text domain). Settings and product send status are kept.
* The settings page moved under the WooCommerce menu; admin notices about Balepress or a missing WooCommerce appear only on the Plugins screen.
* While the old Balepress plugin is active, this plugin stays idle and shows a notice.
* Settings and product send status are no longer lost when the old Balepress plugin is deleted.
* Security: only JPEG, PNG, GIF and WebP files inside the uploads directory are uploaded to Bale.
* Translations, including Persian, now come as language packs from translate.wordpress.org instead of the plugin's languages folder.
* Bulk action: explicit nonce and capability checks.
* Uninstall also removes pending notice transients and cleans every site of a multisite network. Nothing is removed while Balepress is still installed, because it uses the same data.
* Errors are logged only through the WooCommerce logger.
* Skipped products in a bulk send are reported clearly.
* Persian translation updated (انتشارگر محصول کارینا برای بله).
* Tested up to WordPress 7.1.

= 1.0.2 =
* Initial release (as Balepress).

== Upgrade Notice ==

= 1.1.0 =
Balepress is now Karina Product Publisher for Bale. Install and activate this plugin, then deactivate and delete Balepress; your settings are kept.
