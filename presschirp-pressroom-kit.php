<?php
/**
 * Plugin Name: PressChirp Pressroom Kit
 * Description: Press room for WordPress: a press release overview, release pages, shared press contacts, web preview images and local statistics, without theme changes.
 * Version: 1.1.7
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: presschirp-pressroom-kit
 */
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;
// Keep the SDK helper in our namespace, including the duplicate-version guard.
if (function_exists(__NAMESPACE__ . '\\pcpk_fs')) {
    pcpk_fs()->set_basename(false, __FILE__);
} else {
function pcpk_fs() {
    global $presschirp_fs;
    if (!isset($presschirp_fs)) {
        require_once __DIR__ . '/vendor/freemius/start.php';
        $presschirp_fs = fs_dynamic_init(array(
            'id' => '45769',
            'slug' => 'presschirp-pressroom-kit',
            'type' => 'plugin',
            'public_key' => 'pk_5a0a1d88ef6376cd22a0c67f14d2b',
            'is_premium' => false,
            'premium_suffix' => 'Pro',
            'premium_slug' => 'presschirp-pressroom-kit-premium',
            'premium_version_basename' => 'presschirp-pressroom-kit-premium/presschirp-pressroom-kit.php',
            'has_premium_version' => true,
            'has_addons' => false,
            'has_paid_plans' => true,
            'is_org_compliant' => true,
            'trial' => array('days' => 4, 'is_require_payment' => true),
            'menu' => array(
                'slug' => 'edit.php?post_type=pcpk_release',
                'first-path' => 'edit.php?post_type=pcpk_release&page=pcpk-settings',
                'contact' => false,
                'support' => false,
            ),
        ));
    }
    return $presschirp_fs;
}
pcpk_fs();
do_action('presschirp_fs_loaded');

require_once __DIR__ . '/licensing.php';
require_once __DIR__ . '/contacts.php';
require_once __DIR__ . '/duplicate.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/help.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/migration.php';

// Monochrome SVG so WordPress can tint it to the active admin color scheme.
function menu_icon() {
    $svg = file_get_contents(__DIR__ . '/assets/menu-icon.svg'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin asset.
    return $svg ? 'data:image/svg+xml;base64,' . base64_encode($svg) : 'dashicons-megaphone'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Data URI required by register_post_type() menu_icon.
}

function other_edition_installed() {
    // The uninstall callback runs before WordPress removes the selected directory.
    return is_file(WP_PLUGIN_DIR . '/presschirp-pressroom-kit/presschirp-pressroom-kit.php')
        && is_file(WP_PLUGIN_DIR . '/presschirp-pressroom-kit-premium/presschirp-pressroom-kit.php');
}
function uninstall_cleanup_site_data() {
    $settings = get_option('pcpk_settings', array());
    if (empty($settings['remove_data'])) { return; }

    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall must include trashed and auto-draft plugin posts; caching is irrelevant during deletion.
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s)",
        'pcpk_release',
        'pcpk_contact'
    ));
    foreach ($ids as $post_id) { wp_delete_post((int) $post_id, true); }
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange -- Remove the plugin-owned statistics table only after explicit opt-in.
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', stats_table()));
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.SchemaChange
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    // Only remove migrated legacy data when the older plugin is no longer installed.
    $legacy_installed = is_file(WP_PLUGIN_DIR . '/wirebird-press-kit/wirebird-press-kit.php')
        || is_file(WP_PLUGIN_DIR . '/wirebird-press-kit-premium/wirebird-press-kit.php');
    if (!$legacy_installed && get_option('pcpk_prefix_migration') === '1') {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.DirectDatabaseQuery.DirectQuery -- Explicit opt-in cleanup of this plugin's retained legacy statistics.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wbpk_counts'));
        foreach (array('wbpk_settings', 'wbpk_stats_schema', 'wbpk_stats_since', 'wbpk_retired_overviews') as $option) { delete_option($option); }
    }
    foreach (array('pcpk_settings', 'pcpk_stats_schema', 'pcpk_stats_since', 'pcpk_retired_overviews', 'pcpk_prefix_migration') as $option) { delete_option($option); }

    $base = realpath(sys_get_temp_dir());
    $dir = $base ? $base . '/pcpk-' . hash_hmac('sha256', home_url(), wp_salt('auth')) : false;
    if ($dir && is_dir($dir)) {
        foreach (glob($dir . '/*') ?: array() as $path) { if (is_file($path) && !is_link($path)) { wp_delete_file($path); } }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        if (\WP_Filesystem()) {
            global $wp_filesystem;
            if ($wp_filesystem instanceof \WP_Filesystem_Base) { $wp_filesystem->rmdir($dir); }
        }
    }
}
function uninstall_cleanup() {
    // Keep shared data while either Free or Pro is still installed (also covers network-active editions).
    if (other_edition_installed()) { return; }
    if (is_multisite()) {
        foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $site_id) {
            switch_to_blog($site_id);
            uninstall_cleanup_site_data();
            restore_current_blog();
        }
        return;
    }
    uninstall_cleanup_site_data();
}
pcpk_fs()->add_action('after_uninstall', __NAMESPACE__ . '\\uninstall_cleanup');

function setup() {
    register_post_type('pcpk_release', array(
        'labels' => array('name' => __('Press releases', 'presschirp-pressroom-kit'), 'singular_name' => __('Press release', 'presschirp-pressroom-kit'), 'add_new_item' => __('Add press release', 'presschirp-pressroom-kit')),
        'public' => true, 'show_in_rest' => true, 'has_archive' => 'press-releases',
        'rewrite' => array('slug' => 'press-release'), 'menu_icon' => menu_icon(),
        'supports' => array('title', 'editor', 'excerpt', 'revisions'),
    ));
    register_contacts();
}
add_action('init', __NAMESPACE__ . '\\setup');
register_activation_hook(__FILE__, function () { setup(); flush_rewrite_rules(); });
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('pcpk_cleanup_bundles'); unregister_post_type('pcpk_release'); flush_rewrite_rules(); });

add_action('add_meta_boxes_pcpk_release', function () {
    add_meta_box('pcpk_assets', __('Press assets and contact', 'presschirp-pressroom-kit'), __NAMESPACE__ . '\\editor', 'pcpk_release', 'normal', 'high');
});
// Put our box first even when an editor previously saved a different order.
add_filter('get_user_option_meta-box-order_pcpk_release', function ($order) {
    $order = is_array($order) ? $order : array();
    foreach ($order as $context => $ids) {
        $order[$context] = implode(',', array_diff(explode(',', (string) $ids), array('pcpk_assets', 'wpseo_meta')));
    }
    // Both boxes must use WordPress's "sorted" priority; "high" precedes it.
    $order['normal'] = 'pcpk_assets,wpseo_meta' . (!empty($order['normal']) ? ',' . $order['normal'] : '');
    return $order;
});
function editor($post) {
    wp_nonce_field('pcpk_save', 'pcpk_nonce');
    $preview = absint(get_post_meta($post->ID, '_pcpk_preview', true));
    ?>
    <div id="pcpk-editor">
        <p><?php esc_html_e('Web preview image — not a press image', 'presschirp-pressroom-kit'); ?>: <span id="pcpk-preview-name"><?php echo esc_html($preview ? get_the_title($preview) : '—'); ?></span></p>
        <p class="description"><?php esc_html_e('For the overview and website display only. Select original press images separately under media downloads.', 'presschirp-pressroom-kit'); ?></p>
        <input id="pcpk-preview" type="hidden" name="pcpk_preview" value="<?php echo esc_attr($preview); ?>">
        <div id="pcpk-preview-image" class="pcpk-admin-preview"><?php if (valid_attachment($preview, true)) { echo wp_get_attachment_image($preview, 'medium'); } ?></div>
        <button type="button" class="button" id="pcpk-select-preview"><?php esc_html_e('Choose web preview image', 'presschirp-pressroom-kit'); ?></button>
        <button type="button" class="button" id="pcpk-clear-preview"><?php esc_html_e('Remove preview', 'presschirp-pressroom-kit'); ?></button>
        <?php if (pro_enabled()) { editor_downloads($post->ID); } else { pro_notice(); } ?>
        <?php contact_select($post->ID); ?>
    </div>
    <?php
}
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'pcpk_release' || $screen->base !== 'post') { return; }
    wp_enqueue_media();
    wp_enqueue_style('pcpk-editor', plugins_url('assets/editor.css', __FILE__), array(), '1.1.7');
    wp_enqueue_script('pcpk-editor', plugins_url('assets/editor.js', __FILE__), array('media-editor', 'jquery-ui-sortable'), '1.1.7', true);
    wp_localize_script('pcpk-editor', 'pcpkEditor', array('ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('pcpk_create_contact'), 'postId' => get_the_ID(), 'error' => __('Contact could not be created. Please try again.', 'presschirp-pressroom-kit'), 'created' => __('Contact created and selected. Save the release.', 'presschirp-pressroom-kit'), 'moved' => __('Download order updated. Save the release.', 'presschirp-pressroom-kit')));
});
function valid_attachment($id, $image = false) {
    return $id && get_post_type($id) === 'attachment' && get_post_status($id) !== 'trash' && (!$image || wp_attachment_is_image($id));
}
function save($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || wp_is_post_revision($post_id)) { return; }
    if (!current_user_can('edit_post', $post_id)) { return; }
    if (!isset($_POST['pcpk_nonce']) || !is_string($_POST['pcpk_nonce'])) { return; }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read and verify the editor nonce before handling any submitted editor data.
    $nonce = sanitize_text_field(wp_unslash($_POST['pcpk_nonce']));
    if (!wp_verify_nonce($nonce, 'pcpk_save')) { return; }
    $preview = isset($_POST['pcpk_preview']) && is_scalar($_POST['pcpk_preview']) ? absint($_POST['pcpk_preview']) : 0;
    $previous_preview = absint(get_post_meta($post_id, '_pcpk_preview', true));
    if (!$preview || (valid_attachment($preview, true) && ($preview === $previous_preview || current_user_can('edit_post', $preview)))) {
        update_post_meta($post_id, '_pcpk_preview', $preview);
    }
    save_contact_selection($post_id);
    if (!pro_enabled()) { return; } // Preserve stored originals while Free is active.
    save_downloads($post_id);
}
add_action('save_post_pcpk_release', __NAMESPACE__ . '\\save');

function styles() {
    wp_enqueue_style('presschirp-pressroom-kit', plugins_url('assets/press.css', __FILE__), array(), '1.1.7');
}
add_action('wp_enqueue_scripts', function () {
    if (is_singular('pcpk_release') || is_post_type_archive('pcpk_release') || (is_singular() && (has_shortcode(get_post()->post_content, 'presschirp') || has_shortcode(get_post()->post_content, 'wirebird_press_kit')))) { styles(); }
});
add_filter('template_include', function ($template) {
    return is_singular('pcpk_release') || is_post_type_archive('pcpk_release') ? __DIR__ . '/templates/press.php' : $template;
});
function cards($query) {
    ob_start();
    $index = 0;
    echo '<div class="pcpk-cards">';
    if (!$query->have_posts()) { echo '<p>' . esc_html__('No press releases yet.', 'presschirp-pressroom-kit') . '</p>'; }
    while ($query->have_posts()) {
        $query->the_post();
        $featured = $index === 0 && (int) $query->get('paged') <= 1;
        $index++;
        $preview = absint(get_post_meta(get_the_ID(), '_pcpk_preview', true));
        $has_image = valid_attachment($preview, true);
        echo '<article class="pcpk-card' . ($featured ? ' pcpk-card-featured' : '') . (!$has_image ? ' pcpk-card-no-image' : '') . '">';
        if ($has_image) {
            echo '<a class="pcpk-card-image" tabindex="-1" aria-hidden="true" href="' . esc_url(get_permalink()) . '">' . wp_get_attachment_image($preview, 'medium_large', false, array('alt' => '')) . '</a>';
        }
        echo '<div class="pcpk-card-copy"><time datetime="' . esc_attr(get_the_date('c')) . '">' . esc_html(get_the_date()) . '</time><h2><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h2><p>' . esc_html(wp_trim_words(get_the_excerpt(), 28)) . '</p></div></article>';
    }
    echo '</div>';
    return ob_get_clean();
}
function overview_shortcode() {
    styles();
    $overview_url = get_permalink();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public pagination is read-only and does not change site data.
    $page = isset($_GET['pcpk_page']) && is_scalar($_GET['pcpk_page']) ? max(1, absint($_GET['pcpk_page'])) : 1;
    $query = new \WP_Query(array('post_type' => 'pcpk_release', 'post_status' => 'publish', 'posts_per_page' => 9, 'paged' => $page, 'suppress_filters' => false));
    $html = '<section class="pcpk-root">' . cards($query);
    $html .= '<nav aria-label="' . esc_attr__('Press pages', 'presschirp-pressroom-kit') . '">' . wp_kses_post(paginate_links(array('base' => add_query_arg('pcpk_page', '%#%', $overview_url), 'format' => '', 'current' => $page, 'total' => $query->max_num_pages))) . '</nav></section>';
    wp_reset_postdata();
    return $html . branding_html();
}
add_shortcode('presschirp', __NAMESPACE__ . '\\overview_shortcode');
add_shortcode('wirebird_press_kit', __NAMESPACE__ . '\\overview_shortcode'); // Existing pages remain valid.
} // Load plugin functions only once when switching between Free and Pro.
