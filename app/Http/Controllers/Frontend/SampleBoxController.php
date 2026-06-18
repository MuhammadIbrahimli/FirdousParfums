<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SampleBoxController extends Controller
{
    public function __invoke(): Response
    {
        $locale = App::currentLocale();

        return Inertia::render('SampleBox', [
            'flatPrice' => (string) config('discovery_set.flat_price', '35.00'),
            'products' => Product::query()
                ->active()
                ->with(['defaultImage', 'notes'])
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
            'title' => $product->getTranslations('title'),
            'slug' => $product->slug,
            'description' => $product->getTranslations('description'),
            'image' => $this->imageUrl($product->defaultImage),
            'main_notes' => $product->notes
                ->take(4)
                ->map(fn (Note $note): string => $this->translation($note, 'name', $locale))
                ->unique()
                ->values()
                ->all(),
        ];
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
