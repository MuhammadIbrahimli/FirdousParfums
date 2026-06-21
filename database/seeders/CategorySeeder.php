<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class CategorySeeder extends Seeder
{
    /**
     * Curated premium slates. Order drives both the home rows and the categories grid.
     *
     * @var array<int, array{slug: string, sort: int, name: array{az: string, ru: string, en: string}}>
     */
    private array $categories = [
        [
            'slug' => 'best-sellers',
            'sort' => 1,
            'name' => ['az' => 'Ən çox satılan', 'ru' => 'Самые продаваемые', 'en' => 'Best Sellers'],
        ],
        [
            'slug' => 'niche-masterpieces',
            'sort' => 2,
            'name' => ['az' => 'Niche ətirlər', 'ru' => 'Нишевые ароматы', 'en' => 'Niche Masterpieces'],
        ],
        [
            'slug' => 'for-men',
            'sort' => 3,
            'name' => ['az' => 'Kişi ətirləri', 'ru' => 'Мужские ароматы', 'en' => 'For Men'],
        ],
    ];

    /** @var array<int, string> */
    private array $bestSellerSlugs = [
        'mfk-baccarat-rouge-540', 'creed-aventus', 'dior-sauvage', 'tom-ford-lost-cherry',
        'tom-ford-tobacco-vanille', 'chanel-bleu-de-chanel', 'chanel-coco-mademoiselle',
        'ysl-black-opium', 'dior-jadore', 'versace-eros', 'armani-acqua-di-gio',
        'lancome-la-vie-est-belle', 'tom-ford-oud-wood', 'dior-sauvage-elixir',
        'ex-nihilo-fleur-narcotique',
    ];

    /** @var array<int, string> */
    private array $nicheHouses = [
        'Maison Francis Kurkdjian', 'Marc-Antoine Barrois', 'Ex Nihilo', 'Byredo', 'Creed', 'Tom Ford',
    ];

    /** @var array<int, string> */
    private array $menMarkers = [
        'Homme', 'Men', 'Sauvage', 'Bleu', 'Eros', 'Dylan', 'Code', 'Aventus', 'Terre',
        'Y Eau', 'La Nuit', 'Gentleman', 'Oud Wood', 'Ganymede', 'Dior Homme',
    ];

    public function run(): void
    {
        /** @var Collection<int, Product> $products */
        $products = Product::query()->active()->latest()->get();

        if ($products->isEmpty()) {
            return;
        }

        foreach ($this->categories as $definition) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $definition['slug']],
                ['name' => $definition['name'], 'sort_order' => $definition['sort']],
            );

            $matched = $this->matchProducts($definition['slug'], $products);
            $matched = $this->topUp($matched, $products, 8);

            $category->products()->sync($matched->pluck('id')->all());
        }
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    private function matchProducts(string $slug, Collection $products): Collection
    {
        return match ($slug) {
            'best-sellers' => $products->whereIn('slug', $this->bestSellerSlugs)->values(),
            'niche-masterpieces' => $products->filter(
                fn (Product $product): bool => in_array($this->brand($product), $this->nicheHouses, true)
            )->values(),
            'for-men' => $products->filter(fn (Product $product): bool => $this->looksMasculine($product))->values(),
            default => collect(),
        };
    }

    /**
     * Guarantee a visually complete row by topping up with the newest products.
     *
     * @param  Collection<int, Product>  $matched
     * @param  Collection<int, Product>  $pool
     * @return Collection<int, Product>
     */
    private function topUp(Collection $matched, Collection $pool, int $minimum): Collection
    {
        if ($matched->count() >= $minimum) {
            return $matched->take(12)->values();
        }

        $matchedIds = $matched->pluck('id')->all();
        $fillers = $pool->reject(fn (Product $product): bool => in_array($product->id, $matchedIds, true))
            ->take($minimum - $matched->count());

        return $matched->concat($fillers)->take(12)->values();
    }

    private function looksMasculine(Product $product): bool
    {
        $title = $product->getTranslation('title', 'az');

        foreach ($this->menMarkers as $marker) {
            if (mb_stripos($title, $marker) !== false) {
                return true;
            }
        }

        return false;
    }

    private function brand(Product $product): string
    {
        $title = $product->getTranslation('title', 'az');
        $parts = explode(' — ', $title, 2);

        return trim($parts[0]);
    }
}
