<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

function register_contacts() {
    register_post_type('pcpk_contact', array(
        'labels' => array('name' => __('Press contacts', 'presschirp-pressroom-kit'), 'singular_name' => __('Press contact', 'presschirp-pressroom-kit'), 'add_new_item' => __('Create press contact', 'presschirp-pressroom-kit'), 'edit_item' => __('Edit press contact', 'presschirp-pressroom-kit')),
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=pcpk_release',
        'supports' => array('title'), 'rewrite' => false,
        'capability_type' => array('pcpk_contact', 'pcpk_contacts'), 'map_meta_cap' => true,
        'capabilities' => array(
            'edit_posts' => 'edit_others_posts', 'edit_others_posts' => 'edit_others_posts',
            'publish_posts' => 'edit_others_posts', 'read_private_posts' => 'edit_others_posts',
            'delete_posts' => 'edit_others_posts', 'delete_private_posts' => 'edit_others_posts',
            'delete_published_posts' => 'edit_others_posts', 'delete_others_posts' => 'edit_others_posts',
            'edit_private_posts' => 'edit_others_posts', 'edit_published_posts' => 'edit_others_posts',
            'create_posts' => 'edit_others_posts',
        ),
    ));
}
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=pcpk_release', __('Create press contact', 'presschirp-pressroom-kit'), __('Create press contact', 'presschirp-pressroom-kit'), 'edit_others_posts', 'post-new.php?post_type=pcpk_contact');
});
add_action('add_meta_boxes_pcpk_contact', function () {
    add_meta_box('pcpk_contact_details', __('Contact details', 'presschirp-pressroom-kit'), __NAMESPACE__ . '\\contact_editor', 'pcpk_contact', 'normal', 'high');
});
function contact_editor($post) {
    wp_nonce_field('pcpk_save_contact', 'pcpk_contact_nonce');
    echo '<p><label for="pcpk-contact-details">' . esc_html__('Name, organisation, email and phone', 'presschirp-pressroom-kit') . '</label></p>';
    echo '<textarea id="pcpk-contact-details" class="widefat" rows="8" name="pcpk_contact_details">' . esc_textarea(get_post_meta($post->ID, '_pcpk_contact_details', true)) . '</textarea>';
    echo '<p>' . esc_html__('The title identifies the contact in the dropdown. Publish the contact to make it selectable. Changes apply to every linked release.', 'presschirp-pressroom-kit') . '</p>';
}
add_action('save_post_pcpk_contact', function ($post_id) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) { return; }
    if (!isset($_POST['pcpk_contact_nonce']) || !is_string($_POST['pcpk_contact_nonce'])) { return; }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read and verify the contact editor nonce before handling submitted contact data.
    $nonce = sanitize_text_field(wp_unslash($_POST['pcpk_contact_nonce']));
    if (!wp_verify_nonce($nonce, 'pcpk_save_contact')) { return; }
    if (isset($_POST['pcpk_contact_details']) && is_string($_POST['pcpk_contact_details'])) {
        update_post_meta($post_id, '_pcpk_contact_details', contact_details(sanitize_textarea_field(wp_unslash($_POST['pcpk_contact_details']))));
    }
});
function valid_contact($id) {
    return $id && get_post_type($id) === 'pcpk_contact' && get_post_status($id) === 'publish';
}
function contact_select($post_id) {
    $selected = (int) get_post_meta($post_id, '_pcpk_contact_id', true);
    if (!$selected && get_post_status($post_id) === 'auto-draft' && !metadata_exists('post', $post_id, '_pcpk_contact_id')) { $selected = default_contact(); }
    // Include every language so untranslated contacts can be reused explicitly.
    // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Contact selection must include all WPML languages.
    $contacts = get_posts(array('post_type' => 'pcpk_contact', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true));
    echo '<p><label for="pcpk-contact-id">' . esc_html__('Press contact', 'presschirp-pressroom-kit') . '</label></p><select id="pcpk-contact-id" name="pcpk_contact_id" class="widefat">';
    echo '<option value="0" ' . selected($selected, 0, false) . '>' . esc_html__('No contact', 'presschirp-pressroom-kit') . '</option>';
    if ($selected > 0 && !valid_contact($selected)) {
        echo '<option value="' . esc_attr($selected) . '" selected>' . esc_html__('Selected contact unavailable — choose another', 'presschirp-pressroom-kit') . '</option>';
    }
    foreach ($contacts as $contact) {
        echo '<option value="' . esc_attr($contact->ID) . '" ' . selected($selected, $contact->ID, false) . '>' . esc_html($contact->post_title) . '</option>';
    }
    echo '</select>';
    ?>
    <?php if (current_user_can('edit_others_posts')) : ?><details id="pcpk-quick-contact">
        <summary><?php esc_html_e('Create press contact here', 'presschirp-pressroom-kit'); ?></summary>
        <p><label for="pcpk-new-contact-title"><?php esc_html_e('Contact name', 'presschirp-pressroom-kit'); ?></label>
        <input id="pcpk-new-contact-title" class="widefat" maxlength="200"></p>
        <p><label for="pcpk-new-contact-details"><?php esc_html_e('Name, organisation, email and phone', 'presschirp-pressroom-kit'); ?></label>
        <textarea id="pcpk-new-contact-details" class="widefat" rows="5" maxlength="4000"></textarea></p>
        <button type="button" class="button" id="pcpk-create-contact"><?php esc_html_e('Create and select contact', 'presschirp-pressroom-kit'); ?></button>
    </details>
    <?php endif; ?>
    <p id="pcpk-contact-status" role="status" aria-live="polite"></p>
    <?php
}
add_action('wp_ajax_pcpk_create_contact', function () {
    check_ajax_referer('pcpk_create_contact', 'nonce');
    $post_id = isset($_POST['post_id']) && is_scalar($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $type = get_post_type_object('pcpk_contact');
    if (!$type || get_post_type($post_id) !== 'pcpk_release' || !current_user_can('edit_post', $post_id) || !current_user_can($type->cap->publish_posts)) {
        wp_send_json_error(array('message' => __('You cannot publish contacts.', 'presschirp-pressroom-kit')), 403);
    }
    $title = isset($_POST['title']) && is_string($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $details = isset($_POST['details']) && is_string($_POST['details']) ? contact_details(sanitize_textarea_field(wp_unslash($_POST['details']))) : '';
    if (!$title || !$details || strlen($title) > 800 || strlen($details) > 16000) {
        wp_send_json_error(array('message' => __('Please enter a contact name and contact details.', 'presschirp-pressroom-kit')), 400);
    }
    $id = wp_insert_post(array('post_type' => 'pcpk_contact', 'post_title' => $title, 'post_status' => 'publish', 'meta_input' => array('_pcpk_contact_details' => $details)), true);
    if (is_wp_error($id)) { wp_send_json_error(array('message' => __('Contact could not be created. Please try again.', 'presschirp-pressroom-kit')), 500); }
    if (get_post_status($id) !== 'publish') { wp_send_json_error(array('message' => __('Contact could not be created. Please try again.', 'presschirp-pressroom-kit')), 500); }
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
    $language = apply_filters('wpml_post_language_details', null, $post_id);
    if (is_array($language) && !empty($language['language_code'])) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
        do_action('wpml_set_element_language_details', array('element_id' => $id, 'element_type' => 'post_pcpk_contact', 'trid' => false, 'language_code' => $language['language_code'], 'source_language_code' => null));
    }
    wp_send_json_success(array('id' => $id, 'title' => $title));
});

// Shared length limit for both editor paths; also bounds stored data used by HTML/PDF.
function contact_details($text) {
    preg_match('/\A.{0,4000}/us', sanitize_textarea_field($text), $matches);
    return $matches[0] ?? '';
}
function contact_html($text) {
    if (strlen($text) > 16000) { return nl2br(esc_html($text)); }
    $tokens = preg_split('/((?<![A-Z0-9._%+\-])[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}|(?<![\w])(?:\+\d|0\d)[\d ()\/.\-]{5,}\d)/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $html = '';
    foreach ($tokens as $token) {
        if (is_email($token)) {
            $html .= '<a href="' . esc_url('mailto:' . $token) . '">' . esc_html($token) . '</a>';
        } elseif (preg_match('/^(?:\+\d|0\d)[\d ()\/.\-]+\d$/', $token) && strlen(preg_replace('/\D/', '', $token)) >= 7) {
            $dial = strpos($token, '+') === 0 ? str_replace('(0)', '', $token) : $token;
            $html .= '<a href="' . esc_url('tel:' . preg_replace('/[^+0-9]/', '', $dial)) . '">' . esc_html($token) . '</a>';
        } else { $html .= esc_html($token); }
    }
    return nl2br($html);
}
function save_contact_selection($post_id) {
    if (!current_user_can('edit_post', $post_id) || !isset($_POST['pcpk_nonce']) || !is_string($_POST['pcpk_nonce'])) { return; }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read and verify the release editor nonce before handling the contact selection.
    $nonce = sanitize_text_field(wp_unslash($_POST['pcpk_nonce']));
    if (!wp_verify_nonce($nonce, 'pcpk_save')) { return; }
    if (!isset($_POST['pcpk_contact_id']) || !is_scalar($_POST['pcpk_contact_id'])) { return; }
    $id = filter_var(wp_unslash($_POST['pcpk_contact_id']), FILTER_VALIDATE_INT);
    if ($id === 0 || ($id > 0 && valid_contact($id))) {
        update_post_meta($post_id, '_pcpk_contact_id', $id);
    }
}
function contact_text($post_id) {
    $id = absint(get_post_meta($post_id, '_pcpk_contact_id', true));
    if (!$id) { return ''; }
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public WPML integration hook.
    $id = apply_filters('wpml_object_id', $id, 'pcpk_contact', true);
    return valid_contact($id) ? contact_details(get_post_meta($id, '_pcpk_contact_details', true)) : '';
}
