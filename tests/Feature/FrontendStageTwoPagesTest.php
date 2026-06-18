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

class FrontendStageTwoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_show_page_receives_configurator_matrix_and_pricing_data(): void
    {
        $product = $this->createProduct('silk-amber', ['amber', 'sweet'], '1.50');
        $topNote = $this->createNote('bergamot-stage-two', 'Bergamot');
        $heartNote = $this->createNote('rose-stage-two', 'Rose');
        $baseNote = $this->createNote('amber-stage-two', 'Amber');

        $product->notes()->attach($topNote->id, ['type' => NoteType::Top->value]);
        $product->notes()->attach($heartNote->id, ['type' => NoteType::Heart->value]);
        $product->notes()->attach($baseNote->id, ['type' => NoteType::Base->value]);

        $classic = $this->createDesign('Classic');
        $noir = $this->createDesign('Noir');
        $classicVariant = $this->createVariant($classic, 10, '4.50', 7);
        $this->createVariant($noir, 30, '10.00', 0);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $classic->id,
            'image_path' => 'products/silk-classic.webp',
            'is_default' => true,
        ]);
        ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $noir->id,
            'image_path' => 'products/silk-noir.webp',
            'is_default' => false,
        ]);

        $this->get("/catalog/{$product->slug}?locale=en")
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Product/Show')
                ->where('product.title.en', 'silk-amber')
                ->where('product.notes.top.0.name', 'Bergamot')
                ->where("product.product_images.{$classic->id}", '/storage/products/silk-classic.webp')
                ->has('product.bottle_designs', 2)
                ->where('product.bottle_designs.0.variants.0.id', $classicVariant->id)
                ->where('product.bottle_designs.0.variants.0.pricing.unit_price', '19.50'));
    }

    public function test_quiz_page_renders_for_client_side_recommendations(): void
    {
        $this->get('/quiz')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Quiz'));
    }

    public function test_sample_box_page_receives_active_catalog_and_flat_price(): void
    {
        $product = $this->createProduct('marine-musk', ['fresh', 'marine'], '1.00');
        $note = $this->createNote('musk-stage-two', 'Musk');
        $product->notes()->attach($note->id, ['type' => NoteType::Base->value]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $this->createDesign('Sample')->id,
            'image_path' => 'products/marine.webp',
            'is_default' => true,
        ]);

        $this->get('/discovery-set?locale=en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('SampleBox')
                ->where('flatPrice', '35.00')
                ->has('products', 1)
                ->where('products.0.title.en', 'marine-musk')
                ->where('products.0.image', '/storage/products/marine.webp')
                ->where('products.0.main_notes.0', 'Musk'));
    }

    /**
     * @param  array<int, string>  $tags
     */
    private function createProduct(string $slug, array $tags, string $oilPricePerMl): Product
    {
        return Product::query()->create([
            'title' => ['az' => $slug, 'ru' => $slug, 'en' => $slug],
            'slug' => $slug,
            'description' => ['az' => "{$slug} description", 'en' => "{$slug} description"],
            'oil_price_per_ml' => $oilPricePerMl,
            'is_active' => true,
            'tags' => $tags,
        ]);
    }

    private function createNote(string $slug, string $name): Note
    {
        return Note::query()->create([
            'name' => ['az' => $name, 'en' => $name],
            'slug' => $slug,
        ]);
    }

    private function createDesign(string $name): BottleDesign
    {
        return BottleDesign::query()->create([
            'name' => ['az' => $name, 'en' => $name],
            'description' => ['az' => "{$name} bottle", 'en' => "{$name} bottle"],
        ]);
    }

    private function createVariant(BottleDesign $design, int $volumeMl, string $bottlePrice, int $stock): BottleVariant
    {
        return BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => $volumeMl,
            'bottle_price' => $bottlePrice,
            'stock' => $stock,
        ]);
    }
}
