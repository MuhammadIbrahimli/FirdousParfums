<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BottleVariant;
use App\Models\Product;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuizController extends Controller
{
    public function __invoke(Request $request, PerfumePricingService $pricingService): JsonResponse
    {
        $validated = $request->validate([
            'tags' => ['required', 'array', 'min:1'],
            'tags.*' => ['string', 'max:64'],
        ]);

        $tags = $this->normalizeTags($validated['tags']);

        if ($tags === []) {
            return response()->json(['data' => []]);
        }

        $products = Product::query()
            ->active()
            ->matchingTags($tags)
            ->with(['defaultImage', 'images'])
            ->latest()
            ->get()
            ->map(fn (Product $product): array => $this->presentProduct($product, $tags, $pricingService))
            ->sort(function (array $first, array $second): int {
                return [$second['match_count'], $second['created_at'], $first['id']]
                    <=> [$first['match_count'], $first['created_at'], $second['id']];
            })
            ->values()
            ->map(fn (array $product): array => collect($product)->except('created_at')->all());

        return response()->json(['data' => $products]);
    }

    /**
     * @param  array<int, mixed>  $tags
     * @return array<int, string>
     */
    private function normalizeTags(array $tags): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $tag): string => mb_strtolower(trim((string) $tag)),
            $tags,
        ))));
    }

    /**
     * @param  array<int, string>  $requestedTags
     * @return array<string, mixed>
     */
    private function presentProduct(Product $product, array $requestedTags, PerfumePricingService $pricingService): array
    {
        $productTags = $this->normalizeTags($product->tags ?? []);
        $matchingTags = array_values(array_intersect($productTags, $requestedTags));

        return [
            'id' => $product->id,
            'title' => $product->getTranslations('title'),
            'slug' => $product->slug,
            'default_image_url' => $this->imageUrl($product->defaultImage?->image_path),
            'matching_tags' => $matchingTags,
            'match_count' => count($matchingTags),
            'bottle_variants' => $this->availableBottleVariants($product, $pricingService),
            'created_at' => $product->created_at?->toJSON(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function availableBottleVariants(Product $product, PerfumePricingService $pricingService): array
    {
        $designIds = $product->images
            ->pluck('bottle_design_id')
            ->filter()
            ->unique()
            ->values();

        $variants = BottleVariant::query()
            ->with('design')
            ->when(
                $designIds->isNotEmpty(),
                fn ($query) => $query->whereIn('bottle_design_id', $designIds),
                fn ($query) => $query->where('stock', '>', 0),
            )
            ->orderBy('volume_ml')
            ->orderBy('id')
            ->get();

        return $variants
            ->map(function (BottleVariant $variant) use ($product, $pricingService): array {
                return [
                    'id' => $variant->id,
                    'bottle_design_id' => $variant->bottle_design_id,
                    'bottle_design_name' => $variant->design?->getTranslations('name') ?? [],
                    'volume_ml' => $variant->volume_ml,
                    'stock' => $variant->stock,
                    'pricing' => $pricingService->calculateBreakdown($product, $variant),
                ];
            })
            ->all();
    }

    private function imageUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::url($path);
    }
}
