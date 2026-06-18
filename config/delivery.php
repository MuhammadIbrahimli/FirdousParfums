<?php

use App\Services\DeliveryService;

return [
    'max_orders_per_slot' => DeliveryService::MAX_ORDERS_PER_SLOT,

    'methods' => [
        'sumgayit_courier' => [
            'cost' => '0.00',
            'weekday_slots' => ['06:00-10:00', '18:00-00:00'],
            'weekend_slots' => ['09:00-22:00'],
        ],
        'baku_metro_inside' => [
            'cost' => '3.00',
            'weekday_slots' => ['19:30-22:00'],
            'weekend_slots' => ['09:00-22:00'],
        ],
        'baku_metro_outside' => [
            'cost' => '4.00',
            'weekday_slots' => ['19:30-22:00'],
            'weekend_slots' => ['09:00-22:00'],
        ],
        'national_post' => [
            'cost' => '3.00',
            'weekday_slots' => [DeliveryService::NATIONAL_POST_SLOT],
            'weekend_slots' => [DeliveryService::NATIONAL_POST_SLOT],
        ],
    ],
];
