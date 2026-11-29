<?php
/**
 * Admin Panel
 */

if (!defined('ABSPATH')) {
    exit;
}

class INCV_Admin {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_menu', array($this, 'add_storefront_menu'), 29);
        add_action('admin_menu', array($this, 'add_documentation_menu'), 30);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_rule_set_actions'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_filter('admin_body_class', array($this, 'add_admin_body_class'));
        add_filter('admin_footer_text', array($this, 'admin_footer_credit'));
        add_action('wp_ajax_incv_import_example_rule', array($this, 'ajax_import_example_rule'));
        add_action('wp_ajax_incv_preview_products_search', array($this, 'ajax_preview_products_search'));
        add_action('wp_ajax_incv_toggle_rule', array($this, 'ajax_toggle_rule'));
        add_action('wp_ajax_incv_save_rule_draft', array($this, 'ajax_save_rule_draft'));
        add_action('wp_ajax_incv_quick_create_rule', array($this, 'ajax_quick_create_rule'));
    }

    /**
     * Whether the current admin screen belongs to the plugin.
     */
    public static function is_plugin_screen($hook = '') {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: which admin screen is open.
        if (!$hook && isset($_GET['page'])) {
            $hook = sanitize_text_field(wp_unslash($_GET['page'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
        }
        if (!$hook) {
            return false;
        }
        $needles = INCV_Modules::admin_screens();
        foreach ($needles as $needle) {
            if (strpos($hook, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Flag plugin pages on the body element so the redesign chrome
     * (page background, notices) can target them.
     */
    public function add_admin_body_class($classes) {
        if (self::is_plugin_screen()) {
            $classes .= ' incv-admin-body';
        }
        return $classes;
    }

    /**
     * Brand footer credit on plugin screens.
     */
    public function admin_footer_credit($text) {
        if (self::is_plugin_screen()) {
            return ( '<span style="font-family:Assistant,sans-serif;">' . esc_html__( 'Powered by', 'incentiv' ) . ' <strong style="font-family:Sora,Assistant,sans-serif;">Incentiv<span style="color:#F5C451;">.</span></strong> ' . esc_html__( '· Every reason to buy more ·', 'incentiv' ) . ' <a href="https://a-in.co.il/plugins/incentiv/" target="_blank" rel="noopener">a-in.co.il</a></span>' );
        }
        return $text;
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Incentiv spark mark as menu icon (grayscale, per WP admin conventions)
        $menu_icon = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path d="M47 8 C50.8 32 62.5 43.7 86 47 C62.5 50.3 50.8 62 47 86 C43.2 62 31.5 50.3 8 47 C31.5 43.7 43.2 32 47 8 Z" fill="#a7aaad"/><circle cx="72" cy="72" r="14" fill="#a7aaad"/><path d="M72 65 v14 M65 72 h14" stroke="#1d2327" stroke-width="4.6" stroke-linecap="round"/></svg>'
        );

        add_menu_page(
            /* translators: Plugin brand name, used as the admin page title. Keep it as is unless the brand has a localized name. */
            _x( 'Incentiv', 'admin menu label (brand name)', 'incentiv' ),
            /* translators: Plugin brand name in the admin menu. Keep it as is unless the brand has a localized name. */
            _x( 'Incentiv', 'admin menu label (brand name)', 'incentiv' ),
            'manage_woocommerce',
            'incv-discount-rules',
            array($this, 'render_admin_page'),
            $menu_icon,
            56
        );

        // Rename the auto-created first submenu to be clear
        add_submenu_page(
            'incv-discount-rules',
            __( 'Quantity discounts', 'incentiv' ),
            __( 'Quantity discounts', 'incentiv' ),
            'manage_woocommerce',
            'incv-discount-rules',
            array($this, 'render_admin_page')
        );

        // Analytics dashboard
        add_submenu_page(
            'incv-discount-rules',
            __( 'Dashboard', 'incentiv' ),
            __( 'Dashboard', 'incentiv' ),
            'manage_woocommerce',
            'incv-dashboard',
            array($this, 'render_dashboard_page')
        );
    }

    /**
     * Storefront showcase page (registered late so it sits near the end)
     */
    public function add_storefront_menu() {
        add_submenu_page(
            'incv-discount-rules',
            __( 'Customer view', 'incentiv' ),
            __( 'Customer view', 'incentiv' ),
            'manage_woocommerce',
            'incv-storefront',
            array($this, 'render_storefront_page')
        );
    }

    /**
     * Add documentation menu (at priority 30 so it appears last)
     */
    public function add_documentation_menu() {
        add_submenu_page(
            'incv-discount-rules',
            __( 'Documentation', 'incentiv' ),
            __( 'Documentation', 'incentiv' ),
            'manage_woocommerce',
            'incv-documentation',
            array($this, 'render_documentation_page')
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('incv_settings_group', 'incv_settings', array($this, 'sanitize_settings'));
    }

    /**
     * Read a list field (array from a multi-select or a comma-separated string) and
     * return it re-indexed, so no request-supplied keys are kept.
     *
     * @param array  $input Pre-sanitized input (INCV_Helpers::sanitize_request_tree()).
     * @param string $key   Field name.
     * @param string $type  ids (positive integers), slugs (category slugs, or IDs) or texts.
     * @return array
     */
    private static function posted_list($input, $key, $type) {
        if (!is_array($input) || empty($input[$key])) {
            return array();
        }
        $values = is_array($input[$key]) ? $input[$key] : explode(',', is_scalar($input[$key]) ? (string) $input[$key] : '');
        $out    = array();
        foreach (array_slice(array_values($values), 0, 1000) as $value) {
            if (!is_scalar($value) || '' === trim((string) $value)) {
                continue;
            }
            switch ($type) {
                case 'ids':
                    $value = absint($value);
                    break;
                case 'slugs':
                    $value = is_numeric($value) ? absint($value) : sanitize_title((string) $value);
                    break;
                default:
                    $value = mb_substr(sanitize_text_field((string) $value), 0, 200);
            }
            if ($value) {
                $out[] = $value;
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        // Keys and values sanitized recursively first, then each known field validated.
        $input     = INCV_Helpers::sanitize_request_tree(is_array($input) ? $input : array());
        $sanitized = array();
        $text = function ($key) use ($input) {
            return isset($input[$key]) && is_scalar($input[$key]) ? sanitize_text_field((string) $input[$key]) : '';
        };
        $enum = function ($key, array $allowed, $default) use ($input) {
            $value = isset($input[$key]) && is_scalar($input[$key]) ? (string) $input[$key] : '';
            return in_array($value, $allowed, true) ? $value : $default;
        };

        // Basic settings
        $sanitized['enabled'] = isset($input['enabled']) ? 'yes' : 'no';
        $sanitized['selection_method'] = $enum('selection_method', array('all', 'category', 'product_ids', 'attribute'), 'all');
        $sanitized['apply_to'] = $enum('apply_to', array('cheapest', 'expensive', 'most_expensive', 'all'), 'cheapest');
        $sanitized['discount_mode'] = $enum('discount_mode', array('quantity', 'global'), 'quantity');

        // Categories, products, attributes (lists are re-indexed)
        $sanitized['included_categories'] = self::posted_list($input, 'included_categories', 'slugs');
        $sanitized['excluded_categories'] = self::posted_list($input, 'excluded_categories', 'slugs');
        $sanitized['included_products'] = self::posted_list($input, 'included_products', 'ids');
        $sanitized['excluded_products'] = self::posted_list($input, 'excluded_products', 'ids');
        $attribute_slug = $text('attribute_slug');
        $sanitized['attribute_slug'] = '' !== $attribute_slug && function_exists('wc_sanitize_taxonomy_name') ? wc_sanitize_taxonomy_name($attribute_slug) : sanitize_key($attribute_slug);
        $sanitized['attribute_values'] = self::posted_list($input, 'attribute_values', 'texts');
        $sanitized['attribute_excluded_values'] = self::posted_list($input, 'attribute_excluded_values', 'texts');

        // Discount rules
        $sanitized['discount_rules'] = array();
        if (isset($input['discount_rules']) && is_array($input['discount_rules'])) {
            foreach (array_slice(array_values($input['discount_rules']), 0, 100) as $rule) {
                if (!is_array($rule) || empty($rule['quantity']) || !isset($rule['discount']) || !is_numeric($rule['quantity']) || !is_numeric($rule['discount'])) {
                    continue;
                }
                $type = isset($rule['type']) && 'fixed' === $rule['type'] ? 'fixed' : 'percentage';
                $sanitized['discount_rules'][] = array(
                    'quantity' => max(1, min(100000, intval($rule['quantity']))),
                    'discount' => max(0, min('percentage' === $type ? 100 : 100000000, floatval($rule['discount']))),
                    'type' => $type,
                );
            }
        }

        // Notice settings
        $sanitized['notice_enabled'] = isset($input['notice_enabled']) ? 'yes' : 'no';
        $sanitized['notice_title'] = mb_substr($text('notice_title'), 0, 200);
        $sanitized['notice_content'] = isset($input['notice_content']) && is_scalar($input['notice_content']) ? wp_kses_post((string) $input['notice_content']) : '';
        $notice_color = isset($input['notice_color']) && is_scalar($input['notice_color']) ? sanitize_hex_color((string) $input['notice_color']) : '';
        $sanitized['notice_color'] = $notice_color ? $notice_color : '#4CAF50';

        // Display settings
        $sanitized['discount_label'] = mb_substr($text('discount_label'), 0, 200);
        $sanitized['show_in_mini_cart'] = isset($input['show_in_mini_cart']) ? 'yes' : 'no';

        // Debug
        $sanitized['debug_mode'] = isset($input['debug_mode']) ? 'yes' : 'no';

        return $sanitized;
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        // Check if we're on ANY of the plugin's admin pages
        if (!self::is_plugin_screen($hook)) {
            return;
        }

        // Admin design system — fonts are self-hosted via @font-face in the CSS
        wp_enqueue_style('incv-admin-style', INCV_PLUGIN_URL . 'assets/admin-style.css', array(), INCV_VERSION);
        // Rule set editor styles (scoped to .incv-rule-set-editor, loaded on every screen for PJAX).
        wp_enqueue_style('incv-admin-rule-editor', INCV_PLUGIN_URL . 'assets/admin-rule-editor.css', array('incv-admin-style'), INCV_VERSION);

        // Shared light UI behaviors (header search, PJAX nav, FAQ accordion, chips)
        wp_enqueue_script('incv-admin-ui', INCV_PLUGIN_URL . 'assets/admin-ui.js', array('jquery', 'wp-i18n'), INCV_VERSION, true);
        wp_set_script_translations('incv-admin-ui', 'incentiv', INCV_PLUGIN_DIR . 'languages');
        wp_localize_script('incv-admin-ui', 'incvUi', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('incv-admin-nonce'),
        ));

        // Editor autosave / draft recovery (rule, gift, event editors)
        wp_enqueue_script('incv-admin-autosave', INCV_PLUGIN_URL . 'assets/admin-autosave.js', array('jquery', 'wp-i18n'), INCV_VERSION, true);
        wp_set_script_translations('incv-admin-autosave', 'incentiv', INCV_PLUGIN_DIR . 'languages');

        // Enqueue the full asset set on every plugin page so PJAX navigation
        // between screens always has its dependencies loaded.
        // Select2 is bundled locally (no CDN dependency).
        wp_enqueue_script('select2', INCV_PLUGIN_URL . 'assets/vendor/select2/select2.min.js', array('jquery'), '4.0.13', true);
        wp_enqueue_style('select2', INCV_PLUGIN_URL . 'assets/vendor/select2/select2.min.css', array(), '4.0.13');

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        // Media library for banner image uploader
        wp_enqueue_media();

        wp_enqueue_script('incv-admin-script', INCV_PLUGIN_URL . 'assets/admin-script.js', array('jquery', 'wp-color-picker', 'wp-i18n'), INCV_VERSION, true);
        wp_set_script_translations('incv-admin-script', 'incentiv', INCV_PLUGIN_DIR . 'languages');

        // Small page behaviors that used to be inline scripts (delegated, PJAX-safe).
        wp_enqueue_script('incv-admin-pages', INCV_PLUGIN_URL . 'assets/admin-pages.js', array('jquery'), INCV_VERSION, true);

        wp_localize_script('incv-admin-script', 'incvAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('incv-admin-nonce'),
        ));
    }

    /**
     * Handle rule set actions
     */
    public function handle_rule_set_actions() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        // Each action below verifies its own nonce (check_admin_referer) before doing anything.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        $rule_set_id = isset($_GET['rule_set_id']) ? sanitize_text_field(wp_unslash($_GET['rule_set_id'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        // Handle save (publish)
        if (isset($_POST['incv_save_rule_set']) && check_admin_referer('incv_save_rule_set')) {
            // Every posted key and value is sanitized (sanitize_request_tree: sanitize_key / wp_kses_post),
            // then sanitize_rule_set() keeps only the known fields, casts types and checks enums.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized recursively by sanitize_request_tree() on this line, then validated field by field.
            $rule_set_data = $this->sanitize_rule_set(INCV_Helpers::sanitize_request_tree(wp_unslash($_POST)));
            $rule_set_data['status'] = 'active'; // publishing clears any draft flag
            INCV_Discount_Rules::save_rule_set($rule_set_data);

            wp_safe_redirect(add_query_arg(array(
                'page' => 'incv-discount-rules',
                'message' => 'saved'
            ), admin_url('admin.php')));
            exit;
        }

        // Handle delete
        if ($action === 'delete' && !empty($rule_set_id) && check_admin_referer('incv_delete_rule')) {
            INCV_Discount_Rules::delete_rule_set($rule_set_id);

            wp_safe_redirect(add_query_arg(array(
                'page' => 'incv-discount-rules',
                'message' => 'deleted'
            ), admin_url('admin.php')));
            exit;
        }

        // Handle duplicate
        if ($action === 'duplicate' && !empty($rule_set_id) && check_admin_referer('incv_duplicate_rule')) {
            INCV_Discount_Rules::duplicate_rule_set($rule_set_id);

            wp_safe_redirect(add_query_arg(array(
                'page' => 'incv-discount-rules',
                'message' => 'duplicated'
            ), admin_url('admin.php')));
            exit;
        }
    }

    /**
     * AJAX: save a discount rule as a draft (never applied on the storefront).
     * Reuses the same sanitizer as the real save, but forces the rule off and
     * marks it as a draft. Returns the id so the editor can keep updating the
     * same draft instead of creating duplicates.
     */
    public function ajax_save_rule_draft() {
        check_ajax_referer('incv-admin-nonce', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'forbidden'), 403);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized recursively by sanitize_request_tree() on this line, then validated field by field.
        $data = $this->sanitize_rule_set(INCV_Helpers::sanitize_request_tree(wp_unslash($_POST)));
        $data['enabled'] = 'no';       // a draft is never live
        $data['status']  = 'draft';

        if (empty($data['id'])) {
            $data['id'] = 'rule_' . time() . '_' . wp_rand(1000, 9999);
        }

        INCV_Discount_Rules::save_rule_set($data);
        wp_send_json_success(array('id' => $data['id']));
    }

    /**
     * The quick-create presets: a handful of everyday promotions that only
     * need one or two numbers, so an easy rule never requires the full editor.
     *
     * Each preset declares the inputs it needs; build_quick_rule() turns the
     * submitted values into a complete, valid rule set.
     */
    public static function get_quick_presets() {
        return array(
            'bulk_percent' => array(
                'icon'  => 'stairs',
                'title' => __( 'Buy a quantity, get a percentage off', 'incentiv' ),
                'desc'  => __( 'From a set quantity, the cheapest item gets a percentage off.', 'incentiv' ),
                'fields' => array(
                    'qty'      => array('label' => __( 'From quantity', 'incentiv' ), 'type' => 'number', 'default' => 3, 'min' => 1),
                    'discount' => array('label' => __( 'Discount percentage', 'incentiv' ), 'type' => 'number', 'default' => 25, 'min' => 1, 'max' => 100, 'suffix' => '%'),
                ),
            ),
            'cheapest_free' => array(
                'icon'  => 'redeem',
                'title' => __( 'Cheapest is free', 'incentiv' ),
                'desc'  => __( 'When customers buy the quantity you set, the cheapest item is free.', 'incentiv' ),
                'fields' => array(
                    'qty' => array('label' => __( 'From quantity', 'incentiv' ), 'type' => 'number', 'default' => 3, 'min' => 2),
                ),
            ),
            'storewide' => array(
                'icon'  => 'percent',
                'title' => __( 'Store-wide discount', 'incentiv' ),
                'desc'  => __( 'A percentage off all participating products, regardless of quantity.', 'incentiv' ),
                'fields' => array(
                    'discount' => array('label' => __( 'Discount percentage', 'incentiv' ), 'type' => 'number', 'default' => 10, 'min' => 1, 'max' => 100, 'suffix' => '%'),
                ),
            ),
            'spend_save' => array(
                'icon'  => 'payments',
                'title' => __( 'Over an amount: discount', 'incentiv' ),
                'desc'  => __( 'When the cart total passes a threshold you set, a percentage discount is applied.', 'incentiv' ),
                'fields' => array(
                    'min_total' => array('label' => __( 'Minimum cart total', 'incentiv' ), 'type' => 'number', 'default' => 200, 'min' => 1, 'suffix' => '₪'),
                    'discount'  => array('label' => __( 'Discount percentage', 'incentiv' ), 'type' => 'number', 'default' => 15, 'min' => 1, 'max' => 100, 'suffix' => '%'),
                ),
            ),
        );
    }

    /**
     * Turn a quick preset + its numbers into a complete rule set.
     */
    private function build_quick_rule($preset, $values, $name) {
        $qty       = isset($values['qty']) ? max(1, intval($values['qty'])) : 3;
        $discount  = isset($values['discount']) ? floatval($values['discount']) : 10;
        $min_total = isset($values['min_total']) ? floatval($values['min_total']) : 0;

        $rule = array(
            'id' => 'quick_' . time() . '_' . wp_rand(100, 999),
            'name' => $name,
            'enabled' => 'yes',
            'status' => 'active',
            // Applies to the whole catalogue by default — the point of the quick
            // path is that it works immediately; narrowing is done by editing.
            'selection_method' => 'all',
            'included_categories' => array(),
            'excluded_categories' => array(),
            'included_products' => array(),
            'excluded_products' => array(),
            'excluded_products_from_categories' => array(),
            'limit_to_variations' => 'no',
            'included_variations_from_categories' => array(),
            'attribute_slug' => '',
            'attribute_values' => array(),
            'attribute_excluded_values' => array(),
            'apply_to' => 'cheapest',
            'discount_mode' => 'quantity',
            'discount_rules' => array(),
            'min_cart_total' => '',
            'max_cart_total' => '',
            'coupon_required' => 'no',
            'required_coupon_codes' => array(),
            'override_other_discounts' => 'no',
            'allowed_user_roles' => array(),
            'schedule_start' => '',
            'schedule_end' => '',
            'usage_limit_total' => '',
            'usage_limit_per_user' => '',
            'notice_enabled' => 'yes',
            'notice_title' => $name,
            'notice_color' => '#7C3AED',
            'discount_allocation' => 'proportional',
        );

        switch ($preset) {
            case 'cheapest_free':
                $rule['discount_rules'] = array(
                    array('quantity' => $qty, 'discount' => 100, 'type' => 'percentage'),
                );
                break;

            case 'storewide':
                $rule['discount_mode'] = 'global';
                $rule['discount_rules'] = array(
                    array('quantity' => 1, 'discount' => $discount, 'type' => 'percentage'),
                );
                break;

            case 'spend_save':
                $rule['discount_mode'] = 'global';
                $rule['min_cart_total'] = $min_total;
                $rule['discount_rules'] = array(
                    array('quantity' => 1, 'discount' => $discount, 'type' => 'percentage'),
                );
                break;

            case 'bulk_percent':
            default:
                $rule['discount_rules'] = array(
                    array('quantity' => $qty, 'discount' => $discount, 'type' => 'percentage'),
                );
                break;
        }

        return $rule;
    }

    /**
     * AJAX: create a working rule from a quick preset in one step.
     */
    public function ajax_quick_create_rule() {
        check_ajax_referer('incv-admin-nonce', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'forbidden'), 403);
        }

        $preset = isset($_POST['preset']) ? sanitize_text_field(wp_unslash($_POST['preset'])) : '';
        $presets = self::get_quick_presets();
        if (!isset($presets[$preset])) {
            wp_send_json_error(array('message' => __( 'Unknown template', 'incentiv' )));
        }

        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        if ($name === '') {
            $name = $presets[$preset]['title'];
        }

        $values = array();
        foreach (array_keys($presets[$preset]['fields']) as $field) {
            if (isset($_POST[$field]) && $_POST[$field] !== '') {
                $values[$field] = floatval(wp_unslash($_POST[$field]));
            }
        }

        $rule = $this->build_quick_rule($preset, $values, $name);

        // Reject a preset that produced nothing to discount rather than saving
        // a rule that would silently never fire.
        if (empty($rule['discount_rules'])) {
            wp_send_json_error(array('message' => __( 'No discount set', 'incentiv' )));
        }

        INCV_Discount_Rules::save_rule_set($rule);

        wp_send_json_success(array(
            'id' => $rule['id'],
            'name' => $rule['name'],
            'edit_url' => admin_url('admin.php?page=incv-discount-rules&action=edit&rule_set_id=' . urlencode($rule['id'])),
        ));
    }

    /**
     * AJAX handler for the rule preview product search.
     * Returns a list of products (id, name, price) for the preview modal.
     */
    public function ajax_preview_products_search() {
        check_ajax_referer('incv_preview_products_search', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('forbidden', 403);
        }

        $args = array(
            'post_type' => array('product', 'product_variation'),
            'post_status' => 'publish',
            'posts_per_page' => 200,
            'orderby' => 'title',
            'order' => 'ASC',
        );

        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        if ($search) {
            $args['s'] = $search;
        }

        $query = new WP_Query($args);
        $products = array();

        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if (!$product) continue;
            if ($product->is_type('variable')) continue; // Skip variable parents — variations are listed instead

            $regular = $product->get_regular_price();
            if (!$regular || floatval($regular) <= 0) {
                $regular = $product->get_price();
            }
            if (!$regular || floatval($regular) <= 0) continue;

            $name = $product->get_name();
            if ($product->is_type('variation')) {
                $parent = wc_get_product($product->get_parent_id());
                if ($parent) $name = $parent->get_name() . ' — ' . wc_get_formatted_variation($product, true);
            }

            $products[] = array(
                'id' => $product->get_id(),
                'name' => wp_strip_all_tags($name),
                'regular_price' => floatval($regular),
                'formatted_price' => wp_strip_all_tags(wc_price($regular)),
            );
        }

        wp_send_json_success($products);
    }

    /**
     * AJAX: toggle a discount rule enabled/disabled (play/pause).
     */
    public function ajax_toggle_rule() {
        check_ajax_referer('incv-admin-nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'forbidden'), 403);
        }

        $rule_id = isset($_POST['rule_id']) ? sanitize_text_field(wp_unslash($_POST['rule_id'])) : '';
        if (!$rule_id) {
            wp_send_json_error(array('message' => 'missing rule id'));
        }

        $rule_set = INCV_Discount_Rules::get_rule_set($rule_id);
        if (!$rule_set) {
            wp_send_json_error(array('message' => 'rule not found'));
        }

        $new_state = (isset($rule_set['enabled']) && $rule_set['enabled'] === 'yes') ? 'no' : 'yes';
        $rule_set['enabled'] = $new_state;
        INCV_Discount_Rules::save_rule_set($rule_set);

        wp_send_json_success(array('enabled' => $new_state));
    }

    /**
     * AJAX handler for importing example rules
     */
    public function ajax_import_example_rule() {
        check_ajax_referer('incv_import_example', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }

        $example_key = isset($_POST['example']) ? sanitize_text_field(wp_unslash($_POST['example'])) : '';

        if (empty($example_key)) {
            wp_send_json_error(array('message' => 'No example specified'));
        }

        $result = INCV_Example_Rules::import_example($example_key);

        if ($result) {
            wp_send_json_success(array('message' => __( 'Rule imported successfully', 'incentiv' )));
        } else {
            wp_send_json_error(array('message' => __( 'Failed to import rule', 'incentiv' )));
        }
    }

    /**
     * Sanitize rule set data
     */
    private function sanitize_rule_set($input) {
        $input     = is_array($input) ? $input : array();
        $sanitized = array();

        // Small typed readers. Each one validates the value it returns.
        $text = function ($key, $default = '') use ($input) {
            return isset($input[$key]) && is_scalar($input[$key]) ? sanitize_text_field((string) $input[$key]) : $default;
        };
        $enum = function ($key, array $allowed, $default) use ($input) {
            $value = isset($input[$key]) && is_scalar($input[$key]) ? (string) $input[$key] : '';
            return in_array($value, $allowed, true) ? $value : $default;
        };
        $color = function ($key, $default) use ($input) {
            $value = isset($input[$key]) && is_scalar($input[$key]) ? sanitize_hex_color((string) $input[$key]) : '';
            return $value ? $value : $default;
        };
        $ids = function ($key) use ($input) {
            return self::posted_list($input, $key, 'ids');
        };
        $slugs = function ($key) use ($input) {
            return self::posted_list($input, $key, 'slugs');
        };
        $texts = function ($key) use ($input) {
            return self::posted_list($input, $key, 'texts');
        };
        $number = function ($key, $min, $max) use ($input) {
            if (!isset($input[$key]) || !is_scalar($input[$key]) || '' === (string) $input[$key] || !is_numeric($input[$key])) {
                return '';
            }
            return max($min, min($max, floatval($input[$key])));
        };

        $rule_id = $text('rule_set_id');
        $sanitized['id'] = preg_match('/^[A-Za-z0-9_\-]{1,100}$/', $rule_id) ? $rule_id : '';
        $sanitized['name'] = mb_substr($text('rule_name'), 0, 200);
        $sanitized['cart_label'] = mb_substr($text('cart_label'), 0, 200);
        $sanitized['enabled'] = isset($input['enabled']) ? 'yes' : 'no';
        $sanitized['selection_method'] = $enum('selection_method', array('all', 'category', 'product_ids', 'attribute'), 'all');
        $sanitized['apply_to'] = $enum('apply_to', array('cheapest', 'expensive', 'most_expensive', 'all'), 'cheapest');
        $sanitized['discount_mode'] = $enum('discount_mode', array('quantity', 'global'), 'quantity');

        // Categories
        $sanitized['included_categories'] = $slugs('included_categories');
        $sanitized['excluded_categories'] = $slugs('excluded_categories');

        // Products (handle both array from Select2 and comma-separated string for backwards compatibility)
        $sanitized['included_products'] = $ids('included_products');

        $sanitized['excluded_products'] = $ids('excluded_products');

        $sanitized['excluded_products_from_categories'] = $ids('excluded_products_from_categories');

        // Limit to specific variations from categories
        $sanitized['limit_to_variations'] = isset($input['limit_to_variations']) ? 'yes' : 'no';

        $sanitized['included_variations_from_categories'] = $ids('included_variations_from_categories');

        // Attributes
        $attribute_slug = $text('attribute_slug');
        $sanitized['attribute_slug'] = '' !== $attribute_slug && function_exists('wc_sanitize_taxonomy_name') ? wc_sanitize_taxonomy_name($attribute_slug) : sanitize_key($attribute_slug);
        $sanitized['attribute_values'] = $texts('attribute_values');
        $sanitized['attribute_excluded_values'] = $texts('attribute_excluded_values');

        // Discount rules
        $sanitized['discount_rules'] = array();
        $is_global_mode = isset($input['discount_mode']) && $input['discount_mode'] === 'global';
        if (isset($input['discount_rules']) && is_array($input['discount_rules'])) {
            foreach (array_slice(array_values($input['discount_rules']), 0, 100) as $rule) {
                if (!is_array($rule)) {
                    continue;
                }
                $has_discount = isset($rule['discount']) && is_scalar($rule['discount']) && is_numeric($rule['discount']);
                $has_quantity = !empty($rule['quantity']) && is_scalar($rule['quantity']) && is_numeric($rule['quantity']);
                // In global mode, quantity defaults to 1 if not set
                if ($has_discount && ($has_quantity || $is_global_mode)) {
                    $type = isset($rule['type']) && 'fixed' === $rule['type'] ? 'fixed' : 'percentage';
                    $sanitized['discount_rules'][] = array(
                        'quantity' => $has_quantity ? max(1, min(100000, intval($rule['quantity']))) : 1,
                        'discount' => max(0, min('percentage' === $type ? 100 : 100000000, floatval($rule['discount']))),
                        'type' => $type,
                    );
                }
            }
        }

        // GLOBAL gift exclusion list (plugin-wide). These products will
        // never be eligible as a gift, regardless of which rule matched.
        $sanitized['global_gift_excluded_products'] = $ids('global_gift_excluded_products');

        // Coupon settings
        $sanitized['coupon_required'] = isset($input['coupon_required']) ? 'yes' : 'no';
        $sanitized['required_coupon_codes'] = array();
        if (!empty($input['required_coupon_codes'])) {
            $codes = is_array($input['required_coupon_codes']) ? $input['required_coupon_codes'] : explode(',', is_scalar($input['required_coupon_codes']) ? (string) $input['required_coupon_codes'] : '');
            foreach (array_filter($codes, 'is_scalar') as $code) {
                $code = sanitize_text_field(trim((string) $code));
                $code = function_exists('wc_format_coupon_code') ? wc_format_coupon_code($code) : strtolower($code);
                if ('' !== $code) {
                    $sanitized['required_coupon_codes'][] = $code;
                }
            }
            $sanitized['required_coupon_codes'] = array_values(array_unique($sanitized['required_coupon_codes']));
        }
        $sanitized['override_other_discounts'] = isset($input['override_other_discounts']) ? 'yes' : 'no';

        // Notice settings
        $sanitized['notice_enabled'] = isset($input['notice_enabled']) ? 'yes' : 'no';
        $sanitized['notice_title'] = mb_substr($text('notice_title'), 0, 200);
        $sanitized['notice_content'] = isset($input['notice_content']) && is_scalar($input['notice_content']) ? wp_kses_post((string) $input['notice_content']) : '';
        $sanitized['notice_color'] = $color('notice_color', '#4CAF50');
        $sanitized['show_in_mini_cart'] = isset($input['show_in_mini_cart']) ? 'yes' : 'no';

        // Custom messages
        $sanitized['cart_message'] = isset($input['cart_message']) && is_scalar($input['cart_message']) ? wp_kses_post((string) $input['cart_message']) : '';
        $sanitized['checkout_message'] = isset($input['checkout_message']) && is_scalar($input['checkout_message']) ? wp_kses_post((string) $input['checkout_message']) : '';

        // Shipping method condition
        $shipping = $text('shipping_method_condition');
        $sanitized['shipping_method_condition'] = preg_match('/^[A-Za-z0-9_\-:]{0,100}$/', $shipping) ? $shipping : '';

        // Cart total conditions
        $sanitized['min_cart_total'] = $number('min_cart_total', 0, 100000000);
        $sanitized['max_cart_total'] = $number('max_cart_total', 0, 100000000);
        $min_qty = $number('min_quantity_trigger', 0, 100000);
        $sanitized['min_quantity_trigger'] = '' === $min_qty ? '' : intval($min_qty);

        // User role conditions
        $sanitized['allowed_user_roles'] = isset($input['allowed_user_roles']) && is_array($input['allowed_user_roles'])
            ? array_values(array_filter(array_map('sanitize_key', array_filter($input['allowed_user_roles'], 'is_scalar'))))
            : array();

        // Schedule with timezone
        foreach (array('schedule_start', 'schedule_end') as $date_key) {
            $date = $text($date_key);
            // datetime-local value: YYYY-MM-DDTHH:MM (seconds optional), or a date.
            $sanitized[$date_key] = preg_match('/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}(:\d{2})?)?$/', $date) ? $date : '';
        }
        $timezone = $text('schedule_timezone');
        $sanitized['schedule_timezone'] = ('' !== $timezone && (in_array($timezone, timezone_identifiers_list(), true) || preg_match('/^(UTC)?[+-]\d{1,2}(:\d{2})?$/', $timezone)))
            ? $timezone
            : wp_timezone_string();

        // Usage limits
        foreach (array('usage_limit_total', 'usage_limit_per_user') as $limit_key) {
            $limit = $number($limit_key, 0, 100000000);
            $sanitized[$limit_key] = '' === $limit ? '' : intval($limit);
        }

        // Audience/segment fields are an add-on's (filter `incv_sanitize_rule_set`).
        // Stored values are kept as they are by INCV_Modules::finalize_rule_set().

        // ---- Discount allocation ---------------------------------------
        $allocation = $text('discount_allocation');
        $sanitized['discount_allocation'] = (class_exists('INCV_Discount_Allocator') && INCV_Discount_Allocator::is_valid_mode($allocation))
            ? $allocation
            : INCV_Discount_Allocator::DEFAULT_MODE;

        // ---- Margin guards & limits ------------------------------------
        foreach (array('max_discount_amount', 'max_discount_percent', 'budget_cap', 'margin_floor_percent') as $key) {
            $sanitized[$key] = $number($key, 0, 100000000);
        }

        // Rule exclusion by other rules
        $sanitized['excluded_by_rules'] = array();
        if (isset($input['excluded_by_rules']) && is_array($input['excluded_by_rules'])) {
            foreach (array_filter($input['excluded_by_rules'], 'is_scalar') as $other_id) {
                $other_id = sanitize_text_field((string) $other_id);
                if (preg_match('/^[A-Za-z0-9_\-]{1,100}$/', $other_id)) {
                    $sanitized['excluded_by_rules'][] = $other_id;
                }
            }
        }

        // Discount badge settings
        $sanitized['badge_enabled'] = isset($input['badge_enabled']) ? 'yes' : 'no';
        $sanitized['badge_text'] = mb_substr($text('badge_text', __( 'Promotion', 'incentiv' )), 0, 100);
        $sanitized['badge_bg_color'] = $color('badge_bg_color', '#e53935');
        $sanitized['badge_text_color'] = $color('badge_text_color', '#ffffff');
        $sanitized['badge_show_on_archive'] = isset($input['badge_show_on_archive']) ? 'yes' : 'no';
        $sanitized['badge_show_on_product'] = isset($input['badge_show_on_product']) ? 'yes' : 'no';

        // Sale price display settings
        $sanitized['show_sale_price'] = isset($input['show_sale_price']) ? 'yes' : 'no';
        $sanitized['show_sale_price_on'] = $enum('show_sale_price_on', array('both', 'product', 'archive'), 'both');
        $sanitized['sale_price_tier'] = $enum('sale_price_tier', array('first', 'last'), 'first');

        // Cart display settings - controls whether discounted prices show in cart/mini-cart/checkout
        $sanitized['show_discount_in_cart'] = isset($input['show_discount_in_cart']) ? 'yes' : 'no';

        // Banner image settings
        $sanitized['banner_image_id'] = isset($input['banner_image_id']) && is_scalar($input['banner_image_id']) ? absint($input['banner_image_id']) : 0;
        $sanitized['banner_image_url'] = isset($input['banner_image_url']) && is_scalar($input['banner_image_url']) ? esc_url_raw((string) $input['banner_image_url']) : '';
        $sanitized['banner_link_url'] = isset($input['banner_link_url']) && is_scalar($input['banner_link_url']) ? esc_url_raw((string) $input['banner_link_url']) : '';

        // Global notice settings
        $sanitized['global_notice_enabled'] = isset($input['global_notice_enabled']) ? 'yes' : 'no';
        $sanitized['global_notice_text'] = mb_substr($text('global_notice_text'), 0, 1000);
        $sanitized['global_notice_bg_color'] = $color('global_notice_bg_color', '#2196F3');
        $sanitized['global_notice_text_color'] = $color('global_notice_text_color', '#ffffff');
        $sanitized['global_notice_position'] = $enum('global_notice_position', array('top', 'bottom', 'below_header', 'above_footer', 'float_left', 'float_right'), 'top');
        $sanitized['global_notice_layout'] = $enum('global_notice_layout', array('bar', 'slim', 'bold', 'gradient', 'marquee'), 'bar');
        $sanitized['global_notice_dismissible'] = isset($input['global_notice_dismissible']) ? 'yes' : 'no';
        $sanitized['global_notice_dismiss_limit'] = isset($input['global_notice_dismiss_limit']) && is_scalar($input['global_notice_dismiss_limit']) ? max(0, min(100, intval($input['global_notice_dismiss_limit']))) : 0;
        $sanitized['global_notice_link_url'] = isset($input['global_notice_link_url']) && is_scalar($input['global_notice_link_url']) ? esc_url_raw((string) $input['global_notice_link_url']) : '';
        $sanitized['global_notice_link_text'] = mb_substr($text('global_notice_link_text'), 0, 200);
        $sanitized['global_notice_pages'] = $enum('global_notice_pages', array('all', 'shop_only', 'product_only', 'shop_and_product', 'homepage', 'not_checkout'), 'all');
        $sanitized['global_notice_icon'] = mb_substr($text('global_notice_icon'), 0, 100);
        $sanitized['global_notice_rotate_speed'] = isset($input['global_notice_rotate_speed']) && is_scalar($input['global_notice_rotate_speed']) ? max(2, min(30, intval($input['global_notice_rotate_speed']))) : 5;
        $sanitized['global_notice_marquee_direction'] = $enum('global_notice_marquee_direction', array('rtl', 'ltr', 'alternate'), 'rtl');
        $sanitized['global_notice_mobile_position'] = $enum('global_notice_mobile_position', array('same', 'top', 'bottom', 'below_header', 'hidden'), 'same');

        // Keep fields stored by add-ons, then let active add-ons sanitize theirs.
        return INCV_Modules::finalize_rule_set($sanitized, $input);
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        // Show messages
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice after a redirect.
        if (isset($_GET['message'])) {
            $message = sanitize_text_field(wp_unslash($_GET['message'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice; value is matched against a fixed list.
            $messages = array(
                'saved' => __( 'The discount rule was saved.', 'incentiv' ),
                'deleted' => __( 'The discount rule was deleted.', 'incentiv' ),
                'duplicated' => __( 'The discount rule was duplicated.', 'incentiv' ),
                'imported' => __( 'The example rule was imported.', 'incentiv' ),
            );
            if (isset($messages[$message])) {
                echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html($messages[$message]) . '</strong></p></div>';
            }
        }

        include INCV_PLUGIN_DIR . 'templates/admin-rule-sets.php';
    }

    /**
     * Render documentation page
     */
    public function render_documentation_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        include INCV_PLUGIN_DIR . 'templates/admin-documentation.php';
    }

    /**
     * Render analytics dashboard page
     */
    public function render_dashboard_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        include INCV_PLUGIN_DIR . 'templates/admin-dashboard.php';
    }

    /**
     * Render storefront showcase page
     */
    public function render_storefront_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        include INCV_PLUGIN_DIR . 'templates/admin-storefront.php';
    }
}
