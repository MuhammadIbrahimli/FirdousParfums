<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreBusinessLogicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_service_marks_full_slots_unavailable_and_supports_postal_delivery(): void
    {
        $date = '2030-01-07';

        $this->createOrder($date, '06:00-10:00', OrderStatus::New);
        $this->createOrder($date, '06:00-10:00', OrderStatus::Confirmed);
        $this->createOrder($date, '18:00-00:00', OrderStatus::Cancelled);

        $service = new DeliveryService;
        $slots = $service->getAvailableSlots($date, DeliveryMethod::SumgayitCourier->value);
        $postalSlots = $service->getAvailableSlots($date, DeliveryMethod::NationalPost->value);

        $this->assertFalse($slots[0]['available']);
        $this->assertSame(2, $slots[0]['orders_count']);
        $this->assertTrue($slots[1]['available']);
        $this->assertSame(0, $slots[1]['orders_count']);
        $this->assertSame(DeliveryService::POSTAL_SLOT, $postalSlots[0]['slot']);
        $this->assertFalse($postalSlots[0]['slots_applicable']);
        $this->assertSame('3.00', $postalSlots[0]['cost']);
    }

    public function test_checkout_slots_endpoint_returns_cost_and_capacity_states(): void
    {
        $date = '2030-01-07';

        $this->createOrder($date, '06:00-10:00', OrderStatus::New);
        $this->createOrder($date, '06:00-10:00', OrderStatus::Confirmed);

        $response = $this->getJson('/api/checkout/slots?delivery_method='.DeliveryMethod::SumgayitCourier->value.'&delivery_date='.$date);

        $response
            ->assertOk()
            ->assertJsonPath('data.delivery_method', DeliveryMethod::SumgayitCourier->value)
            ->assertJsonPath('data.delivery_cost', '0.00')
            ->assertJsonPath('data.slots.0.slot', '06:00-10:00')
            ->assertJsonPath('data.slots.0.available', false)
            ->assertJsonPath('data.slots.0.orders_count', 2)
            ->assertJsonPath('data.slots.0.capacity', DeliveryService::MAX_ORDERS_PER_SLOT);
    }

    public function test_quiz_endpoint_returns_active_products_ranked_by_tag_intersection(): void
    {
        [$design, $variant] = $this->createBottleDesignAndVariant('5.00', 10, 5);
        $bestMatch = $this->createProduct('bright-citrus', ['fresh', 'citrus'], '1.00');
        $secondMatch = $this->createProduct('soft-fresh', ['fresh'], '2.00');
        $inactive = $this->createProduct('hidden-citrus', ['fresh', 'citrus'], '1.00', false);

        $this->createDefaultImage($bestMatch, $design, 'products/bright.webp');
        $this->createDefaultImage($secondMatch, $design, 'products/soft.webp');
        $this->createDefaultImage($inactive, $design, 'products/hidden.webp');

        $response = $this->postJson('/api/quiz', [
            'tags' => [' Fresh ', 'citrus'],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $bestMatch->id)
            ->assertJsonPath('data.0.match_count', 2)
            ->assertJsonPath('data.0.default_image_url', '/storage/products/bright.webp')
            ->assertJsonPath('data.0.bottle_variants.0.id', $variant->id)
            ->assertJsonPath('data.0.bottle_variants.0.pricing.unit_price', '10.00')
            ->assertJsonPath('data.1.id', $secondMatch->id)
            ->assertJsonPath('data.1.match_count', 1)
            ->assertJsonMissingPath('data.2');
    }

    public function test_quiz_endpoint_limits_recommendations_to_top_matches(): void
    {
        [$design] = $this->createBottleDesignAndVariant('5.00', 10, 5);

        foreach (range(1, 15) as $index) {
            $product = $this->createProduct("fresh-{$index}", ['fresh'], '1.00');
            $this->createDefaultImage($product, $design, "products/fresh-{$index}.webp");
        }

        $strongMatch = $this->createProduct('fresh-citrus-marine', ['fresh', 'citrus', 'marine'], '1.00');
        $this->createDefaultImage($strongMatch, $design, 'products/strong.webp');

        $response = $this->postJson('/api/quiz', [
            'tags' => ['fresh', 'citrus', 'marine', 'musk'],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $strongMatch->id)
            ->assertJsonPath('data.0.match_count', 3)
            ->assertJsonCount(12, 'data');
    }

    public function test_checkout_creates_standard_order_with_backend_pricing_and_stock_reduction(): void
    {
        [, $variant] = $this->createBottleDesignAndVariant('4.50', 10, 3);
        $product = $this->createProduct('standard-perfume', ['fresh'], '1.25');

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Aysel Aliyeva',
            'customer_phone' => '+994501234567',
            'delivery_method' => DeliveryMethod::SumgayitCourier->value,
            'delivery_date' => '2030-01-07',
            'delivery_slot' => '06:00-10:00',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
            'items' => [[
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'quantity' => 2,
            ]],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.total_price', '25.00')
            ->assertJsonPath('data.items.0.price_at_purchase', '12.50')
            ->assertJsonPath('data.items.0.configuration_snapshot.type', 'perfume');

        $order = Order::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^FIRDOUS-\d{4}-\d{5}$/', $order->order_number);
        $this->assertSame('25.00', $order->total_price);
        $this->assertSame(1, $variant->refresh()->stock);
    }

    public function test_checkout_rejects_slots_that_become_full_before_submission(): void
    {
        $date = '2030-01-07';
        [, $variant] = $this->createBottleDesignAndVariant('4.50', 10, 3);
        $product = $this->createProduct('capacity-perfume', ['fresh'], '1.25');

        $this->createOrder($date, '06:00-10:00', OrderStatus::New);
        $this->createOrder($date, '06:00-10:00', OrderStatus::Confirmed);

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Aysel Aliyeva',
            'customer_phone' => '+994501234567',
            'delivery_method' => DeliveryMethod::SumgayitCourier->value,
            'delivery_date' => $date,
            'delivery_slot' => '06:00-10:00',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
            'items' => [[
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'quantity' => 1,
            ]],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('delivery_slot');

        $this->assertSame(3, $variant->refresh()->stock);
        $this->assertSame(2, Order::query()->count());
    }

    public function test_checkout_creates_discovery_set_aggregate_item_with_flat_price(): void
    {
        $products = collect(range(1, 5))
            ->map(fn (int $number): Product => $this->createProduct("sample-{$number}", ['sample'], '1.00'));

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Leyla Mammadova',
            'customer_phone' => '+994551234567',
            'delivery_method' => DeliveryMethod::NationalPost->value,
            'delivery_date' => '2030-01-07',
            'delivery_slot' => DeliveryService::POSTAL_SLOT,
            'payment_method' => PaymentMethod::CardPrepayment->value,
            'items' => [[
                'type' => 'discovery_set',
                'product_ids' => $products->pluck('id')->all(),
            ]],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.total_price', '38.00')
            ->assertJsonPath('data.items.0.product_id', null)
            ->assertJsonPath('data.items.0.bottle_variant_id', null)
            ->assertJsonPath('data.items.0.price_at_purchase', '35.00')
            ->assertJsonPath('data.items.0.configuration_snapshot.type', 'discovery_set')
            ->assertJsonPath('data.items.0.configuration_snapshot.selected_product_ids', $products->pluck('id')->all());
    }

    private function createProduct(
        string $slug,
        array $tags,
        string $oilPricePerMl,
        bool $isActive = true,
    ): Product {
        return Product::query()->create([
            'title' => ['az' => $slug, 'ru' => $slug, 'en' => $slug],
            'slug' => $slug,
            'description' => ['az' => "{$slug} description"],
            'oil_price_per_ml' => $oilPricePerMl,
            'is_active' => $isActive,
            'tags' => $tags,
        ]);
    }

    /**
     * @return array{BottleDesign, BottleVariant}
     */
    private function createBottleDesignAndVariant(string $bottlePrice, int $volumeMl, int $stock): array
    {
        $design = BottleDesign::query()->create([
            'name' => ['az' => 'Classic', 'ru' => 'Classic', 'en' => 'Classic'],
        ]);
        $variant = BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => $volumeMl,
            'bottle_price' => $bottlePrice,
            'stock' => $stock,
        ]);

        return [$design, $variant];
    }

    private function createDefaultImage(Product $product, BottleDesign $design, string $path): ProductImage
    {
        return ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $design->id,
            'image_path' => $path,
            'is_default' => true,
        ]);
    }

    private function createOrder(string $date, string $slot, OrderStatus $status): Order
    {
        return Order::query()->create([
            'order_number' => sprintf('FIRDOUS-2030-%05d', Order::query()->count() + 1),
            'customer_name' => 'Existing Customer',
            'customer_phone' => '+994501111111',
            'delivery_method' => DeliveryMethod::SumgayitCourier,
            'delivery_date' => $date,
            'delivery_slot' => $slot,
            'total_price' => '10.00',
            'status' => $status,
            'payment_method' => PaymentMethod::CashOnDelivery,
        ]);
    }
}
