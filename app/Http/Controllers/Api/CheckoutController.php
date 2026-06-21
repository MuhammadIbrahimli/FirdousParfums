<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendNewOrderNotification;
use App\Models\BottleVariant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\DeliveryService;
use App\Services\Pricing\PerfumePricingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function slots(Request $request, DeliveryService $deliveryService): JsonResponse
    {
        $validated = $request->validate([
            'delivery_method' => ['required', Rule::in(array_map(
                static fn (DeliveryMethod $method): string => $method->value,
                DeliveryMethod::cases(),
            ))],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        return response()->json([
            'data' => [
                'delivery_method' => $validated['delivery_method'],
                'delivery_date' => $validated['delivery_date'],
                'delivery_cost' => $deliveryService->getDeliveryCost($validated['delivery_method']),
                'slots' => $deliveryService->getAvailableSlots(
                    $validated['delivery_date'],
                    $validated['delivery_method'],
                ),
            ],
        ]);
    }

    public function store(
        Request $request,
        DeliveryService $deliveryService,
        PerfumePricingService $pricingService,
    ): JsonResponse {
        $validated = $this->validateCheckoutRequest($request);
        $order = $this->createOrderWithRetry($validated, $deliveryService, $pricingService);

        SendNewOrderNotification::dispatch($order);

        return response()->json([
            'data' => $order,
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCheckoutRequest(Request $request): array
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'delivery_method' => ['required', Rule::in(array_map(
                static fn (DeliveryMethod $method): string => $method->value,
                DeliveryMethod::cases(),
            ))],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'delivery_slot' => ['required', 'string', 'max:32'],
            'metro_station' => [
                Rule::requiredIf(fn (): bool => in_array($request->input('delivery_method'), [
                    DeliveryMethod::BakuMetroInside->value,
                    DeliveryMethod::BakuMetroOutside->value,
                ], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'delivery_address_notes' => [
                Rule::requiredIf(fn (): bool => $request->input('delivery_method') === DeliveryMethod::BakuMetroOutside->value),
                'nullable',
                'string',
                'max:5000',
            ],
            'payment_method' => ['required', Rule::in(array_map(
                static fn (PaymentMethod $method): string => $method->value,
                PaymentMethod::cases(),
            ))],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.type' => ['nullable', Rule::in(['perfume', 'discovery_set'])],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.bottle_variant_id' => ['nullable', 'integer'],
            'items.*.product_ids' => ['nullable', 'array'],
            'items.*.product_ids.*' => ['integer'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->validateItemShapes($validated['items']);

        return $validated;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function validateItemShapes(array $items): void
    {
        $errors = [];

        foreach ($items as $index => $item) {
            $isDiscoverySet = ($item['type'] ?? null) === 'discovery_set' || array_key_exists('product_ids', $item);

            if ($isDiscoverySet) {
                $productIds = $item['product_ids'] ?? null;

                if (! is_array($productIds) || count($productIds) !== 5) {
                    $errors["items.{$index}.product_ids"][] = 'A discovery set must contain exactly 5 product IDs.';
                } elseif (count(array_unique(array_map('intval', $productIds))) !== 5) {
                    $errors["items.{$index}.product_ids"][] = 'A discovery set cannot contain duplicate products.';
                }

                continue;
            }

            if (! isset($item['product_id'])) {
                $errors["items.{$index}.product_id"][] = 'A perfume item requires a product ID.';
            }

            if (! isset($item['bottle_variant_id'])) {
                $errors["items.{$index}.bottle_variant_id"][] = 'A perfume item requires a bottle variant ID.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createOrderWithRetry(
        array $validated,
        DeliveryService $deliveryService,
        PerfumePricingService $pricingService,
    ): Order {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                return DB::transaction(
                    fn (): Order => $this->createOrder($validated, $deliveryService, $pricingService),
                );
            } catch (QueryException $exception) {
                if ($attempt === 5 || ! $this->isOrderNumberCollision($exception)) {
                    throw $exception;
                }
            }
        }

        throw ValidationException::withMessages([
            'order_number' => 'Could not generate a unique order number. Please retry checkout.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createOrder(
        array $validated,
        DeliveryService $deliveryService,
        PerfumePricingService $pricingService,
    ): Order {
        if (! $deliveryService->isSlotAvailable(
            $validated['delivery_date'],
            $validated['delivery_method'],
            $validated['delivery_slot'],
            true,
        )) {
            throw ValidationException::withMessages([
                'delivery_slot' => 'The selected delivery slot is no longer available.',
            ]);
        }

        $items = [];
        $itemsTotal = 0;

        foreach ($validated['items'] as $index => $item) {
            $preparedItem = $this->isDiscoverySetItem($item)
                ? $this->prepareDiscoverySetItem($item, $index)
                : $this->preparePerfumeItem($item, $index, $pricingService);

            $items[] = $preparedItem['attributes'];
            $itemsTotal += $preparedItem['line_total'];
        }

        $deliveryCost = $this->parseDecimalToMinorUnits($deliveryService->getDeliveryCost($validated['delivery_method']));
        $totalPrice = $this->formatMinorUnits($itemsTotal + $deliveryCost);

        $order = Order::query()->create([
            'order_number' => $this->generateOrderNumber(),
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_email' => $validated['customer_email'] ?? null,
            'delivery_method' => $validated['delivery_method'],
            'metro_station' => $validated['metro_station'] ?? null,
            'delivery_address_notes' => $validated['delivery_address_notes'] ?? null,
            'delivery_date' => $validated['delivery_date'],
            'delivery_slot' => $validated['delivery_slot'],
            'total_price' => $totalPrice,
            'status' => OrderStatus::New,
            'payment_method' => $validated['payment_method'],
            'payment_status' => PaymentStatus::Pending,
        ]);

        foreach ($items as $item) {
            OrderItem::query()->create($item + ['order_id' => $order->id]);
        }

        return $order->load('items');
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function isDiscoverySetItem(array $item): bool
    {
        return ($item['type'] ?? null) === 'discovery_set' || array_key_exists('product_ids', $item);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{attributes: array<string, mixed>, line_total: int}
     */
    private function preparePerfumeItem(array $item, int $index, PerfumePricingService $pricingService): array
    {
        $quantity = (int) ($item['quantity'] ?? 1);
        $product = Product::query()
            ->active()
            ->whereKey((int) $item['product_id'])
            ->first();

        if (! $product) {
            throw ValidationException::withMessages([
                "items.{$index}.product_id" => 'The selected product is unavailable.',
            ]);
        }

        $variant = BottleVariant::query()
            ->with('design')
            ->whereKey((int) $item['bottle_variant_id'])
            ->lockForUpdate()
            ->first();

        if (! $variant) {
            throw ValidationException::withMessages([
                "items.{$index}.bottle_variant_id" => 'The selected bottle variant is unavailable.',
            ]);
        }

        if ($variant->stock < $quantity) {
            throw ValidationException::withMessages([
                "items.{$index}.quantity" => 'Not enough bottle stock is available for this item.',
            ]);
        }

        $variant->decrement('stock', $quantity);
        $breakdown = $pricingService->calculateBreakdown($product, $variant);
        $unitPrice = $breakdown['unit_price'];

        return [
            'attributes' => [
                'product_id' => $product->id,
                'bottle_variant_id' => $variant->id,
                'quantity' => $quantity,
                'price_at_purchase' => $unitPrice,
                'configuration_snapshot' => [
                    'type' => 'perfume',
                    'product_id' => $product->id,
                    'product_title' => $product->getTranslations('title'),
                    'product_slug' => $product->slug,
                    'bottle_variant_id' => $variant->id,
                    'bottle_design_id' => $variant->bottle_design_id,
                    'bottle_design_name' => $variant->design?->getTranslations('name') ?? [],
                    'volume_ml' => $variant->volume_ml,
                    'oil_price_per_ml' => $this->formatDecimal($product->oil_price_per_ml),
                    'bottle_price' => '0.00',
                    'calculated_unit_price' => $unitPrice,
                    'selected_locale' => app()->getLocale(),
                ],
            ],
            'line_total' => $this->parseDecimalToMinorUnits($unitPrice) * $quantity,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{attributes: array<string, mixed>, line_total: int}
     */
    private function prepareDiscoverySetItem(array $item, int $index): array
    {
        $quantity = (int) ($item['quantity'] ?? 1);
        $productIds = array_values(array_map('intval', $item['product_ids']));
        $products = Product::query()
            ->active()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        if ($products->count() !== 5) {
            throw ValidationException::withMessages([
                "items.{$index}.product_ids" => 'Every discovery set product must exist and be active.',
            ]);
        }

        $flatPrice = $this->formatDecimal((string) config('discovery_set.flat_price', '35.00'));

        return [
            'attributes' => [
                'product_id' => null,
                'bottle_variant_id' => null,
                'quantity' => $quantity,
                'price_at_purchase' => $flatPrice,
                'configuration_snapshot' => [
                    'type' => 'discovery_set',
                    'selected_product_ids' => $productIds,
                    'selected_product_titles' => array_map(
                        fn (int $productId): array => $products[$productId]->getTranslations('title'),
                        $productIds,
                    ),
                    'flat_price' => $flatPrice,
                    'sample_vial_stock_tracked' => false,
                    'selected_locale' => app()->getLocale(),
                ],
            ],
            'line_total' => $this->parseDecimalToMinorUnits($flatPrice) * $quantity,
        ];
    }

    private function generateOrderNumber(): string
    {
        return sprintf('FIRDOUS-%s-%05d', now()->format('Y'), random_int(0, 99999));
    }

    private function isOrderNumberCollision(QueryException $exception): bool
    {
        $message = mb_strtolower($exception->getMessage());

        return str_contains($message, 'unique')
            && str_contains($message, 'order_number');
    }

    private function formatDecimal(string $amount): string
    {
        return $this->formatMinorUnits($this->parseDecimalToMinorUnits($amount));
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
