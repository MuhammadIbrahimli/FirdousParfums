<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_service_returns_method_slots_costs_and_capacity(): void
    {
        $this->createOrder('PERF-2030-00001', DeliveryMethod::SumgayitCourier, '2030-06-17', '06:00-10:00');
        $this->createOrder('PERF-2030-00002', DeliveryMethod::SumgayitCourier, '2030-06-17', '06:00-10:00', OrderStatus::Confirmed);
        $this->createOrder('PERF-2030-00003', DeliveryMethod::SumgayitCourier, '2030-06-17', '06:00-10:00', OrderStatus::Cancelled);

        $service = new DeliveryService;
        $weekdaySlots = $service->getAvailableSlots('2030-06-17', 'sumgayit_courier');
        $weekendSlots = $service->getAvailableSlots('2030-06-15', 'baku_metro_inside');
        $postalSlots = $service->getAvailableSlots('2030-06-17', 'national_post');

        $this->assertSame('06:00-10:00', $weekdaySlots[0]['slot']);
        $this->assertFalse($weekdaySlots[0]['available']);
        $this->assertSame(2, $weekdaySlots[0]['orders_count']);
        $this->assertSame('0.00', $weekdaySlots[0]['delivery_cost']);
        $this->assertSame('18:00-00:00', $weekdaySlots[1]['slot']);
        $this->assertTrue($weekdaySlots[1]['available']);
        $this->assertSame([[
            'slot' => '09:00-22:00',
            'label' => '09:00-22:00',
            'available' => true,
            'slots_applicable' => true,
            'delivery_cost' => '3.00',
            'capacity' => 2,
            'orders_count' => 0,
            'unavailable_reason' => null,
        ]], $weekendSlots);
        $this->assertSame(DeliveryService::NATIONAL_POST_SLOT, $postalSlots[0]['slot']);
        $this->assertFalse($postalSlots[0]['slots_applicable']);
        $this->assertSame('3.00', $postalSlots[0]['delivery_cost']);
    }

    public function test_quiz_endpoint_returns_ranked_active_products_with_images_and_prices(): void
    {
        [$bestProduct] = $this->createProductWithBottle('citrus-wood', ['fresh', 'woody'], '1.00', 10, '5.00');
        [$secondProduct] = $this->createProductWithBottle('fresh-musk', ['fresh', 'musk'], '2.00', 20, '8.00');
        $this->createProductWithBottle('inactive-match', ['fresh', 'woody', 'spicy'], '1.00', 10, '5.00', false);

        $response = $this->postJson('/api/quiz', [
            'tags' => [' Fresh ', 'woody'],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $bestProduct->id)
            ->assertJsonPath('data.0.match_count', 2)
            ->assertJsonPath('data.0.default_image_path', 'products/citrus-wood.webp')
            ->assertJsonPath('data.0.available_bottle_variants.0.pricing.unit_price', '15.00')
            ->assertJsonPath('data.1.id', $secondProduct->id)
            ->assertJsonPath('data.1.match_count', 1)
            ->assertJsonCount(2, 'data');
    }

    public function test_checkout_creates_perfume_order_with_backend_price_delivery_fee_and_stock_decrement(): void
    {
        [$product, $variant] = $this->createProductWithBottle('amber', ['warm'], '1.20', 10, '3.00', true, 5);

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Aysel Aliyeva',
            'customer_phone' => '+994501234567',
            'delivery_method' => 'baku_metro_inside',
            'delivery_date' => '2030-06-17',
            'delivery_slot' => '19:30-22:00',
            'metro_station' => '28 May',
            'payment_method' => 'cash_on_delivery',
            'items' => [[
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'quantity' => 2,
            ]],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.total_price', '33.00')
            ->assertJsonPath('data.items.0.type', 'perfume')
            ->assertJsonPath('data.items.0.price_at_purchase', '15.00');

        $this->assertMatchesRegularExpression('/^PERF-\d{4}-\d{5}$/', $response->json('data.order_number'));
        $this->assertSame(3, $variant->refresh()->stock);

        $item = OrderItem::query()->firstOrFail();
        $this->assertSame('perfume', $item->configuration_snapshot['type']);
        $this->assertSame('15.00', $item->configuration_snapshot['calculated_unit_price']);
        $this->assertSame(10, $item->configuration_snapshot['volume_ml']);
    }

    public function test_checkout_rejects_full_delivery_slot_before_stock_changes(): void
    {
        [$product, $variant] = $this->createProductWithBottle('rose', ['floral'], '1.00', 10, '5.00', true, 5);
        $this->createOrder('PERF-2030-10001', DeliveryMethod::SumgayitCourier, '2030-06-17', '06:00-10:00');
        $this->createOrder('PERF-2030-10002', DeliveryMethod::SumgayitCourier, '2030-06-17', '06:00-10:00');

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Leyla Huseynova',
            'customer_phone' => '+994551234567',
            'delivery_method' => 'sumgayit_courier',
            'delivery_date' => '2030-06-17',
            'delivery_slot' => '06:00-10:00',
            'payment_method' => 'cash_on_delivery',
            'items' => [[
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'quantity' => 1,
            ]],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('delivery_slot');
        $this->assertSame(5, $variant->refresh()->stock);
    }

    public function test_checkout_creates_discovery_set_aggregate_item(): void
    {
        $productIds = collect(['sample-1', 'sample-2', 'sample-3', 'sample-4', 'sample-5'])
            ->map(fn (string $slug): int => $this->createProductWithBottle($slug, ['sample'])[0]->id)
            ->all();

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Nigar Mammadova',
            'customer_phone' => '+994701234567',
            'delivery_method' => 'sumgayit_courier',
            'delivery_date' => '2030-06-17',
            'delivery_slot' => '18:00-00:00',
            'payment_method' => 'card_transfer_on_delivery',
            'items' => [[
                'type' => 'discovery_set',
                'product_ids' => $productIds,
            ]],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.total_price', '35.00')
            ->assertJsonPath('data.items.0.type', 'discovery_set')
            ->assertJsonPath('data.items.0.product_id', null)
            ->assertJsonPath('data.items.0.bottle_variant_id', null)
            ->assertJsonPath('data.items.0.price_at_purchase', '35.00');

        $item = OrderItem::query()->firstOrFail();
        $this->assertNull($item->product_id);
        $this->assertNull($item->bottle_variant_id);
        $this->assertSame('discovery_set', $item->configuration_snapshot['type']);
        $this->assertSame($productIds, $item->configuration_snapshot['selected_product_ids']);
        $this->assertFalse($item->configuration_snapshot['sample_vial_stock_tracked']);
    }

    private function createOrder(
        string $orderNumber,
        DeliveryMethod $deliveryMethod,
        string $deliveryDate,
        string $deliverySlot,
        OrderStatus $status = OrderStatus::New,
    ): Order {
        return Order::query()->create([
            'order_number' => $orderNumber,
            'customer_name' => 'Test Customer',
            'customer_phone' => '+994501111111',
            'delivery_method' => $deliveryMethod,
            'delivery_date' => $deliveryDate,
            'delivery_slot' => $deliverySlot,
            'total_price' => '10.00',
            'status' => $status,
            'payment_method' => PaymentMethod::CashOnDelivery,
        ]);
    }

    /**
     * @return array{Product, BottleVariant}
     */
    private function createProductWithBottle(
        string $slug,
        array $tags,
        string $oilPricePerMl = '1.00',
        int $volumeMl = 10,
        string $bottlePrice = '5.00',
        bool $active = true,
        int $stock = 10,
    ): array {
        $product = Product::query()->create([
            'title' => ['az' => str($slug)->headline()->toString()],
            'slug' => $slug,
            'description' => ['az' => "{$slug} perfume"],
            'oil_price_per_ml' => $oilPricePerMl,
            'is_active' => $active,
            'tags' => $tags,
        ]);

        $design = BottleDesign::query()->create([
            'name' => ['az' => "{$slug} bottle"],
        ]);

        $variant = BottleVariant::query()->create([
            'bottle_design_id' => $design->id,
            'volume_ml' => $volumeMl,
            'bottle_price' => $bottlePrice,
            'stock' => $stock,
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'bottle_design_id' => $design->id,
            'image_path' => "products/{$slug}.webp",
            'is_default' => true,
        ]);

        return [$product, $variant];
    }
}
