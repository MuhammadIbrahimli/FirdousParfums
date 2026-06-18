<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\QuizController;
use Illuminate\Support\Facades\Route;

Route::post('/quiz', QuizController::class);
Route::post('/checkout', [CheckoutController::class, 'store']);
