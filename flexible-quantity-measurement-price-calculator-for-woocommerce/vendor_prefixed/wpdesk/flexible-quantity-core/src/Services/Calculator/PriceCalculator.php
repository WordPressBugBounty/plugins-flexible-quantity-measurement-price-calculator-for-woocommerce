<?php

namespace WDFQVendorFree\WPDesk\Library\FlexibleQuantityCore\Services\Calculator;

use Exception;
use WDFQVendorFree\WPDesk\Library\FlexibleQuantityCore\WooCommerce\Settings;
use WDFQVendorFree\WPDesk\Library\FlexibleQuantityCore\WooCommerce\Measurement;
/**
 * Calculates price of a product based on measurements.
 */
class PriceCalculator
{
    /**
     * @var Settings
     */
    private $settings;
    public function __construct(Settings $settings)
    {
        $this->settings = $settings;
    }
    /**
     * Calculate price based on given measurements
     *
     * @param Measurement[] $measurements
     * @param float         $price
     *
     * @return float
     */
    public function calculate(Measurement $measurement, float $price): float
    {
        // if this calculator uses pricing rules, retrieve the price based on the product measurements.
        $rule_price = $this->settings->get_pricing_rules_price($measurement);
        $price = $rule_price > 0 ? (float) $rule_price : $price;
        // calculate the price.
        $price = $price * $measurement->get_value($this->settings->get_pricing_unit());
        return $price;
    }
    /**
     * Calculate the per-item price using quantity only to select the pricing tier.
     *
     * @param Measurement $measurement Per-item measurement.
     * @param int         $quantity    Cart quantity.
     *
     * @return float|null
     */
    public function calculate_pricing_table_item_price(Measurement $measurement, int $quantity): ?float
    {
        $tier_basis = $this->settings->get_pricing_table_tier_basis();
        if ($quantity <= 0 || $this->settings->is_default_price_enabled() || $tier_basis === null && !$this->settings->is_pricing_inventory_enabled()) {
            return null;
        }
        $pricing_unit = $this->settings->get_pricing_unit();
        $measurement_per_item = $measurement->get_value($pricing_unit);
        $tier_measurement = $tier_basis === Settings::PRICING_TABLE_TIER_BASIS_PER_ITEM ? $measurement : new Measurement($pricing_unit, $measurement_per_item * $quantity);
        $rule_price_per_unit = $this->settings->get_pricing_rules_price($tier_measurement);
        if ($rule_price_per_unit <= 0) {
            return null;
        }
        return (float) $rule_price_per_unit * $measurement_per_item;
    }
}
