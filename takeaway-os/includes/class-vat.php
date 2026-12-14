<?php

defined('ABSPATH') || exit;

/**
 * UK VAT for takeaways, driven by one owner setting: "VAT registered".
 *
 * HMRC (VAT Notice 709/1): hot takeaway food and drinks are standard-rated (20%);
 * most cold takeaway food is zero-rated. A delivery charge follows the food, so it is
 * standard-rated too. Tips are voluntary and outside the scope of VAT.
 *
 * Menu prices are what the customer pays, so WooCommerce is told prices include VAT:
 * a £9.99 dish stays £9.99 and the receipt shows the VAT inside it.
 */
final class TTOS_Vat {
    public const STANDARD_RATE = 20.0;
    public const ZERO_CLASS = 'zero-rate';
    private const RATE_NAME = 'VAT';
    private const ZERO_NAME = 'VAT zero rate';

    public static function hooks(): void {
        add_action('update_option_ttos_settings', array(__CLASS__, 'settings_saved'), 20, 2);
        add_action('add_option_ttos_settings', array(__CLASS__, 'settings_added'), 20, 2);
        add_filter('woocommerce_package_rates', array(__CLASS__, 'delivery_rates_include_vat'), 40, 2);
        add_action('woocommerce_email_after_order_table', array(__CLASS__, 'email_vat_number'), 30, 4);
    }

    public static function registered(): bool {
        return class_exists('TTOS_Settings') && TTOS_Settings::get('business', 'vat_registered') === '1';
    }

    public static function vat_number(): string {
        return trim((string) (class_exists('TTOS_Settings') ? TTOS_Settings::get('business', 'vat_number') : ''));
    }

    public static function settings_added($option, $value): void {
        self::settings_saved(array(), $value);
    }

    public static function settings_saved($old, $new): void {
        $was = is_array($old) ? (($old['business']['vat_registered'] ?? '0') === '1') : false;
        $now = is_array($new) ? (($new['business']['vat_registered'] ?? '0') === '1') : false;
        if ($was !== $now || get_option('ttos_vat_synced') !== ($now ? 'registered' : 'not-registered')) self::sync($now);
    }

    /** Put WooCommerce's tax settings in line with the owner's answer. Safe to run repeatedly. */
    public static function sync(?bool $registered = null): void {
        if (!class_exists('WC_Tax')) return;
        $registered = $registered ?? self::registered();
        if (!$registered) {
            // Not registered: charge no VAT and show none. Rates are kept for when they register.
            update_option('woocommerce_calc_taxes', 'no');
            update_option('ttos_vat_synced', 'not-registered', false);
            self::flush();
            return;
        }
        update_option('woocommerce_calc_taxes', 'yes');
        update_option('woocommerce_prices_include_tax', 'yes');
        update_option('woocommerce_tax_display_shop', 'incl');
        update_option('woocommerce_tax_display_cart', 'incl');
        update_option('woocommerce_tax_total_display', 'single');
        update_option('woocommerce_tax_based_on', 'base');
        update_option('woocommerce_shipping_tax_class', '');
        update_option('woocommerce_tax_round_at_subtotal', 'no');
        update_option('woocommerce_price_display_suffix', '');

        if (!in_array(self::ZERO_CLASS, WC_Tax::get_tax_class_slugs(), true)) WC_Tax::create_tax_class('Zero rate', self::ZERO_CLASS);
        self::ensure_rate('', self::STANDARD_RATE, self::RATE_NAME);
        self::ensure_rate(self::ZERO_CLASS, 0.0, self::ZERO_NAME);
        update_option('ttos_vat_synced', 'registered', false);
        self::flush();
    }

    /** One GB rate per class, owned by Takeaway OS; any other GB rate in that class is replaced. */
    private static function ensure_rate(string $class, float $rate, string $name): void {
        global $wpdb;
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT tax_rate_id FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_country = 'GB' AND tax_rate_class = %s ORDER BY tax_rate_order, tax_rate_id",
            $class
        ));
        $data = array(
            'tax_rate_country' => 'GB', 'tax_rate_state' => '', 'tax_rate' => number_format($rate, 4, '.', ''),
            'tax_rate_name' => $name, 'tax_rate_priority' => 1, 'tax_rate_compound' => 0,
            'tax_rate_shipping' => 1, 'tax_rate_order' => 0, 'tax_rate_class' => $class,
        );
        if ($ids) {
            WC_Tax::_update_tax_rate((int) array_shift($ids), $data);
            foreach ($ids as $extra) WC_Tax::_delete_tax_rate((int) $extra);
        } else {
            WC_Tax::_insert_tax_rate($data);
        }
    }

    private static function flush(): void {
        if (class_exists('WC_Cache_Helper')) WC_Cache_Helper::invalidate_cache_group('taxes');
        if (function_exists('wc_delete_product_transients')) wc_delete_product_transients();
        wp_cache_delete('woocommerce_calc_taxes', 'options');
    }

    /**
     * Owners type the delivery price the customer pays. WooCommerce treats delivery costs as
     * before VAT, so when VAT applies the typed amount is split into net + VAT instead of
     * having 20% added on top.
     */
    public static function delivery_rates_include_vat(array $rates, array $package = array()): array {
        if (!self::registered() || !wc_tax_enabled()) return $rates;
        foreach ($rates as $rate) {
            $gross = (float) $rate->get_cost();
            if ($gross <= 0) continue;
            $tax_rates = WC_Tax::get_shipping_tax_rates();
            $taxes = WC_Tax::calc_inclusive_tax($gross, $tax_rates);
            $rate->set_cost((string) wc_format_decimal($gross - array_sum($taxes), wc_get_price_decimals()));
            $rate->set_taxes($taxes);
        }
        return $rates;
    }

    /** Net amount for a fee the owner priced including VAT (delivery zone fees). */
    public static function net_of_vat(float $gross): float {
        if ($gross <= 0 || !self::registered() || !wc_tax_enabled()) return $gross;
        $taxes = WC_Tax::calc_inclusive_tax($gross, WC_Tax::get_rates(''));
        return round($gross - array_sum($taxes), wc_get_price_decimals());
    }

    public static function email_vat_number($order, $sent_to_admin = false, $plain_text = false, $email = null): void {
        if ($sent_to_admin || !self::registered() || self::vat_number() === '') return;
        $line = sprintf(__('VAT registration number: %s', 'takeaway-os'), self::vat_number());
        echo $plain_text ? "\n" . esc_html($line) . "\n" : '<p style="margin:12px 0 0;font-size:13px">' . esc_html($line) . '</p>';
    }

    /** Whether a dish is sold cold and therefore zero-rated. */
    public static function is_cold($product): bool {
        return $product && $product->get_tax_class('edit') === self::ZERO_CLASS;
    }

    /** Setup check: the answer, the number and WooCommerce must agree. */
    public static function health(): array {
        $registered = self::registered();
        $number = self::vat_number();
        $charging = wc_tax_enabled();
        if ($registered && $number === '') return array('status' => 'fail', 'message' => __('VAT registered is ticked but there is no VAT number. Receipts must show it.', 'takeaway-os'), 'hint' => __('Add the VAT number in Business details.', 'takeaway-os'));
        if ($registered && (!$charging || get_option('woocommerce_prices_include_tax') !== 'yes')) return array('status' => 'fail', 'message' => __('VAT registered is ticked but checkout is not charging VAT correctly.', 'takeaway-os'), 'hint' => __('Save Business details again to repair the VAT setup.', 'takeaway-os'));
        if (!$registered && $number !== '') return array('status' => 'warn', 'message' => __('A VAT number is saved but VAT registered is not ticked, so no VAT is charged.', 'takeaway-os'), 'hint' => __('Tick VAT registered if the business is registered.', 'takeaway-os'));
        if (!$registered && $charging) {
            // Check whether any rate would actually charge something.
            global $wpdb;
            $charges = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate > 0");
            if ($charges) return array('status' => 'warn', 'message' => __('VAT registered is not ticked, but WooCommerce has tax rates switched on.', 'takeaway-os'), 'hint' => __('Save Business details to switch WooCommerce tax off.', 'takeaway-os'));
        }
        return array('status' => 'pass', 'message' => $registered
            ? sprintf(__('VAT registered (%s). Menu prices include VAT; hot food 20%%, cold food 0%%.', 'takeaway-os'), $number)
            : __('Not VAT registered, so no VAT is charged.', 'takeaway-os'), 'hint' => '');
    }
}
