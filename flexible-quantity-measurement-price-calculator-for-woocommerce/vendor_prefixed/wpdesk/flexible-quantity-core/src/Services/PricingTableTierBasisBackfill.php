<?php

declare (strict_types=1);
namespace WDFQVendorFree\WPDesk\Library\FlexibleQuantityCore\Services;

use WDFQVendorFree\WPDesk\Library\FlexibleQuantityCore\Hookable\PostType\FQTemplateType;
use WDFQVendorFree\WPDesk\Library\FlexibleQuantityCore\WooCommerce\Settings;
/**
 * Adds pricing-table tier basis to existing templates and legacy product settings.
 */
final class PricingTableTierBasisBackfill
{
    public function run(): bool
    {
        global $wpdb;
        $last_post_id = 0;
        do {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Use bounded keyset pagination for all settings posts, including unpublished templates.
            $records = $wpdb->get_results($wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_type FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID WHERE p.post_type IN (%s, %s, %s) AND pm.meta_key = %s AND p.ID > %d ORDER BY p.ID ASC LIMIT 200",
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                FQTemplateType::POST_TYPE,
                'product',
                'product_variation',
                Settings::SETTINGS_META_KEY,
                $last_post_id
            ), \ARRAY_A);
            if (!is_array($records) || $wpdb->last_error !== '') {
                return \false;
            }
            $record_count = count($records);
            foreach ($records as $record) {
                $last_post_id = (int) $record['ID'];
                if (!$this->backfill_post($last_post_id, $record['post_type'])) {
                    return \false;
                }
            }
        } while ($record_count === 200);
        return \true;
    }
    private function backfill_post(int $post_id, string $post_type): bool
    {
        $settings = get_post_meta($post_id, Settings::SETTINGS_META_KEY, \true);
        if (!is_array($settings)) {
            return \true;
        }
        $settings_key = isset($settings['fq']) && is_array($settings['fq']) ? 'fq' : '';
        $fq_settings = $settings_key === 'fq' ? $settings['fq'] : $settings;
        if (isset($fq_settings['pricing_table']) && is_array($fq_settings['pricing_table'])) {
            $tier_basis = $fq_settings['pricing_table']['tier_basis'] ?? null;
            if (!in_array($tier_basis, [Settings::PRICING_TABLE_TIER_BASIS_PER_ITEM, Settings::PRICING_TABLE_TIER_BASIS_PER_CART_LINE], \true)) {
                $fq_settings['pricing_table']['tier_basis'] = ($fq_settings['calculate_inventory'] ?? null) === 'yes' ? Settings::PRICING_TABLE_TIER_BASIS_PER_CART_LINE : Settings::PRICING_TABLE_TIER_BASIS_PER_ITEM;
                if ($settings_key === 'fq') {
                    $settings['fq'] = $fq_settings;
                } else {
                    $settings = $fq_settings;
                }
                update_post_meta($post_id, Settings::SETTINGS_META_KEY, wp_slash($settings));
                if (get_post_meta($post_id, Settings::SETTINGS_META_KEY, \true) !== $settings) {
                    return \false;
                }
            }
        }
        if ($post_type === FQTemplateType::POST_TYPE) {
            $json = wp_json_encode($settings);
            if (!is_string($json)) {
                return \false;
            }
            $hash = md5($json);
            if (get_post_meta($post_id, Settings::SETTINGS_META_KEY . '_hash', \true) !== $hash) {
                update_post_meta($post_id, Settings::SETTINGS_META_KEY . '_hash', $hash);
                if (get_post_meta($post_id, Settings::SETTINGS_META_KEY . '_hash', \true) !== $hash) {
                    return \false;
                }
            }
        }
        return \true;
    }
}
