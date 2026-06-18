<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\QuizController;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/delivery-slots', function (Request $request, DeliveryService $deliveryService) {
    $validated = $request->validate([
        'delivery_method' => ['required', Rule::in([
            'sumgayit_courier',
            'baku_metro_inside',
            'baku_metro_outside',
            'national_post',
        ])],
        'delivery_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
    ]);

    return response()->json([
        'data' => [
            'delivery_method' => $validated['delivery_method'],
            'delivery_cost' => $deliveryService->getDeliveryCost($validated['delivery_method']),
            'slots' => $deliveryService->getAvailableSlots(
                $validated['delivery_date'],
                $validated['delivery_method'],
            ),
        ],
    ]);
});

Route::post('/quiz', QuizController::class);
Route::post('/checkout', [CheckoutController::class, 'store']);
