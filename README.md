# Jaserie WhatsApp Chat

A lightweight WhatsApp chat button plugin for WordPress and WooCommerce stores.

Jaserie WhatsApp Chat lets website visitors contact a store owner through WhatsApp directly from the website. Store administrators configure the WhatsApp number, message, button appearance, help bubble, visibility and office hours from the WordPress dashboard without editing code.

Version: 1.1.0

## Features

- Floating WhatsApp chat button, with a global on/off setting.
- WhatsApp number entry in local Malaysian format (e.g. `012-345 6789`) or international format, normalised automatically.
- Customisable pre-filled WhatsApp message.
- Automatic WooCommerce product name insertion using `{product_name}`, including names with special characters such as `&`.
- Closable help bubble (default text: "Need help choosing a pillow?"), which stays closed for the rest of the visitor's browser session.
- Customisable button text and background colour, with a readable dark green default (`#008069`). The settings page warns when the saved colour has low contrast.
- Bottom-left or bottom-right button position.
- Option to hide the button on selected WordPress pages, including the WooCommerce Shop page.
- Option to hide the button on the WooCommerce checkout and order-received (thank-you) pages (on by default).
- Per-day office hours in the site timezone; outside office hours the button and bubble are hidden.
- Mobile layout: a round, icon-only button on small screens.
- Overlap guard (all screen sizes): the button and bubble fade out while they would cover Add to cart or other important store controls.
- Plugin settings are removed when the plugin is deleted.
- WhatsApp links open in a new browser tab.

## Requirements

- WordPress
- PHP compatible with the installed WordPress version (tested with PHP 8.2)
- WooCommerce for product-specific messaging, Shop page detection and checkout hiding (tested with WooCommerce 11.3.2)

WooCommerce is optional if you only need the general WhatsApp chat button.

## Installation

1. Download or clone this repository.
2. Copy the `jaserie-whatsapp-chat` folder into:

   `wp-content/plugins/`

3. Open the WordPress administration dashboard.
4. Navigate to **Plugins → Installed Plugins**.
5. Find **Jaserie WhatsApp Chat** and click **Activate**.
6. Navigate to **Settings → Jaserie WhatsApp Chat**.

## Configuration

Configure the plugin through **Settings → Jaserie WhatsApp Chat**.

### Enable WhatsApp Button

Untick this option to hide the button and help bubble on the whole website without losing any other settings. When the button is disabled, the plugin's stylesheet and script are not loaded either.

### WhatsApp Phone Number

The number can be entered with spaces, hyphens, brackets or a leading `+`. It is saved as digits only, in the international format WhatsApp links need:

| Entered | Saved as |
|---|---|
| `012-345 6789` (Malaysian mobile, local format) | `60123456789` |
| `03-1234 5678` (Malaysian landline, local format) | `60312345678` |
| `+60 12-345 6789` | `60123456789` |
| `0060 12-345 6789` | `60123456789` |
| `+65 9123 4567` (other country) | `6591234567` |

Rules:

- A leading `0` is treated as a Malaysian local number and replaced with the `60` country code.
- A leading `00` international prefix is removed.
- Numbers already starting with a country code are kept as entered.
- After this, the number must have 8 to 15 digits (the international maximum). There is no mobile-only rule, so a WhatsApp-enabled landline can be used.
- If the number is clearly invalid (too short, too long or not a number), the settings page shows an error and **keeps the previously saved number**. The other settings in the same save are still saved.
- Leaving the field empty clears the number, and the button is not shown.

The plugin cannot check that a number is registered with WhatsApp, so test the button once after saving.

### Default Message

Enter the message that visitors will see when they open WhatsApp.

Example:

`Hi, I am interested in {product_name}.`

The `{product_name}` placeholder is replaced with the name of the current WooCommerce product on individual product pages. Special characters are sent correctly: for example, a product called `Pillow & Bolster Set` appears in WhatsApp as `Pillow & Bolster Set`, not `Pillow &#038; Bolster Set`.

On other pages, the placeholder is replaced with `your products`. If the message has no placeholder, product pages add `Product: <name>.` to the end.

### Help Bubble

When enabled, a small message bubble appears above the button. The text is editable and defaults to "Need help choosing a pillow?". Clicking the text opens WhatsApp, the same as the button.

The bubble has a close (×) button. Once a visitor closes it, it stays closed while they browse the site in the same browser tab or session (it uses `sessionStorage`). It appears again in a new session. Without JavaScript the bubble is not shown, so it can never appear without a working close button.

### Button Appearance

Administrators can customise:

- Button text
- Background colour
- Position (Bottom Right or Bottom Left)

The button text is white. The default background colour is `#008069`, which gives white text a contrast ratio of about 4.9:1 (WCAG AA). The settings page warns when the **saved** colour gives white text less than 4.5:1. The warning is worked out when the page loads, so it updates after you save a new colour, not while you are choosing one.

**Upgrading from version 1.0:** version 1.0 used `#25D366` as the default and always saved the colour. White text on `#25D366` has a contrast ratio of about 2:1. When upgrading, the plugin **does not change any saved colour**, because it cannot tell whether a saved `#25D366` is the old default or a colour chosen on purpose. Instead, the settings page shows a notice when the saved colour is `#25D366`, explaining this and recommending `#008069`. To change it, select the new colour and save.

### Page Visibility

**Hide on Selected Pages:** select pages where the WhatsApp button should not appear. This supports standard WordPress pages and the WooCommerce Shop page.

**Hide on Checkout** (on by default): hides the button on the WooCommerce checkout page and the order-received (thank-you) page. Both are checked separately (`is_checkout()` and `is_order_received_page()`), so the thank-you page is still covered if its URL is changed. This was tested with the **block-based checkout**. The classic (shortcode) checkout is detected by the same WooCommerce `is_checkout()` function, but it has not been tested with this plugin.

### Office Hours

When **Enable Office Hours** is ticked, the button and help bubble only appear during the hours set for each day. Each day has an opening time, a closing time and a **Closed** option. The default schedule is Monday to Friday, 09:00–18:00, with weekends closed. Office hours are off by default.

Rules:

- Times use the **WordPress site timezone** (Settings → General), not the visitor's timezone.
- The opening time is included and the closing time is not: with 09:00–18:00 the button appears at 09:00 and disappears at exactly 18:00.
- A day marked **Closed** is closed all day.
- If the closing time is earlier than the opening time (e.g. 22:00–02:00), the hours run past midnight. The early-morning hours belong to the day the shift started, so a Friday 22:00–02:00 shift covers Saturday 00:00–01:59 even if Saturday is marked Closed.
- If the opening and closing times are the same, the day is open for 24 hours.
- Invalid times are rejected and the previous time is kept.

**Page caching:** full-page caching plugins save a page's HTML and serve that copy to later visitors. If the server alone decided whether to show the button, a page cached during closed hours would never show it, even after opening time. To avoid this:

1. On every page where the button may appear, the plugin always outputs the button, the bubble (if enabled) and the script, even when the shop is closed.
2. The server hides the widget initially if the shop is closed at the time the page is generated.
3. The script then checks the schedule in the browser, using the site timezone, and shows or hides the widget. It checks again every 30 seconds, so an open page changes at the opening or closing time without a reload.

Limitations:

- Visitors with JavaScript disabled see the state from when the page was generated or cached.
- If the site uses a manual UTC offset (e.g. "UTC+8") instead of a city timezone, daylight-saving changes are not applied. This is how WordPress treats manual offsets.
- Optimisation plugins that delay JavaScript until the visitor interacts with the page also delay this check.

Office hours never override the other visibility settings: on disabled, excluded and checkout pages, nothing is output at any time.

### Mobile Behaviour

On screens 600px wide or less:

- The button becomes a 56px round icon-only button. The button text is still available to screen readers.
- The button sits above the bottom safe area on phones with a home indicator.
### Overlap Guard

On all screen sizes, the widget fades out and cannot be tapped while its visible parts would cover an important store control. It comes back as soon as the controls are clear.

- **What is checked:** only the button, and the help bubble while it is shown, are compared with the controls, with an 8px safety margin. The empty space beside the button under the bubble is ignored. After the bubble is closed, only the button is checked.
- **Protected controls:** Add to cart, quantity, product variations, the cart's Proceed to checkout button, Place order, WooCommerce block buttons and sticky add-to-cart bars.
- **When it checks:** on scrolling and resizing, and when the page layout changes without scrolling. For example, choosing a product variation, a sticky add-to-cart bar appearing or sliding in, or images finishing loading. Changes are detected with `MutationObserver`, `ResizeObserver` and `transitionend`/`animationend` events. They are batched into at most one check per animation frame, and changes inside the widget itself are ignored.
- **While the shop is closed:** the overlap check is skipped.

Developers can change the list of protected controls with the `jaserie_whatsapp_protected_selectors` filter, which receives an array of CSS selectors. An invalid selector disables the guard rather than causing errors.

### Uninstalling

- **Deactivating** the plugin keeps its settings.
- **Deleting** the plugin from **Plugins → Installed Plugins** runs `uninstall.php`, which removes the `jaserie_whatsapp_settings` option. On multisite, `uninstall.php` removes the option from every site in the network. This has been tested on a single site only, not on multisite.

## Testing

The plugin was developed and tested in a local WordPress site (LocalWP, PHP 8.2, WooCommerce 11.3.2 with the block checkout), using Microsoft Edge and a Samsung Galaxy Z Flip3 5G (Android 15).

The following were checked automatically:

- PHP syntax (`php -l`) and JavaScript syntax (`node --check`).
- PHP and JavaScript unit-style tests for phone normalisation and validation, the contrast check, checkout and thank-you detection (each condition separately), general eligibility, and office hours.
- Office-hours tests share one case table between PHP and JavaScript. They cover opening and closing boundaries, closed days, overnight shifts, all-day hours, the site timezone (including a daylight-saving timezone) and the manual-offset fallback.
- Rendered HTML structure for the button, bubble and settings page. The settings page was rendered by a test harness with WordPress functions replaced by stubs, not in wp-admin.
- Normal-page exclusion, as a unit test with WordPress's `is_page()` stubbed.
- Front-end script behaviour, in a simulated browser DOM:
  - the overlap guard only reacts to the visible button and bubble;
  - it reacts to layout changes without scrolling;
  - changes inside the widget are ignored;
  - office hours take priority over the guard;
  - bubble dismissal works;
  - a global `module` object on the page does not stop the script.

The following were checked on the LocalWP site, through page requests and WP-CLI rather than a browser:

- Page output on the homepage, a normal page, product, Shop, cart, checkout and order-received pages.
- Shop page exclusion, using the site's saved exclusion setting.
- Phone normalisation and validation when settings are saved through the plugin's sanitiser with WP-CLI. The settings form itself was not submitted.
- Product names containing `&`.
- The global on/off setting.
- The hide-on-checkout setting turned on and off, on the block checkout page and an order-received page.
- Office hours while open and closed.
- A cached-page simulation in which a page saved while closed opens at opening time without a reload, and the reverse.
- Upgrade behaviour: saved version 1.0 settings work, and the saved `#25D366` colour is not changed.
- Uninstall cleanup on a single site.

The following were checked by hand (manual acceptance tests):

- **Settings page in wp-admin, in Microsoft Edge:**
  - every field saves through the form and reloads;
  - an invalid phone number or time shows an error and keeps the previous value;
  - unticked checkboxes save as off;
  - the `#25D366` notice and the low-contrast warning appear.
- **Normal-page exclusion on the site:** a normal page selected in Hide on Selected Pages hides the button there.
- **In Microsoft Edge:**
  - the help bubble and its close button, using both mouse and keyboard;
  - the bubble stays closed for the session;
  - the overlap guard on product, cart and checkout pages, including selecting a product variation.
- **Microsoft Edge device emulation:** the mobile layout.
- **Physical phone:** Samsung Galaxy Z Flip3 5G (Android 15), through a LocalWP Live Link.
  - Scrolled a product page: the button never covered Add to cart.
  - The bubble closes.
  - WhatsApp opens with the correct number and product.

Not tested:

- The classic (shortcode) checkout.
- Uninstalling on multisite.
- Other themes, browsers and phones.
- Page-caching plugins. Caching behaviour was simulated, not tested with a real caching plugin.

Shop product images did not load when the site was viewed through the LocalWP Live Link. This is unrelated to the WhatsApp plugin and was not changed in this revision.

## Security Considerations

The plugin uses WordPress APIs and security practices, including:

- Settings registration through the WordPress Settings API.
- Administrator capability checks before displaying the settings page.
- WordPress settings form nonce handling.
- Input sanitisation before saving settings, including phone-number normalisation and validation, whitelisted office-hours days and `HH:MM` time validation.
- Output escaping when displaying settings and generating the WhatsApp link, help bubble and office-hours data.
- Validation of the button position and colour values.
- `noopener noreferrer` on WhatsApp links that open in a new tab.
- `uninstall.php` only runs when WordPress uninstalls the plugin.

## Project Structure

```text
jaserie-whatsapp-chat/
├── assets/
│   ├── script.js
│   └── style.css
├── jaserie-whatsapp-chat.php
├── uninstall.php
├── README.md
├── SUBMISSION.md
└── screenshots/
```

## Author

Yap Xin Ling
