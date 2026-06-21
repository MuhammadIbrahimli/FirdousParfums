<?php

namespace App\Services\Quiz;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class QuizRecommendationService
{
    public const RESULT_LIMIT = 12;

    /**
     * @param  array<int, mixed>  $tags
     * @return Collection<int, array{product: Product, match_count: int, matching_tags: array<int, string>}>
     */
    public function recommend(array $tags): Collection
    {
        $tags = $this->normalizeTags($tags);

        if ($tags === []) {
            return collect();
        }

        /** @var EloquentCollection<int, Product> $products */
        $products = Product::query()
            ->active()
            ->with(['defaultImage', 'images'])
            ->latest()
            ->get();

        $ranked = $products
            ->map(function (Product $product) use ($tags): array {
                $productTags = $this->normalizeTags($product->tags ?? []);
                $matchingTags = array_values(array_intersect($productTags, $tags));

                return [
                    'product' => $product,
                    'match_count' => count($matchingTags),
                    'matching_tags' => $matchingTags,
                ];
            })
            ->filter(static fn (array $row): bool => $row['match_count'] > 0)
            ->sort(function (array $first, array $second): int {
                return [$second['match_count'], $second['product']->created_at?->getTimestamp() ?? 0, $first['product']->id]
                    <=> [$first['match_count'], $first['product']->created_at?->getTimestamp() ?? 0, $second['product']->id];
            })
            ->values();

        $topMatchCount = (int) ($ranked->first()['match_count'] ?? 0);
        $minimumMatchCount = $topMatchCount > 1 ? $topMatchCount - 1 : 1;

        $filtered = $ranked->filter(
            static fn (array $row): bool => $row['match_count'] >= $minimumMatchCount,
        );

        if ($filtered->count() >= 3) {
            $ranked = $filtered->values();
        }

        return $ranked->take(self::RESULT_LIMIT)->values();
    }

    /**
     * @param  array<int, mixed>  $tags
     * @return array<int, string>
     */
    public function normalizeTags(array $tags): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $tag): string => mb_strtolower(trim((string) $tag)),
            $tags,
        ))));
    }
}
