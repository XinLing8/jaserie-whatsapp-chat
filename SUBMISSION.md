# Practical Task Submission – Jaserie WhatsApp Chat

## 1. What I build?

I developed Jaserie WhatsApp Chat, a lightweight WordPress plugin that adds a floating WhatsApp contact button to a website.

The plugin provides a settings page in the WordPress administration dashboard, allowing store administrators to configure their WhatsApp phone number, pre-filled message, button text, background colour, position and page visibility without modifying the source code.

For WooCommerce product pages, the plugin automatically inserts the current product name into the WhatsApp message using the `{product_name}` placeholder.

It also supports hiding the button on selected WordPress pages, including the WooCommerce Shop page.

After Jasper's review, I revised the plugin to version 1.1. The changes are summarised in section 8.

## 2. My decisions and why?

I focused on implementing the essential requirements while keeping the plugin lightweight and straightforward to configure.

**Configuration through the WordPress dashboard**

I used the WordPress Settings API to store and manage plugin settings. This allows administrators to configure the button without editing PHP files.

**Product-specific messages**

I used the `{product_name}` placeholder so that visitors can enquire about a particular WooCommerce product. This provides useful context to the store owner when receiving enquiries.

**Page visibility controls**

I implemented a multiple-selection field that allows administrators to hide the WhatsApp button on selected pages. During testing, I discovered that WooCommerce's Shop page uses a product archive rather than a standard WordPress page. I therefore added separate Shop page detection using WooCommerce functions.

**Lightweight implementation**

I used native PHP, CSS and an inline SVG icon instead of introducing additional JavaScript libraries or external dependencies. This keeps the implementation relatively simple and reduces unnecessary dependencies.

I prioritised the requested functionality rather than attempting to reproduce every advanced feature of the original plugin.

## 3. How I kept it safe?

I followed WordPress security practices when handling administrator settings and generating frontend output.

- Used `current_user_can('manage_options')` to restrict access to the settings page to authorised administrators.
- Used `register_setting()` with a sanitisation callback to validate and clean submitted settings.
- Used `settings_fields()` to generate the settings form security fields and nonce handling.
- Sanitised the phone number, message, button text, background colour, position and selected page IDs.
- Used WordPress escaping functions such as `esc_attr()`, `esc_html()`, `esc_textarea()` and `esc_url()` when outputting values.
- Restricted the button position to the supported `left` and `right` values.
- Used `noopener noreferrer` on the external WhatsApp link opened in a new tab.
- In version 1.1, the new settings use the same approach:
  - The phone number is normalised and length-checked, and an invalid number keeps the previous value.
  - Office-hours days are whitelisted and times must use the `HH:MM` format.
  - Checkboxes are stored as 0 or 1, and the help-bubble text is sanitised.
  - The new frontend output is escaped, including the office-hours data passed to the script.
  - `uninstall.php` only runs when WordPress uninstalls the plugin.

The phone number is stored in the local WordPress settings rather than hardcoded into the plugin source code.

## 4. How I tested it?

I created a local WordPress environment using LocalWP and installed WooCommerce to test the plugin.

I created a sample product named `Premium Comfort Pillow` and used it to verify product-specific messaging.

### Version 1.0

The following tests were completed:

| Test | Result |
|---|---|
| Plugin activation | Passed |
| WhatsApp button displayed on homepage | Passed |
| WhatsApp link generated with pre-filled message | Passed |
| Product name inserted into WhatsApp message | Passed |
| Selected WordPress page exclusion | Passed |
| WooCommerce Shop page exclusion | Passed |
| Cart, Checkout and My Account page exclusions (by selecting them in Hide on Selected Pages) | Passed |
| Button text customisation | Passed |
| Background colour customisation | Passed |
| Button position customisation | Passed |
| Default message customisation | Passed |
| Mobile responsiveness (layout at mobile width only; see note below) | Passed |

I used Microsoft Edge's mobile device emulation to inspect the button layout at mobile screen dimensions. This only checked how the button looked at a fixed scroll position. I did not scroll through a product page or test on a real phone, so the test missed the button covering the Add to cart control, which Jasper found in review. The version 1.1 mobile tests below therefore include scrolling and a physical-phone test.

### Version 1.1

Version 1.1 was tested on the same LocalWP site (PHP 8.2, WooCommerce 11.3.2, block checkout). WooCommerce's conditional functions were checked in the installed WooCommerce source before the checkout and thank-you detection was written.

| Test | Method | Result |
|---|---|---|
| PHP and JavaScript syntax | `php -l` with LocalWP's PHP, `node --check` | Passed |
| Phone normalisation: Malaysian mobile and landline in local and international formats, other country codes | PHP unit-style test | Passed |
| Invalid phone numbers rejected; the previous number kept and other settings still saved | PHP unit-style test, and the plugin's sanitiser run on LocalWP with WP-CLI (not through the settings form) | Passed |
| Product name with `&` (`Pillow & Bolster Set`) sent correctly in the WhatsApp message | Temporary test product on LocalWP | Passed |
| Global enable/disable: no button, stylesheet or script when disabled | LocalWP page output | Passed |
| Checkout and thank-you detection, each condition tested separately | PHP unit-style test | Passed |
| Hide on checkout: hidden on the checkout page and a real order-received page when on, visible when off | LocalWP page output with a test order (block checkout only; the classic checkout was not tested) | Passed |
| Shop page exclusion still works | LocalWP page output with the site's saved exclusion | Passed |
| Normal-page exclusion still works | PHP unit-style test with WordPress's `is_page()` stubbed | Passed |
| Normal-page exclusion on the site | Selected a normal page in the settings and viewed it in Microsoft Edge | Passed |
| Office hours: opening and closing boundaries, closed days, overnight shift, all-day hours, site timezone, daylight saving, manual-offset fallback | Shared PHP and JavaScript case table | Passed |
| Office hours while closed: button markup and script still output but hidden; excluded and checkout pages output nothing | LocalWP page output | Passed |
| Cached page saved while closed opens at opening time without a reload, and the reverse | Real `script.js` run against pages served by LocalWP, with a simulated clock | Passed |
| Saved version 1.0 colour `#25D366` left unchanged | LocalWP settings read with WP-CLI | Passed |
| `#25D366` notice and low-contrast warning appear on the settings page | Settings page rendered by a test harness with stubbed WordPress functions | Passed |
| Uninstall: deactivating keeps settings; deleting removes them | WP-CLI on LocalWP, single site (multisite not tested) | Passed |
| Front-end script: the overlap guard reacts only to the visible button and bubble, re-checks after layout changes without scrolling (variation selection, sticky bar, slide-in, image load), ignores changes inside the widget and gives way to office hours; bubble dismissal works; a global `module` object does not stop the script | Real `script.js` run in a simulated browser DOM in Node | Passed |
| Settings page in wp-admin: every field saves and reloads; invalid phone or time shows an error and keeps the previous value; unticked checkboxes save as off; colour notice and contrast warning shown | WordPress settings page in Microsoft Edge | Passed |
| Help bubble shows, closes by mouse and keyboard, and stays closed for the session | Microsoft Edge | Passed |
| Mobile layout and overlap guard on product, cart and checkout pages, including selecting a product variation | Microsoft Edge device emulation | Passed |
| Physical phone: scroll the full product page; the button never covers Add to cart, quantity or variations; WhatsApp opens with the right number and product | Samsung Galaxy Z Flip3 5G (Android 15) through a LocalWP Live Link | Passed |

The temporary test product and order were deleted after testing, and the original plugin settings were restored.

Not tested in version 1.1:
- the classic (shortcode) checkout;
- uninstalling on multisite;
- other themes, other browsers and other phones;
- page-caching plugins. Caching was simulated, not tested with a real caching plugin.

Separate issue, not related to the plugin: when the site was viewed through the LocalWP Live Link, Shop product images did not load. This is outside the WhatsApp plugin's functionality. It was not investigated or changed as part of this revision and remains open.

## 5. AI: tools and skills I used?

I used ChatGPT as an AI-assisted development and learning tool throughout the task.

It helped me understand the WordPress plugin structure, plan the implementation, explain relevant WordPress and WooCommerce functions, and develop and troubleshoot the PHP and CSS code.

I also used AI assistance to investigate the page-exclusion issue. The initial implementation used WordPress's `is_page()` conditional, which did not correctly detect the WooCommerce Shop archive. I learned that the Shop page required separate detection using `is_shop()` and `wc_get_page_id('shop')`.

I reviewed the suggested implementation, applied the changes in my local development environment and verified the behaviour through testing.

I used AI assistance for code generation and technical explanations, but I was responsible for setting up the environment, integrating the code, configuring the plugin, identifying unexpected behaviour and verifying the final implementation.

I did not use Claude Code or custom agent configurations for the original version 1.0.

For the version 1.1 revision, I used Claude Code (Anthropic's AI coding tool). It inspected the repository and my LocalWP site and wrote the implementation plan, which I reviewed and refined before approving it. For example, I asked for checkout and thank-you detection to be verified separately, for office hours to work with page caching, for saved colours to be preserved, and for the phone validation to allow landlines.

It then implemented the changes and wrote and ran the automated checks and LocalWP tests. I approved each file change and command individually. I reviewed the final code and carried out the manual browser, settings-page and physical-phone tests myself.

## 6. What I'd improve with more time?

Given more development time, I would consider:

- Adding a permanent automated test suite (PHPUnit with the WordPress test library and browser tests) to the repository. The version 1.1 checks were run with temporary scripts.
- Improving the settings interface with a more user-friendly page-selection control.
- Adding configurable button spacing.
- Supporting additional WooCommerce page types and custom post types.
- Testing compatibility with additional WordPress themes, page-caching plugins and WooCommerce configurations.
- Improving accessibility and adding more comprehensive documentation.

## 7. Time spent

Version 1.0: approximately 2 hours in total, including environment setup, development, troubleshooting, configuration, testing and documentation.

Version 1.1 revision: _to be added by Xin Ling._

## 8. Revisions after review (version 1.1)

Changes made in response to Jasper's review:

1. **Malaysian phone numbers:**
   - Numbers entered in local format (e.g. `012-345 6789` or `03-1234 5678`) are now converted to the international format WhatsApp needs (`60123456789`). Version 1.0 produced invalid links such as `wa.me/0123456789`.
   - Validation uses the general international length (8 to 15 digits), so WhatsApp-enabled landlines are accepted.
   - Invalid input keeps the previous number.
2. **Special characters in product names:** product names are now read as plain text. A name like `Pillow & Bolster Set` no longer reaches WhatsApp as `Pillow &#038; Bolster Set`.
3. **Help bubble:**
   - A closable "Need help choosing a pillow?" bubble, with editable text.
   - Once closed, it stays closed for the visitor's browser session.
4. **Global enable/disable:** a setting to turn the button off without losing the configuration.
5. **Hide on checkout:**
   - A dedicated setting, on by default, for the checkout and order-received (thank-you) pages.
   - Both pages are detected separately, because `is_checkout()` alone does not cover a thank-you page with a changed URL.
6. **Office hours:**
   - Per-day opening and closing times in the WordPress site timezone. The button and bubble are hidden outside office hours.
   - Visibility is split into two layers:
     - The server decides whether a page may show the widget at all (enable setting, page exclusions, checkout).
     - The browser applies the office hours.
   - Pages saved by a page cache therefore still open and close on time.
7. **Mobile positioning:**
   - On small screens the button becomes a round icon-only button.
   - On all screen sizes, the widget fades out while its visible parts (the button, and the bubble when shown) would cover Add to cart, quantity, variations, checkout buttons or sticky add-to-cart bars.
   - It re-checks on scrolling and resizing, and when the layout changes without scrolling, such as selecting a variation or a sticky bar appearing.
   - This was verified in a simulated browser, in Microsoft Edge device emulation, and on a Samsung Galaxy Z Flip3 5G (Android 15) by scrolling the product page.
8. **Contrast:**
   - The default colour is now `#008069` (about 4.9:1 with white text, previously about 2:1).
   - Saved colours are not changed automatically. The plugin cannot tell whether a saved `#25D366` is the old default or a deliberate choice, so the settings page explains this and recommends the new colour.
   - The low-contrast warning reflects the saved colour, so it updates after saving.
9. **Uninstall cleanup:**
   - Deleting the plugin now removes its stored settings.
   - On multisite, the uninstall routine loops through every site, but only the single-site case was tested.
10. **Documentation:** README.md and this document now describe the actual behaviour and what was and was not tested.
