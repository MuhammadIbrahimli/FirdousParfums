<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductShowController extends Controller
{
    public function __construct(private readonly PerfumePricingService $pricingService) {}

    public function __invoke(Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load(['defaultImage', 'images.bottleDesign.variants', 'notes']);

        return Inertia::render('Product/Show', [
            'product' => $this->serializeProduct($product, App::currentLocale()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeProduct(Product $product, string $locale): array
    {
        return [
            'id' => $product->id,
            'title' => $product->getTranslations('title'),
            'slug' => $product->slug,
            'description' => $product->getTranslations('description'),
            'oil_price_per_ml' => (string) $product->oil_price_per_ml,
            'default_image_url' => $this->imageUrl($product->defaultImage ?? $product->images->first()),
            'product_images' => $this->imageMatrix($product),
            'notes' => $this->notes($product, $locale),
            'bottle_designs' => $this->bottleDesigns($product),
        ];
    }

    /**
     * @return array<int|string, string|null>
     */
    private function imageMatrix(Product $product): array
    {
        return $product->images
            ->sortByDesc('is_default')
            ->groupBy('bottle_design_id')
            ->map(fn ($images): ?string => $this->imageUrl($images->first()))
            ->all();
    }

    /**
     * @return array{top: array<int, array<string, mixed>>, heart: array<int, array<string, mixed>>, base: array<int, array<string, mixed>>}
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
                        'id' => $note->id,
                        'slug' => $note->slug,
                        'name' => $this->translation($note, 'name', $locale),
                    ])
                    ->values()
                    ->all();
            });

        return $notes;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function bottleDesigns(Product $product): array
    {
        return $product->images
            ->pluck('bottleDesign')
            ->filter(fn ($design): bool => $design instanceof BottleDesign)
            ->unique('id')
            ->sortBy('id')
            ->map(fn (BottleDesign $design): array => [
                'id' => $design->id,
                'name' => $design->getTranslations('name'),
                'description' => $design->getTranslations('description'),
                'variants' => $design->variants
                    ->sortBy('volume_ml')
                    ->map(fn (BottleVariant $variant): array => [
                        'id' => $variant->id,
                        'bottle_design_id' => $variant->bottle_design_id,
                        'volume_ml' => $variant->volume_ml,
                        'bottle_price' => (string) $variant->bottle_price,
                        'stock' => $variant->stock,
                        'pricing' => $this->pricingService->calculateBreakdown($product, $variant),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    private function translation(Product|Note|BottleDesign $model, string $attribute, string $locale): string
    {
        $value = $model->getTranslation($attribute, $locale);

        if ($value !== '') {
            return $value;
        }

        return $model->getTranslation($attribute, 'az');
    }

    private function imageUrl(?ProductImage $image): ?string
    {
        if (! $image) {
            return null;
        }

        if (str_starts_with($image->image_path, 'http://')
            || str_starts_with($image->image_path, 'https://')
            || str_starts_with($image->image_path, '/')) {
            return $image->image_path;
        }

        return Storage::url($image->image_path);
    }
}
