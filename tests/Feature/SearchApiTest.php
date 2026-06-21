<?php

namespace Tests\Feature;

use App\Enums\NoteType;
use App\Models\Note;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_empty_array_for_short_queries(): void
    {
        $this->getJson('/api/search?query=a')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_search_finds_products_by_localized_title(): void
    {
        $product = Product::query()->create([
            'title' => ['az' => 'Dior Sauvage', 'en' => 'Dior Sauvage', 'ru' => 'Dior Sauvage'],
            'slug' => 'dior-sauvage',
            'description' => ['az' => 'desc', 'en' => 'desc'],
            'oil_price_per_ml' => '1.00',
            'is_active' => true,
            'tags' => ['dior', 'fresh'],
        ]);

        Product::query()->create([
            'title' => ['az' => 'Marine Musk', 'en' => 'Marine Musk'],
            'slug' => 'marine-musk',
            'description' => ['az' => 'desc', 'en' => 'desc'],
            'oil_price_per_ml' => '1.00',
            'is_active' => true,
            'tags' => ['marine'],
        ]);

        $this->getJson('/api/search?query=sauvage&locale=en')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.brand', 'Dior')
            ->assertJsonPath('data.0.slug', 'dior-sauvage');
    }

    public function test_search_finds_products_by_tags(): void
    {
        $product = Product::query()->create([
            'title' => ['az' => 'Baccarat Rouge', 'en' => 'Baccarat Rouge'],
            'slug' => 'baccarat-rouge',
            'description' => ['az' => 'desc', 'en' => 'desc'],
            'oil_price_per_ml' => '1.00',
            'is_active' => true,
            'tags' => ['baccarat', 'amber'],
        ]);

        $this->getJson('/api/search?query=baccarat&locale=en')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.brand', 'Baccarat');
    }

    public function test_search_excludes_inactive_products(): void
    {
        Product::query()->create([
            'title' => ['az' => 'Hidden Scent', 'en' => 'Hidden Scent'],
            'slug' => 'hidden-scent',
            'description' => ['az' => 'desc', 'en' => 'desc'],
            'oil_price_per_ml' => '1.00',
            'is_active' => false,
            'tags' => ['hidden'],
        ]);

        $this->getJson('/api/search?query=hidden&locale=en')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_search_includes_localized_notes(): void
    {
        $product = Product::query()->create([
            'title' => ['az' => 'Velvet Rose', 'en' => 'Velvet Rose'],
            'slug' => 'velvet-rose',
            'description' => ['az' => 'desc', 'en' => 'desc'],
            'oil_price_per_ml' => '1.00',
            'is_active' => true,
            'tags' => ['rose'],
        ]);

        $note = Note::query()->create([
            'name' => ['az' => 'Qızılgül', 'en' => 'Rose'],
            'slug' => 'rose-search',
        ]);

        $product->notes()->attach($note->id, ['type' => NoteType::Heart->value]);

        $this->getJson('/api/search?query=velvet&locale=en')
            ->assertOk()
            ->assertJsonPath('data.0.notes.0.name', 'Rose')
            ->assertJsonPath('data.0.notes.0.slug', 'rose-search');
    }
}
