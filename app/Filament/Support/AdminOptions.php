<?php

namespace App\Filament\Support;

use App\Enums\DeliveryMethod;
use App\Enums\NoteType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\WaitlistStatus;
use Illuminate\Support\Str;

class AdminOptions
{
    /**
     * @return array<string, string>
     */
    public static function noteTypes(): array
    {
        return self::options(NoteType::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function deliveryMethods(): array
    {
        return self::options(DeliveryMethod::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function orderStatuses(): array
    {
        return self::options(OrderStatus::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function paymentMethods(): array
    {
        return self::options(PaymentMethod::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function paymentStatuses(): array
    {
        return self::options(PaymentStatus::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function waitlistStatuses(): array
    {
        return self::options(WaitlistStatus::cases());
    }

    public static function orderStatusColor(OrderStatus | string | null $status): string
    {
        $value = $status instanceof OrderStatus ? $status->value : $status;

        return match ($value) {
            OrderStatus::New->value => 'gray',
            OrderStatus::Confirmed->value => 'info',
            OrderStatus::InProduction->value => 'warning',
            OrderStatus::ReadyForDelivery->value => 'primary',
            OrderStatus::Dispatched->value => 'purple',
            OrderStatus::Completed->value => 'success',
            OrderStatus::Cancelled->value => 'danger',
            default => 'gray',
        };
    }

    public static function paymentStatusColor(PaymentStatus | string | null $status): string
    {
        $value = $status instanceof PaymentStatus ? $status->value : $status;

        return match ($value) {
            PaymentStatus::Paid->value => 'success',
            PaymentStatus::Failed->value => 'danger',
            default => 'warning',
        };
    }

    /**
     * @param  array<int, object>  $cases
     * @return array<string, string>
     */
    private static function options(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = __(Str::headline(str_replace('_', ' ', $case->value)));
        }

        return $options;
    }
}
