<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\NoteType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\WaitlistStatus;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Note;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Waitlist;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreDatabaseLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_schema_contains_architecture_tables(): void
    {
        foreach ([
            'notes',
            'products',
            'note_product',
            'bottle_designs',
            'bottle_variants',
            'product_images',
            'orders',
            'order_items',
            'waitlists',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    public function test_catalog_models_expose_translations_and_relationships(): void
    {
        $product = Product::query()->create([
            'title' => ['az' => 'Xəzər', 'ru' => 'Каспий', 'en' => 'Caspian'],
            'slug' => 'caspian',
            'description' => ['az' => 'Təzə ətir', 'ru' => 'Свежий аромат', 'en' => 'Fresh perfume'],
            'oil_price_per_ml' => '1.25',
            'is_active' => true,
            'tags' => ['fresh', 'marine'],
        ]);

        $topNote = Note::query()->create([
            'name' => ['az' => 'Berqamot', 'ru' => 'Бергамот', 'en' => 'Bergamot'],
            'slug' => 'bergamot',
        ]);
        $baseNote = Note::query()->create([
            'name' => ['az' => 'Sidr', 'ru' => 'Кедр', 'en' => 'Cedar'],
            'slug' => 'cedar',
        ]);

        $product->notes()->attach($topNote->id, ['type' => NoteType::Top->value]);
        $product->notes()->attach($baseNote->id, ['type' => NoteType::Base->value]);

        $design = BottleDesign::query()->create([
            'name' => ['az' => 'Klassik', 'ru' => 'Классика', 'en' => 'Classic'],
            'description' => ['az' => 'Şəffaf flakon', 'ru' => 'Прозрачный флакон', 'en' => 'Clear bottle'],
        ]);
        $variant = BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => 30,
            'bottle_price' => '4.50',
            'stock' => 7,
        ]);
        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $design->id,
            'image_path' => 'products/caspian-classic.webp',
            'is_default' => true,
        ]);

        $this->assertSame('Xəzər', $product->getTranslation('title', 'az'));
        $this->assertSame('Klassik', $design->getTranslation('name', 'az'));
        $this->assertSame('Berqamot', $topNote->getTranslation('name', 'az'));
        $this->assertTrue(Product::query()->active()->whereKey($product)->exists());
        $this->assertTrue(Product::query()->matchingTags(['fresh'])->whereKey($product)->exists());
        $this->assertTrue($product->topNotes()->first()->is($topNote));
        $this->assertTrue($product->baseNotes()->first()->is($baseNote));
        $this->assertTrue($product->images()->first()->is($image));
        $this->assertTrue($product->defaultImage()->first()->is($image));
        $this->assertTrue($design->variants()->first()->is($variant));
        $this->assertTrue($design->images()->first()->is($image));
        $this->assertTrue($variant->design()->first()->is($design));
        $this->assertTrue($variant->is_in_stock);
    }

    public function test_order_item_and_waitlist_relationships_use_enum_casts(): void
    {
        [$product, $variant] = $this->createProductAndVariant();

        $order = Order::query()->create([
            'order_number' => 'FIRDOUS-2026-00001',
            'customer_name' => 'Aysel Aliyeva',
            'customer_phone' => '+994501234567',
            'customer_email' => 'aysel@example.test',
            'delivery_method' => DeliveryMethod::BakuMetroInside,
            'metro_station' => '28 May',
            'delivery_date' => '2026-06-18',
            'delivery_slot' => '20:00-22:00',
            'total_price' => '26.00',
            'payment_method' => PaymentMethod::CashOnDelivery,
        ])->refresh();

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'bottle_variant_id' => $variant->id,
            'quantity' => 2,
            'price_at_purchase' => '13.00',
            'configuration_snapshot' => [
                'type' => 'perfume',
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'calculated_unit_price' => '13.00',
            ],
        ]);

        $waitlist = Waitlist::query()->create([
            'product_id' => $product->id,
            'bottle_variant_id' => $variant->id,
            'customer_phone' => '+994551234567',
        ])->refresh();

        $this->assertSame(DeliveryMethod::BakuMetroInside, $order->delivery_method);
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertSame(PaymentMethod::CashOnDelivery, $order->payment_method);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(WaitlistStatus::Pending, $waitlist->status);
        $this->assertTrue($order->items()->first()->is($item));
        $this->assertTrue($item->order()->first()->is($order));
        $this->assertTrue($item->product()->first()->is($product));
        $this->assertTrue($item->bottleVariant()->first()->is($variant));
        $this->assertTrue($product->orderItems()->first()->is($item));
        $this->assertTrue($variant->orderItems()->first()->is($item));
        $this->assertTrue($waitlist->product()->first()->is($product));
        $this->assertTrue($waitlist->bottleVariant()->first()->is($variant));
        $this->assertTrue($product->waitlists()->first()->is($waitlist));
        $this->assertTrue($variant->waitlists()->first()->is($waitlist));
    }

    public function test_pricing_service_calculates_precise_unit_price_from_persisted_ids(): void
    {
        [$product, $variant] = $this->createProductAndVariant('2.35', 30, '8.50');

        $service = new PerfumePricingService;

        $this->assertSame('70.50', $service->calculateUnitPrice($product->id, $variant->id));
        $this->assertSame([
            'oil_component' => '70.50',
            'bottle_component' => '0.00',
            'unit_price' => '70.50',
            'currency' => 'AZN',
        ], $service->calculateBreakdown($product, $variant));
    }

    public function test_bottle_design_can_be_deleted_when_variants_are_referenced_by_order_items(): void
    {
        [$product, $variant] = $this->createProductAndVariant();
        $design = $variant->design;

        ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $design->id,
            'image_path' => 'products/pomegranate-minimal.webp',
            'is_default' => true,
        ]);

        $order = Order::query()->create([
            'order_number' => 'FIRDOUS-2026-00002',
            'customer_name' => 'Leyla Mammadova',
            'customer_phone' => '+994501112233',
            'delivery_method' => DeliveryMethod::SumgayitCourier,
            'delivery_date' => '2026-06-19',
            'delivery_slot' => '10:00-12:00',
            'total_price' => '13.00',
            'payment_method' => PaymentMethod::CashOnDelivery,
        ]);

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'bottle_variant_id' => $variant->id,
            'quantity' => 1,
            'price_at_purchase' => '13.00',
            'configuration_snapshot' => [
                'type' => 'perfume',
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
            ],
        ]);

        $designId = $design->id;
        $variantId = $variant->id;
        $itemId = $item->id;

        $design->delete();

        $this->assertDatabaseMissing('bottle_designs', ['id' => $designId]);
        $this->assertDatabaseMissing('bottle_variants', ['id' => $variantId]);
        $this->assertDatabaseMissing('product_images', ['bottle_design_id' => $designId]);
        $this->assertDatabaseHas('order_items', [
            'id' => $itemId,
            'bottle_variant_id' => null,
        ]);
        $this->assertSame($variantId, $item->fresh()->configuration_snapshot['bottle_variant_id']);
    }

    /**
     * @return array{Product, BottleVariant}
     */
    private function createProductAndVariant(
        string $oilPricePerMl = '0.85',
        int $volumeMl = 10,
        string $bottlePrice = '4.50',
    ): array {
        $product = Product::query()->create([
            'title' => ['az' => 'Nar', 'ru' => 'Гранат', 'en' => 'Pomegranate'],
            'slug' => 'pomegranate',
            'description' => ['az' => 'Meyvəli ətir', 'ru' => 'Фруктовый аромат', 'en' => 'Fruity perfume'],
            'oil_price_per_ml' => $oilPricePerMl,
            'is_active' => true,
        ]);
        $design = BottleDesign::query()->create([
            'name' => ['az' => 'Minimal', 'ru' => 'Минимал', 'en' => 'Minimal'],
        ]);
        $variant = BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => $volumeMl,
            'bottle_price' => $bottlePrice,
            'stock' => 3,
        ]);

        return [$product, $variant];
    }
}
