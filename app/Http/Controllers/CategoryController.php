<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        $locale = App::currentLocale();

        $categories = Category::query()
            ->ordered()
            ->withCount('products')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => $this->translation($category, $locale),
                'image' => MediaUrl::resolve($category->image),
                'products_count' => $category->products_count,
                'url' => '/catalog?category='.$category->slug,
            ])
            ->all();

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
        ]);
    }

    private function translation(Category $category, string $locale): string
    {
        $value = $category->getTranslation('name', $locale);

        return $value !== '' ? $value : $category->getTranslation('name', 'az');
    }
}
