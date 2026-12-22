<?php
/**
 * Remove Jaserie WhatsApp Chat settings when the plugin is deleted.
 *
 * WordPress runs this file only when an administrator deletes the plugin from
 * Plugins > Installed Plugins. Deactivating the plugin keeps the settings.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

if (is_multisite()) {
    $jaserie_whatsapp_site_ids = get_sites(array('fields' => 'ids', 'number' => 0));

    foreach ($jaserie_whatsapp_site_ids as $jaserie_whatsapp_site_id) {
        switch_to_blog($jaserie_whatsapp_site_id);
        delete_option('jaserie_whatsapp_settings');
        restore_current_blog();
    }
} else {
    delete_option('jaserie_whatsapp_settings');
}
