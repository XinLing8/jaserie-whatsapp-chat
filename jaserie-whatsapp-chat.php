<?php
/**
 * Plugin Name: Jaserie WhatsApp Chat
 * Description: A lightweight WhatsApp chat button for WordPress and WooCommerce stores.
 * Version: 1.0.0
 * Author: Xin Ling
 * Text Domain: jaserie-whatsapp-chat
 */

if (!defined('ABSPATH')) {
    exit;
}

// Return the plugin settings with default values.
function jaserie_whatsapp_get_settings() {
    $defaults = array(
        'phone_number' => '',
        'message' => 'Hi, I am interested in {product_name}.',
        'button_text' => 'Chat with us',
        'background_color' => '#25D366',
        'position' => 'right',
        'excluded_pages' => array()
    );

    $settings = get_option('jaserie_whatsapp_settings', array());

    return wp_parse_args($settings, $defaults);
}

// Sanitize settings before saving them.
function jaserie_whatsapp_sanitize_settings($input) {
    $input = is_array($input) ? $input : array();

    $sanitized = array();

    $sanitized['phone_number'] = isset($input['phone_number'])
        ? preg_replace('/\D+/', '', $input['phone_number'])
        : '';

    $sanitized['message'] = isset($input['message'])
        ? sanitize_textarea_field($input['message'])
        : '';

    $sanitized['button_text'] = isset($input['button_text'])
        ? sanitize_text_field($input['button_text'])
        : 'Chat with us';

    $sanitized['background_color'] = isset($input['background_color'])
        ? sanitize_hex_color($input['background_color'])
        : '#25D366';

    if (empty($sanitized['background_color'])) {
        $sanitized['background_color'] = '#25D366';
    }

    $position = isset($input['position'])
        ? $input['position']
        : 'right';

    $sanitized['position'] = in_array($position, array('left', 'right'), true)
        ? $position
        : 'right';

    $excluded_pages = isset($input['excluded_pages']) && is_array($input['excluded_pages'])
        ? $input['excluded_pages']
        : array();

    $sanitized['excluded_pages'] = array_values(
        array_unique(
            array_filter(array_map('absint', $excluded_pages))
        )
    );

    return $sanitized;
}

// Register the plugin settings.
function jaserie_whatsapp_register_settings() {
    register_setting(
        'jaserie_whatsapp_group',
        'jaserie_whatsapp_settings',
        array(
            'type' => 'array',
            'sanitize_callback' => 'jaserie_whatsapp_sanitize_settings',
            'default' => array()
        )
    );
}
add_action('admin_init', 'jaserie_whatsapp_register_settings');

// Add the plugin settings page under WordPress Settings.
function jaserie_whatsapp_add_settings_page() {
    add_options_page(
        'Jaserie WhatsApp Chat',
        'Jaserie WhatsApp Chat',
        'manage_options',
        'jaserie-whatsapp-chat',
        'jaserie_whatsapp_render_settings_page'
    );
}
add_action('admin_menu', 'jaserie_whatsapp_add_settings_page');

// Display the plugin settings page.
function jaserie_whatsapp_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = jaserie_whatsapp_get_settings();
    $pages = get_pages();
    ?>

    <div class="wrap">
        <h1>Jaserie WhatsApp Chat Settings</h1>

        <p>Configure your WhatsApp chat button for your online store.</p>

        <form method="post" action="options.php">

            <?php settings_fields('jaserie_whatsapp_group'); ?>

            <table class="form-table">

                <tr>
                    <th scope="row">
                        <label for="jaserie-phone">WhatsApp Phone Number</label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="jaserie-phone"
                            name="jaserie_whatsapp_settings[phone_number]"
                            value="<?php echo esc_attr($settings['phone_number']); ?>"
                            class="regular-text"
                            placeholder="60123456789"
                        />
                        <p class="description">
                            Enter your country code and phone number without + or spaces.
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="jaserie-message">Default Message</label>
                    </th>
                    <td>
                        <textarea
                            id="jaserie-message"
                            name="jaserie_whatsapp_settings[message]"
                            rows="3"
                            class="large-text"
                        ><?php echo esc_textarea($settings['message']); ?></textarea>
                        <p class="description">
                            Use {product_name} as a placeholder for the WooCommerce product name.
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="jaserie-button-text">Button Text</label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="jaserie-button-text"
                            name="jaserie_whatsapp_settings[button_text]"
                            value="<?php echo esc_attr($settings['button_text']); ?>"
                            class="regular-text"
                        />
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="jaserie-color">Button Background Colour</label>
                    </th>
                    <td>
                        <input
                            type="color"
                            id="jaserie-color"
                            name="jaserie_whatsapp_settings[background_color]"
                            value="<?php echo esc_attr($settings['background_color']); ?>"
                        />
                    </td>
                </tr>

                <tr>
                    <th scope="row">Button Position</th>
                    <td>
                        <select name="jaserie_whatsapp_settings[position]">
                            <option value="right" <?php selected($settings['position'], 'right'); ?>>
                                Bottom Right
                            </option>
                            <option value="left" <?php selected($settings['position'], 'left'); ?>>
                                Bottom Left
                            </option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Hide on Selected Pages</th>
                    <td>
                        <select
                            name="jaserie_whatsapp_settings[excluded_pages][]"
                            multiple
                            size="6"
                            class="regular-text"
                        >
                            <?php foreach ($pages as $page) : ?>
                                <option
                                    value="<?php echo esc_attr($page->ID); ?>"
                                    <?php selected(
                                        in_array((int) $page->ID, $settings['excluded_pages'], true),
                                        true
                                    ); ?>
                                >
                                    <?php echo esc_html($page->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <p class="description">
                            Hold Ctrl (Windows) or Command (Mac) to select multiple pages.
                            The WhatsApp button will be hidden on the selected pages.
                        </p>
                    </td>
                </tr>

            </table>

            <?php submit_button('Save Settings'); ?>

        </form>
    </div>

    <?php
}

// Load the frontend stylesheet.
function jaserie_whatsapp_enqueue_styles() {
    wp_enqueue_style(
        'jaserie-whatsapp-style',
        plugin_dir_url(__FILE__) . 'assets/style.css',
        array(),
        '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'jaserie_whatsapp_enqueue_styles');

// Display the WhatsApp button on eligible frontend pages.
function jaserie_whatsapp_display_button() {
    if (is_admin()) {
        return;
    }

    $settings = jaserie_whatsapp_get_settings();

    if (empty($settings['phone_number'])) {
        return;
    }

    // Hide the button on pages selected by the administrator.
    if (!empty($settings['excluded_pages'])) {

    // Check whether the current page is a normal WordPress page.
    if (is_page($settings['excluded_pages'])) {
        return;
    }

    // Check whether the current page is the WooCommerce Shop page.
    if (function_exists('is_shop') && is_shop()) {
        $shop_page_id = wc_get_page_id('shop');

        if (in_array($shop_page_id, $settings['excluded_pages'], true)) {
            return;
        }
    }
}

    $message = $settings['message'];

    // Add the WooCommerce product name to product-page messages.
    if (function_exists('is_product') && is_product()) {
        $product_name = get_the_title(get_queried_object_id());

        if (strpos($message, '{product_name}') !== false) {
            $message = str_replace('{product_name}', $product_name, $message);
        } else {
            $message .= ' Product: ' . $product_name . '.';
        }
    } else {
        $message = str_replace('{product_name}', 'your products', $message);
    }

    $whatsapp_url = 'https://wa.me/' . $settings['phone_number']
        . '?text=' . rawurlencode($message);

    $position_class = $settings['position'] === 'left'
        ? 'jaserie-whatsapp-left'
        : 'jaserie-whatsapp-right';
    ?>

    <a
        href="<?php echo esc_url($whatsapp_url); ?>"
        class="jaserie-whatsapp-button <?php echo esc_attr($position_class); ?>"
        style="background-color: <?php echo esc_attr($settings['background_color']); ?>;"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="<?php echo esc_attr($settings['button_text']); ?>"
    >
        <span class="jaserie-whatsapp-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24"
                fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M12.04 2C6.52 2 2.03 6.49 2.03 12.01c0 1.77.46 3.5 1.34 5.02L2 22l5.12-1.34a10 10 0 0 0 4.91 1.29h.01c5.52 0 10.01-4.49 10.01-10.01S17.56 2 12.04 2zm0 18.24a8.2 8.2 0 0 1-4.18-1.14l-.3-.18-3.04.8.81-2.96-.2-.31a8.2 8.2 0 1 1 6.91 3.79zm4.5-6.15c-.25-.12-1.48-.73-1.71-.81-.23-.08-.4-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.07-.25-.12-1.06-.39-2.02-1.24-.75-.67-1.25-1.5-1.4-1.75-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.42.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.41-.56-.42h-.48c-.17 0-.44.06-.67.31-.23.25-.88.86-.88 2.09s.9 2.43 1.02 2.59c.12.17 1.77 2.7 4.29 3.79.6.26 1.07.42 1.43.54.6.19 1.14.17 1.57.1.48-.07 1.48-.61 1.69-1.2.21-.6.21-1.11.15-1.21-.06-.11-.23-.17-.48-.29z"/>
            </svg>
        </span>

        <span class="jaserie-whatsapp-text">
            <?php echo esc_html($settings['button_text']); ?>
        </span>
    </a>

    <?php
}
add_action('wp_footer', 'jaserie_whatsapp_display_button');
