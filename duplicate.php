<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

function can_duplicate_release($post) {
    $type = get_post_type_object('pcpk_release');
    return $post && $type && $post->post_type === 'pcpk_release'
        && $post->post_status !== 'trash'
        && current_user_can('edit_post', $post->ID)
        && current_user_can($type->cap->create_posts);
}

add_filter('post_row_actions', function ($actions, $post) {
    if (can_duplicate_release($post)) {
        $url = wp_nonce_url(add_query_arg(array('action' => 'pcpk_duplicate_release', 'post' => $post->ID), admin_url('admin-post.php')), 'pcpk_duplicate_release_' . $post->ID);
        $actions['pcpk_duplicate'] = '<a href="' . esc_url($url) . '">' . esc_html__('Duplicate as draft', 'presschirp-pressroom-kit') . '</a>';
    }
    return $actions;
}, 10, 2);

add_action('admin_post_pcpk_duplicate_release', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The post ID selects the action-specific nonce verified below; no data is changed before that verification.
    $id = isset($_GET['post']) && is_scalar($_GET['post']) ? absint($_GET['post']) : 0;
    $post = get_post($id);
    if (!can_duplicate_release($post)) {
        wp_die(esc_html__('You cannot duplicate this press release.', 'presschirp-pressroom-kit'), '', array('response' => 403));
    }
    check_admin_referer('pcpk_duplicate_release_' . $id);
    // Copy only editorial data, never counters, locks or license state.
    $meta = array();
    foreach (array('_pcpk_preview', '_pcpk_contact_id', '_pcpk_downloads', '_thumbnail_id', '_wp_page_template') as $key) {
        if (metadata_exists('post', $id, $key)) { $meta[$key] = get_post_meta($id, $key, true); }
    }
    $copy = wp_insert_post(wp_slash(array(
        'post_type' => 'pcpk_release',
        'post_status' => 'draft',
        'post_author' => get_current_user_id(),
        /* translators: %s: original press release title. */
        'post_title' => sprintf(__('%s (copy)', 'presschirp-pressroom-kit'), $post->post_title),
        'post_content' => $post->post_content,
        'post_excerpt' => $post->post_excerpt,
        'post_password' => $post->post_password,
        'comment_status' => $post->comment_status,
        'ping_status' => $post->ping_status,
        'meta_input' => $meta,
    )), true);
    if (is_wp_error($copy)) {
        wp_die(esc_html__('The press release could not be duplicated.', 'presschirp-pressroom-kit'), '', array('response' => 500));
    }
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
    $language = apply_filters('wpml_post_language_details', null, $id);
    if (is_array($language) && !empty($language['language_code'])) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
        do_action('wpml_set_element_language_details', array('element_id' => $copy, 'element_type' => 'post_pcpk_release', 'trid' => false, 'language_code' => $language['language_code'], 'source_language_code' => null));
    }
    wp_safe_redirect(admin_url('post.php?post=' . $copy . '&action=edit'));
    exit;
});
