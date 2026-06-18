<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Product;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    public function __invoke(Request $request, PerfumePricingService $pricingService): JsonResponse
    {
        $validated = $request->validate([
            'tags' => ['required', 'array', 'min:1', 'max:50'],
            'tags.*' => ['required', 'string', 'max:64'],
        ]);

        $tags = $this->normalizeTags($validated['tags']);

        if ($tags === []) {
            throw ValidationException::withMessages([
                'tags' => 'At least one non-empty tag is required.',
            ]);
        }

        $products = Product::query()
            ->active()
            ->matchingTags($tags)
            ->with(['defaultImage', 'images.bottleDesign.variants'])
            ->latest()
            ->get()
            ->map(fn (Product $product): array => $this->serializeProduct($product, $tags, $pricingService))
            ->filter(fn (array $product): bool => $product['match_count'] > 0)
            ->sort(function (array $left, array $right): int {
                return ($right['match_count'] <=> $left['match_count'])
                    ?: strcmp($right['_created_at'], $left['_created_at'])
                    ?: ($left['id'] <=> $right['id']);
            })
            ->values()
            ->map(function (array $product): array {
                unset($product['_created_at']);

                return $product;
            });

        return response()->json([
            'data' => $products,
        ]);
    }

    /**
     * @param  array<int, string>  $submittedTags
     * @return array<string, mixed>
     */
    private function serializeProduct(Product $product, array $submittedTags, PerfumePricingService $pricingService): array
    {
        $productTags = $this->normalizeTags($product->tags ?? []);
        $matchingTags = array_values(array_intersect($productTags, $submittedTags));
        $defaultImagePath = $product->defaultImage?->image_path;

        return [
            'id' => $product->id,
            'title' => $product->title,
            'slug' => $product->slug,
            'default_image_path' => $defaultImagePath,
            'default_image_url' => $defaultImagePath === null ? null : $this->imageUrl($defaultImagePath),
            'tags' => $productTags,
            'matching_tags' => $matchingTags,
            'match_count' => count($matchingTags),
            'available_bottle_variants' => $this->serializeBottleVariants($product, $pricingService),
            '_created_at' => (string) $product->created_at,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeBottleVariants(Product $product, PerfumePricingService $pricingService): array
    {
        return $product->images
            ->filter(fn ($image): bool => $image->bottleDesign instanceof BottleDesign)
            ->flatMap(fn ($image) => $image->bottleDesign->variants->map(fn (BottleVariant $variant): array => [
                'variant' => $variant,
                'design' => $image->bottleDesign,
            ]))
            ->unique(fn (array $entry): int => $entry['variant']->id)
            ->sortBy([
                fn (array $left, array $right): int => $left['variant']->volume_ml <=> $right['variant']->volume_ml,
                fn (array $left, array $right): int => $left['variant']->id <=> $right['variant']->id,
            ])
            ->map(function (array $entry) use ($product, $pricingService): array {
                /** @var BottleVariant $variant */
                $variant = $entry['variant'];
                /** @var BottleDesign $design */
                $design = $entry['design'];

                return [
                    'id' => $variant->id,
                    'bottle_design_id' => $design->id,
                    'bottle_design_name' => $design->name,
                    'volume_ml' => $variant->volume_ml,
                    'stock' => $variant->stock,
                    'is_in_stock' => $variant->stock > 0,
                    'pricing' => $pricingService->calculateBreakdown($product, $variant),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, mixed>  $tags
     * @return array<int, string>
     */
    private function normalizeTags(array $tags): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $tag): string => Str::lower(trim((string) $tag)),
            $tags,
        ))));
    }

    private function imageUrl(string $path): string
    {
        return Str::startsWith($path, ['http://', 'https://', '/'])
            ? $path
            : Storage::url($path);
    }
}
