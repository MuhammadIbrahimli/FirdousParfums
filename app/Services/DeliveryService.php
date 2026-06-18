<?php

namespace App\Services;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DeliveryService
{
    public const int MAX_ORDERS_PER_SLOT = 2;

    public const string NATIONAL_POST_SLOT = 'postal_shipping';

    /**
     * @return array<int, array{
     *     slot: string,
     *     label: string,
     *     available: bool,
     *     slots_applicable: bool,
     *     delivery_cost: string,
     *     capacity: int|null,
     *     orders_count: int|null,
     *     unavailable_reason: string|null
     * }>
     */
    public function getAvailableSlots(string $date, string $deliveryMethod): array
    {
        $method = $this->resolveMethod($deliveryMethod);
        $cost = $this->getDeliveryCost($method->value);

        if ($method === DeliveryMethod::NationalPost) {
            return [[
                'slot' => self::NATIONAL_POST_SLOT,
                'label' => 'Shipped via national post',
                'available' => true,
                'slots_applicable' => false,
                'delivery_cost' => $cost,
                'capacity' => null,
                'orders_count' => null,
                'unavailable_reason' => null,
            ]];
        }

        $deliveryDate = $this->parseDate($date);
        $maxOrders = $this->maxOrdersPerSlot();

        return array_map(function (string $slot) use ($deliveryDate, $cost, $maxOrders): array {
            $ordersCount = $this->countOrdersForSlot($deliveryDate->toDateString(), $slot);
            $available = $ordersCount < $maxOrders;

            return [
                'slot' => $slot,
                'label' => $slot,
                'available' => $available,
                'slots_applicable' => true,
                'delivery_cost' => $cost,
                'capacity' => $maxOrders,
                'orders_count' => $ordersCount,
                'unavailable_reason' => $available ? null : 'capacity_reached',
            ];
        }, $this->candidateSlots($deliveryDate, $method));
    }

    public function getDeliveryCost(string $deliveryMethod): string
    {
        $method = $this->resolveMethod($deliveryMethod);

        return (string) config("delivery.methods.{$method->value}.cost", $this->defaultMethodConfig($method)['cost']);
    }

    public function ensureSlotAvailable(string $date, string $deliveryMethod, ?string $deliverySlot, bool $lockRows = false): void
    {
        $method = $this->resolveMethod($deliveryMethod);

        if ($method === DeliveryMethod::NationalPost) {
            if ($deliverySlot !== null && $deliverySlot !== self::NATIONAL_POST_SLOT) {
                throw ValidationException::withMessages([
                    'delivery_slot' => 'Delivery slots are not applicable for national post.',
                ]);
            }

            return;
        }

        if ($deliverySlot === null || $deliverySlot === '') {
            throw ValidationException::withMessages([
                'delivery_slot' => 'The delivery slot field is required for the selected delivery method.',
            ]);
        }

        $deliveryDate = $this->parseDate($date);

        if (! in_array($deliverySlot, $this->candidateSlots($deliveryDate, $method), true)) {
            throw ValidationException::withMessages([
                'delivery_slot' => 'The selected delivery slot is not available for this delivery method and date.',
            ]);
        }

        $ordersCount = $this->countOrdersForSlot($deliveryDate->toDateString(), $deliverySlot, $lockRows);

        if ($ordersCount >= $this->maxOrdersPerSlot()) {
            throw ValidationException::withMessages([
                'delivery_slot' => 'The selected delivery slot is full.',
            ]);
        }
    }

    public function normalizeSlot(string $deliveryMethod, ?string $deliverySlot): string
    {
        return $this->resolveMethod($deliveryMethod) === DeliveryMethod::NationalPost
            ? self::NATIONAL_POST_SLOT
            : (string) $deliverySlot;
    }

    private function countOrdersForSlot(string $date, string $slot, bool $lockRows = false): int
    {
        $query = Order::query()
            ->whereDate('delivery_date', $date)
            ->where('delivery_slot', $slot)
            ->where('status', '!=', OrderStatus::Cancelled->value);

        if (! $lockRows) {
            return $query->count();
        }

        return $query->lockForUpdate()->get(['id'])->count();
    }

    /**
     * @return array<int, string>
     */
    private function candidateSlots(CarbonImmutable $date, DeliveryMethod $method): array
    {
        $key = $date->isWeekend() ? 'weekend_slots' : 'weekday_slots';
        $slots = config("delivery.methods.{$method->value}.{$key}", $this->defaultMethodConfig($method)[$key]);

        return array_values(array_map('strval', $slots));
    }

    /**
     * @return array{cost: string, weekday_slots: array<int, string>, weekend_slots: array<int, string>}
     */
    private function defaultMethodConfig(DeliveryMethod $method): array
    {
        return match ($method) {
            DeliveryMethod::SumgayitCourier => [
                'cost' => '0.00',
                'weekday_slots' => ['06:00-10:00', '18:00-00:00'],
                'weekend_slots' => ['09:00-22:00'],
            ],
            DeliveryMethod::BakuMetroInside => [
                'cost' => '3.00',
                'weekday_slots' => ['19:30-22:00'],
                'weekend_slots' => ['09:00-22:00'],
            ],
            DeliveryMethod::BakuMetroOutside => [
                'cost' => '4.00',
                'weekday_slots' => ['19:30-22:00'],
                'weekend_slots' => ['09:00-22:00'],
            ],
            DeliveryMethod::NationalPost => [
                'cost' => '3.00',
                'weekday_slots' => [self::NATIONAL_POST_SLOT],
                'weekend_slots' => [self::NATIONAL_POST_SLOT],
            ],
        };
    }

    private function maxOrdersPerSlot(): int
    {
        return (int) config('delivery.max_orders_per_slot', self::MAX_ORDERS_PER_SLOT);
    }

    private function resolveMethod(string $deliveryMethod): DeliveryMethod
    {
        return DeliveryMethod::tryFrom($deliveryMethod)
            ?? throw new InvalidArgumentException("Unknown delivery method [{$deliveryMethod}].");
    }

    private function parseDate(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfDay();
    }
}
