<?php

namespace Tests\Feature;

use App\Enums\NoteType;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Category;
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
                ->has('product.gallery', 2)
                ->where('product.gallery.0.url', '/storage/products/silk-classic.webp')
                ->has('product.bottle_designs', 2)
                ->where('product.bottle_designs.0.variants.0.id', $classicVariant->id)
                ->where('product.bottle_designs.0.variants.0.pricing.unit_price', '15.00'));
    }

    public function test_quiz_page_renders_for_client_side_recommendations(): void
    {
        $this->get('/quiz')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Quiz'));
    }

    public function test_sample_box_page_receives_flat_price_without_catalog_payload(): void
    {
        $this->get('/discovery-set?locale=en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('SampleBox')
                ->where('flatPrice', '35.00')
                ->missing('products'));
    }

    public function test_catalog_filters_only_include_notes_attached_to_active_products(): void
    {
        $product = $this->createProduct('catalog-note-filter', ['fresh'], '2.00');
        $attachedNote = $this->createNote('rose-catalog-filter', 'Rose');
        $orphanNote = $this->createNote('vanilla-catalog-filter', 'Vanilla');

        $product->notes()->attach($attachedNote->id, ['type' => NoteType::Top->value]);

        $this->get('/catalog?locale=en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Catalog/Index')
                ->has('filters.notes', 1)
                ->where('filters.notes.0.slug', 'rose-catalog-filter')
                ->where('filters.notes.0.name', 'Rose'));
    }

    public function test_catalog_note_filters_are_scoped_to_selected_category(): void
    {
        $category = Category::query()->create([
            'slug' => 'catalog-note-category',
            'name' => ['az' => 'Test', 'en' => 'Test'],
            'sort_order' => 1,
        ]);

        $inCategory = $this->createProduct('in-category-note-filter', ['fresh'], '2.00');
        $outsideCategory = $this->createProduct('outside-category-note-filter', ['woody'], '2.00');

        $category->products()->attach($inCategory->id);

        $visibleNote = $this->createNote('cedar-catalog-category', 'Cedar');
        $hiddenNote = $this->createNote('oud-catalog-category', 'Oud');

        $inCategory->notes()->attach($visibleNote->id, ['type' => NoteType::Base->value]);
        $outsideCategory->notes()->attach($hiddenNote->id, ['type' => NoteType::Base->value]);

        $this->get('/catalog?locale=en&category=catalog-note-category')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Catalog/Index')
                ->has('filters.notes', 1)
                ->where('filters.notes.0.slug', 'cedar-catalog-category')
                ->where('activeFilters.category', 'catalog-note-category'));

        $this->get('/catalog?locale=en&category=catalog-note-category&notes[]=cedar-catalog-category')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Catalog/Index')
                ->has('products.data', 1)
                ->where('products.data.0.slug', 'in-category-note-filter'));
    }

    public function test_catalog_price_bounds_stay_global_inside_category(): void
    {
        $category = Category::query()->create([
            'slug' => 'uniform-price-category',
            'name' => ['az' => 'Uniform', 'en' => 'Uniform'],
            'sort_order' => 1,
        ]);

        $inCategory = $this->createProduct('uniform-price-in-category', ['fresh'], '1.00');
        $outsideCategory = $this->createProduct('uniform-price-outside-category', ['woody'], '3.00');

        $category->products()->attach($inCategory->id);

        $this->get('/catalog?locale=en&category=uniform-price-category')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Catalog/Index')
                ->where('filters.priceBounds.min', 10)
                ->where('filters.priceBounds.max', 30));
    }

    public function test_catalog_facets_keep_price_range_and_brands_when_note_filter_is_active(): void
    {
        $cheap = $this->createProduct('cheap-catalog-facet', ['fresh'], '1.00');
        $expensive = $this->createProduct('expensive-catalog-facet', ['woody'], '3.00');
        $note = $this->createNote('facet-note-filter', 'Facet Note');

        $cheap->update(['title' => ['az' => 'Brand A — Cheap', 'en' => 'Brand A — Cheap']]);
        $expensive->update(['title' => ['az' => 'Brand B — Expensive', 'en' => 'Brand B — Expensive']]);
        $cheap->notes()->attach($note->id, ['type' => NoteType::Top->value]);

        $this->get('/catalog?locale=en&notes[]=facet-note-filter')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Catalog/Index')
                ->where('filters.priceBounds.min', 10)
                ->where('filters.priceBounds.max', 30)
                ->has('filters.brands', 2));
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
