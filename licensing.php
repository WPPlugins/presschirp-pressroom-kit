<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

function pro_enabled() {
    // Freemius removes this block from its generated Free package.
    return false;
}
function pro_notice() {
    echo '<div class="pcpk-pro-preview"><strong>PRO</strong><ul>';
    foreach (array(
        __('Original press media with captions and credits', 'presschirp-pressroom-kit'),
        __('Press release as PDF', 'presschirp-pressroom-kit'),
        __('All press media as a ZIP download', 'presschirp-pressroom-kit'),
    ) as $feature) {
        echo '<li>' . esc_html($feature) . '</li>';
    }
    echo '</ul><a class="button button-primary" href="' . esc_url(pcpk_fs()->get_upgrade_url()) . '">' . esc_html__('View Pro', 'presschirp-pressroom-kit') . '</a></div>';
}
function branding_html() {
    if (pro_enabled() || empty(settings()['branding'])) { return ''; }
    return '<p class="pcpk-branding"><a target="_blank" rel="noopener noreferrer" href="https://www.panthera.cc/pressroom-kit.html"><img src="' . esc_url(plugins_url('assets/presschirp-pressroom-kit-icon-300.png', __FILE__)) . '" width="32" height="32" alt=""> PressChirp Pressroom Kit</a></p>';
}
