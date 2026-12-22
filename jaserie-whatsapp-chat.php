<?php
/**
 * Plugin Name: Jaserie WhatsApp Chat
 * Description: A lightweight WhatsApp chat button for WordPress and WooCommerce stores.
 * Version: 1.1.0
 * Author: Yap Xin Ling
 * Text Domain: jaserie-whatsapp-chat
 */

if (!defined('ABSPATH')) {
    exit;
}

define('JASERIE_WHATSAPP_VERSION', '1.1.0');

// Default button colour. White text on it has a contrast ratio of about 5:1 (passes WCAG AA).
define('JASERIE_WHATSAPP_DEFAULT_COLOR', '#008069');

// Default colour used by version 1.0.0. White text on it is only about 2:1.
define('JASERIE_WHATSAPP_OLD_DEFAULT_COLOR', '#25d366');

// Days used by the office-hours schedule, Monday first.
function jaserie_whatsapp_get_days() {
    return array(
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday'
    );
}

// Default schedule: Monday to Friday 09:00-18:00, weekends closed.
function jaserie_whatsapp_get_default_schedule() {
    $schedule = array();

    foreach (array_keys(jaserie_whatsapp_get_days()) as $day) {
        $schedule[$day] = array(
            'closed' => in_array($day, array('sat', 'sun'), true) ? 1 : 0,
            'open' => '09:00',
            'close' => '18:00'
        );
    }

    return $schedule;
}

// Return the plugin settings with default values.
function jaserie_whatsapp_get_settings() {
    $defaults = array(
        'enabled' => 1,
        'phone_number' => '',
        'message' => 'Hi, I am interested in {product_name}.',
        'button_text' => 'Chat with us',
        'background_color' => JASERIE_WHATSAPP_DEFAULT_COLOR,
        'position' => 'right',
        'excluded_pages' => array(),
        'hide_on_checkout' => 1,
        'bubble_enabled' => 1,
        'bubble_text' => 'Need help choosing a pillow?',
        'office_hours_enabled' => 0,
        'office_hours' => jaserie_whatsapp_get_default_schedule()
    );

    $settings = get_option('jaserie_whatsapp_settings', array());
    $settings = wp_parse_args(is_array($settings) ? $settings : array(), $defaults);

    // Fill in any day or field missing from a saved schedule.
    $saved_schedule = is_array($settings['office_hours']) ? $settings['office_hours'] : array();
    $schedule = array();

    foreach ($defaults['office_hours'] as $day => $day_defaults) {
        $schedule[$day] = isset($saved_schedule[$day]) && is_array($saved_schedule[$day])
            ? wp_parse_args($saved_schedule[$day], $day_defaults)
            : $day_defaults;
    }

    $settings['office_hours'] = $schedule;

    return $settings;
}

// Convert a phone number to the digits-only international format used by wa.me.
// Malaysian local numbers beginning with 0 get the 60 country code.
function jaserie_whatsapp_normalise_phone($raw) {
    $digits = preg_replace('/\D+/', '', (string) $raw);

    if ($digits === '') {
        return '';
    }

    if (strpos($digits, '00') === 0) {
        // International dialling prefix, e.g. 0060123456789.
        $digits = substr($digits, 2);
    } elseif ($digits[0] === '0') {
        // Malaysian local format, e.g. 012-345 6789 or 03-1234 5678.
        $digits = '60' . substr($digits, 1);
    }

    return $digits;
}

// General international length check: 8 to 15 digits (E.164 maximum is 15).
function jaserie_whatsapp_is_valid_phone($number) {
    return (bool) preg_match('/^\d{8,15}$/', (string) $number);
}

// Check that a time uses the 24-hour HH:MM format.
function jaserie_whatsapp_is_valid_time($time) {
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $time);
}

// Convert HH:MM to minutes after midnight.
function jaserie_whatsapp_time_to_minutes($time) {
    $parts = explode(':', (string) $time);
    $hours = isset($parts[0]) ? (int) $parts[0] : 0;
    $minutes = isset($parts[1]) ? (int) $parts[1] : 0;

    return $hours * 60 + $minutes;
}

// Relative luminance of a hex colour (WCAG 2.x), or null if the colour is not valid.
function jaserie_whatsapp_relative_luminance($hex) {
    $hex = ltrim((string) $hex, '#');

    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }

    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return null;
    }

    $channels = array();

    foreach (array(0, 2, 4) as $offset) {
        $value = hexdec(substr($hex, $offset, 2)) / 255;
        $channels[] = $value <= 0.03928
            ? $value / 12.92
            : pow(($value + 0.055) / 1.055, 2.4);
    }

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

// Contrast ratio between a colour and white text (or another colour). Returns 0 for invalid colours.
function jaserie_whatsapp_contrast_ratio($hex, $against = '#ffffff') {
    $first = jaserie_whatsapp_relative_luminance($hex);
    $second = jaserie_whatsapp_relative_luminance($against);

    if ($first === null || $second === null) {
        return 0.0;
    }

    return (max($first, $second) + 0.05) / (min($first, $second) + 0.05);
}

// Check whether a moment falls inside the office-hours schedule.
// - Opening time is inclusive, closing time is exclusive.
// - A closed day is closed all day.
// - If closing is earlier than opening, the shift runs past midnight and the
//   early hours belong to the day the shift started.
// - Equal opening and closing times mean open all day.
// The same rules are implemented in assets/script.js (isOpen).
function jaserie_whatsapp_is_within_office_hours(array $schedule, DateTimeInterface $now) {
    $days = array_keys(jaserie_whatsapp_get_days());
    $today_index = (int) $now->format('N') - 1;
    $minute = (int) $now->format('G') * 60 + (int) $now->format('i');

    $today = $days[$today_index];
    $yesterday = $days[($today_index + 6) % 7];

    if (isset($schedule[$today]) && empty($schedule[$today]['closed'])) {
        $open = jaserie_whatsapp_time_to_minutes($schedule[$today]['open']);
        $close = jaserie_whatsapp_time_to_minutes($schedule[$today]['close']);

        if ($open === $close) {
            return true;
        }

        if ($open < $close && $minute >= $open && $minute < $close) {
            return true;
        }

        if ($open > $close && $minute >= $open) {
            return true;
        }
    }

    // The part of yesterday's overnight shift that continues after midnight.
    if (isset($schedule[$yesterday]) && empty($schedule[$yesterday]['closed'])) {
        $open = jaserie_whatsapp_time_to_minutes($schedule[$yesterday]['open']);
        $close = jaserie_whatsapp_time_to_minutes($schedule[$yesterday]['close']);

        if ($open > $close && $minute < $close) {
            return true;
        }
    }

    return false;
}

// Sanitize settings before saving them.
function jaserie_whatsapp_sanitize_settings($input) {
    $input = is_array($input) ? $input : array();

    // Previously saved values, used when a submitted value is invalid.
    $previous = jaserie_whatsapp_get_settings();

    $sanitized = array();

    $sanitized['enabled'] = !empty($input['enabled']) ? 1 : 0;

    // Normalise the phone number. Keep the previous number if the new one is clearly invalid.
    $raw_phone = isset($input['phone_number'])
        ? trim(sanitize_text_field($input['phone_number']))
        : '';

    if ($raw_phone === '') {
        $sanitized['phone_number'] = '';
    } else {
        $phone = jaserie_whatsapp_normalise_phone($raw_phone);

        if (jaserie_whatsapp_is_valid_phone($phone)) {
            $sanitized['phone_number'] = $phone;
        } else {
            $sanitized['phone_number'] = $previous['phone_number'];

            add_settings_error(
                'jaserie_whatsapp_settings',
                'jaserie_whatsapp_invalid_phone',
                'The WhatsApp phone number must contain 8 to 15 digits including the country code. The previous number has been kept.'
            );
        }
    }

    $sanitized['message'] = isset($input['message'])
        ? sanitize_textarea_field($input['message'])
        : '';

    $sanitized['button_text'] = isset($input['button_text'])
        ? sanitize_text_field($input['button_text'])
        : 'Chat with us';

    $sanitized['background_color'] = isset($input['background_color'])
        ? sanitize_hex_color($input['background_color'])
        : JASERIE_WHATSAPP_DEFAULT_COLOR;

    if (empty($sanitized['background_color'])) {
        $sanitized['background_color'] = JASERIE_WHATSAPP_DEFAULT_COLOR;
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

    $sanitized['hide_on_checkout'] = !empty($input['hide_on_checkout']) ? 1 : 0;

    $sanitized['bubble_enabled'] = !empty($input['bubble_enabled']) ? 1 : 0;

    $sanitized['bubble_text'] = isset($input['bubble_text'])
        ? sanitize_text_field($input['bubble_text'])
        : '';

    $sanitized['office_hours_enabled'] = !empty($input['office_hours_enabled']) ? 1 : 0;

    // Office-hours schedule: known days and HH:MM times only.
    $input_hours = isset($input['office_hours']) && is_array($input['office_hours'])
        ? $input['office_hours']
        : array();

    $sanitized['office_hours'] = array();
    $invalid_time = false;

    foreach (array_keys(jaserie_whatsapp_get_days()) as $day) {
        $day_input = isset($input_hours[$day]) && is_array($input_hours[$day])
            ? $input_hours[$day]
            : array();

        $closed = !empty($day_input['closed']) ? 1 : 0;

        $sanitized['office_hours'][$day] = array(
            'closed' => $closed
        );

        foreach (array('open', 'close') as $field) {
            $submitted = isset($day_input[$field]);
            $value = $submitted
                ? sanitize_text_field($day_input[$field])
                : '';

            if (jaserie_whatsapp_is_valid_time($value)) {
                $sanitized['office_hours'][$day][$field] = $value;
            } else {
                $sanitized['office_hours'][$day][$field] = $previous['office_hours'][$day][$field];

                // Only report times that were submitted for an open day. Times on a closed
                // day are not used, and a field that was not submitted keeps its previous value.
                if ($submitted && !$closed) {
                    $invalid_time = true;
                }
            }
        }
    }

    if ($invalid_time) {
        add_settings_error(
            'jaserie_whatsapp_settings',
            'jaserie_whatsapp_invalid_time',
            'One or more office-hours times were not in HH:MM format. The previous times have been kept for those days.'
        );
    }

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
    $saved_color = strtolower((string) $settings['background_color']);
    $contrast = jaserie_whatsapp_contrast_ratio($saved_color);
    ?>

    <div class="wrap">
        <h1>Jaserie WhatsApp Chat Settings</h1>

        <p>Configure your WhatsApp chat button for your online store.</p>

        <?php if ($saved_color === JASERIE_WHATSAPP_OLD_DEFAULT_COLOR) : ?>
            <div class="notice notice-warning inline">
                <p>
                    The button colour is <code>#25D366</code>, the default in version 1.0.
                    White text on this colour has low contrast (about 2:1) and is hard to read.
                    This may be the old default or a colour chosen on purpose. The plugin cannot tell
                    which, so it has not changed it. The recommended colour is
                    <code><?php echo esc_html(JASERIE_WHATSAPP_DEFAULT_COLOR); ?></code>:
                    select it below and save to update the button.
                </p>
            </div>
        <?php endif; ?>

        <form method="post" action="options.php">

            <?php settings_fields('jaserie_whatsapp_group'); ?>

            <table class="form-table">

                <tr>
                    <th scope="row">Enable WhatsApp Button</th>
                    <td>
                        <label for="jaserie-enabled">
                            <input
                                type="checkbox"
                                id="jaserie-enabled"
                                name="jaserie_whatsapp_settings[enabled]"
                                value="1"
                                <?php checked($settings['enabled'], 1); ?>
                            />
                            Show the WhatsApp button on the website
                        </label>
                    </td>
                </tr>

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
                            placeholder="012-345 6789"
                        />
                        <p class="description">
                            Malaysian numbers can be entered in local format (e.g. 012-345 6789 or 03-1234 5678)
                            or with the country code (e.g. +60 12-345 6789). For other countries, include the
                            country code. The number is saved as digits only, e.g. 60123456789.
                            After saving, test the button once to confirm it opens the correct WhatsApp account.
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
                        <p class="description">
                            The button text is white, so choose a dark colour.
                            Recommended: <?php echo esc_html(JASERIE_WHATSAPP_DEFAULT_COLOR); ?>.
                        </p>
                        <?php if ($contrast < 4.5) : ?>
                            <p class="description">
                                <strong>Low contrast:</strong> white text on the saved colour has a contrast ratio of
                                <?php echo esc_html(number_format($contrast, 1)); ?>:1. At least 4.5:1 is recommended.
                            </p>
                        <?php endif; ?>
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
                    <th scope="row">Help Bubble</th>
                    <td>
                        <label for="jaserie-bubble-enabled">
                            <input
                                type="checkbox"
                                id="jaserie-bubble-enabled"
                                name="jaserie_whatsapp_settings[bubble_enabled]"
                                value="1"
                                <?php checked($settings['bubble_enabled'], 1); ?>
                            />
                            Show a closable message bubble above the button
                        </label>
                        <p class="description">
                            When a visitor closes the bubble, it stays closed until their browser session ends.
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="jaserie-bubble-text">Bubble Text</label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="jaserie-bubble-text"
                            name="jaserie_whatsapp_settings[bubble_text]"
                            value="<?php echo esc_attr($settings['bubble_text']); ?>"
                            class="regular-text"
                        />
                    </td>
                </tr>

                <tr>
                    <th scope="row">Hide on Checkout</th>
                    <td>
                        <label for="jaserie-hide-checkout">
                            <input
                                type="checkbox"
                                id="jaserie-hide-checkout"
                                name="jaserie_whatsapp_settings[hide_on_checkout]"
                                value="1"
                                <?php checked($settings['hide_on_checkout'], 1); ?>
                            />
                            Hide the button on the WooCommerce checkout and order-received (thank-you) pages
                        </label>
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

            <h2>Office Hours</h2>

            <table class="form-table">

                <tr>
                    <th scope="row">Enable Office Hours</th>
                    <td>
                        <label for="jaserie-office-hours-enabled">
                            <input
                                type="checkbox"
                                id="jaserie-office-hours-enabled"
                                name="jaserie_whatsapp_settings[office_hours_enabled]"
                                value="1"
                                <?php checked($settings['office_hours_enabled'], 1); ?>
                            />
                            Only show the button and bubble during the hours below
                        </label>
                        <p class="description">
                            Times use the site timezone (<?php echo esc_html(wp_timezone_string()); ?>),
                            set in Settings &rarr; General.
                            The opening time is included and the closing time is not, so 09:00&ndash;18:00
                            closes at exactly 18:00. If the closing time is earlier than the opening time,
                            the hours run past midnight. The same opening and closing time means open all day.
                        </p>
                    </td>
                </tr>

                <?php foreach (jaserie_whatsapp_get_days() as $day => $day_label) : ?>
                    <?php $day_hours = $settings['office_hours'][$day]; ?>
                    <tr>
                        <th scope="row"><?php echo esc_html($day_label); ?></th>
                        <td>
                            <label for="jaserie-open-<?php echo esc_attr($day); ?>">Open</label>
                            <input
                                type="time"
                                id="jaserie-open-<?php echo esc_attr($day); ?>"
                                name="jaserie_whatsapp_settings[office_hours][<?php echo esc_attr($day); ?>][open]"
                                value="<?php echo esc_attr($day_hours['open']); ?>"
                            />

                            <label for="jaserie-close-<?php echo esc_attr($day); ?>">Close</label>
                            <input
                                type="time"
                                id="jaserie-close-<?php echo esc_attr($day); ?>"
                                name="jaserie_whatsapp_settings[office_hours][<?php echo esc_attr($day); ?>][close]"
                                value="<?php echo esc_attr($day_hours['close']); ?>"
                            />

                            <label for="jaserie-closed-<?php echo esc_attr($day); ?>">
                                <input
                                    type="checkbox"
                                    id="jaserie-closed-<?php echo esc_attr($day); ?>"
                                    name="jaserie_whatsapp_settings[office_hours][<?php echo esc_attr($day); ?>][closed]"
                                    value="1"
                                    <?php checked($day_hours['closed'], 1); ?>
                                />
                                Closed
                            </label>
                        </td>
                    </tr>
                <?php endforeach; ?>

            </table>

            <?php submit_button('Save Settings'); ?>

        </form>
    </div>

    <?php
}

// Check whether the current page is the WooCommerce checkout or order-received (thank-you) page.
// Both are checked explicitly: is_checkout() only covers the thank-you page when its URL sits under the checkout page.
function jaserie_whatsapp_is_checkout_context() {
    if (function_exists('is_checkout') && is_checkout()) {
        return true;
    }

    if (function_exists('is_order_received_page') && is_order_received_page()) {
        return true;
    }

    return false;
}

// General eligibility: whether the widget may appear on the current page at all.
// Covers the global setting, phone number, page exclusions and checkout exclusions.
// It does not depend on the time of day; office hours are handled separately.
function jaserie_whatsapp_is_eligible($settings) {
    if (is_admin()) {
        return false;
    }

    if (empty($settings['enabled'])) {
        return false;
    }

    if (!jaserie_whatsapp_is_valid_phone(jaserie_whatsapp_normalise_phone($settings['phone_number']))) {
        return false;
    }

    // Hide the button on pages selected by the administrator.
    if (!empty($settings['excluded_pages'])) {

        // Check whether the current page is a normal WordPress page.
        if (is_page($settings['excluded_pages'])) {
            return false;
        }

        // Check whether the current page is the WooCommerce Shop page.
        if (function_exists('is_shop') && is_shop()) {
            $shop_page_id = wc_get_page_id('shop');

            if (in_array($shop_page_id, $settings['excluded_pages'], true)) {
                return false;
            }
        }
    }

    if (!empty($settings['hide_on_checkout']) && jaserie_whatsapp_is_checkout_context()) {
        return false;
    }

    return true;
}

// Return the product name as plain text, without HTML entities such as &#038;.
function jaserie_whatsapp_get_product_name($product_id) {
    $name = '';

    if (function_exists('wc_get_product')) {
        $product = wc_get_product($product_id);

        if ($product) {
            $name = $product->get_name();
        }
    }

    if ($name === '') {
        $name = get_post_field('post_title', $product_id, 'raw');
    }

    return html_entity_decode(wp_strip_all_tags((string) $name), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// CSS selectors for controls the button must never cover. Themes can change the list with this filter.
function jaserie_whatsapp_get_protected_selectors() {
    $selectors = array(
        '.single_add_to_cart_button',
        'form.cart',
        '.quantity',
        '.variations',
        '.checkout-button',
        '#place_order',
        '.wc-block-components-button',
        '.wc-block-cart__submit-button',
        '[class*="sticky-add-to-cart"]'
    );

    return array_values((array) apply_filters('jaserie_whatsapp_protected_selectors', $selectors));
}

// Load the frontend stylesheet and script on eligible pages only.
function jaserie_whatsapp_enqueue_styles() {
    $settings = jaserie_whatsapp_get_settings();

    if (!jaserie_whatsapp_is_eligible($settings)) {
        return;
    }

    wp_enqueue_style(
        'jaserie-whatsapp-style',
        plugin_dir_url(__FILE__) . 'assets/style.css',
        array(),
        JASERIE_WHATSAPP_VERSION
    );

    wp_enqueue_script(
        'jaserie-whatsapp-script',
        plugin_dir_url(__FILE__) . 'assets/script.js',
        array(),
        JASERIE_WHATSAPP_VERSION,
        true
    );

    wp_localize_script(
        'jaserie-whatsapp-script',
        'jaserieWhatsApp',
        array(
            'protectedSelectors' => jaserie_whatsapp_get_protected_selectors()
        )
    );
}
add_action('wp_enqueue_scripts', 'jaserie_whatsapp_enqueue_styles');

// Office-hours data for the frontend script, so a cached page can still open and close on time.
function jaserie_whatsapp_get_office_hours_config($settings) {
    $schedule = array();

    foreach ($settings['office_hours'] as $day => $hours) {
        $schedule[$day] = array(
            'closed' => !empty($hours['closed']),
            'open' => jaserie_whatsapp_time_to_minutes($hours['open']),
            'close' => jaserie_whatsapp_time_to_minutes($hours['close'])
        );
    }

    $timezone_string = wp_timezone_string();

    // Intl.DateTimeFormat needs a named timezone. Sites using a manual offset such as "+08:00"
    // rely on offsetMinutes instead.
    $named_timezone = (strpos($timezone_string, '/') !== false || $timezone_string === 'UTC')
        ? $timezone_string
        : '';

    return array(
        'schedule' => $schedule,
        'timezone' => $named_timezone,
        'offsetMinutes' => (int) (current_datetime()->getOffset() / 60)
    );
}

// Display the WhatsApp button on eligible frontend pages.
function jaserie_whatsapp_display_button() {
    $settings = jaserie_whatsapp_get_settings();

    if (!jaserie_whatsapp_is_eligible($settings)) {
        return;
    }

    $message = $settings['message'];

    // Add the WooCommerce product name to product-page messages.
    if (function_exists('is_product') && is_product()) {
        $product_name = jaserie_whatsapp_get_product_name(get_queried_object_id());

        if (strpos($message, '{product_name}') !== false) {
            $message = str_replace('{product_name}', $product_name, $message);
        } else {
            $message .= ' Product: ' . $product_name . '.';
        }
    } else {
        $message = str_replace('{product_name}', 'your products', $message);
    }

    $whatsapp_url = 'https://wa.me/' . jaserie_whatsapp_normalise_phone($settings['phone_number'])
        . '?text=' . rawurlencode($message);

    $position_class = $settings['position'] === 'left'
        ? 'jaserie-whatsapp-left'
        : 'jaserie-whatsapp-right';

    // Office hours only set the initial state. On eligible pages the markup and script are always
    // output, so the script can show the widget when the shop opens, even on a cached page.
    $office_hours_enabled = !empty($settings['office_hours_enabled']);
    $initially_closed = $office_hours_enabled
        && !jaserie_whatsapp_is_within_office_hours($settings['office_hours'], current_datetime());

    $show_bubble = !empty($settings['bubble_enabled']) && $settings['bubble_text'] !== '';
    ?>

    <div
        class="jaserie-whatsapp <?php echo esc_attr($position_class); ?>"
        <?php if ($office_hours_enabled) : ?>
            data-office-hours="<?php echo esc_attr(wp_json_encode(jaserie_whatsapp_get_office_hours_config($settings))); ?>"
        <?php endif; ?>
        <?php if ($initially_closed) : ?>
            hidden
        <?php endif; ?>
    >

    <?php if ($show_bubble) : ?>
        <div class="jaserie-whatsapp-bubble" hidden>
            <a
                href="<?php echo esc_url($whatsapp_url); ?>"
                class="jaserie-whatsapp-bubble-text"
                target="_blank"
                rel="noopener noreferrer"
            ><?php echo esc_html($settings['bubble_text']); ?></a>

            <button type="button" class="jaserie-whatsapp-bubble-close" aria-label="Close message">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <a
        href="<?php echo esc_url($whatsapp_url); ?>"
        class="jaserie-whatsapp-button"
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

    </div>

    <?php
}
add_action('wp_footer', 'jaserie_whatsapp_display_button');
