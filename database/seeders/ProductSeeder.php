<?php

namespace Database\Seeders;

use App\Enums\NoteType;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductImage;
use Database\Seeders\Support\NoteTranslations;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /** @var array<string, int> */
    private array $noteIds = [];

    public function run(): void
    {
        $design = $this->seedBottleDesign();
        $this->seedNotes();

        foreach (require __DIR__.'/data/fragrances.php' as $fragrance) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $fragrance['slug']],
                [
                    'title' => $this->buildTitle($fragrance['brand'], $fragrance['name']),
                    'description' => $this->buildDescription($fragrance['brand'], $fragrance['name'], $fragrance['tags']),
                    'oil_price_per_ml' => number_format($fragrance['price'], 2, '.', ''),
                    'is_active' => true,
                    'tags' => $fragrance['tags'],
                ],
            );

            $this->syncNotes($product, $fragrance);
            $this->syncImage($product, $design, $fragrance['name']);
        }
    }

    private function seedBottleDesign(): BottleDesign
    {
        $design = BottleDesign::query()->first();

        if ($design) {
            return $design;
        }

        $design = BottleDesign::query()->create([
            'name' => [
                'az' => 'Klassik',
                'ru' => 'Классика',
                'en' => 'Classic',
            ],
            'description' => [
                'az' => 'Şəffaf minimal flakon — hər kompozisiya üçün standart dizayn.',
                'ru' => 'Прозрачный минималистичный флакон — стандартный дизайн для каждой композиции.',
                'en' => 'Clear minimal bottle — the standard design for every composition.',
            ],
        ]);

        foreach ([
            ['volume_ml' => 10, 'bottle_price' => '0.00', 'stock' => 50],
            ['volume_ml' => 30, 'bottle_price' => '0.00', 'stock' => 40],
            ['volume_ml' => 50, 'bottle_price' => '0.00', 'stock' => 25],
        ] as $variant) {
            BottleVariant::query()->firstOrCreate(
                [
                    'bottle_design_id' => $design->id,
                    'volume_ml' => $variant['volume_ml'],
                ],
                [
                    'bottle_price' => $variant['bottle_price'],
                    'stock' => $variant['stock'],
                ],
            );
        }

        return $design;
    }

    private function seedNotes(): void
    {
        $slugs = $this->collectNoteSlugs();

        foreach ($slugs as $slug) {
            $this->noteIds[$slug] = Note::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $this->resolveNoteName($slug)],
            )->id;
        }
    }

    /**
     * @return array<int, string>
     */
    private function collectNoteSlugs(): array
    {
        $slugs = [];

        foreach (require __DIR__.'/data/fragrances.php' as $fragrance) {
            foreach (['top', 'heart', 'base'] as $layer) {
                foreach ($fragrance[$layer] as $slug) {
                    $slugs[$slug] = $slug;
                }
            }
        }

        return array_values($slugs);
    }

    /**
     * @return array{az: string, ru: string, en: string}
     */
    private function resolveNoteName(string $slug): array
    {
        $translation = NoteTranslations::forSlug($slug);

        if ($translation !== null) {
            return $translation;
        }

        $english = Str::headline(str_replace('_', ' ', $slug));

        return [
            'az' => $english,
            'ru' => $english,
            'en' => $english,
        ];
    }

    /**
     * @return array{az: string, ru: string, en: string}
     */
    private function buildTitle(string $brand, string $name): array
    {
        $full = "{$brand} — {$name}";

        return [
            'az' => $full,
            'ru' => $full,
            'en' => $full,
        ];
    }

    /**
     * @param  array<int, string>  $tags
     * @return array{az: string, ru: string, en: string}
     */
    private function buildDescription(string $brand, string $name, array $tags): array
    {
        $tagList = implode(', ', $tags);

        return [
            'az' => "{$brand} — {$name}. Populyar kompozisiyanın yağ əsaslı versiyası. Toxum profili: {$tagList}.",
            'ru' => "{$brand} — {$name}. Масляная версия популярной композиции. Профиль аромата: {$tagList}.",
            'en' => "{$brand} — {$name}. Oil-based interpretation of a bestseller. Scent profile: {$tagList}.",
        ];
    }

    /**
     * @param  array<string, mixed>  $fragrance
     */
    private function syncNotes(Product $product, array $fragrance): void
    {
        $product->notes()->detach();

        foreach ([
            NoteType::Top->value => $fragrance['top'],
            NoteType::Heart->value => $fragrance['heart'],
            NoteType::Base->value => $fragrance['base'],
        ] as $type => $slugs) {
            foreach (array_values(array_unique($slugs)) as $slug) {
                if (! isset($this->noteIds[$slug])) {
                    continue;
                }

                $product->notes()->attach($this->noteIds[$slug], ['type' => $type]);
            }
        }
    }

    private function syncImage(Product $product, BottleDesign $design, string $name): void
    {
        $label = rawurlencode(Str::limit($name, 24, ''));

        ProductImage::query()->updateOrCreate(
            [
                'product_id' => $product->id,
                'bottle_design_id' => $design->id,
            ],
            [
                'image_path' => "https://placehold.co/400x560/1a1a2e/eaeaea?text={$label}",
                'is_default' => true,
            ],
        );
    }
}
