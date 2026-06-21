<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Support\Catalog\ProductCardPresenter;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const HOME_ROW_LIMIT = 12;

    private const HOME_ARTICLES_LIMIT = 3;

    public function __construct(private readonly ProductCardPresenter $cards) {}

    public function __invoke(Request $request): Response
    {
        $locale = App::currentLocale();

        return Inertia::render('Home', [
            'categoryRows' => $this->categoryRows($locale),
            'articles' => $this->latestArticles($locale),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categoryRows(string $locale): array
    {
        return Category::query()
            ->ordered()
            ->with(['products' => function ($query): void {
                $query->active()
                    ->with(['defaultImage', 'images.bottleDesign.variants', 'notes'])
                    ->latest()
                    ->limit(self::HOME_ROW_LIMIT);
            }])
            ->get()
            ->filter(fn (Category $category): bool => $category->products->isNotEmpty())
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => $this->translation($category, 'name', $locale),
                'view_all_url' => '/catalog?category='.$category->slug,
                'products' => $category->products
                    ->map(fn (Product $product): array => $this->cards->present($product, $locale))
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latestArticles(string $locale): array
    {
        return Article::query()
            ->published()
            ->latest()
            ->limit(self::HOME_ARTICLES_LIMIT)
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $this->translation($article, 'title', $locale),
                'image' => MediaUrl::resolve($article->image),
                'url' => '/articles/'.$article->id,
            ])
            ->all();
    }

    private function translation(Article|Category $model, string $attribute, string $locale): string
    {
        $value = $model->getTranslation($attribute, $locale);

        if ($value !== '') {
            return $value;
        }

        return $model->getTranslation($attribute, 'az');
    }
}
