<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BottleVariant;
use App\Models\Product;
use App\Services\Pricing\PerfumePricingService;
use App\Services\Quiz\QuizRecommendationService;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __invoke(
        Request $request,
        QuizRecommendationService $quizRecommendationService,
        PerfumePricingService $pricingService,
    ): JsonResponse {
        $validated = $request->validate([
            'tags' => ['required', 'array', 'min:1'],
            'tags.*' => ['string', 'max:64'],
        ]);

        $recommendations = $quizRecommendationService->recommend($validated['tags']);

        $products = $recommendations
            ->map(fn (array $recommendation): array => $this->presentProduct(
                $recommendation['product'],
                $recommendation['matching_tags'],
                $recommendation['match_count'],
                $pricingService,
            ))
            ->all();

        return response()->json(['data' => $products]);
    }

    /**
     * @param  array<int, string>  $matchingTags
     * @return array<string, mixed>
     */
    private function presentProduct(
        Product $product,
        array $matchingTags,
        int $matchCount,
        PerfumePricingService $pricingService,
    ): array {
        return [
            'id' => $product->id,
            'title' => $product->getTranslations('title'),
            'slug' => $product->slug,
            'default_image_url' => $this->imageUrl($product->defaultImage?->image_path),
            'matching_tags' => $matchingTags,
            'match_count' => $matchCount,
            'bottle_variants' => $this->availableBottleVariants($product, $pricingService),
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
        return MediaUrl::resolve($path);
    }
}
