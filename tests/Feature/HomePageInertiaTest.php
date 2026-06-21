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

    public function test_home_page_defaults_to_azerbaijani_locale(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Home')
                ->where('i18n.locale', 'az')
                ->where('i18n.translations.Cart', 'Səbət'));
    }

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
                ->has('products.data', 1)
                ->where('products.data.0.title', 'Каспий')
                ->where('products.data.0.description', 'Свежий аромат')
                ->where('products.data.0.image', '/storage/products/caspian.webp')
                ->where('products.data.0.starting_price', '10.00')
                ->where('products.data.0.notes.top.0.name', 'Бергамот')
                ->where('products.data.0.notes.top.0.slug', 'bergamot-home')
                ->where('products.data.0.notes.heart.0.name', 'Ирис')
                ->where('products.data.0.notes.heart.0.slug', 'iris-home')
                ->where('products.data.0.notes.base.0.name', 'Кедр')
                ->where('products.data.0.notes.base.0.slug', 'cedar-home')
                ->where('products.per_page', 12)
                ->where('products.current_page', 1));
    }

    public function test_home_catalog_is_paginated(): void
    {
        for ($index = 1; $index <= 13; $index++) {
            Product::query()->create([
                'title' => ['az' => "Ətir {$index}", 'ru' => "Аромат {$index}", 'en' => "Scent {$index}"],
                'slug' => "scent-{$index}",
                'description' => ['az' => 'Təsvir', 'ru' => 'Описание', 'en' => 'Description'],
                'oil_price_per_ml' => '1.00',
                'is_active' => true,
                'tags' => ['fresh'],
            ]);
        }

        $this->get('/?locale=en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Home')
                ->has('products.data', 12)
                ->where('products.total', 13)
                ->where('products.last_page', 2)
                ->where('products.next_page_url', fn ($url): bool => str_contains((string) $url, 'page=2')));

        $this->get('/?locale=en&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Home')
                ->has('products.data', 1)
                ->where('products.current_page', 2)
                ->where('products.prev_page_url', fn ($url): bool => str_contains((string) $url, 'page=1')));
    }
}
