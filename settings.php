<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

function settings() {
    return wp_parse_args(get_option('pcpk_settings', array()), array('overview_page' => 0, 'default_contact' => 0, 'statistics' => 1, 'branding' => 0, 'remove_data' => 0));
}
function overview_url() {
    $page_id = absint(settings()['overview_page']);
    if ($page_id) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
        $page_id = apply_filters('wpml_object_id', $page_id, 'page', true);
        if (get_post_type($page_id) === 'page' && get_post_status($page_id) === 'publish') { return get_permalink($page_id); }
    }
    return get_post_type_archive_link('pcpk_release');
}
function is_dedicated_overview($page) {
    if (!$page || $page->post_type !== 'page') { return false; }
    $content = preg_replace('/<!--.*?-->/s', '', $page->post_content);
    return in_array(trim($content), array('[presschirp]', '[wirebird_press_kit]'), true);
}
add_action('template_redirect', function () {
    if (!is_page() || is_preview() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true)) { return; }
    $id = get_queried_object_id();
    $retired = get_option('pcpk_retired_overviews', array());
    if (!in_array($id, array_map('absint', (array) $retired), true) || !is_dedicated_overview(get_post($id))) { return; }
    $target = overview_url();
    if ($target && $target !== get_permalink($id)) {
        wp_safe_redirect($target, 301);
        exit;
    }
});
function default_contact() {
    $id = absint(settings()['default_contact']);
    if ($id) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
        $id = apply_filters('wpml_object_id', $id, 'pcpk_contact', true);
    }
    return valid_contact($id) ? $id : 0;
}
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=pcpk_release', __('Pressroom settings', 'presschirp-pressroom-kit'), __('Settings', 'presschirp-pressroom-kit'), 'manage_options', 'pcpk-settings', __NAMESPACE__ . '\\settings_screen');
});
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'pcpk_release_page_pcpk-settings') { return; }
    wp_enqueue_style('pcpk-admin', plugins_url('assets/admin.css', __FILE__), array(), '1.1.7');
    wp_enqueue_script('pcpk-settings', plugins_url('assets/settings.js', __FILE__), array(), '1.1.7', true);
});
add_filter('plugin_action_links_' . plugin_basename(__DIR__ . '/presschirp-pressroom-kit.php'), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('edit.php?post_type=pcpk_release&page=pcpk-settings')) . '">' . esc_html__('Settings', 'presschirp-pressroom-kit') . '</a>');
    return $links;
});
function settings_screen() {
    if (!current_user_can('manage_options')) { return; }
    $options = settings();
    ?>
    <div class="wrap"><h1>
        <img class="pcpk-settings-logo" src="<?php echo esc_url(plugins_url('assets/presschirp-pressroom-kit-icon-300.png', __FILE__)); ?>" width="64" height="64" alt="">
        <?php esc_html_e('Pressroom settings', 'presschirp-pressroom-kit'); ?></h1>
    <?php
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notices after this plugin's nonce-protected POST redirect.
    if (isset($_GET['pcpk_saved'])) { echo '<div class="notice notice-success"><p>' . esc_html__('Settings saved. Your press overview is ready.', 'presschirp-pressroom-kit') . '</p></div>'; }
    if (isset($_GET['pcpk_error'])) {
        echo '<div class="notice notice-error"><p>' . esc_html__('Could not save settings. Choose an existing page or a free URL, and check the selected contact.', 'presschirp-pressroom-kit') . '</p></div>';
    }
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    sdk_diagnostics();
    ?>
    <p><?php esc_html_e('Create your press overview here or use an existing page. No theme changes are required.', 'presschirp-pressroom-kit'); ?></p>
    <?php if (!get_option('permalink_structure')) : ?>
        <p><a href="<?php echo esc_url(admin_url('options-permalink.php')); ?>"><?php esc_html_e('Enable readable WordPress permalinks to use URLs such as /presse.', 'presschirp-pressroom-kit'); ?></a></p>
    <?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="pcpk_save_settings">
        <?php wp_nonce_field('pcpk_save_settings'); ?>
        <table class="form-table" role="presentation">
            <tr><th><label for="pcpk-overview-page"><?php esc_html_e('Overview page', 'presschirp-pressroom-kit'); ?></label></th><td>
                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core renders and escapes the select and page titles.
                wp_dropdown_pages(array('name' => 'overview_page', 'id' => 'pcpk-overview-page', 'selected' => $options['overview_page'], 'post_status' => 'publish', 'show_option_none' => __('Create a new page at the URL below', 'presschirp-pressroom-kit'), 'option_none_value' => '0')); ?>
                <p class="description"><?php esc_html_e('Existing content is preserved. The press overview shortcode is appended only if missing.', 'presschirp-pressroom-kit'); ?></p>
            </td></tr>
            <tr><th><label for="pcpk-overview-slug"><?php esc_html_e('URL for a new overview', 'presschirp-pressroom-kit'); ?></label></th><td>
                <code><?php echo esc_html(trailingslashit(home_url())); ?></code><input name="overview_slug" id="pcpk-overview-slug" value="presse" class="regular-text" placeholder="presse">
                <p class="description"><?php esc_html_e('For a new page only, for example presse. It is published when you save. Existing URLs are never overwritten.', 'presschirp-pressroom-kit'); ?></p>
            </td></tr>
            <tr><th><label for="pcpk-default-contact"><?php esc_html_e('Default press contact', 'presschirp-pressroom-kit'); ?></label></th><td>
                <select name="default_contact" id="pcpk-default-contact"><option value="0"><?php esc_html_e('No contact', 'presschirp-pressroom-kit'); ?></option>
                <?php // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Contact selection must include all WPML languages.
                foreach (get_posts(array('post_type' => 'pcpk_contact', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true)) as $contact) {
                    echo '<option value="' . esc_attr($contact->ID) . '" ' . selected($options['default_contact'], $contact->ID, false) . '>' . esc_html($contact->post_title) . '</option>';
                } ?>
                </select><p class="description"><?php esc_html_e('Preselected for new releases only. Existing releases keep their contact.', 'presschirp-pressroom-kit'); ?></p>
            </td></tr>
            <tr><th><?php esc_html_e('Statistics', 'presschirp-pressroom-kit'); ?></th><td>
                <label><input type="checkbox" name="statistics" value="1" <?php checked($options['statistics'], 1); ?>> <?php esc_html_e('Count views and downloads', 'presschirp-pressroom-kit'); ?></label>
                <p class="description"><?php esc_html_e('Aggregated counts without cookies or visitor profiles. Turning this off preserves previous counts.', 'presschirp-pressroom-kit'); ?></p>
            </td></tr>
            <tr><th><?php esc_html_e('Uninstall cleanup', 'presschirp-pressroom-kit'); ?></th><td>
                <label><input type="checkbox" name="remove_data" value="1" <?php checked($options['remove_data'], 1); ?>> <?php esc_html_e('Remove all pressroom data when deleting the plugin', 'presschirp-pressroom-kit'); ?></label>
                <p class="description"><?php esc_html_e('This permanently removes press releases, contacts, plugin settings, statistics and temporary export files. Media files remain in the WordPress media library.', 'presschirp-pressroom-kit'); ?></p>
            </td></tr>
            <?php if (!pro_enabled()) : ?><tr><th>PressChirp Pressroom Kit</th><td>
                <label><input type="checkbox" name="branding" value="1" <?php checked($options['branding'], 1); ?>> <?php esc_html_e('Show the plugin logo and link on public press pages (optional).', 'presschirp-pressroom-kit'); ?></label>
            </td></tr><?php endif; ?>
        </table>
        <?php if ($options['overview_page']) : ?>
            <div id="pcpk-overview-change-warning" class="notice notice-warning inline" hidden role="status">
                <p><strong><?php esc_html_e('Please review before changing your press overview.', 'presschirp-pressroom-kit'); ?></strong></p>
                <p><?php esc_html_e('Changing the overview changes its public address. The previous page redirects permanently (301) only if it contains just the press overview. Pages with additional content remain accessible. Update menu links and clear your website cache after saving.', 'presschirp-pressroom-kit'); ?></p>
            </div>
        <?php endif; ?>
        <?php submit_button(__('Save and set up overview', 'presschirp-pressroom-kit')); ?>
    </form>
    <p class="pcpk-settings-actions">
        <a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=pcpk_release')); ?>"><?php esc_html_e('Manage press releases', 'presschirp-pressroom-kit'); ?></a>
        <?php if ($options['overview_page'] && get_post_status($options['overview_page']) === 'publish') : ?>
            <a class="button" href="<?php echo esc_url(overview_url()); ?>"><?php esc_html_e('View pressroom on the website', 'presschirp-pressroom-kit'); ?></a>
        <?php endif; ?>
    </p>
    <?php if ($options['overview_page'] && get_post_status($options['overview_page']) === 'publish') : ?>
        <p><a href="<?php echo esc_url(get_edit_post_link($options['overview_page'])); ?>"><?php esc_html_e('Edit overview page or change its URL', 'presschirp-pressroom-kit'); ?></a></p>
    <?php endif; ?>
    <p><?php esc_html_e('For WPML, translate the selected overview page and keep [presschirp] in both languages. Individual release URLs remain unchanged.', 'presschirp-pressroom-kit'); ?></p>
    <?php
    $sdk = pcpk_fs();
    if ($sdk->is_premium()) {
        // Freemius registers its Account page only outside activation mode.
        // A previously registered Premium installation can still require a license.
        $license_url = $sdk->is_registered() && !$sdk->is_activation_mode()
            ? $sdk->get_account_url(false, array('activate_license' => 'true'))
            : $sdk->get_activation_url(array('require_license' => 'true'));
    }
    ?>
    <section class="postbox pcpk-settings-license">
        <h2><?php esc_html_e('License and activation', 'presschirp-pressroom-kit'); ?></h2>
        <?php if ($sdk->is_premium()) : ?>
            <p><?php esc_html_e('Enter or change your license key on the Freemius license page.', 'presschirp-pressroom-kit'); ?></p>
            <a class="button" href="<?php echo esc_url($license_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Enter or change license key', 'presschirp-pressroom-kit'); ?></a>
        <?php else : ?>
            <p><?php esc_html_e('Purchase Pro through the checkout. After installing the Pro plugin package, you can enter or change your license key here.', 'presschirp-pressroom-kit'); ?></p>
            <a class="button" href="https://checkout.freemius.com/plugin/45769/plan/80602/?currency=eur" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open checkout in a new tab', 'presschirp-pressroom-kit'); ?></a>
        <?php endif; ?>
    </section>
    </div>
    <?php
}
/** Administrator-only status; never expose credentials, license keys or API responses. */
function sdk_diagnostics() {
    if (!current_user_can('manage_options')) { return; }
    if (!(defined('WP_DEBUG') && WP_DEBUG) && !(defined('PCPK_SDK_DIAGNOSTICS') && PCPK_SDK_DIAGNOSTICS)) { return; }
    $sdk = pcpk_fs();
    $status = array(
        'SDK version' => $sdk->get_sdk_version(),
        'Plugin file' => $sdk->get_plugin_basename(),
        'Product ID' => $sdk->get_id(),
        'DEV_MODE' => defined('WP_FS__DEV_MODE') && WP_FS__DEV_MODE ? 'yes' : 'no',
        'SDK enabled' => $sdk->is_on() ? 'yes' : 'no',
        'Registered' => $sdk->is_registered() ? 'yes' : 'no',
        'Activation mode' => $sdk->is_activation_mode() ? 'yes' : 'no',
        'Premium code' => $sdk->is_premium() ? 'yes' : 'no',
        'Pro features enabled' => $sdk->can_use_premium_code() ? 'yes' : 'no',
    );
    echo '<details><summary>Freemius / SDK — Diagnose</summary><pre>';
    foreach ($status as $label => $value) { echo esc_html($label . ': ' . $value) . "\n"; }
    echo '</pre></details>';
}
function update_settings($input) {
    if (!current_user_can('manage_options')) { return new \WP_Error('pcpk_forbidden'); }
    $previous_page = absint(settings()['overview_page']);
    $page_id = isset($input['overview_page']) && is_scalar($input['overview_page']) ? absint($input['overview_page']) : 0;
    $contact_id = isset($input['default_contact']) && is_scalar($input['default_contact']) ? absint($input['default_contact']) : 0;
    if ($contact_id && !valid_contact($contact_id)) { return new \WP_Error('pcpk_contact'); }
    if ($page_id) {
        $page = get_post($page_id);
        if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || !current_user_can('edit_post', $page_id)) { return new \WP_Error('pcpk_page'); }
        if (!has_shortcode($page->post_content, 'presschirp') && !has_shortcode($page->post_content, 'wirebird_press_kit')) {
            $result = wp_update_post(wp_slash(array('ID' => $page_id, 'post_content' => $page->post_content . "\n\n<!-- wp:shortcode -->\n[presschirp]\n<!-- /wp:shortcode -->")), true);
            if (is_wp_error($result)) { return $result; }
        }
    } else {
        $raw = isset($input['overview_slug']) && is_string($input['overview_slug']) ? trim($input['overview_slug'], " /\t\n\r") : '';
        if (!$raw || preg_match('/[\/\\\\?#.]/', $raw)) { return new \WP_Error('pcpk_slug'); }
        $slug = sanitize_title($raw);
        if (!$slug || in_array($slug, array('wp-admin', 'wp-json', 'wp-login', 'feed', 'press-release', 'press-releases'), true) || get_page_by_path($slug, OBJECT, array('page', 'post', 'attachment'))) { return new \WP_Error('pcpk_slug'); }
        if (wp_unique_post_slug($slug, 0, 'publish', 'page', 0) !== $slug) { return new \WP_Error('pcpk_slug'); }
        $page_id = wp_insert_post(wp_slash(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => __('Press room', 'presschirp-pressroom-kit'), 'post_name' => $slug, 'post_content' => "<!-- wp:shortcode -->\n[presschirp]\n<!-- /wp:shortcode -->")), true);
        if (is_wp_error($page_id)) { return $page_id; }
    }
    $options = array('overview_page' => $page_id, 'default_contact' => $contact_id, 'statistics' => isset($input['statistics']) && $input['statistics'] === '1' ? 1 : 0, 'remove_data' => isset($input['remove_data']) && $input['remove_data'] === '1' ? 1 : 0);
    $options['branding'] = pro_enabled() ? (int) settings()['branding'] : (isset($input['branding']) && $input['branding'] === '1' ? 1 : 0);
    update_option('pcpk_settings', $options, false);
    if ($previous_page && $previous_page !== (int) $page_id) {
        $retired = array_map('absint', (array) get_option('pcpk_retired_overviews', array()));
        if (is_dedicated_overview(get_post($previous_page))) { $retired[] = $previous_page; }
        // Always resolve to the current overview, avoiding redirect chains and loops.
        $retired = array_values(array_diff(array_unique($retired), array((int) $page_id)));
        update_option('pcpk_retired_overviews', $retired, false);
    }
    return $options;
}
add_action('admin_post_pcpk_save_settings', function () {
    if (!current_user_can('manage_options')) { wp_die(esc_html__('You cannot change these settings.', 'presschirp-pressroom-kit'), '', array('response' => 403)); }
    check_admin_referer('pcpk_save_settings');
    $result = update_settings(wp_unslash($_POST));
    wp_safe_redirect(add_query_arg(is_wp_error($result) ? 'pcpk_error' : 'pcpk_saved', '1', admin_url('edit.php?post_type=pcpk_release&page=pcpk-settings')));
    exit;
});
