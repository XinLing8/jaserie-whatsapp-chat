# Jaserie WhatsApp Chat

A lightweight WhatsApp chat button plugin for WordPress and WooCommerce stores.

Jaserie WhatsApp Chat allows website visitors to contact a store owner through WhatsApp directly from the website. Store administrators can configure the WhatsApp number, message, button appearance and visibility through the WordPress dashboard without editing code.

## Features

- Floating WhatsApp chat button on the website.
- Configurable WhatsApp phone number.
- Customisable pre-filled WhatsApp message.
- Automatic WooCommerce product name insertion using `{product_name}`.
- Customisable button text and background colour.
- Bottom-left or bottom-right button positioning.
- Option to hide the button on selected WordPress pages.
- WooCommerce Shop page exclusion support.
- Responsive layout for mobile screens.
- WhatsApp link opens in a new browser tab.

## Requirements

- WordPress
- PHP compatible with the installed WordPress version
- WooCommerce for product-specific messaging and Shop page detection

WooCommerce is optional if you only need the general WhatsApp chat button functionality.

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

### WhatsApp Phone Number

Enter the WhatsApp number using the international country code without the plus sign, spaces or hyphens.

For example, a Malaysian number in the format `012-3456789` should be entered as `60123456789`.

### Default Message

Enter the message that visitors will see when they open WhatsApp.

Example:

`Hi, I am interested in {product_name}.`

The `{product_name}` placeholder is replaced with the name of the current WooCommerce product on individual product pages.

On other pages, the placeholder is replaced with `your products`.

### Button Appearance

Administrators can customise:

- Button text
- Background colour
- Position (Bottom Right or Bottom Left)

### Page Visibility

Use **Hide on Selected Pages** to select pages where the WhatsApp button should not appear.

The plugin supports standard WordPress pages and the WooCommerce Shop page.

## Testing

The plugin was developed and tested using a local WordPress environment with LocalWP and WooCommerce.

The following behaviours were tested:

- Plugin activation without unexpected-output warnings.
- WhatsApp button visibility on the homepage.
- WhatsApp link generation with a pre-filled message.
- Automatic product name insertion on WooCommerce product pages.
- Exclusion of selected WordPress pages.
- Exclusion of the WooCommerce Shop page.
- Configurable button text, colour, position and message.
- Responsive button display using Chrome's mobile device emulation.

## Security Considerations

The plugin uses WordPress APIs and security practices, including:

- Settings registration through the WordPress Settings API.
- Administrator capability checks before displaying the settings page.
- WordPress settings form nonce handling.
- Input sanitisation before saving settings.
- Output escaping when displaying settings and generating the WhatsApp link.
- Validation of the button position and colour values.

## Project Structure

```text
jaserie-whatsapp-chat/
├── assets/
│   └── style.css
├── jaserie-whatsapp-chat.php
├── README.md
├── SUBMISSION.md
└── screenshots/
```

## Author

Yap Xin Ling

