<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/search', [SearchController::class, 'search']);
Route::post('/quiz', QuizController::class);
Route::get('/checkout/slots', [CheckoutController::class, 'slots']);
Route::post('/checkout', [CheckoutController::class, 'store']);
