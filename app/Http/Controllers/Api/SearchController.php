<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:120'],
            'locale' => ['sometimes', 'string', 'in:az,ru,en'],
        ]);

        $locale = $validated['locale'] ?? App::getLocale();
        App::setLocale($locale);

        $query = trim($validated['query']);

        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $needle = $this->escapeLike($query);
        $normalizedNeedle = mb_strtolower($query);

        $products = Product::query()
            ->active()
            ->with(['defaultImage', 'images', 'notes'])
            ->where(function (Builder $builder) use ($needle, $normalizedNeedle, $locale): void {
                $builder
                    ->where("title->{$locale}", 'like', "%{$needle}%")
                    ->orWhere('title->az', 'like', "%{$needle}%")
                    ->orWhere('tags', 'like', "%{$normalizedNeedle}%");
            })
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn (Product $product): array => $this->presentProduct($product, $locale, $normalizedNeedle))
            ->values();

        return response()->json(['data' => $products]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentProduct(Product $product, string $locale, string $normalizedNeedle): array
    {
        $title = $product->getTranslations('title');

        return [
            'id' => $product->id,
            'title' => $title,
            'brand' => $this->brandLabel($product, $title, $locale, $normalizedNeedle),
            'slug' => $product->slug,
            'notes' => $product->notes
                ->take(4)
                ->map(fn (Note $note): array => [
                    'slug' => $note->slug,
                    'name' => $this->translation($note, 'name', $locale),
                ])
                ->unique('slug')
                ->values()
                ->all(),
            'image' => $this->imageUrl($product->defaultImage ?? $product->images->first()),
        ];
    }

    /**
     * @param  array<string, string>  $title
     */
    private function brandLabel(Product $product, array $title, string $locale, string $normalizedNeedle): ?string
    {
        $localizedTitle = $title[$locale] ?? $title['az'] ?? null;

        if (is_string($localizedTitle) && $localizedTitle !== '') {
            $parts = preg_split('/\s+/u', trim($localizedTitle), 2);

            if (is_array($parts) && count($parts) >= 2) {
                return $parts[0];
            }
        }

        foreach ($product->tags ?? [] as $tag) {
            $normalizedTag = mb_strtolower((string) $tag);

            if ($normalizedTag === '' || ! is_string($tag)) {
                continue;
            }

            if (str_contains($normalizedTag, $normalizedNeedle) || str_contains($normalizedNeedle, $normalizedTag)) {
                return $this->formatTag((string) $tag);
            }
        }

        $firstTag = $product->tags[0] ?? null;

        return is_string($firstTag) && $firstTag !== ''
            ? $this->formatTag($firstTag)
            : null;
    }

    private function formatTag(string $tag): string
    {
        return mb_convert_case(str_replace(['-', '_'], ' ', $tag), MB_CASE_TITLE);
    }

    private function translation(Note $model, string $attribute, string $locale): string
    {
        $value = $model->getTranslation($attribute, $locale);

        if ($value !== '') {
            return $value;
        }

        return $model->getTranslation($attribute, 'az');
    }

    private function imageUrl(?ProductImage $image): ?string
    {
        return MediaUrl::resolve($image?->image_path);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
