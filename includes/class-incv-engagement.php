<?php
/**
 * Admin engagement helpers for WordPress.org users:
 *
 *  - First-run setup checklist: walks an admin through creating a first BOGO,
 *    free gift or quantity deal. Skippable, per user, translatable.
 *  - Optional review request: an admin notice shown only after real use
 *    (14+ days since install AND at least one active rule or 10+ orders),
 *    dismissible, with "Maybe later" and "I already did". No reward is offered
 *    (WordPress.org guidelines 9 and 11).
 *
 * @package Incentiv
 */

if (!defined('ABSPATH')) {
    exit;
}

class INCV_Engagement {

    const CAP = 'manage_woocommerce';

    const INSTALLED_AT      = 'incv_installed_at';
    const ORDERS_SEEN       = 'incv_orders_seen';
    const ONBOARDING_HIDDEN = 'incv_onboarding_hidden';
    const REVIEW_STATE      = 'incv_review_state';
    const REVIEW_SNOOZE     = 'incv_review_snooze_until';

    const REVIEW_URL  = 'https://wordpress.org/support/plugin/incentiv/reviews/#new-post';
    const SUPPORT_URL = 'https://wordpress.org/support/plugin/incentiv/';

    const REVIEW_MIN_DAYS   = 14;
    const REVIEW_MIN_ORDERS = 10;
    const SNOOZE_DAYS       = 30;

    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'record_installed_at'), 20);
        add_action('woocommerce_checkout_order_processed', array($this, 'count_order'), 20);
        add_action('woocommerce_store_api_checkout_order_processed', array($this, 'count_order'), 20);

        add_action('admin_post_incv_onboarding', array($this, 'handle_onboarding_action'));
        add_action('admin_post_incv_review_prompt', array($this, 'handle_review_action'));

        add_action('admin_notices', array($this, 'render_review_notice'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue'));
    }

    /**
     * Remember when Incentiv was first seen on this site. New activations record
     * the activation time; sites upgraded from an earlier build start counting
     * from the first request after the update.
     */
    public function record_installed_at() {
        if (!get_option(self::INSTALLED_AT)) {
            add_option(self::INSTALLED_AT, time(), '', false);
        }
    }

    /**
     * Count orders placed through checkout (capped, only used as a usage signal).
     */
    public function count_order() {
        $seen = (int) get_option(self::ORDERS_SEEN, 0);
        if ($seen < self::REVIEW_MIN_ORDERS) {
            update_option(self::ORDERS_SEEN, $seen + 1, false);
        }
    }

    /* ---------------------------------------------------------------------
     * Usage signals
     * ------------------------------------------------------------------- */

    public static function days_since_install() {
        $installed = (int) get_option(self::INSTALLED_AT, 0);
        if ($installed < 1) {
            return 0;
        }
        return (int) floor((time() - $installed) / DAY_IN_SECONDS);
    }

    /**
     * Number of active discount rules that can actually apply to products.
     * The built-in "Default quantity discounts" rule targets no categories,
     * so it is not counted.
     */
    public static function active_discount_rules() {
        $rule_sets = get_option('incv_discount_rule_sets', array());
        $count = 0;
        if (!is_array($rule_sets)) {
            return 0;
        }
        foreach ($rule_sets as $rule_set) {
            if (!is_array($rule_set)) {
                continue;
            }
            if (isset($rule_set['enabled']) && 'no' === $rule_set['enabled']) {
                continue;
            }
            if (isset($rule_set['status']) && in_array($rule_set['status'], array('draft', 'disabled'), true)) {
                continue;
            }
            $method = isset($rule_set['selection_method']) ? $rule_set['selection_method'] : 'category';
            $has_targets = true;
            if ('category' === $method) {
                $has_targets = !empty($rule_set['included_categories']);
            } elseif ('product_ids' === $method) {
                $has_targets = !empty($rule_set['included_products']);
            } elseif ('attribute' === $method) {
                $has_targets = !empty($rule_set['attribute_values']);
            }
            if ($has_targets && !empty($rule_set['discount_rules'])) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Number of enabled gift (including BOGO) rules.
     */
    public static function active_gift_rules() {
        $rule_sets = get_option('incv_gift_rule_sets', array());
        $count = 0;
        if (!is_array($rule_sets)) {
            return 0;
        }
        foreach ($rule_sets as $rule_set) {
            if (is_array($rule_set) && !(isset($rule_set['enabled']) && 'no' === $rule_set['enabled'])) {
                $count++;
            }
        }
        return $count;
    }

    public static function active_rules() {
        return self::active_discount_rules() + self::active_gift_rules();
    }

    /**
     * Orders placed through checkout since Incentiv was installed (capped counter).
     */
    public static function orders_count() {
        $count = (int) get_option(self::ORDERS_SEEN, 0);
        return $count;
    }

    /* ---------------------------------------------------------------------
     * First-run setup checklist
     * ------------------------------------------------------------------- */

    /**
     * Whether the current user may see the checklist.
     */
    public static function should_show_onboarding() {
        if (!current_user_can(self::CAP)) {
            return false;
        }
        $state = get_user_meta(get_current_user_id(), self::ONBOARDING_HIDDEN, true);
        return !in_array($state, array('skipped', 'done'), true);
    }

    /**
     * Checklist steps, in order.
     */
    public static function onboarding_steps() {
        return array(
            array(
                'key'   => 'bogo',
                'icon'  => 'redeem',
                'title' => __('Create a BOGO deal', 'incentiv'),
                'desc'  => __('Buy one, get one free (or at a discount) with a gift rule.', 'incentiv'),
                'url'   => admin_url('admin.php?page=incv-gift-rules&action=new'),
                'cta'   => __('Set up BOGO', 'incentiv'),
            ),
            array(
                'key'   => 'gift',
                'icon'  => 'card_giftcard',
                'title' => __('Add a free gift', 'incentiv'),
                'desc'  => __('Give a free product automatically when the cart qualifies.', 'incentiv'),
                'url'   => admin_url('admin.php?page=incv-gift-rules&action=new'),
                'cta'   => __('Set up a gift', 'incentiv'),
            ),
            array(
                'key'   => 'quantity',
                'icon'  => 'sell',
                'title' => __('Build a quantity discount', 'incentiv'),
                'desc'  => __('Reward bigger carts, for example "Buy 3, get 30% off".', 'incentiv'),
                'url'   => admin_url('admin.php?page=incv-discount-rules&action=new'),
                'cta'   => __('Open the rule wizard', 'incentiv'),
            ),
        );
    }

    /**
     * Render the checklist. Called from the shared admin header template.
     */
    public static function render_onboarding() {
        if (!self::should_show_onboarding()) {
            return;
        }
        $has_rule = self::active_rules() > 0;
        include INCV_PLUGIN_DIR . 'templates/admin-onboarding.php';
    }

    private static function action_url($action, $value) {
        return wp_nonce_url(
            add_query_arg(
                array(
                    'action'   => $action,
                    'incv_do'  => $value,
                    'redirect' => rawurlencode(self::current_admin_url()),
                ),
                admin_url('admin-post.php')
            ),
            $action . '_' . $value
        );
    }

    public static function onboarding_url($value) {
        return self::action_url('incv_onboarding', $value);
    }

    public static function review_url($value) {
        return self::action_url('incv_review_prompt', $value);
    }

    private static function current_admin_url() {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: builds a return URL.
        if ($page && 0 === strpos($page, 'incv-')) {
            return admin_url('admin.php?page=' . $page);
        }
        return admin_url('plugins.php');
    }

    private static function redirect_back() {
        $target = admin_url('plugins.php');
        if (isset($_GET['redirect'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked by caller; URL validated below.
            $candidate = esc_url_raw(rawurldecode(sanitize_text_field(wp_unslash($_GET['redirect'])))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ($candidate) {
                $target = $candidate;
            }
        }
        wp_safe_redirect($target);
        exit;
    }

    public function handle_onboarding_action() {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('You do not have permission to do this.', 'incentiv'), 403);
        }
        $do = isset($_GET['incv_do']) ? sanitize_key(wp_unslash($_GET['incv_do'])) : '';
        check_admin_referer('incv_onboarding_' . $do);

        $user_id = get_current_user_id();
        if ('skip' === $do) {
            update_user_meta($user_id, self::ONBOARDING_HIDDEN, 'skipped');
        } elseif ('done' === $do) {
            update_user_meta($user_id, self::ONBOARDING_HIDDEN, 'done');
        }
        self::redirect_back();
    }

    /* ---------------------------------------------------------------------
     * Review request
     * ------------------------------------------------------------------- */

    private static function is_plugin_screen() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) {
            return false;
        }
        if ('plugins' === $screen->id) {
            return true;
        }
        if (class_exists('INCV_Admin') && INCV_Admin::is_plugin_screen($screen->id)) {
            return true;
        }
        return false;
    }

    /**
     * Whether the review notice may be shown to the current admin.
     */
    public static function should_show_review_notice() {
        if (!current_user_can(self::CAP) || !self::is_plugin_screen()) {
            return false;
        }
        $user_id = get_current_user_id();
        if ('done' === get_user_meta($user_id, self::REVIEW_STATE, true)) {
            return false;
        }
        $snooze = (int) get_user_meta($user_id, self::REVIEW_SNOOZE, true);
        if ($snooze > time()) {
            return false;
        }
        if (self::days_since_install() < self::REVIEW_MIN_DAYS) {
            return false;
        }
        return self::active_rules() > 0 || self::orders_count() >= self::REVIEW_MIN_ORDERS;
    }

    public function render_review_notice() {
        if (!self::should_show_review_notice()) {
            return;
        }
        $rules  = self::active_rules();
        $orders = self::orders_count();
        include INCV_PLUGIN_DIR . 'templates/admin-review-notice.php';
    }

    public function handle_review_action() {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('You do not have permission to do this.', 'incentiv'), 403);
        }
        $do = isset($_GET['incv_do']) ? sanitize_key(wp_unslash($_GET['incv_do'])) : '';
        check_admin_referer('incv_review_prompt_' . $do);

        $user_id = get_current_user_id();
        if ('later' === $do) {
            update_user_meta($user_id, self::REVIEW_SNOOZE, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS);
        } elseif ('done' === $do) {
            update_user_meta($user_id, self::REVIEW_STATE, 'done');
            delete_user_meta($user_id, self::REVIEW_SNOOZE);
        }
        self::redirect_back();
    }

    /**
     * The small script hides the notice after "Leave a review" is clicked and
     * records "done" in the background. Only loaded when the notice can show.
     */
    public function enqueue() {
        if (!self::should_show_review_notice()) {
            return;
        }
        wp_enqueue_script('incv-engagement', INCV_PLUGIN_URL . 'assets/admin-engagement.js', array(), INCV_VERSION, true);
        // Plugins screen does not load the admin design system.
        if (!wp_style_is('incv-admin-style', 'enqueued')) {
            wp_enqueue_style('incv-admin-style', INCV_PLUGIN_URL . 'assets/admin-style.css', array(), INCV_VERSION);
        }
    }
}
