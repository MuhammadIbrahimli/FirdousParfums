<?php

namespace App\Services\Pricing;

use App\Models\BottleVariant;
use App\Models\Product;
use InvalidArgumentException;

class PerfumePricingService
{
    /**
     * Calculate the customer-facing unit price for persisted product and bottle variant IDs.
     */
    public function calculateUnitPrice(int $productId, int $bottleVariantId): string
    {
        $product = Product::query()->findOrFail($productId);
        $bottleVariant = BottleVariant::query()->findOrFail($bottleVariantId);

        return $this->calculateBreakdown($product, $bottleVariant)['unit_price'];
    }

    /**
     * @return array{oil_component: string, bottle_component: string, unit_price: string, currency: string}
     */
    public function calculateBreakdown(Product $product, BottleVariant $bottleVariant): array
    {
        $oilComponent = $this->parseDecimalToMinorUnits($product->oil_price_per_ml) * $bottleVariant->volume_ml;
        $bottleComponent = $this->parseDecimalToMinorUnits($bottleVariant->bottle_price);
        $unitPrice = $oilComponent + $bottleComponent;

        return [
            'oil_component' => $this->formatMinorUnits($oilComponent),
            'bottle_component' => $this->formatMinorUnits($bottleComponent),
            'unit_price' => $this->formatMinorUnits($unitPrice),
            'currency' => 'AZN',
        ];
    }

    private function parseDecimalToMinorUnits(string $amount): int
    {
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $amount) !== 1) {
            throw new InvalidArgumentException("Invalid decimal money amount [{$amount}].");
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
