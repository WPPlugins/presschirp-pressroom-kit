<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

function legacy_edition_active() {
    $legacy = array('wirebird-press-kit/wirebird-press-kit.php', 'wirebird-press-kit-premium/wirebird-press-kit.php');
    $active = (array) get_option('active_plugins', array());
    if (is_multisite()) { $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', array()))); }
    return (bool) array_intersect($legacy, $active);
}

/** Upgrade data created by the pre-PressChirp prefix. Never delete the old metadata or counters. */
function migrate_legacy_data() {
    if (get_option('pcpk_prefix_migration') === '1') { return; }
    if (legacy_edition_active()) { return; }
    global $wpdb;

    // Copy site settings before the new schema is initialized. Existing new values win.
    foreach (array('settings', 'retired_overviews', 'stats_since') as $suffix) {
        $old = get_option('wbpk_' . $suffix, null);
        if ($old !== null && get_option('pcpk_' . $suffix, null) === null) {
            add_option('pcpk_' . $suffix, $old, '', false);
            if (get_option('pcpk_' . $suffix, null) === null) { return; }
        }
    }

    // Create the new table and copy counters once. The old table is kept for recovery.
    $old_table = $wpdb->prefix . 'wbpk_counts';
    $old_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($old_table))) === $old_table;
    if ($wpdb->last_error) { return; }
    if ($old_exists) {
        install_stats();
        $new_table = stats_table();
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($new_table))) !== $new_table) { return; }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Copy legacy aggregate counters without altering the source table.
        if ($wpdb->query($wpdb->prepare('INSERT IGNORE INTO %i (release_id,event,asset_id,hits) SELECT release_id,event,asset_id,hits FROM %i', $new_table, $old_table)) === false) { return; }
    }

    // Copy metadata first, retaining the old values. Keep post IDs and public permalinks.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Find all legacy posts, including trashed and auto-draft records.
    $ids = $wpdb->get_col($wpdb->prepare('SELECT ID FROM %i WHERE post_type IN (%s,%s)', $wpdb->posts, 'wbpk_release', 'wbpk_contact'));
    if ($wpdb->last_error) { return; }
    foreach ($ids as $id) {
        $id = (int) $id;
        foreach (array('preview', 'contact_id', 'contact_details', 'downloads') as $suffix) {
            $old_key = '_wbpk_' . $suffix;
            $new_key = '_pcpk_' . $suffix;
            if (metadata_exists('post', $id, $old_key) && !metadata_exists('post', $id, $new_key)) {
                foreach (get_post_meta($id, $old_key, false) as $value) {
                    if (add_post_meta($id, $new_key, wp_slash($value)) === false) { return; }
                }
            }
        }
    }

    // Preserve WPML language groups when its translation table exists.
    $translations = $wpdb->prefix . 'icl_translations';
    $has_translations = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($translations))) === $translations;
    if ($wpdb->last_error) { return; }
    if ($has_translations) {
        foreach (array('release', 'contact') as $type) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Rename only the plugin's legacy WPML element types.
            if ($wpdb->update($translations, array('element_type' => 'post_pcpk_' . $type), array('element_type' => 'post_wbpk_' . $type)) === false) { return; }
        }
    }

    foreach (array('release', 'contact') as $type) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Preserve IDs and status while updating the two legacy post types.
        $updated = $wpdb->update($wpdb->posts, array('post_type' => 'pcpk_' . $type), array('post_type' => 'wbpk_' . $type));
        // A previous type may already have been updated if this step fails.
        foreach ($ids as $id) { clean_post_cache((int) $id); }
        if ($updated === false) { return; }
    }
    wp_clear_scheduled_hook('wbpk_cleanup_bundles');
    update_option('pcpk_prefix_migration', '1', false);
    if ($ids) { add_action('init', 'flush_rewrite_rules', 99); }
}
add_action('init', __NAMESPACE__ . '\\migrate_legacy_data', 1);

add_action('admin_notices', function () {
    if (current_user_can('manage_options') && get_option('pcpk_prefix_migration') !== '1') {
        $message = legacy_edition_active()
            ? __('Deactivate the earlier Wirebird edition to finish the PressChirp data migration.', 'presschirp-pressroom-kit')
            : __('PressChirp could not finish migrating earlier data. Check database permissions and try again; the original metadata and statistics have been retained.', 'presschirp-pressroom-kit');
        echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
    }
});
