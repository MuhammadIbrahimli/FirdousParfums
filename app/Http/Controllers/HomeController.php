<?php

namespace App\Http\Controllers;

use App\Models\BottleVariant;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(private readonly PerfumePricingService $pricingService) {}

    public function __invoke(): Response
    {
        $locale = App::currentLocale();

        return Inertia::render('Home', [
            'products' => Product::query()
                ->active()
                ->with(['defaultImage', 'images.bottleDesign.variants', 'notes'])
                ->latest()
                ->get()
                ->map(fn (Product $product): array => $this->serializeProduct($product, $locale))
                ->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeProduct(Product $product, string $locale): array
    {
        return [
            'id' => $product->id,
            'title' => $this->translation($product, 'title', $locale),
            'slug' => $product->slug,
            'description' => $this->translation($product, 'description', $locale),
            'image' => $this->imageUrl($product->defaultImage ?? $product->images->first()),
            'notes' => $this->notes($product, $locale),
            'starting_price' => $this->startingPrice($product),
        ];
    }

    private function translation(Product|Note $model, string $attribute, string $locale): string
    {
        $value = $model->getTranslation($attribute, $locale);

        if ($value !== '') {
            return $value;
        }

        return $model->getTranslation($attribute, 'az');
    }

    /**
     * @return array{top: array<int, string>, heart: array<int, string>, base: array<int, string>}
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
                    ->map(fn (Note $note): string => $this->translation($note, 'name', $locale))
                    ->unique()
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

    private function imageUrl(?ProductImage $image): ?string
    {
        if (! $image) {
            return null;
        }

        if (str_starts_with($image->image_path, 'http') || str_starts_with($image->image_path, '/')) {
            return $image->image_path;
        }

        return Storage::url($image->image_path);
    }

    private function minorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
