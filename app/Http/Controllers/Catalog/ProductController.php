<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Note;
use App\Models\Product;
use App\Support\Catalog\ProductCardPresenter;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const CATALOG_PER_PAGE = 12;

    /** @var array<int, string> */
    private const SORTS = ['popularity', 'latest', 'price_asc', 'price_desc'];

    public function __construct(private readonly ProductCardPresenter $cards) {}

    public function index(Request $request): Response
    {
        $locale = App::currentLocale();
        $filters = $this->normalizeFilters($request);
        $facets = $this->facets($locale, $filters);
        $filters['notes'] = array_values(array_intersect(
            $filters['notes'],
            array_column($facets['notes'], 'slug'),
        ));

        $products = $this->buildQuery($filters)
            ->paginate(self::CATALOG_PER_PAGE, ['*'], 'page', $request->integer('page', 1))
            ->withQueryString()
            ->through(fn (Product $product): array => $this->cards->present($product, $locale));

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'categories' => $this->categories($locale),
            'filters' => $facets,
            'activeFilters' => $this->presentActiveFilters($filters, $locale),
        ]);
    }

    /**
     * @return array{category: ?string, brand: ?string, notes: array<int, string>, price_min: ?int, price_max: ?int, sort: string}
     */
    private function normalizeFilters(Request $request): array
    {
        $notes = $request->input('notes', []);
        $notes = is_array($notes) ? $notes : [$notes];
        $notes = array_values(array_unique(array_filter(array_map(
            static fn ($note): string => is_string($note) ? trim($note) : '',
            $notes,
        ))));

        $sort = (string) $request->input('sort', 'latest');

        return [
            'category' => $this->stringOrNull($request->input('category')),
            'brand' => $this->stringOrNull($request->input('brand')),
            'notes' => $notes,
            'price_min' => $request->filled('price_min') ? max(0, $request->integer('price_min')) : null,
            'price_max' => $request->filled('price_max') ? max(0, $request->integer('price_max')) : null,
            'sort' => in_array($sort, self::SORTS, true) ? $sort : 'latest',
        ];
    }

    /**
     * @param  array{category: ?string, brand: ?string, notes: array<int, string>, price_min: ?int, price_max: ?int, sort: string}  $filters
     * @return Builder<Product>
     */
    private function buildQuery(array $filters): Builder
    {
        $query = $this->filteredProductsQuery($filters)
            ->with(['defaultImage', 'images.bottleDesign.variants', 'notes']);

        return $this->applySort($query, $filters['sort']);
    }

    /**
     * @param  array{category: ?string, brand: ?string, notes: array<int, string>, price_min: ?int, price_max: ?int, sort: string}  $filters
     * @param  array<int, string>  $exclude
     * @return Builder<Product>
     */
    private function filteredProductsQuery(array $filters, array $exclude = []): Builder
    {
        $query = Product::query()->active();

        if ($filters['category'] !== null && ! in_array('category', $exclude, true)) {
            $query->whereHas('categories', fn (Builder $builder): Builder => $builder->where('slug', $filters['category']));
        }

        if ($filters['brand'] !== null && ! in_array('brand', $exclude, true)) {
            $brand = $this->escapeLike($filters['brand']);
            $query->where(function (Builder $builder) use ($brand): void {
                foreach (['az', 'ru', 'en'] as $locale) {
                    $builder->orWhere("title->{$locale}", 'like', "{$brand} —%")
                        ->orWhere("title->{$locale}", 'like', "{$brand}");
                }
            });
        }

        if (! in_array('notes', $exclude, true)) {
            foreach ($filters['notes'] as $noteSlug) {
                $query->whereHas('notes', fn (Builder $builder): Builder => $builder->where('slug', $noteSlug));
            }
        }

        if (! in_array('price', $exclude, true)) {
            if ($filters['price_min'] !== null) {
                $query->whereRaw('oil_price_per_ml * 10 >= ?', [$filters['price_min']]);
            }

            if ($filters['price_max'] !== null) {
                $query->whereRaw('oil_price_per_ml * 10 <= ?', [$filters['price_max']]);
            }
        }

        return $query;
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'popularity' => $query->withCount('orderItems')->orderByDesc('order_items_count')->latest(),
            'price_asc' => $query->orderBy('oil_price_per_ml')->orderBy('id'),
            'price_desc' => $query->orderByDesc('oil_price_per_ml')->orderBy('id'),
            default => $query->latest(),
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categories(string $locale): array
    {
        return Category::query()
            ->ordered()
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => $this->categoryName($category, $locale),
                'image' => MediaUrl::resolve($category->image),
            ])
            ->all();
    }

    /**
     * @param  array{category: ?string, brand: ?string, notes: array<int, string>, price_min: ?int, price_max: ?int, sort: string}  $filters
     * @return array{brands: array<int, string>, notes: array<int, array{slug: string, name: string}>, priceBounds: array{min: int, max: int}}
     */
    private function facets(string $locale, array $filters): array
    {
        $activeProducts = Product::query()->active()->get(['title', 'oil_price_per_ml']);

        $brands = $activeProducts
            ->map(fn (Product $product): ?string => $this->brand($product, $locale))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $notes = Note::query()
            ->whereHas('products', function (Builder $builder) use ($filters): void {
                $builder->active();

                if ($filters['category'] !== null) {
                    $builder->whereHas(
                        'categories',
                        fn (Builder $categoryQuery): Builder => $categoryQuery->where('slug', $filters['category']),
                    );
                }
            })
            ->orderBy('slug')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Note $note): array => [
                'slug' => $note->slug,
                'name' => $this->noteName($note, $locale),
            ])
            ->all();

        $priceStats = Product::query()
            ->active()
            ->selectRaw('MIN(oil_price_per_ml * 10) as min_price, MAX(oil_price_per_ml * 10) as max_price')
            ->first();

        $minPrice = $priceStats?->min_price !== null ? (float) $priceStats->min_price : 0.0;
        $maxPrice = $priceStats?->max_price !== null ? (float) $priceStats->max_price : 0.0;
        $minBound = (int) floor($minPrice);
        $maxBound = (int) ceil($maxPrice);

        if ($maxBound <= $minBound && $minBound > 0) {
            $maxBound = $minBound + 1;
        }

        return [
            'brands' => $brands,
            'notes' => $notes,
            'priceBounds' => [
                'min' => $minBound,
                'max' => $maxBound,
            ],
        ];
    }

    /**
     * @param  array{category: ?string, brand: ?string, notes: array<int, string>, price_min: ?int, price_max: ?int, sort: string}  $filters
     * @return array<string, mixed>
     */
    private function presentActiveFilters(array $filters, string $locale): array
    {
        $categoryName = null;

        if ($filters['category'] !== null) {
            $category = Category::query()->where('slug', $filters['category'])->first();
            $categoryName = $category ? $this->categoryName($category, $locale) : null;
        }

        return [
            'category' => $filters['category'],
            'categoryName' => $categoryName,
            'brand' => $filters['brand'],
            'notes' => $filters['notes'],
            'price_min' => $filters['price_min'],
            'price_max' => $filters['price_max'],
            'sort' => $filters['sort'],
        ];
    }

    private function brand(Product $product, string $locale): ?string
    {
        $title = $product->getTranslation('title', $locale) ?: $product->getTranslation('title', 'az');
        $parts = preg_split('/\s+—\s+/u', $title, 2);

        if (is_array($parts) && count($parts) >= 2 && trim($parts[0]) !== '') {
            return trim($parts[0]);
        }

        return null;
    }

    private function categoryName(Category $category, string $locale): string
    {
        $value = $category->getTranslation('name', $locale);

        return $value !== '' ? $value : $category->getTranslation('name', 'az');
    }

    private function noteName(Note $note, string $locale): string
    {
        $value = $note->getTranslation('name', $locale);

        return $value !== '' ? $value : $note->getTranslation('name', 'az');
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
