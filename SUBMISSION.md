# Practical Task Submission – Jaserie WhatsApp Chat

## 1. What I build?

I developed Jaserie WhatsApp Chat, a lightweight WordPress plugin that adds a floating WhatsApp contact button to a website.

The plugin provides a settings page in the WordPress administration dashboard, allowing store administrators to configure their WhatsApp phone number, pre-filled message, button text, background colour, position and page visibility without modifying the source code.

For WooCommerce product pages, the plugin automatically inserts the current product name into the WhatsApp message using the `{product_name}` placeholder.

It also supports hiding the button on selected WordPress pages, including the WooCommerce Shop page.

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

The phone number is stored in the local WordPress settings rather than hardcoded into the plugin source code.

## 4. How I tested it?

I created a local WordPress environment using LocalWP and installed WooCommerce to test the plugin.

I created a sample product named `Premium Comfort Pillow` and used it to verify product-specific messaging.

The following tests were completed:

| Test | Result |
|---|---|
| Plugin activation | Passed |
| WhatsApp button displayed on homepage | Passed |
| WhatsApp link generated with pre-filled message | Passed |
| Product name inserted into WhatsApp message | Passed |
| Selected WordPress page exclusion | Passed |
| WooCommerce Shop page exclusion | Passed |
| Cart, Checkout and My Account page exclusions | Passed |
| Button text customisation | Passed |
| Background colour customisation | Passed |
| Button position customisation | Passed |
| Default message customisation | Passed |
| Mobile responsiveness | Passed |

I also used Microsoft Edge's mobile device emulation to inspect the button layout at mobile screen dimensions.

## 5. AI: tools and skills I used?

I used ChatGPT as an AI-assisted development and learning tool throughout the task.

It helped me understand the WordPress plugin structure, plan the implementation, explain relevant WordPress and WooCommerce functions, and develop and troubleshoot the PHP and CSS code.

I also used AI assistance to investigate the page-exclusion issue. The initial implementation used WordPress's `is_page()` conditional, which did not correctly detect the WooCommerce Shop archive. I learned that the Shop page required separate detection using `is_shop()` and `wc_get_page_id('shop')`.

I reviewed the suggested implementation, applied the changes in my local development environment and verified the behaviour through testing.

I used AI assistance for code generation and technical explanations, but I was responsible for setting up the environment, integrating the code, configuring the plugin, identifying unexpected behaviour and verifying the final implementation.

I did not use Claude Code or custom agent configurations for this task.

## 6.  What I'd improve with more time?

Given more development time, I would consider:

- Adding automated tests for settings sanitisation, product message generation and page visibility.
- Improving the settings interface with clearer instructions and a more user-friendly page-selection control.
- Adding configurable button spacing and responsive positioning.
- Supporting additional WooCommerce page types and custom post types.
- Adding an uninstall routine to optionally remove plugin settings when the plugin is permanently deleted.
- Testing compatibility with additional WordPress themes and WooCommerce configurations.
- Improving accessibility and adding more comprehensive documentation.

## 7. Time spent

Approximately 2 hours in total, including environment setup, development, troubleshooting, configuration, testing and documentation.
