<?php

namespace Tests\Feature;

use App\Enums\NoteType;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageInertiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_localized_catalog_products_with_lowest_price(): void
    {
        $product = Product::query()->create([
            'title' => ['az' => 'Xəzər', 'ru' => 'Каспий', 'en' => 'Caspian'],
            'slug' => 'caspian',
            'description' => ['az' => 'Təzə ətir', 'ru' => 'Свежий аромат', 'en' => 'Fresh perfume'],
            'oil_price_per_ml' => '1.00',
            'is_active' => true,
            'tags' => ['fresh', 'marine'],
        ]);

        $topNote = Note::query()->create([
            'name' => ['az' => 'Berqamot', 'ru' => 'Бергамот', 'en' => 'Bergamot'],
            'slug' => 'bergamot-home',
        ]);
        $heartNote = Note::query()->create([
            'name' => ['az' => 'İris', 'ru' => 'Ирис', 'en' => 'Iris'],
            'slug' => 'iris-home',
        ]);
        $baseNote = Note::query()->create([
            'name' => ['az' => 'Sidr', 'ru' => 'Кедр', 'en' => 'Cedar'],
            'slug' => 'cedar-home',
        ]);

        $product->notes()->attach($topNote->id, ['type' => NoteType::Top->value]);
        $product->notes()->attach($heartNote->id, ['type' => NoteType::Heart->value]);
        $product->notes()->attach($baseNote->id, ['type' => NoteType::Base->value]);

        $design = BottleDesign::query()->create([
            'name' => ['az' => 'Klassik', 'ru' => 'Классика', 'en' => 'Classic'],
        ]);

        BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => 30,
            'bottle_price' => '8.00',
            'stock' => 4,
        ]);
        BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => 10,
            'bottle_price' => '4.50',
            'stock' => 6,
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $design->id,
            'image_path' => 'products/caspian.webp',
            'is_default' => true,
        ]);

        $this->get('/?locale=ru')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Home')
                ->where('i18n.locale', 'ru')
                ->where('i18n.translations.Cart', 'Корзина')
                ->has('products', 1)
                ->where('products.0.title', 'Каспий')
                ->where('products.0.description', 'Свежий аромат')
                ->where('products.0.image', '/storage/products/caspian.webp')
                ->where('products.0.starting_price', '14.50')
                ->where('products.0.notes.top.0', 'Бергамот')
                ->where('products.0.notes.heart.0', 'Ирис')
                ->where('products.0.notes.base.0', 'Кедр'));
    }
}
