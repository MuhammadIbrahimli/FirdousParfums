<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Jobs\SendNewOrderNotification;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\Order;
use App\Models\Product;
use App\Services\Notifications\OrderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_dispatches_admin_notification_job(): void
    {
        Queue::fake();

        [, $variant] = $this->createBottleDesignAndVariant('4.50', 10, 3);
        $product = $this->createProduct('standard-perfume', ['fresh'], '1.25');

        $this->postJson('/api/checkout', [
            'customer_name' => 'Aysel Aliyeva',
            'customer_phone' => '+994501234567',
            'delivery_method' => DeliveryMethod::SumgayitCourier->value,
            'delivery_date' => '2030-01-07',
            'delivery_slot' => '06:00-10:00',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
            'items' => [[
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'quantity' => 1,
            ]],
        ])->assertCreated();

        Queue::assertPushed(SendNewOrderNotification::class, function (SendNewOrderNotification $job): bool {
            return $job->order->customer_name === 'Aysel Aliyeva';
        });
    }

    public function test_order_notification_service_sends_telegram_and_whatsapp_when_configured(): void
    {
        config([
            'contact.telegram_bot_token' => 'test-token',
            'contact.telegram_admin_chat_id' => '123456789',
            'contact.whatsapp_callmebot_api_key' => 'wa-key',
            'contact.whatsapp_number' => '994559514715',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true]),
            'api.callmebot.com/*' => Http::response('OK'),
        ]);

        $order = Order::query()->create([
            'order_number' => 'FIRDOUS-2030-00001',
            'customer_name' => 'Test Customer',
            'customer_phone' => '+994501111111',
            'delivery_method' => DeliveryMethod::SumgayitCourier,
            'delivery_date' => '2030-01-07',
            'delivery_slot' => '06:00-10:00',
            'total_price' => '34.00',
            'status' => OrderStatus::New,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Pending,
        ]);

        app(OrderNotificationService::class)->notify($order);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottest-token/sendMessage')
                && $request['chat_id'] === '123456789'
                && str_contains($request['text'], 'FIRDOUS-2030-00001');
        });

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.callmebot.com/whatsapp.php')
                && $request['phone'] === '994559514715'
                && $request['apikey'] === 'wa-key'
                && str_contains($request['text'], 'Test Customer');
        });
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

    private function createProduct(string $slug, array $tags, string $oilPricePerMl): Product
    {
        return Product::query()->create([
            'title' => ['az' => $slug, 'ru' => $slug, 'en' => $slug],
            'slug' => $slug,
            'description' => ['az' => "{$slug} description"],
            'oil_price_per_ml' => $oilPricePerMl,
            'is_active' => true,
            'tags' => $tags,
        ]);
    }
}
