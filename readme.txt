=== Incentiv – Advanced Promotions for WooCommerce ===
Contributors: elis85
Donate link: https://a-in.co.il/plugins/incentiv/
Tags: bogo, buy one get one, free gift, quantity discounts, incentive
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.2.3
WC requires at least: 4.0
WC tested up to: 11.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce discount rules for BOGO (buy one get one free), free gifts and quantity or mix & match discounts. Automatic customer incentives.

== Description ==

Incentiv (formerly Mix & Match Quantity Discounts) is a promotions plugin for WooCommerce. Use it to set up BOGO (buy one get one free) deals, offer free gifts with a purchase, and build quantity and mix & match discount rules that apply automatically in the cart. Margin guards keep each promotion profitable, and the flow builder shows each one as a visual customer journey.

**Main features**

* **BOGO and free gifts**: gift rules with a gift picker for the customer, stock awareness (out-of-stock gifts are not offered) and a cart fallback (if no gift was picked on the product page, it is offered in the cart). A gift can be free, or offered at a percentage or fixed discount.
* **Quantity and bulk discounts**: discount tiers per product, category or mix & match combination, so customers save more when they buy more.
* **Discount rules**: a rule wizard and editor with a step indicator, quick-fill presets, a live preview and ready-made example rules.
* **Coupon requirement**: make a rule apply only with a coupon code you choose.
* **Visual flow builder**: each promotion as a customer journey.
* **Margin guards and limits**: maximum discount, budget caps and a margin floor.
* **Dashboard**: sales from discounts, gifts redeemed, discount type breakdown, funnel and top rules.
* **Storefront**: Elementor widgets and shortcodes, discounts on the cheapest or most expensive item, and custom cart messages.
* **Built for the Israeli market**: RTL-first admin and storefront (mini cart included), translatable into Hebrew, and discounts that stay exact on VAT-inclusive prices.
* Rule diagnostics and debug mode.

Everything listed above is free and complete. There are no locked features, licence keys or trial periods in this plugin.

**Incentiv Pro**

Incentiv Pro is a separate add-on, sold on [a-in.co.il](https://a-in.co.il/plugins/incentiv/), for stores that want more: special events with access control, per-rule attribution with CSV export and an email digest, audience targeting (new or returning customers, order count, lifetime value, country, language, UTM), promotion protection (block list), smart coupons with campaigns and auto-apply links, and the smart rule builder. Incentiv works fully without it.

**Use cases**

* Fashion: buy 5 items, get one free.
* Gift with purchase: let the customer pick a gift on the product page or in the cart.
* Quantity discounts: buy 3 or more, save 10%.
* Coffee shops: buy 3 kg, get a discount on the cheapest one.
* Electronics: discounts on large quantities.
* Any product where you want to encourage buying in quantity with a clear incentive.

Incentiv is an independent plugin by All-IN. It is not affiliated with, endorsed by or sponsored by WooCommerce or Automattic. WooCommerce is a trademark of its respective owner.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it. WooCommerce must be active.
3. Open **Incentiv** in the admin menu.
4. Create your first discount rule, or import a ready-made example rule.

== Frequently Asked Questions ==

= Does the plugin require WooCommerce? =

Yes, WooCommerce 4.0 or later.

= Can I create a BOGO (buy one get one free) offer? =

Yes. Both are part of the free plugin. Create a gift rule and choose which products are offered as the gift. The customer picks the gift on the product page or in the cart. For "buy 3, get one free" on the same product, use a quantity discount tier of 100% on the cheapest (or most expensive) item.

= Can I offer a free gift with purchase? =

Yes. Gift rules let you offer a free gift, or a gift at a percentage or fixed discount. You can limit a gift rule to a minimum or maximum cart total. The gift picker does not offer gifts that are out of stock.

= Does Incentiv handle quantity and bulk discounts? =

Yes. You define discount tiers by quantity, per product, per category or for a mix & match combination of products. Discounts can apply to the cheapest item, the most expensive item or all items.

= Can customers mix different products? =

Yes. That's what Mix & Match is for: customers can combine different products and still get the discount.

= Is Hebrew supported? =

Yes. The plugin was built for the Israeli market: the admin and storefront are RTL-first and it is translatable into Hebrew. On stores that enter prices including VAT, discounts stay exact on the VAT-inclusive prices (using the store's WooCommerce tax settings).

= Is the admin available in English? =

Yes. All admin screens, storefront messages, emails and scripts use English source text and are translatable (text domain `incentiv`). The plugin is translatable into Hebrew through translate.wordpress.org. The admin follows the site's text direction (RTL or LTR).

= How do I set up "buy 3, get one free"? =

Create a discount rule with a quantity of 3 and a 100% discount, applied to the cheapest (or most expensive) item.

== External services ==

Incentiv does not contact any external service.

== Third-party libraries ==

* Select2 4.0.13 (MIT), `assets/vendor/select2/`. Source: https://github.com/select2/select2
* jQuery UI 1.13.2 base theme CSS (MIT), `assets/vendor/jquery-ui/`. Source: https://github.com/jquery/jquery-ui
* Fonts: Assistant and Sora (SIL Open Font License 1.1), Material Symbols Rounded (Apache License 2.0), `assets/vendor/fonts/`.

== Screenshots ==

1. Discount rules: statuses, tiers and a gallery of ready-made templates.
2. Rule editor with a step indicator, discount tiers with quick-fill presets and a live preview.
3. Gift rules with customer choice and a live preview of the gift widget.
4. Flow builder: each promotion as a visual customer journey.
5. What the customer sees: tier table, gift picker and the discounted cart.

== Changelog ==

= 2.2.3 =
* New: a skippable setup checklist on the Incentiv admin screens that walks you through creating your first BOGO, free gift or quantity discount.
* New: an optional review request for store admins, shown only on Incentiv screens and the Plugins screen after 14 days and at least one active rule or 10 orders. It can be snoozed with "Maybe later" or hidden with "I already did".

= 2.2.2 =
* Security: every JSON payload sent to the admin (gift rules, gift design, flows) is unslashed, decoded, checked to be an array and sanitized key by key and value by value, then validated against an allowed schema (known keys only, cast types, allowed options).
* Security: flow builder steps are validated per step type; list values are re-indexed so no request-supplied keys are stored in rules.
* Security: gift attribute keys and values are sanitized where they are received (sanitize_title() for keys and term slugs, sanitize_text_field() for custom values).
* Security: discount rule, settings and product gift forms validate every option against its allowed values and re-index ID lists.

= 2.2.1 =
* Security: every value posted by the gift picker (gift product, variation and attributes JSON) is sanitized as soon as it is received, before it is logged or added to the cart. Attribute keys are matched against the product's own attributes.
* Security: a gift is only added when it is one of the gifts the product offers, and the product itself is in the cart.
* Security: a cart gift can only be claimed when the cart qualifies for it; its type and discount always come from the gift rule, not from the browser.
* Security: gift rule sets and gift design settings are validated field by field (types, allowed values, number ranges, text and HTML sanitizing) before they are saved.
* Security: the gift fields sent with the add-to-cart form now carry a nonce; the fragments and product-variations AJAX actions check a nonce and a capability.
* Security: debug logging never writes raw request data.
* Code: inline scripts and styles are captured with a helper that opens and closes its output buffer in the same scope.
* Code: translations are loaded by WordPress.org language packs; the plugin no longer calls load_plugin_textdomain() and the zip no longer ships .po/.mo files.

= 2.2.0 =
* Code: every function, class, constant, option, hook, shortcode, AJAX action and script handle now uses the `incv` / `INCV_` prefix (the old `mmd` prefix was too short for WordPress.org). A one-time migration copies existing `mmd_*` options and `_mmd_*` / `mmd_*` meta to the new names on update, and leaves the old data in place. On sites that had the old data, the `[mmd_gift_selection]` and `[mmd_rule_banner]` shortcodes and the old Elementor widgets keep working.
* Code: all inline scripts and styles are now loaded through the WordPress script and style APIs (`wp_enqueue_script`, `wp_add_inline_script`, `wp_add_inline_style`), and inline `onclick` handlers were replaced with script files.
* Code: the AJAX fragments action is now `incv_get_refreshed_fragments`.
* Removed an unused legacy file (the first-generation product gifts class).

= 2.1.0 =
* Fixed: the product-page gift picker no longer offers out-of-stock gifts (the cart picker already left them out).
* Fixed: the Elementor Gift notice widget no longer lists out-of-stock gifts.
* Fixed: the cart page showed the gift offer twice (gift picker and gift bar) and showed messages from rules that had no products in the cart. Each message now shows once, and only for rules the cart can use (filter `incv_show_rule_notice_without_items` restores the old behaviour). Gift debug data is printed to the browser console only in debug mode.
* Incentiv is now the complete free core. Special events, per-rule attribution with CSV export and the email digest, audience targeting, promotion protection, smart coupons and the smart rule builder moved to the separate Incentiv Pro add-on.
* Your data is kept: settings and rule fields that belong to Pro are left untouched, and a rule with audience conditions waits (does not apply) until Pro is active again, so a targeted offer never turns into an offer for everyone.
* Developers: a module registry and new hooks (`incv_register_modules`, `incv_admin_tabs`, `incv_rule_editor_cards`, `incv_dashboard_sections`, `incv_promotions_blocked`, `incv_rule_set_matches_audience`, `incv_sanitize_rule_set`, `incv_flow_builder_flows`).

= 2.0.1 =
* Fixed: the cart no longer looks double-discounted. A discount added as a cart line (the default) is now shown only in that line, with no extra strike-through on the product row and no reduced Subtotal. Discounts allocated onto products are shown only in the product prices, with no extra "already included" row above the total. Totals were always correct.
* Privacy: the optional geolocation fallback for location-restricted special events is now off by default and must be enabled per event (special events are part of Incentiv Pro since 2.1.0).
* The jQuery UI datepicker CSS is bundled locally instead of being loaded from code.jquery.com.
* i18n: every hard-coded Hebrew string in the admin, storefront, emails and JavaScript is now English source text wrapped in gettext. JavaScript uses `wp.i18n` with `wp_set_script_translations()`. Hebrew included: the translation ships as `languages/incentiv-he_IL.po/.mo` plus JSON files for the scripts, and the `.pot` is included.
* The admin layout follows the site's text direction: left-to-right on LTR sites, right-to-left on Hebrew and other RTL sites.
* Security: late escaping for HTML built in PHP (badges, site-wide notices, debug panels, banners) and for exception messages.
* Fix: the daily analytics cleanup no longer runs a DELETE on the special-events analytics table before that table exists.
* English plugin description and readme; Requires at least 6.0, Requires PHP 7.4, `Requires Plugins: woocommerce`.
* The GitHub sync module is optional (it is not part of the WordPress.org package).
* Declares WooCommerce HPOS compatibility (orders are only read through `wc_get_orders()`).
* The default rule created on a fresh install now has a translatable English name ("Default quantity discounts").
* Readme: shorter description, Donate link, FAQ on the English admin. New English screenshots.

= 2.0.0 =
* Rebrand: Incentiv, the advanced promotions engine for WooCommerce.
* New admin design: analytics dashboard, rule step indicator and live preview.
* Gifts (v2): gift rules with customer choice, stock awareness and fallbacks, including Elementor widgets.
* Smart coupons and coupon management.
* Special events: scheduling, access control, checkout and analytics.
* Visual flow builder and conversational rule builder.
* Segments and targeting, margin guards and limits, discount allocation.
* Reports and attribution: per-rule metrics, lift, CSV export and an email digest.
* Rule Diagnostic and Storefront view in the admin.
* Elementor widgets: event banner, gift selection and events.
* Shortcodes: incv_gift_selection, incv_rule_banner.

= 1.0.0 =
* Initial release: quantity discounts, flexible product selection, custom messages, debug mode.

== Upgrade Notice ==

= 2.2.2 =
Security hardening from the WordPress.org review: request data is sanitized and validated against a schema everywhere. No settings change.

= 2.2.1 =
Security hardening from the WordPress.org review: input sanitizing, nonces and capability checks. No settings change.

= 2.2.0 =
Internal prefix change from mmd to incv for WordPress.org. Your settings, rules and gift data are copied to the new names automatically on update. Update Incentiv Pro to a version that supports 2.2.0 at the same time.

= 2.1.0 =
Special events, advanced analytics, audience targeting, promotion protection, smart coupons and the smart rule builder are now part of Incentiv Pro. Their data is kept. Sites on the paid build keep every module.

= 2.0.0 =
Incentiv 2.0: new branding, analytics dashboard, gifts v2, special events, flow builder and attribution reports. Back up before upgrading.
