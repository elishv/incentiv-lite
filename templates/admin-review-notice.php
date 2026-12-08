<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a class method; its variables are local to that method, not globals.
/**
 * Optional review request (admin notice, Incentiv screens and Plugins screen only).
 *
 * Expects $rules and $orders (int) from INCV_Engagement::render_review_notice().
 *
 * @package Incentiv
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="notice notice-info is-dismissible incv-review-notice" id="incv-review-notice">
    <div class="incv-review-notice__body">
        <img class="incv-review-notice__logo" src="<?php echo esc_url(INCV_PLUGIN_URL . 'assets/img/incentiv-tile.svg'); ?>" alt="" />
        <div>
            <p class="incv-review-notice__title"><strong><?php esc_html_e('How is Incentiv working for your store?', 'incentiv'); ?></strong></p>
            <p class="incv-review-notice__text">
                <?php
                if ($rules > 0) {
                    printf(
                        /* translators: %s: number of active promotion rules. */
                        esc_html(_n('You have %s active promotion rule. If Incentiv helps your store, a short review on WordPress.org helps other store owners find it.', 'You have %s active promotion rules. If Incentiv helps your store, a short review on WordPress.org helps other store owners find it.', (int) $rules, 'incentiv')),
                        esc_html(number_format_i18n((int) $rules))
                    );
                } else {
                    printf(
                        /* translators: %s: number of orders. */
                        esc_html(_n('Your store has taken %s order since you installed Incentiv. If Incentiv helps your store, a short review on WordPress.org helps other store owners find it.', 'Your store has taken %s orders since you installed Incentiv. If Incentiv helps your store, a short review on WordPress.org helps other store owners find it.', (int) $orders, 'incentiv')),
                        esc_html(number_format_i18n((int) $orders))
                    );
                }
                ?>
            </p>
            <p class="incv-review-notice__buttons">
                <a class="button button-primary incv-review-go" href="<?php echo esc_url(INCV_Engagement::REVIEW_URL); ?>" target="_blank" rel="noopener noreferrer" data-done="<?php echo esc_url(INCV_Engagement::review_url('done')); ?>"><?php esc_html_e('Leave a review', 'incentiv'); ?></a>
                <a class="button" href="<?php echo esc_url(INCV_Engagement::review_url('later')); ?>"><?php esc_html_e('Maybe later', 'incentiv'); ?></a>
                <a class="incv-review-notice__done" href="<?php echo esc_url(INCV_Engagement::review_url('done')); ?>"><?php esc_html_e('I already did', 'incentiv'); ?></a>
            </p>
        </div>
    </div>
</div>
