<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a class method; its variables are local to that method, not globals.
/**
 * First-run setup checklist (Incentiv admin screens).
 *
 * Expects $has_rule (bool) from INCV_Engagement::render_onboarding().
 *
 * @package Incentiv
 */

if (!defined('ABSPATH')) {
    exit;
}
$incv_ob_steps = INCV_Engagement::onboarding_steps();
?>
<section class="incv-onboarding" aria-labelledby="incv-onboarding-title">
    <div class="incv-onboarding__head">
        <div>
            <h2 id="incv-onboarding-title" class="incv-onboarding__title"><?php esc_html_e('Get started with Incentiv', 'incentiv'); ?></h2>
            <p class="incv-onboarding__sub"><?php esc_html_e('Pick the kind of deal you want to offer first. Each one opens the matching wizard, and nothing goes live until you save it.', 'incentiv'); ?></p>
        </div>
        <div class="incv-onboarding__actions">
            <?php if ($has_rule) : ?>
                <a class="incv-btn incv-btn-primary" href="<?php echo esc_url(INCV_Engagement::onboarding_url('done')); ?>"><?php esc_html_e('Done, hide this', 'incentiv'); ?></a>
            <?php endif; ?>
            <a class="incv-onboarding__skip" href="<?php echo esc_url(INCV_Engagement::onboarding_url('skip')); ?>"><?php esc_html_e('Skip setup', 'incentiv'); ?></a>
        </div>
    </div>
    <ol class="incv-onboarding__steps">
        <?php foreach ($incv_ob_steps as $incv_ob_i => $incv_ob_step) : ?>
            <li class="incv-onboarding__step">
                <div class="incv-onboarding__step-top">
                    <span class="incv-onboarding__num"><?php echo esc_html($incv_ob_i + 1); ?></span>
                    <span class="msr" aria-hidden="true"><?php echo esc_html($incv_ob_step['icon']); ?></span>
                </div>
                <h3 class="incv-onboarding__step-title"><?php echo esc_html($incv_ob_step['title']); ?></h3>
                <p class="incv-onboarding__step-desc"><?php echo esc_html($incv_ob_step['desc']); ?></p>
                <a class="incv-btn incv-btn-soft-purple" href="<?php echo esc_url($incv_ob_step['url']); ?>"><?php echo esc_html($incv_ob_step['cta']); ?></a>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if ($has_rule) : ?>
        <p class="incv-onboarding__status"><span class="msr" aria-hidden="true">check_circle</span><?php esc_html_e('You already have an active rule. Check the Customer view tab to see what shoppers see.', 'incentiv'); ?></p>
    <?php endif; ?>
</section>
