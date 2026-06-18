<?php

use App\Enums\DeliveryMethod;

return [
    'max_orders_per_slot' => (int) env('DELIVERY_MAX_ORDERS_PER_SLOT', 2),

    'methods' => [
        DeliveryMethod::SumgayitCourier->value => [
            'cost' => '0.00',
            'weekday_slots' => ['06:00-10:00', '18:00-00:00'],
            'weekend_slots' => ['09:00-22:00'],
            'slots_applicable' => true,
        ],
        DeliveryMethod::BakuMetroInside->value => [
            'cost' => '3.00',
            'weekday_slots' => ['19:30-22:00'],
            'weekend_slots' => ['09:00-22:00'],
            'slots_applicable' => true,
        ],
        DeliveryMethod::BakuMetroOutside->value => [
            'cost' => '4.00',
            'weekday_slots' => ['19:30-22:00'],
            'weekend_slots' => ['09:00-22:00'],
            'slots_applicable' => true,
        ],
        DeliveryMethod::NationalPost->value => [
            'cost' => '3.00',
            'weekday_slots' => [],
            'weekend_slots' => [],
            'slots_applicable' => false,
            'postal_slot' => 'not_applicable',
        ],
    ],
];
