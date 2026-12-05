<?php
namespace PressChirpPressroomKit;
defined('ABSPATH') || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template-scope variables use the full plugin name to avoid collisions.
$presschirp_block_theme = wp_is_block_theme();
if ($presschirp_block_theme) {
    // Render before wp_head so navigation and template-part assets can enqueue.
    ob_start(); block_template_part('header'); $presschirp_header = ob_get_clean();
    ob_start(); block_template_part('footer'); $presschirp_footer = ob_get_clean();
    ?>
    <!doctype html><html <?php language_attributes(); ?>>
    <head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
    <body <?php body_class(); ?>><?php wp_body_open(); ?><div class="wp-site-blocks">
    <?php echo $presschirp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders the theme template part, including its scripts.
} else { get_header(); }
?>
<main id="pcpk-main" class="pcpk-root pcpk-shell">
<?php if (is_singular('pcpk_release')) : while (have_posts()) : the_post(); ?>
    <p><a href="<?php echo esc_url(overview_url()); ?>"><?php esc_html_e('All press releases', 'presschirp-pressroom-kit'); ?></a></p>
    <article>
        <h1><?php the_title(); ?></h1>
        <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
        <?php if (post_password_required()) : echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core renders and escapes the password form; KSES would remove its inputs.
        else : ?>
        <?php if (pro_enabled() && export_allowed(get_post())) : ?><p class="pcpk-release-actions"><a class="pcpk-action" href="<?php echo esc_url(add_query_arg('pcpk_export', 'pdf', get_permalink())); ?>"><?php esc_html_e('Download release (PDF)', 'presschirp-pressroom-kit'); ?></a></p><?php endif; ?>
        <div class="pcpk-detail">
            <div class="pcpk-copy">
                <?php $presschirp_preview = absint(get_post_meta(get_the_ID(), '_pcpk_preview', true)); if (valid_attachment($presschirp_preview, true)) { echo '<figure class="pcpk-web-preview">' . wp_get_attachment_image($presschirp_preview, 'large', false, array('class' => 'pcpk-hero')) . '<figcaption>' . esc_html__('Web preview image — not a press image', 'presschirp-pressroom-kit') . '</figcaption></figure>'; } ?>
                <div class="pcpk-body"><?php the_content(); ?></div>
                <?php $presschirp_contact = contact_text(get_the_ID()); if ($presschirp_contact) : ?>
                <section class="pcpk-contact"><h2><?php esc_html_e('Press contact', 'presschirp-pressroom-kit'); ?></h2><p><?php echo wp_kses_post(contact_html($presschirp_contact)); ?></p></section>
                <?php endif; ?>
            </div>
            <?php if (pro_enabled()) { downloads(get_the_ID()); } ?>
        </div>
        <?php endif; ?>
    </article>
<?php endwhile; else : ?>
    <h1><?php esc_html_e('Press releases', 'presschirp-pressroom-kit'); ?></h1>
    <?php global $wp_query; echo wp_kses_post(cards($wp_query)); the_posts_pagination(); ?>
<?php endif; ?>
<?php echo wp_kses_post(branding_html()); ?>
</main>
<?php if ($presschirp_block_theme) : echo $presschirp_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders the theme template part.
 ?></div><?php wp_footer(); ?></body></html>
<?php else : get_footer(); endif;
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
