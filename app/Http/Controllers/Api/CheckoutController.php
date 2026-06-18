<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\BottleVariant;
use App\Models\Order;
use App\Models\Product;
use App\Services\DeliveryService;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function store(Request $request, DeliveryService $deliveryService, PerfumePricingService $pricingService): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'delivery_method' => ['required', Rule::enum(DeliveryMethod::class)],
            'metro_station' => ['nullable', 'required_if:delivery_method,baku_metro_inside,baku_metro_outside', 'string', 'max:255'],
            'delivery_address_notes' => ['nullable', 'required_if:delivery_method,baku_metro_outside', 'string', 'max:5000'],
            'delivery_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'delivery_slot' => ['nullable', 'required_unless:delivery_method,national_post', 'string', 'max:32'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.type' => ['nullable', Rule::in(['perfume', 'discovery_set'])],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.bottle_variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'items.*.product_ids' => ['nullable', 'array', 'size:5'],
            'items.*.product_ids.*' => ['integer', 'distinct'],
        ]);

        $this->validateItemShapes($validated['items']);

        $order = $this->createOrderWithRetry(function (string $orderNumber) use ($validated, $deliveryService, $pricingService): Order {
            $deliveryService->ensureSlotAvailable(
                $validated['delivery_date'],
                $validated['delivery_method'],
                $validated['delivery_slot'] ?? null,
                true,
            );

            $lineItems = [];
            $itemsTotal = 0;

            foreach ($validated['items'] as $index => $item) {
                $preparedItem = $this->isDiscoverySetItem($item)
                    ? $this->buildDiscoverySetLineItem($item, $index)
                    : $this->buildPerfumeLineItem($item, $index, $pricingService);

                $lineItems[] = $preparedItem['attributes'];
                $itemsTotal += $preparedItem['line_total_minor'];
            }

            $deliveryCost = $deliveryService->getDeliveryCost($validated['delivery_method']);
            $deliverySlot = $deliveryService->normalizeSlot($validated['delivery_method'], $validated['delivery_slot'] ?? null);

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'delivery_method' => $validated['delivery_method'],
                'metro_station' => $validated['metro_station'] ?? null,
                'delivery_address_notes' => $validated['delivery_address_notes'] ?? null,
                'delivery_date' => $validated['delivery_date'],
                'delivery_slot' => $deliverySlot,
                'total_price' => $this->formatMinorUnits($itemsTotal + $this->parseDecimalToMinorUnits($deliveryCost)),
                'status' => OrderStatus::New,
                'payment_method' => $validated['payment_method'],
                'payment_status' => PaymentStatus::Pending,
            ]);

            foreach ($lineItems as $lineItem) {
                $order->items()->create($lineItem);
            }

            return $order->load('items');
        });

        return response()->json([
            'data' => $this->serializeOrder($order),
        ], 201);
    }

    private function createOrderWithRetry(callable $callback): Order
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                return DB::transaction(fn (): Order => $callback($this->generateOrderNumber()), 3);
            } catch (UniqueConstraintViolationException $exception) {
                if (! Str::contains($exception->getMessage(), ['order_number', 'orders.order_number'])) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to generate a unique order number after multiple attempts.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function validateItemShapes(array $items): void
    {
        foreach ($items as $index => $item) {
            if ($this->isDiscoverySetItem($item)) {
                $productIds = $item['product_ids'] ?? [];

                if (count($productIds) !== 5 || count(array_unique($productIds)) !== 5) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_ids" => 'A discovery set must contain exactly 5 unique product IDs.',
                    ]);
                }

                continue;
            }

            if (($item['product_id'] ?? null) === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'The product field is required for perfume items.',
                ]);
            }

            if (($item['bottle_variant_id'] ?? null) === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.bottle_variant_id" => 'The bottle variant field is required for perfume items.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{attributes: array<string, mixed>, line_total_minor: int}
     */
    private function buildPerfumeLineItem(array $item, int $index, PerfumePricingService $pricingService): array
    {
        $quantity = (int) ($item['quantity'] ?? 1);
        $product = Product::query()
            ->active()
            ->whereKey((int) $item['product_id'])
            ->first();

        if (! $product instanceof Product) {
            throw ValidationException::withMessages([
                "items.{$index}.product_id" => 'The selected product is unavailable.',
            ]);
        }

        $bottleVariant = BottleVariant::query()
            ->with('design')
            ->whereKey((int) $item['bottle_variant_id'])
            ->lockForUpdate()
            ->first();

        if (! $bottleVariant instanceof BottleVariant) {
            throw ValidationException::withMessages([
                "items.{$index}.bottle_variant_id" => 'The selected bottle variant is unavailable.',
            ]);
        }

        if ($bottleVariant->stock < $quantity) {
            throw ValidationException::withMessages([
                "items.{$index}.quantity" => 'The selected bottle variant does not have enough stock.',
            ]);
        }

        $bottleVariant->decrement('stock', $quantity);

        $breakdown = $pricingService->calculateBreakdown($product, $bottleVariant);

        return [
            'attributes' => [
                'product_id' => $product->id,
                'bottle_variant_id' => $bottleVariant->id,
                'quantity' => $quantity,
                'price_at_purchase' => $breakdown['unit_price'],
                'configuration_snapshot' => [
                    'type' => 'perfume',
                    'product_id' => $product->id,
                    'product_title' => $product->getTranslations('title'),
                    'product_slug' => $product->slug,
                    'bottle_variant_id' => $bottleVariant->id,
                    'bottle_design_id' => $bottleVariant->bottle_design_id,
                    'bottle_design_name' => $bottleVariant->design->getTranslations('name'),
                    'volume_ml' => $bottleVariant->volume_ml,
                    'oil_price_per_ml' => (string) $product->oil_price_per_ml,
                    'bottle_price' => (string) $bottleVariant->bottle_price,
                    'calculated_unit_price' => $breakdown['unit_price'],
                    'pricing_breakdown' => $breakdown,
                    'selected_locale' => app()->getLocale(),
                ],
            ],
            'line_total_minor' => $this->parseDecimalToMinorUnits($breakdown['unit_price']) * $quantity,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{attributes: array<string, mixed>, line_total_minor: int}
     */
    private function buildDiscoverySetLineItem(array $item, int $index): array
    {
        $quantity = (int) ($item['quantity'] ?? 1);
        $productIds = array_values(array_map('intval', $item['product_ids']));
        $products = Product::query()
            ->active()
            ->whereKey($productIds)
            ->get()
            ->keyBy('id');

        $missingProductIds = array_values(array_diff($productIds, $products->keys()->map(fn ($id): int => (int) $id)->all()));

        if ($missingProductIds !== []) {
            throw ValidationException::withMessages([
                "items.{$index}.product_ids" => 'All discovery set products must exist and be active.',
            ]);
        }

        $flatPrice = (string) config('discovery_set.flat_price', '35.00');
        $flatPriceMinor = $this->parseDecimalToMinorUnits($flatPrice);

        return [
            'attributes' => [
                'product_id' => null,
                'bottle_variant_id' => null,
                'quantity' => $quantity,
                'price_at_purchase' => $this->formatMinorUnits($flatPriceMinor),
                'configuration_snapshot' => [
                    'type' => 'discovery_set',
                    'selected_product_ids' => $productIds,
                    'selected_product_titles' => array_map(
                        fn (int $productId): array => $products->get($productId)->getTranslations('title'),
                        $productIds,
                    ),
                    'flat_price' => $this->formatMinorUnits($flatPriceMinor),
                    'sample_vial_stock_tracked' => false,
                    'selected_locale' => app()->getLocale(),
                ],
            ],
            'line_total_minor' => $flatPriceMinor * $quantity,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function isDiscoverySetItem(array $item): bool
    {
        return ($item['type'] ?? null) === 'discovery_set' || array_key_exists('product_ids', $item);
    }

    private function generateOrderNumber(): string
    {
        return sprintf('PERF-%s-%05d', now()->format('Y'), random_int(0, 99999));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'payment_status' => $order->payment_status->value,
            'total_price' => $order->total_price,
            'currency' => 'AZN',
            'delivery' => [
                'method' => $order->delivery_method->value,
                'date' => $order->delivery_date->toDateString(),
                'slot' => $order->delivery_slot,
                'metro_station' => $order->metro_station,
                'address_notes' => $order->delivery_address_notes,
            ],
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->id,
                'type' => $item->configuration_snapshot['type'] ?? 'perfume',
                'product_id' => $item->product_id,
                'bottle_variant_id' => $item->bottle_variant_id,
                'quantity' => $item->quantity,
                'price_at_purchase' => $item->price_at_purchase,
            ])->values(),
        ];
    }

    private function parseDecimalToMinorUnits(string $amount): int
    {
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $amount) !== 1) {
            throw new InvalidArgumentException("Invalid decimal money amount [{$amount}].");
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMinorUnits(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
