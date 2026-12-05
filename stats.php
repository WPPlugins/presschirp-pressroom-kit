<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

function original_url($id) {
    return (wp_attachment_is_image($id) ? wp_get_original_image_url($id) : false) ?: wp_get_attachment_url($id);
}


function stats_table() {
    global $wpdb;
    return $wpdb->prefix . 'pcpk_counts';
}
function install_stats() {
    if (get_option('pcpk_stats_schema') === '1') { return; }
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = stats_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        release_id bigint(20) unsigned NOT NULL,
        event varchar(12) NOT NULL,
        asset_id bigint(20) unsigned NOT NULL DEFAULT 0,
        hits bigint(20) unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (release_id,event,asset_id)
    ) $charset;");
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time schema confirmation after dbDelta; a cache cannot confirm a table was created.
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
        update_option('pcpk_stats_schema', '1', false);
        add_option('pcpk_stats_since', time(), '', false);
    }
}
// Also runs after a ZIP update, which does not necessarily fire activation hooks.
add_action('init', __NAMESPACE__ . '\\install_stats', 5);

function request_header($name, $default = '') {
    return isset($_SERVER[$name]) && is_string($_SERVER[$name]) ? sanitize_text_field(wp_unslash($_SERVER[$name])) : $default;
}
function stats_should_count($post) {
    if (!settings()['statistics']) { return false; }
    if (!$post || $post->post_type !== 'pcpk_release' || $post->post_status !== 'publish' || post_password_required($post) || current_user_can('edit_post', $post->ID)) { return false; }
    if (request_header('REQUEST_METHOD', 'GET') === 'HEAD') { return false; }
    $purpose = request_header('HTTP_SEC_PURPOSE') . ' ' . request_header('HTTP_PURPOSE');
    if (stripos($purpose, 'prefetch') !== false) { return false; }
    // Read transiently, never store IP addresses, user agents or visitor identifiers.
    return !preg_match('/bot|crawler|spider|slurp|headless|preview/i', request_header('HTTP_USER_AGENT'));
}
function acquire_stats_rate_lock($key) {
    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic option-row operations implement the public, short-lived rate lock and must bypass caches.
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $errors = $wpdb->suppress_errors(true);
        $added = $wpdb->insert($wpdb->options, array('option_name' => $key, 'option_value' => (string) time(), 'autoload' => 'off'));
        $wpdb->suppress_errors($errors);
        if ($added === 1) { return true; }
        $locked_at = (int) $wpdb->get_var($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, $key));
        if ($locked_at && $locked_at < time() - 10) { $wpdb->delete($wpdb->options, array('option_name' => $key), array('%s')); }
        usleep(10000);
    }
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    return false;
}
function delete_stats_rate_option($key) {
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Deletes the short-lived lock atomically and clears the matching object-cache value.
    $wpdb->delete($wpdb->options, array('option_name' => $key), array('%s'));
    wp_cache_delete($key, 'options');
}
function clean_stats_rate_counters($bucket) {
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Infrequent cleanup of plugin-owned, short-lived lock rows.
    $keys = $wpdb->get_col($wpdb->prepare('SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like('pcpk_stat_rate_') . '%'));
    foreach ($keys as $key) {
        $suffix = strrchr($key, '_');
        if ($suffix !== false && (int) substr($suffix, 1) < $bucket - 2) { delete_stats_rate_option($key); }
    }
}
function record_stat($post, $event, $asset_id = 0) {
    if (!stats_should_count($post) || !in_array($event, array('view', 'pdf', 'zip', 'file'), true) || get_option('pcpk_stats_schema') !== '1') { return false; }
    global $wpdb;
    $table = stats_table();
    $asset_id = $event === 'file' ? absint($asset_id) : 0;
    if ($event === 'file' && !selected_download($post->ID, $asset_id)) { return false; }
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public PressChirp extension hook.
    $limit = absint(apply_filters('pcpk_stats_rate_limit', 10, $post, $event));
    if ($limit) {
        $bucket = (int) floor(time() / MINUTE_IN_SECONDS);
        $lock = 'pcpk_stat_lock_' . absint($post->ID) . '_' . $event . '_' . $bucket;
        if (!acquire_stats_rate_lock($lock)) { return false; }
        try {
            $key = 'pcpk_stat_rate_' . absint($post->ID) . '_' . $event . '_' . $bucket;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read inside the same atomic rate-lock critical section.
            $stored = $wpdb->get_var($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, $key));
            $hits = is_null($stored) ? 0 : (int) $stored;
            if ($hits >= $limit) { return false; }
            if (is_null($stored)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic option insert while the rate lock is held.
                $wpdb->insert($wpdb->options, array('option_name' => $key, 'option_value' => '1', 'autoload' => 'off'));
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic option update while the rate lock is held.
                $wpdb->update($wpdb->options, array('option_value' => (string) ($hits + 1)), array('option_name' => $key), array('%s'), array('%s'));
            }
            wp_cache_delete($key, 'options');
        } finally {
            delete_stats_rate_option($lock);
        }
        if (wp_rand(1, 100) === 1) { clean_stats_rate_counters($bucket); }
    }
    // The composite primary key makes increments safe under concurrent requests.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Prepared atomic increment on the plugin-owned statistics table.
    $result = $wpdb->query($wpdb->prepare("INSERT INTO %i (release_id,event,asset_id,hits) VALUES (%d,%s,%d,1) ON DUPLICATE KEY UPDATE hits = hits + 1", $table, $post->ID, $event, $asset_id));
    wp_cache_delete('release_' . $post->ID, 'pcpk_counts');
    return $result !== false;
}
function release_stats($post_id) {
    $cache_key = 'release_' . $post_id;
    $cached = wp_cache_get($cache_key, 'pcpk_counts');
    if ($cached !== false) { return $cached; }
    $stats = array('view' => 0, 'pdf' => 0, 'zip' => 0, 'files' => array(), 'downloads' => 0);
    if (get_option('pcpk_stats_schema') !== '1') { return $stats; }
    global $wpdb;
    $table = stats_table();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- The result is cached above by release ID.
    $rows = $wpdb->get_results($wpdb->prepare("SELECT event,asset_id,hits FROM %i WHERE release_id = %d", $table, $post_id));
    foreach ($rows as $row) {
        if ($row->event === 'file') { $stats['files'][(int) $row->asset_id] = (int) $row->hits; }
        elseif (isset($stats[$row->event])) { $stats[$row->event] = (int) $row->hits; }
    }
    $stats['downloads'] = $stats['pdf'] + $stats['zip'] + array_sum($stats['files']);
    wp_cache_set($cache_key, $stats, 'pcpk_counts');
    return $stats;
}
function view_token($id) { return wp_hash('pcpk-view-' . absint($id), 'nonce'); }
add_action('wp_enqueue_scripts', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This only skips public, read-only counting for export requests.
    if (!is_singular('pcpk_release') || is_preview() || isset($_GET['pcpk_export'])) { return; }
    $post = get_queried_object();
    if (!stats_should_count($post)) { return; }
    wp_enqueue_script('pcpk-stats', plugins_url('assets/stats.js', __FILE__), array(), '1.1.7', true);
    wp_localize_script('pcpk-stats', 'pcpkStats', array('url' => admin_url('admin-ajax.php'), 'id' => $post->ID, 'token' => view_token($post->ID)));
});
function receive_view() {
    nocache_headers();
    if (request_header('REQUEST_METHOD') !== 'POST') { wp_send_json_error(null, 405); }
    // phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Cached public pages use the signed per-release token verified immediately below instead of an expiring user nonce.
    $id = isset($_POST['id']) && is_scalar($_POST['id']) ? absint($_POST['id']) : 0;
    $token = isset($_POST['token']) && is_string($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';
    // phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
    // A stable, per-release token works on cached pages without expired nonces.
    if (!$id || !hash_equals(view_token($id), $token)) { wp_send_json_error(null, 403); }
    $post = get_post($id);
    if (!stats_should_count($post)) { wp_send_json_success(array('counted' => false)); }
    wp_send_json_success(array('counted' => record_stat($post, 'view')));
}
add_action('wp_ajax_pcpk_record_view', __NAMESPACE__ . '\\receive_view');
add_action('wp_ajax_nopriv_pcpk_record_view', __NAMESPACE__ . '\\receive_view');

add_filter('manage_pcpk_release_posts_columns', function ($columns) {
    $result = array();
    foreach ($columns as $key => $label) {
        $result[$key] = $label;
        if ($key === 'title') {
            $result['pcpk_views'] = __('Views', 'presschirp-pressroom-kit');
            $result['pcpk_download_counts'] = __('Downloads', 'presschirp-pressroom-kit');
        }
    }
    return $result;
});
add_action('manage_pcpk_release_posts_custom_column', function ($column, $post_id) {
    if (!in_array($column, array('pcpk_views', 'pcpk_download_counts'), true) || !current_user_can('edit_post', $post_id)) { return; }
    if (get_option('pcpk_stats_schema') !== '1') { echo '—'; return; }
    $stats = release_stats($post_id);
    if ($column === 'pcpk_views') { echo esc_html(number_format_i18n($stats['view'])); return; }
    echo '<strong>' . esc_html(number_format_i18n($stats['downloads'])) . '</strong><details><summary>' . esc_html__('Breakdown', 'presschirp-pressroom-kit') . '</summary><ul>';
    // PDF/ZIP rows only appear where those exports exist or were counted before.
    foreach (array('pdf' => 'PDF', 'zip' => 'ZIP') as $kind => $label) {
        if (pro_enabled() || $stats[$kind]) { echo '<li>' . esc_html($label) . ': ' . esc_html(number_format_i18n($stats[$kind])) . '</li>'; }
    }
    $rows = get_post_meta($post_id, '_pcpk_downloads', true);
    $ids = array_keys($stats['files']);
    foreach (is_array($rows) ? $rows : array() as $row) { $ids[] = absint($row['id'] ?? 0); }
    foreach (array_unique(array_filter($ids)) as $id) {
        $name = get_the_title($id) ?: __('Removed file', 'presschirp-pressroom-kit');
        $url = original_url($id);
        $filename = $url ? rawurldecode(basename((string) wp_parse_url($url, PHP_URL_PATH))) : '';
        echo '<li>' . esc_html($name . ' (#' . $id . ')' . ($filename ? ' · ' . $filename : '')) . ': <strong>' . esc_html(number_format_i18n($stats['files'][$id] ?? 0)) . '</strong></li>';
    }
    echo '</ul></details>';
}, 10, 2);
add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if ($hook !== 'edit.php' || !$screen || $screen->post_type !== 'pcpk_release') { return; }
    wp_enqueue_style('pcpk-admin', plugins_url('assets/admin.css', __FILE__), array(), '1.1.7');
});
add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'edit-pcpk_release') { return; }
    if (!settings()['overview_page']) {
        echo '<div class="notice notice-info"><p><a href="' . esc_url(admin_url('edit.php?post_type=pcpk_release&page=pcpk-settings')) . '">' . esc_html__('Set up your press overview', 'presschirp-pressroom-kit') . '</a></p></div>';
    }
    if (get_option('pcpk_stats_schema') !== '1') {
        echo '<div class="notice notice-error"><p>' . esc_html__('Statistics storage could not be created. Please check database permissions.', 'presschirp-pressroom-kit') . '</p></div>';
        return;
    }
    echo '<div class="notice notice-info"><p>' . esc_html__('Counting since', 'presschirp-pressroom-kit') . ' ' . esc_html(wp_date(get_option('date_format'), (int) get_option('pcpk_stats_since'))) . '. ' . esc_html__('Views are page loads, not unique visitors. Downloads count requests, not completed transfers. Up to 10 events per release and type count each minute. Editors and recognised bots are excluded. ZIP counts once, not per included file.', 'presschirp-pressroom-kit') . '</p></div>';
    if (!settings()['statistics']) { echo '<div class="notice notice-warning"><p>' . esc_html__('Counting is disabled. Previous counts are preserved.', 'presschirp-pressroom-kit') . '</p></div>'; }
});
add_action('before_delete_post', function ($id, $post) {
    if ($post->post_type !== 'pcpk_release' || get_option('pcpk_stats_schema') !== '1') { return; }
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Remove rows for the deleted post from the plugin-owned table.
    $wpdb->delete(stats_table(), array('release_id' => $id), array('%d'));
    wp_cache_delete('release_' . $id, 'pcpk_counts');
}, 10, 2);
