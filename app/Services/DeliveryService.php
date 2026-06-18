<?php

namespace App\Services;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class DeliveryService
{
    public const int MAX_ORDERS_PER_SLOT = 2;

    public const string POSTAL_SLOT = 'not_applicable';

    /**
     * @return array<int, array{slot: string, label: string, available: bool, slots_applicable: bool, cost: string, orders_count: int|null, capacity: int|null}>
     */
    public function getAvailableSlots(string $date, string $deliveryMethod): array
    {
        $method = DeliveryMethod::tryFrom($deliveryMethod);

        if (! $method) {
            throw new InvalidArgumentException("Unsupported delivery method [{$deliveryMethod}].");
        }

        $methodConfig = $this->methodConfig($method);
        $cost = $this->getDeliveryCost($method->value);

        if (($methodConfig['slots_applicable'] ?? true) === false) {
            return [[
                'slot' => (string) ($methodConfig['postal_slot'] ?? self::POSTAL_SLOT),
                'label' => 'Shipped via national post',
                'available' => true,
                'slots_applicable' => false,
                'cost' => $cost,
                'orders_count' => null,
                'capacity' => null,
            ]];
        }

        $deliveryDate = CarbonImmutable::parse($date);
        $slots = $deliveryDate->isWeekend()
            ? $methodConfig['weekend_slots']
            : $methodConfig['weekday_slots'];

        return array_map(function (string $slot) use ($deliveryDate, $cost): array {
            $ordersCount = $this->countOrdersForSlot($deliveryDate->toDateString(), $slot);
            $capacity = $this->maxOrdersPerSlot();

            return [
                'slot' => $slot,
                'label' => $slot,
                'available' => $ordersCount < $capacity,
                'slots_applicable' => true,
                'cost' => $cost,
                'orders_count' => $ordersCount,
                'capacity' => $capacity,
            ];
        }, $slots);
    }

    public function getDeliveryCost(string $deliveryMethod): string
    {
        $method = DeliveryMethod::tryFrom($deliveryMethod);

        if (! $method) {
            throw new InvalidArgumentException("Unsupported delivery method [{$deliveryMethod}].");
        }

        return $this->formatDecimal((string) $this->methodConfig($method)['cost']);
    }

    public function isSlotAvailable(string $date, string $deliveryMethod, string $slot, bool $lock = false): bool
    {
        $method = DeliveryMethod::tryFrom($deliveryMethod);

        if (! $method) {
            return false;
        }

        $methodConfig = $this->methodConfig($method);
        $normalizedDate = CarbonImmutable::parse($date)->toDateString();

        if (($methodConfig['slots_applicable'] ?? true) === false) {
            return $slot === (string) ($methodConfig['postal_slot'] ?? self::POSTAL_SLOT);
        }

        $validSlots = CarbonImmutable::parse($normalizedDate)->isWeekend()
            ? $methodConfig['weekend_slots']
            : $methodConfig['weekday_slots'];

        if (! in_array($slot, $validSlots, true)) {
            return false;
        }

        return $this->countOrdersForSlot($normalizedDate, $slot, $lock) < $this->maxOrdersPerSlot();
    }

    public function countOrdersForSlot(string $date, string $slot, bool $lock = false): int
    {
        return Order::query()
            ->whereDate('delivery_date', CarbonImmutable::parse($date)->toDateString())
            ->where('delivery_slot', $slot)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->when($lock, fn (Builder $query): Builder => $query->lockForUpdate())
            ->count();
    }

    public function maxOrdersPerSlot(): int
    {
        $configured = (int) config('delivery.max_orders_per_slot', self::MAX_ORDERS_PER_SLOT);

        return $configured > 0 ? $configured : self::MAX_ORDERS_PER_SLOT;
    }

    /**
     * @return array{cost: string, weekday_slots: array<int, string>, weekend_slots: array<int, string>, slots_applicable: bool, postal_slot?: string}
     */
    private function methodConfig(DeliveryMethod $method): array
    {
        $config = config("delivery.methods.{$method->value}");

        if (! is_array($config)) {
            throw new InvalidArgumentException("Delivery method [{$method->value}] is not configured.");
        }

        return $config;
    }

    private function formatDecimal(string $amount): string
    {
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $amount) !== 1) {
            throw new InvalidArgumentException("Invalid delivery cost [{$amount}].");
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return sprintf('%d.%02d', (int) $whole, (int) str_pad($fraction, 2, '0'));
    }
}
