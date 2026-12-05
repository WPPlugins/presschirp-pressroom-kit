<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=pcpk_release', __('Help & info', 'presschirp-pressroom-kit'), __('Help & info', 'presschirp-pressroom-kit'), 'edit_posts', 'pcpk-help', __NAMESPACE__ . '\\help_screen');
});

add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'pcpk_release_page_pcpk-help') {
        wp_enqueue_style('pcpk-help', plugins_url('assets/help.css', __FILE__), array(), '1.1.7');
    }
});

function help_screen() {
    if (!current_user_can('edit_posts')) { return; }
    ?>
    <div class="wrap pcpk-help-wrap">
        <header class="pcpk-help-hero">
            <div class="pcpk-help-heading">
                <img src="<?php echo esc_url(plugins_url('assets/presschirp-pressroom-kit-icon-300.png', __FILE__)); ?>" alt="" width="72" height="72">
                <div>
                    <span class="pcpk-help-kicker"><?php esc_html_e('PressChirp Pressroom Kit', 'presschirp-pressroom-kit'); ?></span>
                    <h1><?php esc_html_e('Help & info', 'presschirp-pressroom-kit'); ?></h1>
                </div>
            </div>
            <p><?php esc_html_e('Everything you need to publish and manage your press room.', 'presschirp-pressroom-kit'); ?></p>
        </header>

        <section class="pcpk-help-section" aria-labelledby="pcpk-help-start">
            <h2 id="pcpk-help-start"><?php esc_html_e('Getting started', 'presschirp-pressroom-kit'); ?></h2>
            <ol class="pcpk-help-steps">
                <li><span>1</span><div><strong><?php esc_html_e('Set up the overview', 'presschirp-pressroom-kit'); ?></strong><p><?php esc_html_e('An administrator selects or creates the public overview page in Settings.', 'presschirp-pressroom-kit'); ?></p></div></li>
                <li><span>2</span><div><strong><?php esc_html_e('Add a press contact', 'presschirp-pressroom-kit'); ?></strong><p><?php esc_html_e('Create the contact details that should appear with your releases.', 'presschirp-pressroom-kit'); ?></p></div></li>
                <li><span>3</span><div><strong><?php esc_html_e('Write and publish', 'presschirp-pressroom-kit'); ?></strong><p><?php esc_html_e('Create a press release, choose its contact and web preview image, then publish it.', 'presschirp-pressroom-kit'); ?></p></div></li>
            </ol>
        </section>

        <section class="pcpk-help-section" aria-labelledby="pcpk-help-editions">
            <h2 id="pcpk-help-editions"><?php esc_html_e('Free and Pro', 'presschirp-pressroom-kit'); ?></h2>
            <p class="pcpk-help-intro"><?php esc_html_e('Both editions publish releases, manage press contacts and show statistics. Pro adds press-ready media options.', 'presschirp-pressroom-kit'); ?></p>
            <div class="pcpk-help-table-scroll pcpk-help-editions-scroll">
                <table class="pcpk-help-table pcpk-help-editions-table">
                    <thead><tr>
                        <th scope="col"><?php esc_html_e('Feature', 'presschirp-pressroom-kit'); ?></th>
                        <th scope="col"><span class="pcpk-help-edition-name"><?php esc_html_e('Free', 'presschirp-pressroom-kit'); ?></span></th>
                        <th scope="col" class="pcpk-help-pro-column"><span class="pcpk-help-edition-name"><?php esc_html_e('Pro', 'presschirp-pressroom-kit'); ?></span></th>
                    </tr></thead>
                    <tbody>
                        <tr><th scope="row"><?php esc_html_e('Press contacts', 'presschirp-pressroom-kit'); ?></th><td><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td><td class="pcpk-help-pro-column"><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Preview image', 'presschirp-pressroom-kit'); ?></th><td><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td><td class="pcpk-help-pro-column"><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Original press media downloads', 'presschirp-pressroom-kit'); ?></th><td><span class="pcpk-help-muted"><?php esc_html_e('—', 'presschirp-pressroom-kit'); ?></span></td><td class="pcpk-help-pro-column"><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td></tr>
                        <tr><th scope="row"><?php esc_html_e('PDF and ZIP exports', 'presschirp-pressroom-kit'); ?></th><td><span class="pcpk-help-muted"><?php esc_html_e('—', 'presschirp-pressroom-kit'); ?></span></td><td class="pcpk-help-pro-column"><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Agency licenses', 'presschirp-pressroom-kit'); ?></th><td><span class="pcpk-help-muted"><?php esc_html_e('—', 'presschirp-pressroom-kit'); ?></span></td><td class="pcpk-help-pro-column"><?php esc_html_e('For 1, 3, 5 or 10 websites', 'presschirp-pressroom-kit'); ?></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Release statistics', 'presschirp-pressroom-kit'); ?></th><td><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td><td class="pcpk-help-pro-column"><span class="pcpk-help-included"><span aria-hidden="true">✓</span><?php esc_html_e('Included', 'presschirp-pressroom-kit'); ?></span></td></tr>
                    </tbody>
                    <?php if (!pcpk_fs()->is_premium()) : ?>
                        <tfoot><tr><th scope="row"></th><td></td><td class="pcpk-help-pro-column">
                            <a class="button button-primary pcpk-help-pro-cta" href="https://checkout.freemius.com/plugin/45769/plan/80602/?currency=eur" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Activate Pro', 'presschirp-pressroom-kit'); ?></a>
                        </td></tr></tfoot>
                    <?php endif; ?>
                </table>
            </div>
            <p class="pcpk-help-note"><?php esc_html_e('Public plugin branding is optional and off by default. Pro features do not change WordPress role permissions.', 'presschirp-pressroom-kit'); ?></p>
        </section>

        <section class="pcpk-help-section" aria-labelledby="pcpk-help-roles">
            <h2 id="pcpk-help-roles"><?php esc_html_e('Roles and permissions', 'presschirp-pressroom-kit'); ?></h2>
            <p class="pcpk-help-intro"><?php esc_html_e('These are the standard WordPress roles. Custom roles may differ; the plugin does not add a separate press-only role.', 'presschirp-pressroom-kit'); ?></p>
            <div class="pcpk-help-table-scroll">
                <table class="widefat striped pcpk-help-table">
                    <thead><tr><th scope="col"><?php esc_html_e('WordPress role', 'presschirp-pressroom-kit'); ?></th><th scope="col"><?php esc_html_e('What they can do', 'presschirp-pressroom-kit'); ?></th></tr></thead>
                    <tbody>
                        <tr><th scope="row"><?php esc_html_e('Administrator', 'presschirp-pressroom-kit'); ?></th><td><?php esc_html_e('Manage all releases, contacts and plugin settings.', 'presschirp-pressroom-kit'); ?></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Editor', 'presschirp-pressroom-kit'); ?></th><td><?php esc_html_e('Manage and publish all releases and contacts. Cannot change plugin settings. Can also edit other website content.', 'presschirp-pressroom-kit'); ?></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Author', 'presschirp-pressroom-kit'); ?></th><td><?php esc_html_e('Create and publish their own releases and select existing contacts.', 'presschirp-pressroom-kit'); ?></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Contributor', 'presschirp-pressroom-kit'); ?></th><td><?php esc_html_e('Prepare their own drafts and select existing contacts. Cannot publish or upload files.', 'presschirp-pressroom-kit'); ?></td></tr>
                        <tr><th scope="row"><?php esc_html_e('Subscriber and visitor', 'presschirp-pressroom-kit'); ?></th><td><?php esc_html_e('Read public releases. Statistics are visible only to users who can edit the release.', 'presschirp-pressroom-kit'); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="pcpk-help-columns">
            <section class="pcpk-help-card">
                <h2><?php esc_html_e('Preview images and press files', 'presschirp-pressroom-kit'); ?></h2>
                <p><?php esc_html_e('The web preview image is for the overview and website display. In Pro, select original press files separately; their print suitability depends on the uploaded file, not the preview.', 'presschirp-pressroom-kit'); ?></p>
            </section>
            <section class="pcpk-help-card">
                <h2><?php esc_html_e('Statistics and cache', 'presschirp-pressroom-kit'); ?></h2>
                <p><?php esc_html_e('Views count visits to individual releases, not the overview or unique people. Users who can edit the release and recognized bots are excluded. Downloads count requests, not completed transfers.', 'presschirp-pressroom-kit'); ?></p>
            </section>
        </div>
        <section class="pcpk-help-final" aria-labelledby="pcpk-help-cache-tip">
            <span class="pcpk-help-final-icon" aria-hidden="true">!</span>
            <div>
                <h2 id="pcpk-help-cache-tip"><?php esc_html_e('Missing content for visitors?', 'presschirp-pressroom-kit'); ?></h2>
                <p><?php esc_html_e('If published releases or changed links are missing for visitors, clear your website cache and check in a private browser window.', 'presschirp-pressroom-kit'); ?></p>
            </div>
        </section>
        <footer class="pcpk-help-imprint">
            <strong><?php esc_html_e('Imprint', 'presschirp-pressroom-kit'); ?></strong>
            <p><?php esc_html_e('Dr. Michael Zechmann-Khreis', 'presschirp-pressroom-kit'); ?> ·
                <a href="<?php echo esc_url('https://panthera.cc'); ?>" target="_blank" rel="noopener noreferrer">panthera.cc</a> ·
                <?php esc_html_e('Dr.-Stumpf-Str. 130, 6020 Innsbruck, Austria', 'presschirp-pressroom-kit'); ?> ·
                <a href="<?php echo esc_url('mailto:office@panthera.cc'); ?>" target="_blank" rel="noopener noreferrer">office@panthera.cc</a> ·
                <?php esc_html_e('GLN: 9110005183712 · UID: ATU71947968', 'presschirp-pressroom-kit'); ?></p>
        </footer>
    </div>
    <?php
}

// Preserve the SDK pricing UI while providing a server-rendered escape route.
pcpk_fs()->add_filter('templates/pricing.php', function ($html) {
    if (!current_user_can('edit_posts')) { return $html; }
    $fallback = '<div class="notice notice-info"><p><strong>' . esc_html__('Upgrade page not loading?', 'presschirp-pressroom-kit') . '</strong> ' . esc_html__('If the price comparison stays blank, you can open the Freemius checkout directly in a new tab.', 'presschirp-pressroom-kit') . '</p><p><a class="button button-primary" target="_blank" rel="noopener noreferrer" href="https://checkout.freemius.com/plugin/45769/plan/80602/?currency=eur">' . esc_html__('Open checkout in a new tab', 'presschirp-pressroom-kit') . '</a></p></div>';
    return $fallback . $html;
});
