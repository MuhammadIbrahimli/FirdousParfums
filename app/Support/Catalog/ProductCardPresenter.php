<?php

namespace App\Support\Catalog;

use App\Models\BottleVariant;
use App\Models\Note;
use App\Models\Product;
use App\Services\Pricing\PerfumePricingService;
use App\Support\MediaUrl;

/**
 * Centralises the storefront "product card" payload so the home rows, the
 * catalog grid, and any other listing render identical, locale-aware data.
 */
class ProductCardPresenter
{
    public function __construct(private readonly PerfumePricingService $pricingService) {}

    /**
     * @return array<string, mixed>
     */
    public function present(Product $product, string $locale): array
    {
        return [
            'id' => $product->id,
            'title' => $this->translation($product, 'title', $locale),
            'slug' => $product->slug,
            'description' => $this->translation($product, 'description', $locale),
            'image' => $this->imageUrl($product->defaultImage ?? $product->images->first()),
            'brand' => $this->brand($product, $locale),
            'notes' => $this->notes($product, $locale),
            'price_10ml' => $this->priceFor10ml($product),
            'starting_price' => $this->startingPrice($product),
        ];
    }

    public function priceFor10ml(Product $product): string
    {
        return $this->formatMinorUnits($this->minorUnits((string) $product->oil_price_per_ml) * 10);
    }

    private function translation(Product|Note $model, string $attribute, string $locale): string
    {
        $value = $model->getTranslation($attribute, $locale);

        if ($value !== '') {
            return $value;
        }

        return $model->getTranslation($attribute, 'az');
    }

    private function brand(Product $product, string $locale): ?string
    {
        $title = $this->translation($product, 'title', $locale);
        $parts = preg_split('/\s+—\s+/u', $title, 2);

        if (is_array($parts) && count($parts) >= 2 && trim($parts[0]) !== '') {
            return trim($parts[0]);
        }

        return null;
    }

    /**
     * @return array{top: array<int, array{name: string, slug: string}>, heart: array<int, array{name: string, slug: string}>, base: array<int, array{name: string, slug: string}>}
     */
    private function notes(Product $product, string $locale): array
    {
        $notes = ['top' => [], 'heart' => [], 'base' => []];

        $product->notes
            ->groupBy(fn (Note $note): string => $note->pivot->type)
            ->each(function ($group, string $type) use (&$notes, $locale): void {
                if (! array_key_exists($type, $notes)) {
                    return;
                }

                $notes[$type] = $group
                    ->map(fn (Note $note): array => [
                        'slug' => $note->slug,
                        'name' => $this->translation($note, 'name', $locale),
                    ])
                    ->unique('slug')
                    ->values()
                    ->all();
            });

        return $notes;
    }

    private function startingPrice(Product $product): ?string
    {
        $variants = $product->images
            ->pluck('bottleDesign.variants')
            ->flatten()
            ->filter(fn ($variant): bool => $variant instanceof BottleVariant)
            ->unique('id')
            ->values();

        if ($variants->isEmpty()) {
            return null;
        }

        return $variants
            ->map(fn (BottleVariant $variant): string => $this->pricingService->calculateBreakdown($product, $variant)['unit_price'])
            ->sortBy(fn (string $price): int => $this->minorUnits($price))
            ->first();
    }

    private function imageUrl(mixed $image): ?string
    {
        if ($image === null) {
            return null;
        }

        return MediaUrl::resolve($image->image_path);
    }

    private function minorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
